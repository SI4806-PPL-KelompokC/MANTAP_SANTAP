<?php

// Internal CLI entry point. Secrets arrive through STDIN, never command arguments.
use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\SantapDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class DemoKitFailure extends RuntimeException {}

final class SantapDemoKit
{
    private const MARKER = 'santap:demo-kit:identity';

    private const TABLES = ['cache', 'cache_locks', 'donation_claims', 'failed_jobs', 'food_listing_decision_histories',
        'food_listings', 'job_batches', 'jobs', 'migrations', 'order_items', 'orders', 'password_reset_tokens',
        'payment_methods', 'sessions', 'users', 'vendor_profiles'];

    // Children first; constraints remain enabled. No schema or auto-increment reset.
    private const DELETE_ORDER = ['sessions', 'password_reset_tokens', 'order_items', 'donation_claims',
        'food_listing_decision_histories', 'orders', 'payment_methods', 'vendor_profiles', 'food_listings',
        'users', 'cache_locks', 'cache'];

    private PDO $server;

    private string $manifestPath;

    private array $identity;

    public function __construct(private array $input, private string $root)
    {
        $database = $input['database'] ?? '';
        $this->check((bool) preg_match('/\A(?:santap_team_demo|santap_demo_kit_verify_[0-9]{14})\z/D', $database), 'TARGET: database is not an allowed demo target.');
        $this->check(($input['host'] ?? '') === '127.0.0.1' && ($input['port'] ?? 0) === 3306, 'TARGET: only 127.0.0.1:3306 is allowed.');
        $this->check(PHP_SAPI === 'cli' && app()->environment('local') && ! app()->configurationIsCached(), 'ENVIRONMENT: use local with uncached configuration.');
        $this->check(! config('database.connections.mysql.url') && ! config('database.connections.mysql.unix_socket'), 'ENVIRONMENT: DB_URL/socket overrides are not supported.');
        $this->server = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', $input['username'], $input['db_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $server = $this->server->query('SELECT @@server_uuid AS uuid, @@hostname AS hostname, @@port AS port')->fetch(PDO::FETCH_ASSOC);
        $this->check((int) $server['port'] === 3306, 'TARGET: unexpected server port.');
        $this->check(strcasecmp($server['hostname'], gethostname()) === 0, 'TARGET: server hostname must match this Windows laptop.');
        $this->identity = ['host' => '127.0.0.1', 'port' => 3306, 'database' => $database, 'server' => $server];
        $this->manifestPath = $root.'/storage/app/private/demo-kit/'.$database.'.json';
    }

    private function check(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new DemoKitFailure($message);
        }
    }

    private function connect(): void
    {
        $settings = config('database.connections.mysql');
        $settings = array_replace($settings, ['driver' => 'mysql', 'url' => null, 'host' => '127.0.0.1',
            'port' => 3306, 'database' => $this->input['database'], 'username' => $this->input['username'],
            'password' => $this->input['db_password'], 'unix_socket' => '', 'prefix' => '',
            'read' => null, 'write' => null]);
        // Runtime only. The default connection is switched before any application query.
        config(['database.connections.demo_kit' => $settings, 'database.default' => 'demo_kit']);
        DB::purge('demo_kit');
        $this->check(DB::selectOne('SELECT DATABASE() AS name')->name === $this->input['database'], 'TARGET: actual database mismatch.');
        $this->check(DB::selectOne('SELECT @@server_uuid AS uuid')->uuid === $this->identity['server']['uuid'], 'TARGET: connection reached another server.');
        $this->check((int) DB::selectOne('SELECT @@foreign_key_checks AS enabled')->enabled === 1, 'TARGET: foreign key checks must remain enabled.');
    }

    private function schema(): string
    {
        $tables = array_map(fn ($row) => array_values((array) $row)[0], DB::select('SHOW TABLES'));
        sort($tables);
        $this->check($tables === self::TABLES, 'SCHEMA: unexpected tables; review the kit before continuing.');
        $engines = DB::select('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
        foreach ($engines as $engine) {
            $this->check(strcasecmp($engine->engine ?? '', 'InnoDB') === 0, 'SCHEMA: transactional InnoDB tables required.');
        }
        foreach (['TRIGGERS' => 'TRIGGER_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'] as $table => $column) {
            $count = DB::selectOne('SELECT COUNT(*) AS n FROM information_schema.'.$table.' WHERE '.$column.' = DATABASE()')->n;
            $this->check((int) $count === 0, 'SCHEMA: unexpected database program; operation refused.');
        }
        $definitions = [];
        foreach ($tables as $table) {
            $ddl = array_values((array) DB::selectOne('SHOW CREATE TABLE `'.$table.'`'))[1];
            $definitions[] = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
        }

        return hash('sha256', implode("\n", $definitions));
    }

    private function migrations(): string
    {
        $files = [];
        foreach (glob($this->root.'/database/migrations/*.php') as $file) {
            $files[basename($file)] = hash_file('sha256', $file);
        }

        return hash('sha256', json_encode([$files, DB::table('migrations')->orderBy('id')->get()->toArray()]));
    }

    private function accounts(): array
    {
        return DB::table('users')->orderBy('id')->get(['id', 'email', 'role', 'created_at'])->map(fn ($row) => (array) $row)->all();
    }

    private function loadManifest(): array
    {
        $this->check(is_file($this->manifestPath), 'IDENTITY: local manifest missing; no automatic adoption is allowed.');
        $manifest = json_decode(file_get_contents($this->manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $this->check(($manifest['version'] ?? null) === 1 && ($manifest['identity'] ?? []) === $this->identity, 'IDENTITY: manifest/server mismatch.');

        return $manifest;
    }

    private function validate(array $manifest): void
    {
        $this->check($this->schema() === $manifest['schema'] && $this->migrations() === $manifest['migrations'], 'SCHEMA: schema or migrations changed.');
        $marker = DB::table('cache')->where('key', self::MARKER)->value('value');
        $this->check(is_string($marker) && hash_equals($manifest['nonce'], $marker), 'IDENTITY: dataset marker missing or changed.');
        $this->check($this->accounts() === $manifest['accounts'], 'RECORDS: demo account identities changed or foreign users exist.');
        $ids = [];
        foreach ($manifest['accounts'] as $account) {
            $this->check($account['email'] === $account['role'].'@santap.test', 'RECORDS: unexpected account.');
            $ids[$account['role']] = $account['id'];
        }
        $this->check(count($ids) === 4 && isset($ids['admin'], $ids['vendor'], $ids['customer'], $ids['relawan']), 'RECORDS: missing demo roles.');
        foreach (['food_listings' => ['user_id', $ids['vendor']], 'vendor_profiles' => ['user_id', $ids['vendor']],
            'payment_methods' => ['vendor_id', $ids['vendor']], 'orders' => ['user_id', $ids['customer']],
            'donation_claims' => ['user_id', $ids['relawan']]] as $table => [$column, $id]) {
            $this->check(! DB::table($table)->where($column, '!=', $id)->exists(), 'RECORDS: foreign ownership in '.$table.'.');
        }
        $this->check(! DB::table('orders')->where('vendor_id', '!=', $ids['vendor'])->exists(), 'RECORDS: foreign order vendor.');
        $this->check(! DB::table('food_listing_decision_histories')->whereNull('actor_id')->exists()
            && ! DB::table('food_listing_decision_histories')->where('actor_id', '!=', $ids['admin'])->exists(), 'RECORDS: foreign history actor.');
        foreach (['jobs', 'job_batches', 'failed_jobs'] as $table) {
            $this->check(! DB::table($table)->exists(), 'RECORDS: queue data exists; reset refused.');
        }
        $this->check(! DB::table('sessions')->where(function ($query) use ($ids) {
            $query->whereNotNull('user_id')->whereNotIn('user_id', array_values($ids));
        })->exists(), 'RECORDS: foreign session.');
        $this->check(! DB::table('password_reset_tokens')->whereNotIn('email', array_column($manifest['accounts'], 'email'))->exists(), 'RECORDS: foreign password reset token.');
        foreach ($manifest['baseline'] as $table => $ids) {
            $this->check(DB::table($table)->whereIn('id', $ids)->count() === count($ids), 'RECORDS: baseline identity missing in '.$table.'.');
        }
        // Detect orphaned or cross-owner rows even if someone bypassed FK checks previously.
        foreach ([['order_items', 'order_id', 'orders'], ['order_items', 'food_listing_id', 'food_listings'],
            ['donation_claims', 'food_listing_id', 'food_listings'], ['food_listing_decision_histories', 'food_listing_id', 'food_listings']] as [$child, $fk, $parent]) {
            $this->check(! DB::table($child.' as c')->leftJoin($parent.' as p', 'c.'.$fk, '=', 'p.id')->whereNull('p.id')->exists(), 'RECORDS: invalid relationship.');
        }
    }

    private function seed(): void
    {
        $this->check(strlen($this->input['demo_password'] ?? '') >= 8, 'PASSWORD: provide at least eight characters.');
        app()->instance('santap.demo-kit', ['database' => $this->input['database'], 'password' => $this->input['demo_password']]);
        try {
            app(SantapDemoSeeder::class)->run();
        } finally {
            app()->forgetInstance('santap.demo-kit');
        }
    }

    private function capture(string $nonce): array
    {
        $baseline = [];
        foreach (['users', 'vendor_profiles', 'payment_methods', 'food_listings', 'orders', 'order_items',
            'donation_claims', 'food_listing_decision_histories'] as $table) {
            $baseline[$table] = DB::table($table)->orderBy('id')->pluck('id')->all();
        }

        return ['version' => 1, 'identity' => $this->identity, 'schema' => $this->schema(),
            'migrations' => $this->migrations(), 'nonce' => $nonce, 'accounts' => $this->accounts(), 'baseline' => $baseline];
    }

    private function save(array $manifest): void
    {
        $directory = dirname($this->manifestPath);
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $temp = tempnam($directory, 'manifest-');
        try {
            $this->check(file_put_contents($temp, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) !== false, 'MANIFEST: cannot write manifest.');
            $this->check(rename($temp, $this->manifestPath), 'MANIFEST: cannot replace manifest.');
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }

    public function run(): array
    {
        $action = $this->input['action'] ?? '';
        $this->check(in_array($action, ['setup', 'inspect', 'reset', 'verify', 'activate'], true), 'ACTION: invalid action.');
        $database = $this->input['database'];
        $lock = $this->server->prepare('SELECT GET_LOCK(?, 0)');
        $lock->execute(['santap-demo-kit:'.$database]);
        $this->check((int) $lock->fetchColumn() === 1, 'LOCK: another kit operation is running.');
        try {
            if ($action === 'setup') {
                $exists = $this->server->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
                $exists->execute([$database]);
                $this->check((int) $exists->fetchColumn() === 0 && ! is_file($this->manifestPath), 'EXISTS: setup refuses existing databases/manifests.');
                $this->check(strlen($this->input['demo_password'] ?? '') >= 8, 'PASSWORD: provide at least eight characters.');
                $this->server->exec('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $this->connect();
                $status = app(Kernel::class)->call('migrate', ['--database' => 'demo_kit', '--force' => true]);
                $this->check($status === 0, 'MIGRATION: migration failed; partial database retained for manual review.');
                $this->schema();
                $nonce = bin2hex(random_bytes(32));
                $manifest = DB::transaction(function () use ($nonce) {
                    $this->seed();
                    $this->verify($this->counts());
                    DB::table('cache')->insert(['key' => self::MARKER, 'value' => $nonce, 'expiration' => 2147483647]);

                    return $this->capture($nonce);
                });
                $this->save($manifest);
            } else {
                $manifest = $this->loadManifest();
                $this->connect();
                $this->validate($manifest);
                if ($action === 'reset') {
                    $this->check(($this->input['confirmation'] ?? '') === 'RESET '.$database, 'CONFIRMATION: reset was not explicitly confirmed.');
                    $this->check(strlen($this->input['demo_password'] ?? '') >= 8, 'PASSWORD: provide at least eight characters.');
                    $manifest = DB::transaction(function () use ($manifest) {
                        foreach (self::TABLES as $table) {
                            DB::table($table)->lockForUpdate()->get();
                        }
                        $this->validate($manifest);
                        foreach (self::DELETE_ORDER as $table) {
                            DB::table($table)->delete();
                        }
                        $this->seed();
                        $this->verify($this->counts());
                        DB::table('cache')->insert(['key' => self::MARKER, 'value' => $manifest['nonce'], 'expiration' => 2147483647]);

                        return $this->capture($manifest['nonce']);
                    });
                    $this->save($manifest);
                }
                if ($action === 'activate') {
                    $this->activate();
                }
            }
            $counts = $this->counts();
            if ($action === 'verify') {
                $this->verify($counts);
            }

            return ['ok' => true, 'action' => $action, 'database' => $database, 'counts' => $counts];
        } finally {
            $release = $this->server->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute(['santap-demo-kit:'.$database]);
        }
    }

    private function counts(): array
    {
        $counts = [];
        foreach (['users', 'vendor_profiles', 'payment_methods', 'food_listings', 'orders', 'order_items',
            'donation_claims', 'food_listing_decision_histories'] as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }

    private function verify(array $counts): void
    {
        $this->check(array_values($counts) === [4, 1, 1, 5, 1, 1, 1, 3], 'VERIFY: unexpected baseline counts.');
        foreach (User::all() as $user) {
            $this->check(Hash::check($this->input['demo_password'] ?? '', $user->password) && $user->isProfileComplete(), 'VERIFY: account/password/profile mismatch.');
        }
        $order = Order::with('items')->sole();
        $claim = DonationClaim::with('foodListing')->sole();
        $item = $order->items->sole();
        $listing = FoodListing::findOrFail($item->food_listing_id);
        $this->check($order->order_status === 'pending' && $order->payment_status === 'unpaid' && $order->payment_marked_at === null
            && $claim->status === 'claimed' && $claim->picked_up_at === null && $claim->distributed_at === null && $claim->completed_at === null, 'VERIFY: unexpected lifecycle.');
        $this->check($item->quantity === 2 && (int) $item->price === 15000 && (int) $order->total_price === 30000
            && $listing->available_quantity === 8 && $listing->initial_quantity === 10
            && $claim->quantity === 3 && $claim->foodListing->available_quantity === 7 && $claim->foodListing->initial_quantity === 10, 'VERIFY: inconsistent stock/price.');
        $this->check($order->vendor_name_snapshot === 'Vendor' && $claim->vendor_name_snapshot === 'Vendor'
            && $item->food_name_snapshot === $listing->name && $claim->food_name_snapshot === $claim->foodListing->name
            && $item->pickup_location_snapshot === $listing->pickup_location && $claim->pickup_location_snapshot === $claim->foodListing->pickup_location,
            'VERIFY: inconsistent snapshots.');
        $this->check(FoodListing::where('approval_status', 'pending')->count() === 2
            && FoodListing::where('expiry_date', '<=', now('Asia/Jakarta')->toDateString())->count() === 0, 'VERIFY: pending/expiry mismatch.');
    }

    private function activate(): void
    {
        $this->check($this->input['database'] === 'santap_team_demo' && ($this->input['confirmation'] ?? '') === 'USE santap_team_demo', 'CONFIRMATION: environment update not approved.');
        $path = $this->root.'/.env';
        $this->check(is_file($path) && is_writable($path), 'ENVIRONMENT: prepare a local .env first.');
        $text = file_get_contents($path);
        $this->check((bool) preg_match('/^APP_KEY=.+$/m', $text), 'ENVIRONMENT: generate your own APP_KEY first.');
        $values = ['DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306', 'DB_DATABASE' => 'santap_team_demo',
            'DB_USERNAME' => $this->input['username'], 'DB_PASSWORD' => $this->input['db_password']];
        foreach ($values as $key => $value) {
            $this->check(! preg_match('/[\r\n\x00]/', $value), 'ENVIRONMENT: unsupported credential characters.');
            $encoded = '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
            $line = $key.'='.$encoded;
            $text = preg_match('/^'.preg_quote($key, '/').'=.*/m', $text)
                ? preg_replace_callback('/^'.preg_quote($key, '/').'=.*/m', fn () => $line, $text)
                : rtrim($text).PHP_EOL.$line.PHP_EOL;
        }
        $this->check(file_put_contents($path, $text, LOCK_EX) !== false, 'ENVIRONMENT: could not write .env.');
    }
}

// Requiring the file for guard tests must not execute the CLI.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $rawInput = stream_get_contents(STDIN);
        // Windows PowerShell 5.1's underlying StreamWriter may prepend its
        // console encoding preamble even when we write bytes to BaseStream.
        if (str_starts_with($rawInput, "\xEF\xBB\xBF")) {
            $rawInput = substr($rawInput, 3);
        }
        try {
            $input = json_decode($rawInput, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new DemoKitFailure('INPUT: expected one UTF-8 JSON object.');
        }
        $root = dirname(__DIR__);
        require $root.'/vendor/autoload.php';
        $app = require $root.'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $result = (new SantapDemoKit($input, $root))->run();
        echo json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL;
    } catch (Throwable $error) {
        // PDO/SQL/framework messages may contain credentials or record values.
        $message = $error instanceof DemoKitFailure ? $error->getMessage() : 'BLOCKED: operation failed ('.get_class($error).', '.basename($error->getFile()).':'.$error->getLine().'). Inspect local prerequisites/permissions. No database is removed automatically.';
        fwrite(STDERR, $message.PHP_EOL);
        exit(1);
    }
}

<?php

declare(strict_types=1);

use App\Http\Controllers\OrderController;
use App\Http\Requests\StoreOrderRequest;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'santap_dusk') {
    fwrite(STDERR, "Refusing to run: expected DB_CONNECTION=mysql and DB_DATABASE=santap_dusk.\n");
    exit(2);
}

$mode = $argv[1] ?? 'parent';

if ($mode === 'worker') {
    runWorker($argv);
    exit(0);
}

if ($mode !== 'parent') {
    fwrite(STDERR, "Usage: php tests/Support/run_order_stock_concurrency.php [parent]\n");
    exit(2);
}

exit(runParent());

function runWorker(array $argv): void
{
    [, , $barrierDir, $listingId, $userId, $quantity, $workerName] = array_pad($argv, 7, null);
    $barrierDir = (string) $barrierDir;
    $listingId = (int) $listingId;
    $userId = (int) $userId;
    $quantity = (int) $quantity;
    $workerName = (string) $workerName;

    file_put_contents($barrierDir . '/' . $workerName . '.ready', (string) microtime(true));
    $deadline = microtime(true) + 30;
    while (! file_exists($barrierDir . '/release')) {
        if (microtime(true) > $deadline) {
            writeWorkerResult($barrierDir, $workerName, [
                'worker' => $workerName,
                'outcome' => 'barrier_timeout',
            ]);
            return;
        }
        usleep(1_000);
    }

    $startedAt = microtime(true);

    try {
        $user = User::query()->findOrFail($userId);
        $request = StoreOrderRequest::create(
            '/orders/' . $listingId,
            'POST',
            [
                'food_listing_id' => $listingId,
                'quantity' => $quantity,
                'pickup_method' => 'pickup',
            ],
        );
        $request->setUserResolver(static fn (): User => $user);
        $request->setContainer(app())->setRedirector(app('redirect'));
        $request->validateResolved();

        $listing = FoodListing::query()->findOrFail($listingId);
        $response = app(OrderController::class)->store($request, $listing);

        writeWorkerResult($barrierDir, $workerName, [
            'worker' => $workerName,
            'outcome' => 'success',
            'order_id' => (int) basename((string) parse_url($response->getTargetUrl(), PHP_URL_PATH)) ?: null,
            'started_at' => $startedAt,
            'finished_at' => microtime(true),
        ]);
    } catch (ValidationException $exception) {
        writeWorkerResult($barrierDir, $workerName, [
            'worker' => $workerName,
            'outcome' => 'validation_error',
            'messages' => $exception->errors(),
            'started_at' => $startedAt,
            'finished_at' => microtime(true),
        ]);
    } catch (Throwable $exception) {
        writeWorkerResult($barrierDir, $workerName, [
            'worker' => $workerName,
            'outcome' => 'exception',
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'started_at' => $startedAt,
            'finished_at' => microtime(true),
        ]);
    }
}

function writeWorkerResult(string $barrierDir, string $workerName, array $result): void
{
    file_put_contents(
        $barrierDir . '/' . $workerName . '.json',
        json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
    );
}

function runParent(): int
{
    $runId = date('Ymd_His') . '_' . bin2hex(random_bytes(3));
    $baseDir = dirname(__DIR__, 2) . '/storage/framework/testing/order-concurrency/' . $runId;
    mkdir($baseDir, 0777, true);

    $scenarios = [
        'split_capacity' => [
            'initial_quantity' => 5,
            'quantities' => [2, 3],
        ],
        'oversell_attempt' => [
            'initial_quantity' => 5,
            'quantities' => [4, 3],
        ],
        'last_unit_race' => [
            'initial_quantity' => 1,
            'quantities' => [1, 1],
        ],
    ];

    $results = [];
    try {
        foreach ($scenarios as $name => $scenario) {
            $results[$name] = runScenario($baseDir . '/' . $name, $scenario);
        }
    } finally {
        foreach ($results as $result) {
            cleanupScenario($result['listing_id'], $result['user_ids']);
        }
    }

    $output = [
        'run_id' => $runId,
        'database' => config('database.connections.mysql.database'),
        'scenarios' => $results,
        'passed' => count(array_filter($results, static fn (array $result): bool => $result['passed'])) === count($scenarios),
    ];
    file_put_contents($baseDir . '/summary.json', json_encode($output, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo json_encode($output, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;

    return $output['passed'] ? 0 : 1;
}

function runScenario(string $scenarioDir, array $scenario): array
{
    mkdir($scenarioDir, 0777, true);

    $vendor = User::factory()->create([
        'role' => 'vendor',
        'email' => 'order_concurrency_vendor_' . bin2hex(random_bytes(5)) . '@example.test',
    ]);
    $customerA = User::factory()->create([
        'role' => 'customer',
        'email' => 'order_concurrency_a_' . bin2hex(random_bytes(5)) . '@example.test',
    ]);
    $customerB = User::factory()->create([
        'role' => 'customer',
        'email' => 'order_concurrency_b_' . bin2hex(random_bytes(5)) . '@example.test',
    ]);

    $listing = FoodListing::factory()->specialDiscount()->approved()->create([
        'user_id' => $vendor->id,
        'initial_quantity' => $scenario['initial_quantity'],
        'available_quantity' => $scenario['initial_quantity'],
        'price' => 20000.00,
        'status' => 'active',
        'expiry_date' => now()->addDay()->toDateString(),
    ]);

    $script = realpath(__FILE__);
    $processes = [];
    foreach (['A', 'B'] as $index => $workerName) {
        $workerUserId = $index === 0 ? $customerA->id : $customerB->id;
        $command = sprintf(
            '"%s" "%s" worker "%s" %d %d %d %s',
            PHP_BINARY,
            $script,
            $scenarioDir,
            $listing->id,
            $workerUserId,
            $scenario['quantities'][$index],
            $workerName,
        );
        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['file', $scenarioDir . '/' . $workerName . '.stdout', 'w'],
            2 => ['file', $scenarioDir . '/' . $workerName . '.stderr', 'w'],
        ];
        $processes[$workerName] = proc_open($command, $descriptorSpec, $pipes);
        if (! is_resource($processes[$workerName])) {
            throw new RuntimeException('Unable to start worker ' . $workerName);
        }
        fclose($pipes[0]);
    }

    $deadline = microtime(true) + 30;
    while (! file_exists($scenarioDir . '/A.ready') || ! file_exists($scenarioDir . '/B.ready')) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Workers did not reach the barrier for ' . basename($scenarioDir));
        }
        usleep(1_000);
    }
    file_put_contents($scenarioDir . '/release', (string) microtime(true));

    foreach ($processes as $process) {
        proc_close($process);
    }

    $workerResults = [];
    foreach (['A', 'B'] as $workerName) {
        $resultPath = $scenarioDir . '/' . $workerName . '.json';
        if (! file_exists($resultPath)) {
            throw new RuntimeException('Missing worker result: ' . $resultPath);
        }
        $workerResults[$workerName] = json_decode((string) file_get_contents($resultPath), true, 512, JSON_THROW_ON_ERROR);
    }

    $orderItems = OrderItem::query()->where('food_listing_id', $listing->id)->get();
    $orderIds = $orderItems->pluck('order_id')->unique()->values();
    $orders = Order::query()->whereIn('id', $orderIds)->get();
    $orphanOrders = Order::query()
        ->whereIn('user_id', [$customerA->id, $customerB->id])
        ->whereDoesntHave('items')
        ->count();
    $freshListing = $listing->fresh();

    $successful = array_values(array_filter($workerResults, static fn (array $result): bool => $result['outcome'] === 'success'));
    $orderedQuantity = (int) $orderItems->sum('quantity');
    $outcomes = array_column($workerResults, 'outcome');
    $concurrentIntervals = intervalsOverlap($workerResults['A'], $workerResults['B']);
    $noPartialRecords = $orphanOrders === 0
        && $orders->count() === count($successful)
        && $orderItems->count() === count($successful);

    $passed = match (basename($scenarioDir)) {
        'split_capacity' => count($successful) === 2
            && $orderedQuantity === 5
            && $freshListing->available_quantity === 0
            && $freshListing->status === 'active'
            && $orderedQuantity + $freshListing->available_quantity === 5,
        'oversell_attempt' => count($successful) === 1
            && $orderedQuantity <= 5
            && $freshListing->available_quantity >= 0
            && $orderedQuantity + $freshListing->available_quantity === 5,
        'last_unit_race' => count($successful) === 1
            && $orderedQuantity === 1
            && $freshListing->available_quantity === 0
            && $freshListing->status === 'active',
        default => false,
    } && $noPartialRecords && $concurrentIntervals;

    return [
        'passed' => $passed,
        'listing_id' => $listing->id,
        'user_ids' => [$vendor->id, $customerA->id, $customerB->id],
        'initial_quantity' => $scenario['initial_quantity'],
        'worker_outcomes' => $outcomes,
        'worker_results' => $workerResults,
        'orders_count' => $orders->count(),
        'order_items_count' => $orderItems->count(),
        'orphan_orders_count' => $orphanOrders,
        'ordered_quantity' => $orderedQuantity,
        'available_quantity' => $freshListing->available_quantity,
        'listing_status' => $freshListing->status,
        'intervals_overlap' => $concurrentIntervals,
        'evidence_dir' => $scenarioDir,
    ];
}

function intervalsOverlap(array $left, array $right): bool
{
    return isset($left['started_at'], $left['finished_at'], $right['started_at'], $right['finished_at'])
        && max($left['started_at'], $right['started_at']) <= min($left['finished_at'], $right['finished_at']);
}

function cleanupScenario(int $listingId, array $userIds): void
{
    $orderIds = OrderItem::query()->where('food_listing_id', $listingId)->pluck('order_id');
    OrderItem::query()->where('food_listing_id', $listingId)->delete();
    Order::query()->whereIn('id', $orderIds)->delete();
    FoodListing::query()->whereKey($listingId)->delete();
    User::query()->whereIn('id', $userIds)->delete();
}

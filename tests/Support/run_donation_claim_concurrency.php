<?php

declare(strict_types=1);

use App\Http\Controllers\DonationClaimController;
use App\Http\Requests\StoreDonationClaimRequest;
use App\Models\DonationClaim;
use App\Models\FoodListing;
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
    fwrite(STDERR, "Usage: php tests/Support/run_donation_claim_concurrency.php [parent]\n");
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

    file_put_contents($barrierDir . '/' . $workerName . '.ready', microtime(true));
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
        $request = StoreDonationClaimRequest::create(
            '/donations/' . $listingId . '/claim',
            'POST',
            ['quantity' => $quantity],
        );
        $request->setUserResolver(static fn (): User => $user);
        $request->setContainer(app())->setRedirector(app('redirect'));
        $request->validateResolved();

        $listing = FoodListing::query()->findOrFail($listingId);
        $claim = app(DonationClaimController::class)->store($request, $listing);

        writeWorkerResult($barrierDir, $workerName, [
            'worker' => $workerName,
            'outcome' => 'success',
            'claim_id' => (int) preg_replace('/\D+/', '', $claim->getTargetUrl()) ?: null,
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
    $baseDir = dirname(__DIR__, 2) . '/storage/framework/testing/donation-concurrency/' . $runId;
    mkdir($baseDir, 0777, true);

    $scenarios = [
        'split_capacity' => [
            'initial_quantity' => 5,
            'quantities' => [3, 2],
            'same_user' => false,
        ],
        'oversell_attempt' => [
            'initial_quantity' => 5,
            'quantities' => [4, 3],
            'same_user' => false,
        ],
        'same_user_duplicate' => [
            'initial_quantity' => 5,
            'quantities' => [2, 2],
            'same_user' => true,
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

    $userA = User::factory()->create([
        'role' => 'relawan',
        'email' => 'concurrency_' . bin2hex(random_bytes(5)) . '_a@example.test',
    ]);
    $userB = $scenario['same_user'] ? $userA : User::factory()->create([
        'role' => 'relawan',
        'email' => 'concurrency_' . bin2hex(random_bytes(5)) . '_b@example.test',
    ]);
    $listing = FoodListing::factory()->approved()->create([
        'mechanism' => 'donation',
        'initial_quantity' => $scenario['initial_quantity'],
        'available_quantity' => $scenario['initial_quantity'],
        'status' => 'active',
    ]);

    $script = realpath(__FILE__);
    $processes = [];
    foreach (['A', 'B'] as $index => $workerName) {
        $workerUserId = $index === 0 ? $userA->id : $userB->id;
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
    file_put_contents($scenarioDir . '/release', microtime(true));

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

    $claims = DonationClaim::query()->where('food_listing_id', $listing->id)->get();
    $freshListing = $listing->fresh();
    $successful = array_values(array_filter($workerResults, static fn (array $result): bool => $result['outcome'] === 'success'));
    $allocated = (int) $claims->sum('quantity');
    $outcomes = array_column($workerResults, 'outcome');
    $concurrentIntervals = intervalsOverlap($workerResults['A'], $workerResults['B']);

    $passed = match (basename($scenarioDir)) {
        'split_capacity' => count($successful) === 2
            && $claims->count() === 2
            && $allocated === 5
            && $freshListing->available_quantity === 0
            && $freshListing->status === 'completed',
        'oversell_attempt' => count($successful) === 1
            && $claims->count() === 1
            && $allocated <= 5
            && $freshListing->available_quantity >= 0
            && $allocated + $freshListing->available_quantity === 5,
        'same_user_duplicate' => count($successful) === 1
            && $claims->count() === 1
            && $claims->first()->user_id === $userA->id
            && $freshListing->available_quantity === 3,
        default => false,
    } && $concurrentIntervals;

    return [
        'passed' => $passed,
        'listing_id' => $listing->id,
        'user_ids' => array_values(array_unique([$userA->id, $userB->id])),
        'initial_quantity' => $scenario['initial_quantity'],
        'worker_outcomes' => $outcomes,
        'worker_results' => $workerResults,
        'claims_count' => $claims->count(),
        'allocated_quantity' => $allocated,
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
    DonationClaim::query()->where('food_listing_id', $listingId)->delete();
    FoodListing::query()->whereKey($listingId)->delete();
    User::query()->whereIn('id', $userIds)->delete();
}

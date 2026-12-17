<?php

declare(strict_types=1);

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\FoodAvailabilitySyncService;
use App\Services\OrderCancellationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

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
    fwrite(STDERR, "Usage: php tests/Support/run_order_cancel_concurrency.php [parent]\n");
    exit(2);
}

exit(runParent());

function runWorker(array $argv): void
{
    [, , $barrierDir, $orderId, $action, $workerName] = array_pad($argv, 6, null);
    $barrierDir = (string) $barrierDir;
    $orderId = (int) $orderId;
    $action = (string) $action;
    $workerName = (string) $workerName;

    file_put_contents($barrierDir . '/' . $workerName . '.ready', (string) microtime(true));
    $deadline = microtime(true) + 30;
    while (! file_exists($barrierDir . '/release')) {
        if (microtime(true) > $deadline) {
            writeWorkerResult($barrierDir, $workerName, [
                'worker' => $workerName,
                'action' => $action,
                'outcome' => 'barrier_timeout',
            ]);
            return;
        }
        usleep(1_000);
    }

    $startedAt = microtime(true);

    try {
        $order = Order::query()->findOrFail($orderId);
        $cancellationService = app(OrderCancellationService::class);
        $availabilitySyncService = app(FoodAvailabilitySyncService::class);

        $outcome = match ($action) {
            'cancel_before_payment' => $cancellationService->cancelBeforePayment($order),
            'reject_delivery_fee' => $cancellationService->rejectDeliveryFee($order),
            'verify_and_complete' => DB::transaction(function () use ($orderId, $availabilitySyncService): string {
                /** @var Order|null $lockedOrder */
                $lockedOrder = Order::query()
                    ->whereKey($orderId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedOrder || $lockedOrder->order_status !== 'confirmed') {
                    return 'invalid_status';
                }

                $lockedOrder->payment_status = 'paid';
                $lockedOrder->order_status = 'completed';
                $lockedOrder->save();

                $availabilitySyncService->syncAfterOrderCompleted($lockedOrder);

                return 'completed';
            }),
            default => throw new InvalidArgumentException('Unknown worker action: ' . $action),
        };

        writeWorkerResult($barrierDir, $workerName, [
            'worker' => $workerName,
            'action' => $action,
            'outcome' => $outcome,
            'started_at' => $startedAt,
            'finished_at' => microtime(true),
        ]);
    } catch (Throwable $exception) {
        writeWorkerResult($barrierDir, $workerName, [
            'worker' => $workerName,
            'action' => $action,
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
    $baseDir = dirname(__DIR__, 2) . '/storage/framework/testing/order-cancel-concurrency/' . $runId;
    mkdir($baseDir, 0777, true);

    $scenarios = [
        'double_cancel_race' => [
            'initial_quantity' => 10,
            'available_before' => 6,
            'order_quantity' => 4,
            'order_overrides' => [
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'pickup_method' => 'pickup',
            ],
            'actions' => ['cancel_before_payment', 'cancel_before_payment'],
        ],
        'cancel_vs_reject_delivery_fee_race' => [
            'initial_quantity' => 5,
            'available_before' => 2,
            'order_quantity' => 3,
            'order_overrides' => [
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'pickup_method' => 'delivery',
                'delivery_address' => 'Jl. Braga No. 12, Bandung',
                'delivery_distance_km' => 2.00,
                'delivery_rate_per_km' => 3000,
                'delivery_fee' => 6000,
                'delivery_fee_status' => 'awaiting_approval',
            ],
            'actions' => ['cancel_before_payment', 'reject_delivery_fee'],
        ],
        'cancel_vs_complete_race' => [
            'initial_quantity' => 5,
            'available_before' => 2,
            'order_quantity' => 3,
            'order_overrides' => [
                'order_status' => 'confirmed',
                'payment_status' => 'unpaid',
                'pickup_method' => 'pickup',
            ],
            'actions' => ['cancel_before_payment', 'verify_and_complete'],
        ],
    ];

    $results = [];
    try {
        foreach ($scenarios as $name => $scenario) {
            $results[$name] = runScenario($baseDir . '/' . $name, $scenario);
        }
    } finally {
        foreach ($results as $result) {
            cleanupScenario($result['order_id'], $result['listing_id'], $result['user_ids']);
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
        'email' => 'cancel_concurrency_vendor_' . bin2hex(random_bytes(5)) . '@example.test',
    ]);
    $customer = User::factory()->create([
        'role' => 'customer',
        'email' => 'cancel_concurrency_customer_' . bin2hex(random_bytes(5)) . '@example.test',
    ]);

    $listing = FoodListing::factory()->specialDiscount()->approved()->create([
        'user_id' => $vendor->id,
        'initial_quantity' => $scenario['initial_quantity'],
        'available_quantity' => $scenario['available_before'],
        'price' => 15000.00,
        'status' => 'active',
        'expiry_date' => now()->addDay()->toDateString(),
    ]);

    $order = Order::factory()->create(array_merge([
        'user_id' => $customer->id,
        'vendor_id' => $vendor->id,
        'total_price' => 15000.00 * $scenario['order_quantity'],
    ], $scenario['order_overrides']));

    OrderItem::create([
        'order_id' => $order->id,
        'food_listing_id' => $listing->id,
        'quantity' => $scenario['order_quantity'],
        'price' => 15000.00,
        'subtotal' => 15000.00 * $scenario['order_quantity'],
    ]);

    $script = realpath(__FILE__);
    $processes = [];
    foreach (['A', 'B'] as $index => $workerName) {
        $command = sprintf(
            '"%s" "%s" worker "%s" %d %s %s',
            PHP_BINARY,
            $script,
            $scenarioDir,
            $order->id,
            $scenario['actions'][$index],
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

    $freshOrder = $order->fresh();
    $freshListing = $listing->fresh();
    $outcomes = [$workerResults['A']['outcome'], $workerResults['B']['outcome']];
    $cancelledWins = count(array_filter($outcomes, static fn (string $o): bool => $o === OrderCancellationService::RESULT_CANCELLED));
    $concurrentIntervals = intervalsOverlap($workerResults['A'], $workerResults['B']);

    $passed = match (basename($scenarioDir)) {
        'double_cancel_race', 'cancel_vs_reject_delivery_fee_race' => $cancelledWins === 1
            && in_array(OrderCancellationService::RESULT_INVALID_STATUS, $outcomes, true)
            && $freshOrder->order_status === 'cancelled'
            && $freshListing->available_quantity === $scenario['initial_quantity']
            && $freshListing->status === 'active',
        'cancel_vs_complete_race' => (
            // Cabang 1: cancel menang -> stok pulih 1x, order cancelled & unpaid
            ($workerResults['A']['outcome'] === OrderCancellationService::RESULT_CANCELLED
                && $workerResults['B']['outcome'] === 'invalid_status'
                && $freshOrder->order_status === 'cancelled'
                && $freshOrder->payment_status === 'unpaid'
                && $freshListing->available_quantity === $scenario['initial_quantity'])
            ||
            // Cabang 2: verify+complete menang -> tidak ada restock, order completed & paid
            ($workerResults['B']['outcome'] === 'completed'
                && in_array($workerResults['A']['outcome'], [OrderCancellationService::RESULT_ALREADY_PAID, OrderCancellationService::RESULT_INVALID_STATUS], true)
                && $freshOrder->order_status === 'completed'
                && $freshOrder->payment_status === 'paid'
                && $freshListing->available_quantity === $scenario['available_before'])
        ),
        default => false,
    } && $concurrentIntervals;

    return [
        'passed' => $passed,
        'order_id' => $order->id,
        'listing_id' => $listing->id,
        'user_ids' => [$vendor->id, $customer->id],
        'initial_quantity' => $scenario['initial_quantity'],
        'available_before' => $scenario['available_before'],
        'order_quantity' => $scenario['order_quantity'],
        'worker_outcomes' => $outcomes,
        'worker_results' => $workerResults,
        'final_order_status' => $freshOrder->order_status,
        'final_payment_status' => $freshOrder->payment_status,
        'final_available_quantity' => $freshListing->available_quantity,
        'final_listing_status' => $freshListing->status,
        'intervals_overlap' => $concurrentIntervals,
        'evidence_dir' => $scenarioDir,
    ];
}

function intervalsOverlap(array $left, array $right): bool
{
    return isset($left['started_at'], $left['finished_at'], $right['started_at'], $right['finished_at'])
        && max($left['started_at'], $right['started_at']) <= min($left['finished_at'], $right['finished_at']);
}

function cleanupScenario(int $orderId, int $listingId, array $userIds): void
{
    OrderItem::query()->where('order_id', $orderId)->delete();
    Order::query()->whereKey($orderId)->delete();
    FoodListing::query()->whereKey($listingId)->delete();
    User::query()->whereIn('id', $userIds)->delete();
}

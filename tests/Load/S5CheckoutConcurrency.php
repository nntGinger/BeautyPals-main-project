<?php

/**
 * S5-07: Concurrent service-level checkout test on MySQL/InnoDB.
 * Run ONLY against the dedicated database created for this exercise.
 * This is a standalone CLI script, not a PHPUnit test or HTTP load test.
 */

use App\Models\Address;
use App\Models\Batch;
use App\Models\Order;
use App\Models\OrderItemAllocation;
use App\Models\Sku;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\Inventory\InventoryException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const S5_DATABASE = 'beautypals_s5_concurrency_final_20261129';
const S5_WORKERS = 20;
const S5_INITIAL_STOCK = 5;

if (PHP_SAPI !== 'cli' || ! function_exists('pcntl_fork')) {
    fwrite(STDERR, "S5-07 requires PHP CLI and the pcntl extension.\n");
    exit(1);
}

if (
    config('database.default') !== 'mysql'
    || DB::connection()->getDatabaseName() !== S5_DATABASE
) {
    fwrite(STDERR, "STOP: Connection is not the dedicated S5 MySQL database.\n");
    exit(1);
}

$sku = Sku::query()->where('sku_code', 'S5-RACE-SERUM-30ML')->sole();
$batch = Batch::query()
    ->where('sku_id', $sku->id)
    ->where('batch_no', 'S5-RACE-LOT')
    ->sole();

if (
    (int) $batch->qty_on_hand !== S5_INITIAL_STOCK
    || (int) $batch->qty_reserved !== 0
    || Order::query()->count() !== 0
    || OrderItemAllocation::query()->count() !== 0
) {
    fwrite(STDERR, "STOP: Test data is no longer in its initial state. Do not reset it automatically.\n");
    exit(1);
}

$jobs = [];
for ($i = 1; $i <= S5_WORKERS; $i++) {
    $email = sprintf('s5.customer.%02d@beautypals.test', $i);
    $user = User::query()->where('email', $email)->sole();
    $address = Address::query()->where('user_id', $user->id)->sole();
    $cartItem = $user->cart?->items()->where('sku_id', $sku->id)->sole();

    if ($cartItem === null || (int) $cartItem->qty !== 1) {
        fwrite(STDERR, "STOP: Unexpected cart for {$email}.\n");
        exit(1);
    }

    $jobs[$i] = [
        'customer_id' => (int) $user->id,
        'address_id' => (int) $address->id,
        'idempotency_key' => (string) Str::uuid(),
    ];
}

$runId = date('Ymd-His').'-'.bin2hex(random_bytes(3));
$directory = storage_path('app/s5-concurrency/'.$runId);
if (! mkdir($directory, 0700, true) && ! is_dir($directory)) {
    throw new RuntimeException('Cannot create test result directory.');
}

printf("Starting %d checkout workers on %s, stock=%d\n", S5_WORKERS, S5_DATABASE, S5_INITIAL_STOCK);
printf("Results directory: %s\n", $directory);

$pids = [];
for ($i = 1; $i <= S5_WORKERS; $i++) {
    $pid = pcntl_fork();
    if ($pid === -1) {
        file_put_contents($directory.'/go', 'release');
        throw new RuntimeException("Failed to fork worker {$i}.");
    }
    if ($pid > 0) {
        $pids[] = $pid;

        continue;
    }

    // Child process: purge the inherited PDO and create an independent connection.
    $result = [
        'worker' => $i,
        'status' => 'error',
        'connection_id' => null,
        'started_at' => null,
        'duration_ms' => null,
        'message' => null,
    ];

    try {
        DB::purge('mysql');
        if (DB::connection('mysql')->getDatabaseName() !== S5_DATABASE) {
            throw new RuntimeException('Worker database guard failed.');
        }
        $result['connection_id'] = (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id;
        file_put_contents($directory.'/ready-'.$i, 'ready');

        $deadline = microtime(true) + 30;
        while (! is_file($directory.'/go')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Start-barrier timeout.');
            }
            usleep(1000);
        }

        $start = microtime(true);
        $result['started_at'] = $start;
        try {
            $order = app(CheckoutService::class)->place(
                $jobs[$i]['customer_id'],
                $jobs[$i]['address_id'],
                $jobs[$i]['idempotency_key'],
            );
            $result['status'] = 'success';
            $result['order_id'] = (int) $order->id;
        } catch (InventoryException $e) {
            $result['status'] = 'sold_out';
            $result['message'] = $e->getMessage();
        } catch (Throwable $e) {
            $result['status'] = 'error';
            $result['exception'] = get_class($e);
            $result['message'] = $e->getMessage();
        }
        $result['duration_ms'] = round((microtime(true) - $start) * 1000, 2);
    } catch (Throwable $e) {
        $result['exception'] = get_class($e);
        $result['message'] = $e->getMessage();
    }

    file_put_contents(
        $directory.'/result-'.$i.'.json',
        json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        LOCK_EX,
    );
    DB::disconnect('mysql');
    exit(0);
}

$readyDeadline = microtime(true) + 30;
while (count(glob($directory.'/ready-*')) < S5_WORKERS && microtime(true) < $readyDeadline) {
    usleep(10000);
}
$readyCount = count(glob($directory.'/ready-*'));
$releasedAt = microtime(true);
file_put_contents($directory.'/go', 'release');
printf("Ready workers: %d/%d; starting concurrent CheckoutService calls.\n", $readyCount, S5_WORKERS);

foreach ($pids as $pid) {
    pcntl_waitpid($pid, $waitStatus);
}

// The parent connection may have been inherited by children: reconnect cleanly.
DB::purge('mysql');
if (DB::connection()->getDatabaseName() !== S5_DATABASE) {
    throw new RuntimeException('Parent database guard failed.');
}

$results = [];
for ($i = 1; $i <= S5_WORKERS; $i++) {
    $path = $directory.'/result-'.$i.'.json';
    $results[] = is_file($path)
        ? json_decode((string) file_get_contents($path), true)
        : ['worker' => $i, 'status' => 'missing', 'message' => 'No worker result'];
}

$counts = array_count_values(array_column($results, 'status'));
$success = $counts['success'] ?? 0;
$soldOut = $counts['sold_out'] ?? 0;
$errors = S5_WORKERS - $success - $soldOut;
$connectionIds = array_filter(array_column($results, 'connection_id'));
$started = array_filter(array_column($results, 'started_at'));

$batch->refresh();
$heldQuantity = (int) OrderItemAllocation::query()
    ->where('batch_id', $batch->id)
    ->where('status', 'held')
    ->sum('qty');
$reserveMovements = StockMovement::query()
    ->where('batch_id', $batch->id)
    ->where('type', 'reserve');

$database = [
    'orders' => Order::query()->count(),
    'vendor_orders' => DB::table('vendor_orders')->count(),
    'payments' => DB::table('payments')->count(),
    'held_allocations' => OrderItemAllocation::query()->where('batch_id', $batch->id)->where('status', 'held')->count(),
    'held_quantity' => $heldQuantity,
    'reserve_movements' => (clone $reserveMovements)->count(),
    'reserve_movement_quantity' => (int) $reserveMovements->sum('qty'),
    'qty_on_hand' => (int) $batch->qty_on_hand,
    'qty_reserved' => (int) $batch->qty_reserved,
];

$passed = $readyCount === S5_WORKERS
    && count(array_unique($connectionIds)) === S5_WORKERS
    && $success === S5_INITIAL_STOCK
    && $soldOut === S5_WORKERS - S5_INITIAL_STOCK
    && $errors === 0
    && $database['orders'] === $success
    && $database['vendor_orders'] === $success
    && $database['payments'] === $success
    && $database['held_allocations'] === $success
    && $database['held_quantity'] === S5_INITIAL_STOCK
    && $database['reserve_movements'] === $success
    && $database['reserve_movement_quantity'] === -S5_INITIAL_STOCK
    && $database['qty_on_hand'] === S5_INITIAL_STOCK
    && $database['qty_reserved'] === S5_INITIAL_STOCK;

$report = [
    'test' => 'S5-07 CheckoutService concurrent MySQL/InnoDB',
    'database' => S5_DATABASE,
    'workers' => S5_WORKERS,
    'ready_workers' => $readyCount,
    'independent_connections' => count(array_unique($connectionIds)),
    'start_spread_ms' => count($started) > 1 ? round((max($started) - min($started)) * 1000, 2) : null,
    'elapsed_seconds' => round(microtime(true) - $releasedAt, 2),
    'success' => $success,
    'sold_out' => $soldOut,
    'errors' => $errors,
    'database_state' => $database,
    'passed' => $passed,
    'worker_results' => $results,
];

file_put_contents(
    $directory.'/report.json',
    json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
);

printf("\nResults: success=%d | sold_out=%d | errors=%d\n", $success, $soldOut, $errors);
printf("MySQL connections=%d | start spread=%.2f ms\n", count(array_unique($connectionIds)), $report['start_spread_ms'] ?? -1);
printf("DB: %s\n", json_encode($database, JSON_UNESCAPED_UNICODE));
printf("VERDICT: %s\n", $passed ? 'PASS' : 'FAIL - investigate report.json');
printf("Report: %s/report.json\n", $directory);
exit($passed ? 0 : 1);

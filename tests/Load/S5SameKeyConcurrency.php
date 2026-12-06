<?php

/**
 * S5-09: Parallel same-customer / same-idempotency-key checkout test.
 * CLI only; requires pcntl and the dedicated MySQL database below.
 * Safe guard: refuses to run unless the isolated seeded database is pristine.
 */

use App\Models\Address;
use App\Models\Batch;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItemAllocation;
use App\Models\Sku;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const S5_SAME_KEY_DATABASE = 'beautypals_s5_idempotency_fix_20261129';
const S5_SAME_KEY_WORKERS = 10;

if (PHP_SAPI !== 'cli' || ! function_exists('pcntl_fork')) {
    fwrite(STDERR, "STOP: PHP CLI with pcntl is required.\n");
    exit(1);
}

if (config('database.default') !== 'mysql'
    || DB::connection()->getDatabaseName() !== S5_SAME_KEY_DATABASE) {
    fwrite(STDERR, "STOP: Wrong database; refusing to run.\n");
    exit(1);
}

$sku = Sku::query()->where('sku_code', 'S5-RACE-SERUM-30ML')->sole();
$batch = Batch::query()->where('sku_id', $sku->id)->where('batch_no', 'S5-RACE-LOT')->sole();
$customer = User::query()->where('email', 's5.customer.01@beautypals.test')->sole();
$address = Address::query()->where('user_id', $customer->id)->sole();
$cart = Cart::query()->where('user_id', $customer->id)->sole();
$cartItem = $cart->items()->where('sku_id', $sku->id)->sole();

if ((int) $batch->qty_on_hand !== 5 || (int) $batch->qty_reserved !== 0
    || (int) $cartItem->qty !== 1
    || Order::query()->count() !== 0
    || OrderItemAllocation::query()->count() !== 0
    || DB::table('payments')->count() !== 0) {
    fwrite(STDERR, "STOP: This database is not in pristine seeded state. No changes made.\n");
    exit(1);
}

$customerId = (int) $customer->id;
$addressId = (int) $address->id;
$key = (string) Str::uuid(); // All workers MUST reuse exactly the same key.
$runId = date('Ymd-His').'-'.bin2hex(random_bytes(3));
$directory = storage_path('app/s5-same-key/'.$runId);
if (! mkdir($directory, 0700, true) && ! is_dir($directory)) {
    throw new RuntimeException('Unable to create results directory.');
}

printf("S5 same-key test: %d workers, MySQL database=%s\n", S5_SAME_KEY_WORKERS, S5_SAME_KEY_DATABASE);
printf("Customer ID=%d; shared idempotency_key=%s\n", $customerId, $key);
printf("Results directory: %s\n", $directory);

$pids = [];
for ($i = 1; $i <= S5_SAME_KEY_WORKERS; $i++) {
    $pid = pcntl_fork();
    if ($pid === -1) {
        // Do not start a partial load test: unblock any children and mark failure.
        file_put_contents($directory.'/go', 'abort');
        foreach ($pids as $childPid) {
            pcntl_waitpid($childPid, $status);
        }
        throw new RuntimeException("Unable to fork worker {$i}");
    }
    if ($pid > 0) {
        $pids[] = $pid;

        continue;
    }

    $result = [
        'worker' => $i,
        'status' => 'error',
        'order_id' => null,
        'connection_id' => null,
        'started_at' => null,
        'duration_ms' => null,
        'exception' => null,
        'message' => null,
    ];

    try {
        // Each fork needs an independent MySQL connection.
        DB::purge('mysql');
        if (DB::connection('mysql')->getDatabaseName() !== S5_SAME_KEY_DATABASE) {
            throw new RuntimeException('Worker database guard failed.');
        }
        $result['connection_id'] = (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id;
        file_put_contents($directory.'/ready-'.$i, 'ready');

        $deadline = microtime(true) + 30;
        while (! is_file($directory.'/go')) {
            if (microtime(true) >= $deadline) {
                throw new RuntimeException('Barrier timeout.');
            }
            usleep(1000);
        }
        if (trim((string) file_get_contents($directory.'/go')) !== 'go') {
            throw new RuntimeException('Parent aborted the test.');
        }

        $started = microtime(true);
        $result['started_at'] = $started;
        try {
            $order = app(CheckoutService::class)->place($customerId, $addressId, $key);
            $result['status'] = 'success';
            $result['order_id'] = (int) $order->id;
        } catch (Throwable $e) {
            $result['exception'] = get_class($e);
            $result['message'] = $e->getMessage();
        }
        $result['duration_ms'] = round((microtime(true) - $started) * 1000, 2);
    } catch (Throwable $e) {
        $result['exception'] = get_class($e);
        $result['message'] = $e->getMessage();
    }

    file_put_contents(
        $directory.'/worker-'.$i.'.json',
        json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        LOCK_EX,
    );
    DB::disconnect('mysql');
    exit(0);
}

$deadline = microtime(true) + 30;
while (count(glob($directory.'/ready-*')) < S5_SAME_KEY_WORKERS && microtime(true) < $deadline) {
    usleep(10000);
}
$ready = count(glob($directory.'/ready-*'));
file_put_contents($directory.'/go', $ready === S5_SAME_KEY_WORKERS ? 'go' : 'abort');
printf("Ready workers: %d/%d\n", $ready, S5_SAME_KEY_WORKERS);
foreach ($pids as $pid) {
    pcntl_waitpid($pid, $status);
}

DB::purge('mysql');
if (DB::connection()->getDatabaseName() !== S5_SAME_KEY_DATABASE) {
    throw new RuntimeException('Parent database guard failed.');
}

$results = [];
for ($i = 1; $i <= S5_SAME_KEY_WORKERS; $i++) {
    $file = $directory.'/worker-'.$i.'.json';
    $results[] = is_file($file)
        ? json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)
        : ['worker' => $i, 'status' => 'missing', 'exception' => 'Missing result'];
}
$successResults = array_values(array_filter($results, fn ($result) => $result['status'] === 'success'));
$success = count($successResults);
$errors = S5_SAME_KEY_WORKERS - $success;
$orderIds = array_unique(array_column($successResults, 'order_id'));
$connections = array_filter(array_column($results, 'connection_id'));
$started = array_filter(array_column($results, 'started_at'));

$batch->refresh();
$state = [
    'orders' => Order::query()->count(),
    'vendor_orders' => DB::table('vendor_orders')->count(),
    'order_items' => DB::table('order_items')->count(),
    'payments' => DB::table('payments')->count(),
    'held_allocations' => OrderItemAllocation::query()->where('batch_id', $batch->id)->where('status', 'held')->count(),
    'held_quantity' => (int) OrderItemAllocation::query()->where('batch_id', $batch->id)->where('status', 'held')->sum('qty'),
    'reserve_movements' => StockMovement::query()->where('batch_id', $batch->id)->where('type', 'reserve')->count(),
    'qty_on_hand' => (int) $batch->qty_on_hand,
    'qty_reserved' => (int) $batch->qty_reserved,
    'customer_cart_items' => DB::table('cart_items')->where('cart_id', $cart->id)->count(),
];

$passed = $ready === S5_SAME_KEY_WORKERS
    && count(array_unique($connections)) === S5_SAME_KEY_WORKERS
    && $success === S5_SAME_KEY_WORKERS
    && $errors === 0
    && count($orderIds) === 1
    && $state['orders'] === 1
    && $state['vendor_orders'] === 1
    && $state['order_items'] === 1
    && $state['payments'] === 1
    && $state['held_allocations'] === 1
    && $state['held_quantity'] === 1
    && $state['reserve_movements'] === 1
    && $state['qty_on_hand'] === 5
    && $state['qty_reserved'] === 1
    && $state['customer_cart_items'] === 0;

$report = [
    'test' => 'S5-09 concurrent duplicate idempotency_key',
    'database' => S5_SAME_KEY_DATABASE,
    'workers' => S5_SAME_KEY_WORKERS,
    'ready_workers' => $ready,
    'independent_connections' => count(array_unique($connections)),
    'start_spread_ms' => count($started) > 1 ? round((max($started) - min($started)) * 1000, 2) : null,
    'shared_idempotency_key' => $key,
    'success' => $success,
    'errors' => $errors,
    'returned_order_ids' => $orderIds,
    'database_state' => $state,
    'passed' => $passed,
    'worker_results' => $results,
];
file_put_contents(
    $directory.'/report.json',
    json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
);

printf("Results: success=%d | errors=%d | unique_order_ids=%d\n", $success, $errors, count($orderIds));
printf("MySQL connections=%d | start spread=%.2f ms\n", count(array_unique($connections)), $report['start_spread_ms'] ?? -1);
printf("DB: %s\n", json_encode($state, JSON_UNESCAPED_UNICODE));
printf("VERDICT: %s\n", $passed ? 'PASS' : 'FAIL - inspect report.json');
printf("Report: %s/report.json\n", $directory);

exit($passed ? 0 : 1);

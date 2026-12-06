<?php

namespace Tests\Feature;

use App\Exceptions\Commission\CommissionException;
use App\Exceptions\Commission\DefaultCommissionRuleNotFoundException;
use App\Exceptions\Commission\InvalidCommissionRateException;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\Settlement;
use App\Models\SettlementLine;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Services\CommissionService;
use App\Services\SettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FinancialReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private const START = '2026-11-01';

    private const END = '2026-11-07';

    private array $categories = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['PARENT', 'DIRECT', 'INHERIT', 'FALLBACK', 'ZERO', 'FULL'] as $name) {
            $this->categories[$name] = Category::create([
                'name' => $name,
                'slug' => strtolower($name),
                'parent_id' => in_array($name, ['DIRECT', 'INHERIT'], true) ? $this->categories['PARENT']->id : null,
            ]);
        }

        $rates = ['DIRECT' => '7.25', 'PARENT' => '12.50', 'DEFAULT' => '4.00', 'ZERO' => '0.00', 'FULL' => '100.00'];
        foreach ($rates as $name => $rate) {
            CommissionRule::create([
                'category_id' => $this->categories[$name]->id ?? null,
                'effective_from' => '2026-10-01',
                'rate' => $rate,
                'is_active' => true,
            ]);
        }
    }

    public static function commissionCases(): array
    {
        // Commission and vendor amounts are whole-VND reference values, per line.
        return [
            'CC01' => ['CC01', 'DIRECT', 12003, 2, 1, 'DIRECT', '7.25', 1740, 22266],
            'CC02' => ['CC02', 'INHERIT', 8004, 1, 1, 'PARENT', '12.50', 1001, 7003],
            'CC03' => ['CC03', 'FALLBACK', 10025, 3, 1, 'DEFAULT', '4.00', 1203, 28872],
            'CC04' => ['CC04', 'INHERIT', 8004, 1, 2, 'PARENT', '12.50', 1001, 7003],
            'CC05' => ['CC05', 'ZERO', 19555, 2, 1, 'ZERO', '0.00', 0, 39110],
            'CC06' => ['CC06', 'FULL', 23456, 1, 1, 'FULL', '100.00', 23456, 0],
        ];
    }

    #[DataProvider('commissionCases')]
    public function test_commission_lines(string $id, string $category, int $price, int $qty, int $count, string $source, string $rate, int $fee, int $net): void
    {
        $service = app(CommissionService::class);
        $observed = [];

        for ($i = 0; $i < $count; $i++) {
            $result = $service->calculate($this->categories[$category]->id, $price * $qty, Carbon::parse(self::START));
            $rule = CommissionRule::findOrFail($result->ruleId);
            $observed[] = [$rule->category?->name ?? 'DEFAULT', $result->rate, $result->commissionAmount, $result->vendorAmount];
        }

        $this->record($id, ['lines' => $observed, 'commission' => array_sum(array_column($observed, 2)), 'net' => array_sum(array_column($observed, 3))]);
        $this->assertSame(array_fill(0, $count, [$source, $rate, $fee, $net]), $observed);
    }

    public static function invalidRates(): array
    {
        return ['CC07' => ['CC07', '-1.00'], 'CC08' => ['CC08', '100.01']];
    }

    #[DataProvider('invalidRates')]
    public function test_invalid_rate_at_save_and_calculation(string $id, string $rate): void
    {
        $category = $this->categories['FALLBACK'];
        $attributes = ['category_id' => $category->id, 'rate' => $rate, 'effective_from' => '2026-10-01', 'is_active' => true];
        $write = $this->captureException(fn () => CommissionRule::create($attributes));
        $this->record($id.'-save', $write);
        $this->assertSame(InvalidCommissionRateException::class, $write['exception']);
        $this->assertStringContainsString($rate, $write['message']);
        $this->assertDatabaseMissing('commission_rules', ['category_id' => $category->id]);

        // Bypass only the saving hook, to exercise the service's separate guard on corrupt persisted data.
        DB::table('commission_rules')->insert($attributes + ['category_key' => $category->id]);
        $read = $this->captureException(fn () => app(CommissionService::class)->calculate($category->id, 10000, Carbon::parse(self::START)));
        $this->record($id.'-calculate', $read);
        $this->assertSame(InvalidCommissionRateException::class, $read['exception']);
        $this->assertStringContainsString($rate, $read['message']);
    }

    public function test_missing_default_rule(): void
    {
        CommissionRule::whereNull('category_id')->update(['is_active' => false]);
        $outcome = $this->captureException(fn () => app(CommissionService::class)->calculate($this->categories['FALLBACK']->id, 10000, Carbon::parse(self::START)));
        $this->record('CC09', $outcome);
        $this->assertSame(DefaultCommissionRuleNotFoundException::class, $outcome['exception']);
        $this->assertStringContainsString('default commission rule', $outcome['message']);
        $this->assertStringContainsString(self::START, $outcome['message']);
    }

    private function captureException(callable $action): array
    {
        try {
            $action();

            return ['exception' => null, 'message' => ''];
        } catch (CommissionException $error) {
            return ['exception' => $error::class, 'message' => $error->getMessage()];
        }
    }

    public function test_settlement_for_a_week_and_repeated_generation(): void
    {
        $this->createOrders();
        $service = app(SettlementService::class);
        $service->generate(self::START, self::END);
        $p1 = Order::where('order_code', 'P1')->sole();
        $split = [
            'parent_count' => Order::where('order_code', 'P1')->count(),
            'vendor_orders' => $p1->vendorOrders()->count(),
            'vendors' => $p1->vendorOrders()->distinct()->count('vendor_id'),
        ];
        $this->record('ST01', $split);
        $this->assertSame([1, 3, 3], array_values($split));

        // Every tuple is [settlement line count, gross, commission, net].
        $perOrder = [
            'ST01A' => ['P1-A', [1, 24006, 1740, 22266]],
            'ST01B' => ['P1-B', [1, 8004, 1001, 7003]],
            'ST01C' => ['P1-C', [1, 30075, 1203, 28872]],
            'ST02B' => ['P6-B', [0, 0, 0, 0]],
            'ST02C' => ['P6-C', [0, 0, 0, 0]],
            'ST06' => ['P7-B', [0, 0, 0, 0]],
        ];
        foreach ($perOrder as $id => [$code, $expected]) {
            $order = VendorOrder::where('vo_code', $code)->sole();
            $lines = SettlementLine::where('vendor_order_id', $order->id)->get();
            $actual = [$lines->count(), $lines->sum('gross'), $lines->sum('commission'), $lines->sum('net')];
            $this->record($id, ['vo' => $code, 'lines_gross_commission_net' => $actual]);
            $this->assertSame($expected, $actual, $id);
        }

        $settlements = Settlement::with('vendor')->get();
        $expectedVendors = ['A' => [55039, 4343, 50696], 'B' => [47114, 1001, 46113], 'C' => [53531, 24659, 28872]];
        $this->assertCount(count($expectedVendors), $settlements);
        foreach ($settlements as $settlement) {
            $name = $settlement->vendor->store_name;
            $actual = [$settlement->gross_sales, $settlement->commission_total, $settlement->net_payout];
            $this->record('ST03'.$name, ['gross_commission_net' => $actual, 'net_payable' => $settlement->net_payable]);
            $this->assertSame($expectedVendors[$name], $actual, 'ST03'.$name);
            $this->assertSame($settlement->net_payout, $settlement->net_payable);
        }
        $period = $this->periodTotals();
        $this->record('ST04', $period);
        $this->assertSame(['parents' => 5, 'vendors' => 3, 'lines' => 7, 'gross' => 155684, 'commission' => 30003, 'net' => 125681], $period);

        $before = SettlementLine::orderBy('id')->get()->toArray();
        $generated = $service->generate(self::START, self::END);
        $after = $this->periodTotals();
        $diff = [];
        foreach (['lines', 'gross', 'commission', 'net'] as $key) {
            $diff[$key] = $after[$key] - $period[$key];
        }
        $this->record('ST05', ['generated' => $generated->count(), 'change' => $diff]);
        $this->assertCount(0, $generated);
        $this->assertSame($before, SettlementLine::orderBy('id')->get()->toArray());
        $this->assertSame($period, $after);
    }

    private function periodTotals(): array
    {
        $settlements = Settlement::all();

        return [
            'parents' => VendorOrder::has('settlementLine')->distinct()->count('order_id'),
            'vendors' => $settlements->count(),
            'lines' => SettlementLine::count(),
            'gross' => $settlements->sum('gross_sales'),
            'commission' => $settlements->sum('commission_total'),
            'net' => $settlements->sum('net_payout'),
        ];
    }

    private function createOrders(): void
    {
        $buyer = User::factory()->customer()->create();
        $vendors = [];
        foreach (['A', 'B', 'C'] as $name) {
            $vendors[$name] = Vendor::factory()->approved()->create(['store_name' => $name]);
        }

        // Per VO: vendor, status, completion timestamp, [category, unit price, quantity] per item.
        $orders = [
            'P1' => [
                ['A', 'completed', '2026-11-01 00:00:00', [['DIRECT', 12003, 2]]],
                ['B', 'completed', '2026-11-01 00:00:00', [['INHERIT', 8004, 1]]],
                ['C', 'completed', '2026-11-01 00:00:00', [['FALLBACK', 10025, 3]]],
            ],
            'P2' => [['A', 'completed', '2026-11-03 12:00:00', [['INHERIT', 8004, 1], ['INHERIT', 8004, 1]]]],
            'P3' => [['B', 'completed', '2026-11-04 12:00:00', [['ZERO', 19555, 2]]]],
            'P4' => [['C', 'completed', '2026-11-05 12:00:00', [['FULL', 23456, 1]]]],
            'P5' => [['A', 'completed', '2026-11-07 23:59:59', [['FALLBACK', 15025, 1]]]],
            'P6' => [
                ['B', 'cancelled', '2026-11-06 12:00:00', [['DIRECT', 5600, 1]]],
                ['C', 'rejected', '2026-11-06 12:00:00', [['INHERIT', 9000, 1]]],
            ],
            'P7' => [['B', 'completed', '2026-11-08 00:00:00', [['FALLBACK', 7700, 1]]]],
        ];
        foreach ($orders as $code => $children) {
            $order = Order::create([
                'order_code' => $code, 'customer_id' => $buyer->id, 'receiver' => 'S5-11',
                'phone' => '0900000000', 'address_text' => 'S5-11', 'idempotency_key' => (string) Str::uuid(),
                'subtotal' => 0, 'grand_total' => 0,
            ]);
            foreach ($children as [$name, $status, $timestamp, $lines]) {
                $this->createVendorOrder($order, $vendors[$name], $status, $timestamp, $lines);
            }
            $children = $order->vendorOrders()->get();
            $order->update([
                'subtotal' => $children->sum('subtotal'), 'shipping_total' => $children->sum('shipping_fee'),
                'discount_total' => $children->sum('discount'), 'grand_total' => $children->sum('total'),
            ]);
        }
    }

    private function createVendorOrder(Order $order, Vendor $vendor, string $status, string $timestamp, array $lines): void
    {
        $child = $order->vendorOrders()->create([
            'vo_code' => $order->order_code.'-'.$vendor->store_name,
            'vendor_id' => $vendor->id, 'status' => $status, 'completed_at' => $timestamp,
            'subtotal' => 0, 'total' => 0, 'shipping_fee' => 1200, 'discount' => 300,
        ]);
        foreach ($lines as [$category, $price, $qty]) {
            $categoryId = $this->categories[$category]->id;
            $product = Product::factory()->create(['vendor_id' => $vendor->id, 'category_id' => $categoryId]);
            $sku = Sku::factory()->create(['product_id' => $product->id, 'price' => $price]);
            $lineTotal = $price * $qty;
            $result = app(CommissionService::class)->calculate($categoryId, $lineTotal, Carbon::parse(self::START));
            $child->items()->create([
                'sku_id' => $sku->id, 'product_name' => $product->name, 'sku_code' => $sku->sku_code,
                'unit_price' => $price, 'qty' => $qty, 'line_total' => $lineTotal,
                'commission_rate' => $result->rate, 'commission_amount' => $result->commissionAmount,
            ]);
        }
        $items = $child->items()->get();
        $gross = $items->sum('line_total');
        $child->update([
            'subtotal' => $gross, 'total' => $gross + $child->shipping_fee - $child->discount,
            'commission_amount' => $items->sum('commission_amount'),
        ]);
    }

    private function record(string $case, array $observed): void
    {
        if (getenv('S511_EVIDENCE') === '1') {
            fwrite(STDERR, 'S5-11 '.json_encode(['case' => $case] + $observed, JSON_THROW_ON_ERROR).PHP_EOL);
        }
    }
}

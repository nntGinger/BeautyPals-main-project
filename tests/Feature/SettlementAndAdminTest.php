<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Settlement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Services\SettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SettlementAndAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_settlement_and_audit_routes_enforce_the_role_matrix(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $vendorA = Vendor::factory()->approved()->create();
        $vendorB = Vendor::factory()->approved()->create();
        $period = ['period_start' => '2026-11-01', 'period_end' => '2026-11-15'];
        $settlementA = Settlement::create($period + ['vendor_id' => $vendorA->id, 'status' => 'pending']);
        $settlementB = Settlement::create($period + ['vendor_id' => $vendorB->id, 'status' => 'pending']);

        foreach ([$vendorA->owner, $vendorB->owner, $customer] as $user) {
            $this->actingAs($user)->get(route('admin.settlements.index'))->assertForbidden();
            $this->get(route('admin.settlements.show', $settlementA))->assertForbidden();
            $this->post(route('admin.settlements.generate'), $period)->assertForbidden();
            $this->post(route('admin.settlements.pay', $settlementA))->assertForbidden();
            $this->get(route('admin.audit-logs.index'))->assertForbidden();
        }

        $this->assertDatabaseCount('settlements', 2);
        $this->assertDatabaseHas('settlements', [
            'id' => $settlementA->id, 'status' => 'pending', 'paid_at' => null,
        ]);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->actingAs($admin)->get(route('admin.settlements.index'))->assertOk();
        $this->get(route('admin.settlements.show', $settlementA))->assertOk();
        $this->get(route('admin.audit-logs.index'))->assertOk();
        $this->get(route('vendor.settlements.index'))->assertForbidden();
        $this->get(route('vendor.settlements.show', $settlementA))->assertForbidden();

        foreach ([[$vendorA, $settlementA, $settlementB], [$vendorB, $settlementB, $settlementA]] as [$vendor, $own, $other]) {
            $this->actingAs($vendor->owner)->get(route('vendor.settlements.index'))
                ->assertOk()
                ->assertViewHas('settlements', fn ($settlements) => $settlements->pluck('id')->all() === [$own->id]);
            $this->get(route('vendor.settlements.show', $own))->assertOk();
            $this->get(route('vendor.settlements.show', $other))->assertForbidden();
        }

        $this->actingAs($customer)->get(route('vendor.settlements.index'))->assertForbidden();
        $this->get(route('vendor.settlements.show', $settlementA))->assertForbidden();
    }

    public function test_orders_complete_waits_for_the_last_delivered_sibling(): void
    {
        $this->travelTo(now()->startOfSecond());
        $order = $this->createOrder();
        $older = $this->createVendorOrder($order, Vendor::factory()->approved()->create(), 'delivered', 100000, 10000);
        $recent = $this->createVendorOrder($order, Vendor::factory()->approved()->create(), 'delivered', 200000, 22000);
        $older->update(['delivered_at' => now()->subDays(7)]);
        $recent->update(['delivered_at' => now()->subDays(6)]);

        $this->artisan('orders:complete')->expectsOutput('Completed 1 vendor orders.')->assertSuccessful();
        $this->assertSame('completed', $older->fresh()->status);
        $completedAt = $older->fresh()->completed_at;
        $this->assertNotNull($completedAt);
        $this->assertSame('delivered', $recent->fresh()->status);
        $this->assertNull($recent->fresh()->completed_at);
        $this->assertSame('processing', $order->fresh()->status);

        $this->travel(1)->day();

        $this->artisan('orders:complete')->expectsOutput('Completed 1 vendor orders.')->assertSuccessful();
        $this->assertTrue($completedAt->eq($older->fresh()->completed_at));
        $this->assertSame('completed', $recent->fresh()->status);
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertDatabaseCount('order_status_history', 2);

        $this->artisan('orders:complete')->expectsOutput('Completed 0 vendor orders.')->assertSuccessful();
        $this->assertDatabaseCount('order_status_history', 2);
    }

    public function test_real_settlement_matches_three_hand_calculated_orders_and_can_be_paid_by_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $vendorA = Vendor::factory()->approved()->create();
        $vendorB = Vendor::factory()->approved()->create();
        $period = ['period_start' => '2026-11-01', 'period_end' => '2026-11-15'];

        // Gross is the merchandise subtotal. Each fixture also includes a shipping fee.
        $first = $this->createVendorOrder($this->createOrder(), $vendorA, 'completed', 450000, 45000, '2026-11-01 00:00:00');
        $second = $this->createVendorOrder($this->createOrder(), $vendorA, 'completed', 300000, 36000, '2026-11-15 23:59:59');
        $third = $this->createVendorOrder($this->createOrder(), $vendorB, 'completed', 200000, 30000, '2026-11-08 12:00:00');
        $wrongStatus = $this->createVendorOrder($this->createOrder(), $vendorA, 'delivered', 900000, 90000, '2026-11-08 12:00:00');
        $outsidePeriod = $this->createVendorOrder($this->createOrder(), $vendorB, 'completed', 800000, 80000, '2026-11-16 00:00:00');

        // The generation endpoint resolves the real service from Laravel's container.
        $this->actingAs($admin)->post(route('admin.settlements.generate'), $period)
            ->assertRedirect(route('admin.settlements.index'))->assertSessionHas('success');

        $settlementA = Settlement::where('vendor_id', $vendorA->id)->sole();
        $settlementB = Settlement::where('vendor_id', $vendorB->id)->sole();
        $expectedSettlements = [
            [$settlementA, 750000, 81000, 669000],
            [$settlementB, 200000, 30000, 170000],
        ];
        $expectedLines = [
            [$settlementA, $first, 450000, 45000, 405000],
            [$settlementA, $second, 300000, 36000, 264000],
            [$settlementB, $third, 200000, 30000, 170000],
        ];

        for ($run = 1; $run <= 2; $run++) {
            $this->assertDatabaseCount('settlements', 2);
            $this->assertDatabaseCount('settlement_lines', 3);
            $this->assertDatabaseCount('audit_logs', 2);
            foreach ($expectedSettlements as [$settlement, $gross, $commission, $net]) {
                $persisted = $settlement->fresh();
                $this->assertSame($period['period_start'], $persisted->period_start->toDateString());
                $this->assertSame($period['period_end'], $persisted->period_end->toDateString());
                $this->assertDatabaseHas('settlements', [
                    'id' => $settlement->id, 'gross_sales' => $gross, 'commission_total' => $commission,
                    'net_payout' => $net, 'net_payable' => $net, 'status' => 'pending',
                ]);
                $this->assertDatabaseHas('audit_logs', [
                    'actor_id' => $admin->id, 'action' => 'settlement.generate', 'entity_id' => $settlement->id,
                ]);
            }
            foreach ($expectedLines as [$settlement, $order, $gross, $commission, $net]) {
                $this->assertDatabaseHas('settlement_lines', [
                    'settlement_id' => $settlement->id, 'vendor_order_id' => $order->id,
                    'gross' => $gross, 'commission' => $commission, 'net' => $net,
                ]);
            }
            foreach ([$wrongStatus, $outsidePeriod] as $excluded) {
                $this->assertDatabaseMissing('settlement_lines', ['vendor_order_id' => $excluded->id]);
            }
            if ($run === 1) {
                $this->assertCount(0, app(SettlementService::class)->generate($period['period_start'], $period['period_end']));
            }
        }

        $this->post(route('admin.settlements.pay', $settlementA))
            ->assertRedirect(route('admin.settlements.show', $settlementA))->assertSessionHas('success');
        $this->assertSame('paid', $settlementA->fresh()->status);
        $this->assertNotNull($settlementA->fresh()->paid_at);
        $this->assertSame('pending', $settlementB->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id, 'action' => 'settlement.mark_paid', 'entity_id' => $settlementA->id,
        ]);
    }

    private function createOrder(): Order
    {
        $customer = User::factory()->customer()->create();

        return Order::create([
            'order_code' => 'ORD-'.Str::random(12),
            'customer_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0900000000',
            'address_text' => 'Test Address',
            'subtotal' => 300000,
            'grand_total' => 300000,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => 'processing',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => '2026-10-28 12:00:00',
        ]);
    }

    private function createVendorOrder(
        Order $order,
        Vendor $vendor,
        string $status,
        int $subtotal,
        int $commission,
        ?string $completedAt = null,
    ): VendorOrder {
        return $order->vendorOrders()->create([
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-'.Str::random(12),
            'status' => $status,
            'subtotal' => $subtotal,
            'shipping_fee' => 20000,
            'total' => $subtotal + 20000,
            'commission_amount' => $commission,
            'completed_at' => $completedAt,
        ]);
    }
}

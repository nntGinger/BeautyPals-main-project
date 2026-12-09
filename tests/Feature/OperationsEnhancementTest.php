<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusChangedMail;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Settlement;
use App\Models\SettlementLine;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsEnhancementTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_order_transition_queues_status_email_to_customer(): void
    {
        Mail::fake();

        $customer = User::factory()->customer()->create(['email' => 'buyer@beautypals.test']);
        $vendor = Vendor::factory()->approved()->create();

        $order = Order::query()->create([
            'order_code' => 'ORD-MAIL-01',
            'customer_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0901234567',
            'address_text' => '10 Nguyễn Huệ, TP.HCM',
            'subtotal' => 250000,
            'grand_total' => 250000,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => 'pending',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now(),
        ]);

        $vo = VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-MAIL-01',
            'status' => OrderStatus::PENDING->value,
            'subtotal' => 250000,
            'total' => 250000,
            'commission_amount' => 25000,
        ]);

        app(OrderStatusService::class)->transition($vo, OrderStatus::CONFIRMED, $vendor->owner);

        Mail::assertQueued(OrderStatusChangedMail::class, function (OrderStatusChangedMail $mail) use ($customer, $vo): bool {
            return $mail->hasTo($customer->email)
                && $mail->vendorOrder->id === $vo->id
                && $mail->targetStatus === OrderStatus::CONFIRMED;
        });
    }

    public function test_vendor_dashboard_shows_expiring_fefo_batches_and_exports_utf8_bom_csv(): void
    {
        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Rose Cosmetics']);
        $otherVendor = Vendor::factory()->approved()->create(['store_name' => 'Other Shop']);
        $category = Category::query()->create(['name' => 'Serum', 'slug' => 'serum-op']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Serum Vitamin C',
            'slug' => 'serum-vit-c',
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'VITC-30',
            'variant_name' => '30ml',
            'price' => 300000,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-SOON-15D',
            'mfg_date' => now()->subMonths(11)->toDateString(),
            'exp_date' => now()->addDays(15)->toDateString(),
            'qty_received' => 10,
            'qty_on_hand' => 6,
            'qty_reserved' => 1,
            'status' => 'active',
        ]);

        // Vendor dashboard displays expiring FEFO batch alert
        $this->actingAs($vendor->owner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Lô sắp hết hạn (≤ 30 ngày)')
            ->assertSee('LOT-SOON-15D')
            ->assertSee('1 lô cần chú ý');

        // Create settlement and export CSV
        $customer = User::factory()->customer()->create();
        $order = Order::query()->create([
            'order_code' => 'ORD-CSV-01',
            'customer_id' => $customer->id,
            'receiver' => 'Khách CSV',
            'phone' => '0901234567',
            'address_text' => '10 Nguyễn Huệ',
            'subtotal' => 300000,
            'grand_total' => 300000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'status' => 'completed',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now(),
        ]);
        $vo = VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-CSV-01',
            'status' => 'completed',
            'subtotal' => 300000,
            'total' => 300000,
            'commission_amount' => 30000,
            'completed_at' => now(),
        ]);
        $settlement = Settlement::query()->create([
            'vendor_id' => $vendor->id,
            'period_start' => '2026-05-01',
            'period_end' => '2026-05-31',
            'gross_sales' => 300000,
            'commission_total' => 30000,
            'refund_total' => 0,
            'net_payable' => 270000,
            'net_payout' => 270000,
            'status' => 'pending',
        ]);
        SettlementLine::query()->create([
            'settlement_id' => $settlement->id,
            'vendor_order_id' => $vo->id,
            'gross' => 300000,
            'commission' => 30000,
            'refund' => 0,
            'net' => 270000,
        ]);

        // Owner downloads UTF-8 BOM CSV
        $response = $this->actingAs($vendor->owner)
            ->get(route('vendor.settlements.export', $settlement))
            ->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('VO-CSV-01', $csv);
        $this->assertStringContainsString('ORD-CSV-01', $csv);
        $this->assertStringContainsString('270000', $csv);

        // Other vendor forbidden from exporting
        $this->actingAs($otherVendor->owner)
            ->get(route('vendor.settlements.export', $settlement))
            ->assertForbidden();
    }
}

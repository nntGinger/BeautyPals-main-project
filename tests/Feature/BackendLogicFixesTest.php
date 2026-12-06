<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemAllocation;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Services\Catalog\ProductModerationService;
use App\Services\CommissionService;
use App\Services\OrderStatusService;
use App\Services\Returns\ReturnRefundService;
use App\Services\Returns\ReturnRequestService;
use App\Services\VendorStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BackendLogicFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_status_service_records_true_previous_reasons_in_audit_old_values(): void
    {
        $admin = User::factory()->admin()->create();
        $vendor = Vendor::factory()->pending()->create(['reject_reason' => null, 'suspended_reason' => null]);
        $service = app(VendorStatusService::class);

        $service->transition($vendor, 'rejected', $admin, 'Thiếu giấy phép kinh doanh');

        $rejectLog = AuditLog::query()->where('action', 'reject_vendor')->sole();
        $this->assertSame('pending', $rejectLog->old_values['status']);
        $this->assertNull($rejectLog->old_values['reject_reason']);
        $this->assertSame('Thiếu giấy phép kinh doanh', $rejectLog->new_values['reason']);

        $service->transition($vendor, 'pending', $vendor->owner);
        $resubmitLog = AuditLog::query()->where('action', 'resubmit_vendor')->sole();
        $this->assertSame('Thiếu giấy phép kinh doanh', $resubmitLog->old_values['reject_reason']);

        $service->transition($vendor, 'approved', $admin);
        $service->transition($vendor, 'suspended', $admin, 'Vi phạm quy định');
        $service->transition($vendor, 'approved', $admin);

        $unsuspendLog = AuditLog::query()->where('action', 'unsuspend_vendor')->sole();
        $this->assertSame('suspended', $unsuspendLog->old_values['status']);
        $this->assertSame('Vi phạm quy định', $unsuspendLog->old_values['suspended_reason']);
    }

    public function test_restock_and_commission_use_vietnam_timezone_across_midnight_boundary(): void
    {
        // 2026-11-30 18:00:00 UTC === 2026-12-01 01:00:00 Asia/Ho_Chi_Minh.
        $this->travelTo(Carbon::parse('2026-11-30 18:00:00', 'UTC'));

        $category = Category::query()->create(['name' => 'Serum', 'slug' => 'serum-tz']);
        CommissionRule::query()->create([
            'category_id' => null,
            'rate' => '10.00',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);
        CommissionRule::query()->create([
            'category_id' => $category->id,
            'rate' => '15.00',
            'effective_from' => '2026-12-01',
            'is_active' => true,
        ]);

        // Rule effective on 2026-12-01 must already take effect in Vietnam at 01:00 VN time.
        $commission = app(CommissionService::class)->calculate($category->id, 100000);
        $this->assertSame('15.00', $commission->rate);
        $this->assertSame(15000, $commission->commissionAmount);

        // Batch expiring 2026-12-01 is expired in Vietnam (today = 2026-12-01) and must NOT be restocked.
        $vendor = Vendor::factory()->approved()->create();
        $customer = User::factory()->customer()->create();
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Serum TZ',
            'slug' => 'serum-tz',
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'TZ-01',
            'variant_name' => '30ml',
            'price' => 100000,
            'is_active' => true,
        ]);
        $batch = Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-TZ-TODAY',
            'mfg_date' => '2026-01-01',
            'exp_date' => '2026-12-01',
            'qty_received' => 10,
            'qty_on_hand' => 8,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        $order = $this->createOrder($customer, 'cod', 'pending', 'processing');
        $vendorOrder = VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-TZ-01',
            'status' => OrderStatus::DELIVERED->value,
            'subtotal' => 200000,
            'total' => 200000,
            'commission_amount' => 20000,
            'delivered_at' => now()->subDay(),
        ]);
        $item = OrderItem::query()->create([
            'vendor_order_id' => $vendorOrder->id,
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'sku_code' => $sku->sku_code,
            'unit_price' => 100000,
            'qty' => 2,
            'line_total' => 200000,
            'commission_rate' => '10.00',
            'commission_amount' => 20000,
        ]);
        OrderItemAllocation::query()->create([
            'order_item_id' => $item->id,
            'batch_id' => $batch->id,
            'qty' => 2,
            'status' => 'committed',
        ]);

        $returnService = app(ReturnRequestService::class);
        $return = $returnService->submit($customer, $vendorOrder, 'Hàng lỗi', [
            ['order_item_id' => $item->id, 'qty' => 1],
        ]);
        $returnService->decide($vendor->owner, $return, true);
        $returnService->receive($vendor->owner, $return->fresh());

        $returnItem = $return->items()->sole();

        try {
            $returnService->inspectAndRestock($vendor->owner, $return->fresh(), [
                $returnItem->id => [$batch->id => 1],
            ]);
            $this->fail('Expected ValidationException for batch expiring today in Vietnam timezone.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
    }

    public function test_vendor_cannot_complete_order_with_open_return_and_cod_order_marks_paid_on_completion(): void
    {
        $vendor = Vendor::factory()->approved()->create();
        $customer = User::factory()->customer()->create();
        $order = $this->createOrder($customer, 'cod', 'pending', 'processing');

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'method' => 'cod',
            'amount' => 200000,
            'status' => 'pending',
            'txn_ref' => 'COD-'.$order->order_code,
        ]);

        $vendorOrder = VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-COD-SYNC',
            'status' => OrderStatus::DELIVERED->value,
            'subtotal' => 200000,
            'total' => 200000,
            'commission_amount' => 20000,
            'delivered_at' => now()->subDay(),
        ]);

        $return = ReturnRequest::query()->create([
            'vendor_order_id' => $vendorOrder->id,
            'customer_id' => $customer->id,
            'reason' => 'Đang khiếu nại',
            'status' => ReturnStatus::REQUESTED->value,
            'refund_amount' => 0,
        ]);

        // Vendor cannot manually mark delivered order completed while return request is still open.
        $this->actingAs($vendor->owner)
            ->post(route('vendor.orders.transition', $vendorOrder), ['status' => 'completed'])
            ->assertSessionHasErrors('return');

        $this->assertSame(OrderStatus::DELIVERED->value, $vendorOrder->fresh()->status);

        // Once return is rejected, vendor can complete order and COD payment automatically syncs to paid.
        $return->update(['status' => ReturnStatus::REJECTED->value]);

        $this->actingAs($vendor->owner)
            ->post(route('vendor.orders.transition', $vendorOrder), ['status' => 'completed'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::COMPLETED->value, $vendorOrder->fresh()->status);
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
    }

    public function test_already_paid_online_order_cannot_be_self_cancelled_by_customer(): void
    {
        $vendor = Vendor::factory()->approved()->create();
        $customer = User::factory()->customer()->create();
        $order = $this->createOrder($customer, 'vnpay', 'paid', 'pending');

        VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-ONLINE-PAID',
            'status' => OrderStatus::PENDING->value,
            'subtotal' => 200000,
            'total' => 200000,
            'commission_amount' => 20000,
        ]);

        $this->assertTrue(Gate::forUser($customer)->denies('cancel', $order));

        $this->actingAs($customer)
            ->post(route('customer.orders.cancel', $order), ['reason' => 'Đổi ý'])
            ->assertForbidden();

        try {
            app(OrderStatusService::class)->cancelByCustomer($order, $customer, 'Đổi ý');
            $this->fail('Expected ValidationException when cancelling an already-paid online order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_global_ip_rate_limit_blocks_password_spraying_across_emails(): void
    {
        config(['auth.lockout.max_ip_attempts' => 6]);
        $victim = User::factory()->create(['email' => 'victim@beautypals.test', 'password' => 'Password123!']);

        for ($i = 1; $i <= 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.168.55.10'])
                ->post('/login', ['email' => "spray{$i}@beautypals.test", 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        // 7th attempt from same IP is blocked even with a valid account and password.
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.55.10'])
            ->post('/login', ['email' => $victim->email, 'password' => 'Password123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_product_reject_hide_and_return_lifecycle_emit_in_app_notifications(): void
    {
        $admin = User::factory()->admin()->create();
        $vendor = Vendor::factory()->approved()->create();
        $customer = User::factory()->customer()->create();
        $category = Category::query()->create(['name' => 'Mask', 'slug' => 'mask-ntf']);

        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Mặt Nạ Dưỡng Ẩm',
            'slug' => 'mat-na-duong-am',
            'status' => 'pending',
        ]);

        app(ProductModerationService::class)->decide($admin, $product->id, 'reject', 'Thiếu mô tả thành phần');
        $this->assertDatabaseHas('notifications', [
            'user_id' => $vendor->owner->id,
            'type' => 'product_rejected',
        ]);

        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'MSK-01',
            'variant_name' => 'Hộp 5 miếng',
            'price' => 150000,
            'is_active' => true,
        ]);
        $order = $this->createOrder($customer, 'cod', 'paid', 'processing');
        $vendorOrder = VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-NTF-RET',
            'status' => OrderStatus::DELIVERED->value,
            'subtotal' => 150000,
            'total' => 150000,
            'commission_amount' => 15000,
            'delivered_at' => now()->subDay(),
        ]);
        $item = OrderItem::query()->create([
            'vendor_order_id' => $vendorOrder->id,
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'sku_code' => $sku->sku_code,
            'unit_price' => 150000,
            'qty' => 1,
            'line_total' => 150000,
            'commission_rate' => '10.00',
            'commission_amount' => 15000,
        ]);

        $returnService = app(ReturnRequestService::class);
        $return = $returnService->submit($customer, $vendorOrder, 'Rách bao bì', [
            ['order_item_id' => $item->id, 'qty' => 1],
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $vendor->owner->id,
            'type' => 'return_requested',
        ]);

        $returnService->decide($vendor->owner, $return, true);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'return_approved',
        ]);

        $returnService->receive($vendor->owner, $return->fresh());
        $returnService->inspectAndRestock($vendor->owner, $return->fresh(), [
            $return->items()->sole()->id => [],
        ]);

        app(ReturnRefundService::class)->confirmManualRefund($admin, $return->fresh(), 'REF-NTF-001');
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'return_refunded',
        ]);
    }

    private function createOrder(User $customer, string $method, string $paymentStatus, string $status): Order
    {
        return Order::query()->create([
            'order_code' => 'ORD-'.strtoupper(Str::random(8)),
            'customer_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0900000001',
            'address_text' => '123 Nguyễn Huệ, Quận 1, TP.HCM',
            'subtotal' => 200000,
            'grand_total' => 200000,
            'payment_method' => $method,
            'payment_status' => $paymentStatus,
            'status' => $status,
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now()->subDays(2),
        ]);
    }
}

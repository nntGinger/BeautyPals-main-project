<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusChangedMail;
use App\Models\Batch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EndToEndPurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_end_to_end_customer_vendor_purchase_review_and_cancel_lifecycle(): void
    {
        Mail::fake();

        CommissionRule::query()->create([
            'category_id' => null,
            'rate' => '10.00',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $vendor = Vendor::factory()->approved()->create(['store_name' => 'BeautyPals Official Atelier']);
        $category = Category::query()->create(['name' => 'Serum', 'slug' => 'serum-e2e']);
        $brand = Brand::query()->create(['name' => 'Innisfree', 'slug' => 'innisfree-e2e']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Tinh Chất Trà Xanh E2E',
            'slug' => 'tinh-chat-tra-xanh-e2e',
            'description' => 'Cấp ẩm chuyên sâu chuẩn INCI.',
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'E2E-GRT-80',
            'variant_name' => '80ml',
            'price' => 450000,
            'is_active' => true,
        ]);
        $batch = Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-E2E-01',
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 10,
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        $voucher1 = Voucher::query()->create([
            'code' => 'E2E50K',
            'type' => 'fixed',
            'value' => 50000,
            'min_order' => 200000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 5,
            'used_count' => 0,
            'status' => 'active',
        ]);

        $voucher2 = Voucher::query()->create([
            'code' => 'E2ECANCEL',
            'type' => 'fixed',
            'value' => 30000,
            'min_order' => 100000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 5,
            'used_count' => 0,
            'status' => 'active',
        ]);

        // 1. Public SEO & Sitemap check
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('catalog.show', $product->slug), false)
            ->assertSee(route('stores.show', $vendor), false);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('property="og:type" content="product"', false)
            ->assertSee('css/fonts.css', false);

        // 2. Guest registers as customer
        $this->post('/register', [
            'name' => 'Lê Bảo Ngọc',
            'email' => 'baongoc@beautypals.test',
            'phone' => '0908111222',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect();

        $customer = User::query()->where('email', 'baongoc@beautypals.test')->firstOrFail();

        // 3. Customer saves post-merger address (no district, with pre-merger address)
        $this->actingAs($customer)
            ->post(route('customer.addresses.store'), [
                'receiver' => 'Lê Bảo Ngọc',
                'phone' => '0908111222',
                'line' => '25 Đồng Khởi',
                'ward' => 'Phường Sài Gòn',
                'city' => 'TP. Hồ Chí Minh',
                'pre_merger_address' => '25 Đồng Khởi, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh',
            ])->assertRedirect(route('customer.addresses.index'));

        $address = $customer->addresses()->firstOrFail();

        // 4. Customer toggles wishlist & adds to cart via AJAX JSON
        $this->actingAs($customer)
            ->postJson(route('customer.wishlist.toggle', $product))
            ->assertOk()
            ->assertJson(['ok' => true, 'wishlisted' => true]);

        $this->actingAs($customer)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson(route('customer.cart.store'), ['sku_id' => $sku->id, 'qty' => 2])
            ->assertOk()
            ->assertJson(['ok' => true, 'cart_count' => 2]);

        // 5. Customer checks out Order #1 with voucher E2E50K
        $this->actingAs($customer)
            ->post(route('customer.checkout.store'), [
                'address_id' => $address->id,
                'idempotency_key' => (string) Str::uuid(),
                'voucher_code' => 'E2E50K',
                'payment_method' => 'cod',
            ])->assertRedirect();

        $order1 = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertSame(900000, $order1->subtotal);
        $this->assertSame(50000, $order1->discount_total);
        $this->assertSame(850000, $order1->grand_total);
        $this->assertSame(2, $batch->fresh()->qty_reserved);
        $this->assertSame(1, $voucher1->fresh()->used_count);

        // 6. Vendor transitions Order #1 all the way to completed (queues status emails)
        $vo1 = $order1->vendorOrders()->firstOrFail();
        foreach ([
            OrderStatus::CONFIRMED,
            OrderStatus::PACKED,
            OrderStatus::SHIPPED,
            OrderStatus::DELIVERED,
            OrderStatus::COMPLETED,
        ] as $nextStatus) {
            $this->actingAs($vendor->owner)
                ->post(route('vendor.orders.transition', $vo1), ['status' => $nextStatus->value])
                ->assertRedirect();
        }

        $this->assertSame('completed', $vo1->fresh()->status);
        $this->assertSame(8, $batch->fresh()->qty_on_hand);
        $this->assertSame(0, $batch->fresh()->qty_reserved);
        Mail::assertQueued(OrderStatusChangedMail::class);

        // 7. Customer submits 5-star review on completed order item
        $orderItem1 = $vo1->items()->firstOrFail();
        $this->actingAs($customer)
            ->post(route('customer.order-items.review.store', $orderItem1), [
                'rating' => 5,
                'comment' => 'Rất mịn da và đóng gói cẩn thận!',
            ])->assertRedirect(route('customer.orders.show', $order1));

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Rất mịn da và đóng gói cẩn thận!')
            ->assertSee('5,0 / 5 sao');

        // 8. Customer places Order #2 with voucher E2ECANCEL, then cancels -> stock & voucher restored
        $this->actingAs($customer)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson(route('customer.cart.store'), ['sku_id' => $sku->id, 'qty' => 1])
            ->assertOk();

        $this->actingAs($customer)
            ->post(route('customer.checkout.store'), [
                'address_id' => $address->id,
                'idempotency_key' => (string) Str::uuid(),
                'voucher_code' => 'E2ECANCEL',
                'payment_method' => 'cod',
            ])->assertRedirect();

        $order2 = Order::query()->where('customer_id', $customer->id)->where('id', '!=', $order1->id)->firstOrFail();
        $this->assertSame(1, $batch->fresh()->qty_reserved);
        $this->assertSame(1, $voucher2->fresh()->used_count);

        $this->actingAs($customer)
            ->post(route('customer.orders.cancel', $order2), ['reason' => 'Đặt nhầm số lượng'])
            ->assertRedirect(route('customer.orders.show', $order2));

        $this->assertSame('cancelled', $order2->fresh()->status);
        $this->assertSame(0, $batch->fresh()->qty_reserved);
        $this->assertSame(8, $batch->fresh()->qty_on_hand);
        $this->assertSame(0, $voucher2->fresh()->used_count);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private function seedOrderItem(string $voStatus = 'completed'): array
    {
        $customer = User::factory()->customer()->create(['name' => 'Minh Thư']);
        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Glow Studio '.Str::random(5)]);
        $category = Category::query()->create(['name' => 'Serum', 'slug' => 'serum-'.Str::random(5)]);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Serum Cấp Ẩm B5',
            'slug' => 'serum-cap-am-b5-'.Str::random(5),
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'SRM-'.Str::random(5),
            'variant_name' => '30ml',
            'price' => 320000,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-'.Str::random(5),
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 10,
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'order_code' => 'ORD-REV-'.Str::random(5),
            'customer_id' => $customer->id,
            'receiver' => 'Minh Thư',
            'phone' => '0901234567',
            'address_text' => '10 Nguyễn Huệ, TP.HCM',
            'subtotal' => 320000,
            'grand_total' => 320000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'status' => $voStatus,
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now(),
        ]);

        $vendorOrder = VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-REV-'.Str::random(5),
            'status' => $voStatus,
            'subtotal' => 320000,
            'total' => 320000,
            'commission_amount' => 32000,
        ]);

        $item = OrderItem::query()->create([
            'vendor_order_id' => $vendorOrder->id,
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'sku_code' => $sku->sku_code,
            'unit_price' => 320000,
            'qty' => 1,
            'line_total' => 320000,
            'commission_rate' => 10,
            'commission_amount' => 32000,
        ]);

        return compact('customer', 'vendor', 'product', 'sku', 'order', 'vendorOrder', 'item');
    }

    public function test_customer_can_review_completed_item_once_and_admin_can_toggle_visibility(): void
    {
        $ctx = $this->seedOrderItem('completed');

        // Completed order displays review form
        $this->actingAs($ctx['customer'])
            ->get(route('customer.orders.show', $ctx['order']))
            ->assertOk()
            ->assertSee('Viết đánh giá sản phẩm này');

        // Submit valid review
        $this->actingAs($ctx['customer'])
            ->post(route('customer.order-items.review.store', $ctx['item']), [
                'rating' => 5,
                'comment' => 'Thấm rất nhanh và dịu da!',
            ])
            ->assertRedirect(route('customer.orders.show', $ctx['order']))
            ->assertSessionHas('status');

        $review = Review::query()->where('order_item_id', $ctx['item']->id)->firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertSame('visible', $review->status);

        // Visible on public product detail page
        $this->get(route('catalog.show', $ctx['product']->slug))
            ->assertOk()
            ->assertSee('5,0 / 5 sao')
            ->assertSee('Thấm rất nhanh và dịu da!');

        // Duplicate review rejected
        $this->actingAs($ctx['customer'])
            ->post(route('customer.order-items.review.store', $ctx['item']), [
                'rating' => 4,
                'comment' => 'Gửi lần 2',
            ])
            ->assertRedirect(route('customer.orders.show', $ctx['order']))
            ->assertSessionHas('error');

        $this->assertSame(1, Review::query()->where('order_item_id', $ctx['item']->id)->count());

        // Admin hides review (logs AuditLog, no <svg> in admin reviews page)
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Thấm rất nhanh và dịu da!')
            ->assertDontSee('<svg', false);

        $this->actingAs($admin)
            ->post(route('admin.reviews.toggle', $review))
            ->assertRedirect();

        $this->assertSame('hidden', $review->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'review.hidden',
            'entity_type' => 'review',
            'entity_id' => $review->id,
        ]);

        // Hidden review no longer appears on public product page
        $this->get(route('catalog.show', $ctx['product']->slug))
            ->assertOk()
            ->assertDontSee('Thấm rất nhanh và dịu da!');
    }

    public function test_customer_cannot_review_incomplete_order_or_another_customers_item(): void
    {
        $incomplete = $this->seedOrderItem('shipped');
        $this->actingAs($incomplete['customer'])
            ->post(route('customer.order-items.review.store', $incomplete['item']), [
                'rating' => 5,
                'comment' => 'Chưa hoàn tất',
            ])
            ->assertRedirect(route('customer.orders.show', $incomplete['order']))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reviews', 0);

        $completed = $this->seedOrderItem('completed');
        $stranger = User::factory()->customer()->create();
        $this->actingAs($stranger)
            ->post(route('customer.order-items.review.store', $completed['item']), [
                'rating' => 1,
                'comment' => 'Spam',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }
}

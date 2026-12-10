<?php

namespace Tests\Feature;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewAndWishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_review_an_eligible_order_item_once_and_review_appears_on_product_page(): void
    {
        $buyer = User::factory()->customer()->create();
        $item = $this->orderItem($buyer, 'delivered');
        $product = $item->sku->product;
        $orderUrl = route('customer.orders.show', $item->vendorOrder->order_id);
        $createUrl = route('customer.reviews.create', $item);
        $storeUrl = route('customer.reviews.store', $item);

        $this->actingAs($buyer)->get($orderUrl)->assertOk()->assertSee($createUrl);
        $this->get($createUrl)->assertOk()->assertSee('Gửi đánh giá')->assertSee('3 sao · ★★★☆☆');
        $this->postJson($storeUrl, ['rating' => 6])->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->post($storeUrl, [
            'rating' => 5,
            'comment' => 'Sản phẩm dùng tốt. <b>Đáng mua</b>',
            'customer_id' => $buyer->id + 1,
            'product_id' => $product->id + 1,
            'status' => 'hidden',
        ])->assertRedirect($orderUrl)->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'order_item_id' => $item->id,
            'product_id' => $product->id,
            'customer_id' => $buyer->id,
            'status' => 'visible',
            'rating' => 5,
        ]);
        $this->post($storeUrl, ['rating' => 1])->assertRedirect($orderUrl)->assertSessionHas('error');
        $this->assertDatabaseCount('reviews', 1);
        $this->get($orderUrl)->assertOk()->assertSee('Đã đánh giá')->assertSee('★★★★★')->assertDontSee($createUrl);

        $this->get(route('catalog.show', $product->slug))->assertOk()
            ->assertSee('Đã mua hàng')->assertSee('5,0 / 5 sao')->assertSee('★★★★★')
            ->assertSee('<b>Đáng mua</b>')->assertDontSee('<b>Đáng mua</b>', false);

        $item->review()->update(['status' => 'hidden']);
        $this->get(route('catalog.show', $product->slug))->assertOk()
            ->assertSee('Sản phẩm chưa có đánh giá.')->assertDontSee('Đáng mua');
        $this->post($storeUrl, ['rating' => 4])->assertSessionHas('error');
    }

    public function test_only_customer_who_owns_a_delivered_or_completed_order_item_can_review_it(): void
    {
        $buyer = User::factory()->customer()->create();
        $item = $this->orderItem($buyer, 'shipped');
        $url = route('customer.reviews.store', $item);

        $this->postJson($url, ['rating' => 4])->assertUnauthorized();
        $this->actingAs($buyer)->postJson($url, ['rating' => 4])->assertForbidden();
        $this->get(route('customer.reviews.create', $item))->assertForbidden();

        $item->vendorOrder->update(['status' => 'completed']);
        $this->actingAs(User::factory()->customer()->create())->postJson($url, ['rating' => 4])->assertForbidden();
        $this->actingAs(User::factory()->vendor()->create())->postJson($url, ['rating' => 4])->assertForbidden();
        $this->assertDatabaseCount('reviews', 0);

        $this->actingAs($buyer)->post($url, ['rating' => 4])->assertSessionHas('success');
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_wishlist_add_and_remove_are_idempotent_and_private_to_the_customer(): void
    {
        $customer = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();
        $product = Product::factory()->approved()->create();
        Sku::factory()->for($product)->create();
        $url = route('customer.wishlist.store', $product);
        $index = route('customer.wishlist.index');

        $this->get($index)->assertRedirect(route('login'));
        $this->putJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->vendor()->create())->putJson($url)->assertForbidden();
        $this->actingAs($customer)->get(route('catalog.index'))->assertOk()->assertSee('aria-pressed="false"', false);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->postJson($url, ['_method' => 'PUT'])->assertOk()->assertExactJson(['saved' => true, 'count' => 1]);
        }
        $this->assertDatabaseCount('wishlists', 1);
        $this->get(route('catalog.index'))->assertOk()->assertSee('aria-pressed="true"', false);
        $this->get(route('catalog.show', $product->slug))->assertOk()
            ->assertSee('aria-pressed="true"', false)->assertSee('1 sản phẩm yêu thích');
        $this->get($index)->assertOk()->assertSee($product->name);

        $this->actingAs($other)->get($index)->assertOk()->assertDontSee($product->name);
        $this->deleteJson($url)->assertOk()->assertExactJson(['saved' => false, 'count' => 0]);
        $this->assertDatabaseHas('wishlists', ['user_id' => $customer->id, 'product_id' => $product->id]);

        $product->update(['status' => 'hidden']);
        $this->putJson($url)->assertNotFound();
        $this->actingAs($customer)->get($index)->assertOk()
            ->assertSee('Sản phẩm không còn hiển thị')->assertDontSee($product->name);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->postJson($url, ['_method' => 'DELETE'])->assertOk()->assertExactJson(['saved' => false, 'count' => 0]);
        }
        $this->assertDatabaseCount('wishlists', 0);
    }

    private function orderItem(User $buyer, string $status): OrderItem
    {
        $product = Product::factory()->approved()->create();
        $sku = Sku::factory()->for($product)->create();
        $order = $buyer->orders()->create([
            'order_code' => 'ORD-'.Str::random(16),
            'receiver' => $buyer->name,
            'phone' => '0900000000',
            'address_text' => 'Địa chỉ kiểm thử',
            'subtotal' => 100000,
            'grand_total' => 100000,
            'status' => 'processing',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now(),
        ]);
        $vendorOrder = $order->vendorOrders()->create([
            'vendor_id' => $product->vendor_id,
            'vo_code' => 'VO-'.Str::random(16),
            'status' => $status,
            'subtotal' => 100000,
            'total' => 100000,
        ]);

        return $vendorOrder->items()->create([
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'sku_code' => $sku->sku_code,
            'unit_price' => 100000,
            'qty' => 1,
            'line_total' => 100000,
            'commission_rate' => 10,
            'commission_amount' => 10000,
        ]);
    }
}

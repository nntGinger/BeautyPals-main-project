<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Batch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Ingredient;
use App\Models\IngredientAlias;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class P0PriorityImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private function createSellableProduct(Vendor $vendor, Category $category, ?Brand $brand, string $name, int $price): array
    {
        if (! CommissionRule::query()->whereNull('category_id')->exists()) {
            CommissionRule::query()->create([
                'category_id' => null,
                'effective_from' => '2026-01-01',
                'rate' => '10.00',
                'is_active' => true,
            ]);
        }

        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'brand_id' => $brand?->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => 'Sản phẩm dưỡng da chính hãng.',
            'status' => 'approved',
        ]);

        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'SKU-'.strtoupper(Str::random(6)),
            'variant_name' => '50ml',
            'size' => '50ml',
            'price' => $price,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-'.strtoupper(Str::random(6)),
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 30,
            'qty_on_hand' => 30,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        return compact('product', 'sku');
    }

    public function test_catalog_and_api_search_match_products_by_inci_name_display_name_and_alias(): void
    {
        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Inci Shop '.Str::random(4)]);
        $category = Category::query()->create(['name' => 'Serum', 'slug' => 'serum']);
        $brand = Brand::query()->create(['name' => 'Minimalist', 'slug' => 'minimalist']);

        $matching = $this->createSellableProduct($vendor, $category, $brand, 'Tinh chất phục hồi da sáng mịn', 380000);
        $unrelated = $this->createSellableProduct($vendor, $category, $brand, 'Sữa rửa mặt dịu nhẹ', 220000);

        $ingredient = Ingredient::query()->create([
            'display_name' => 'Niacinamide',
            'inci_name' => 'Nicotinamide',
        ]);
        IngredientAlias::query()->create([
            'ingredient_id' => $ingredient->id,
            'alias' => 'Vitamin B3',
        ]);

        $matching['product']->ingredients()->attach($ingredient->id, ['position' => 1, 'concentration' => 10]);

        foreach (['Niacinamide', 'Nicotinamide', 'Vitamin B3'] as $keyword) {
            $this->getJson('/api/catalog/products?q='.rawurlencode($keyword))
                ->assertOk()
                ->assertJsonPath('total', 1)
                ->assertJsonPath('data.0.id', $matching['product']->id);

            $this->get(route('catalog.index', ['q' => $keyword]))
                ->assertOk()
                ->assertSee($matching['product']->name)
                ->assertDontSee($unrelated['product']->name);
        }

        // Search suggest also finds ingredient by alias
        $this->getJson(route('search.suggest', ['q' => 'Vitamin B3']))
            ->assertOk()
            ->assertJsonPath('ingredients.0.name', 'Niacinamide');
    }

    public function test_buy_now_and_selective_checkout_isolate_selected_skus_and_preserve_remaining_cart(): void
    {
        $customer = User::factory()->customer()->create();
        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Select Shop '.Str::random(4)]);
        $category = Category::query()->create(['name' => 'Dưỡng ẩm', 'slug' => 'duong-am']);

        $oldItem = $this->createSellableProduct($vendor, $category, null, 'Kem dưỡng cũ trong giỏ', 200000);
        $buyNowItem = $this->createSellableProduct($vendor, $category, null, 'Tinh chất mua ngay', 350000);

        $address = Address::query()->create([
            'user_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0901234567',
            'line' => '12 Lê Lợi',
            'ward' => 'Phường Sài Gòn',
            'city' => 'TP. Hồ Chí Minh',
            'is_default' => true,
        ]);

        $voucher = Voucher::query()->create([
            'code' => 'ONLY500K',
            'type' => 'fixed',
            'value' => 50000,
            'min_order' => 500000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 5,
            'used_count' => 0,
            'status' => 'active',
        ]);

        // Customer already has 2x oldItem (400,000 VND) sitting in cart
        $this->actingAs($customer)
            ->post(route('customer.cart.store'), ['sku_id' => $oldItem['sku']->id, 'qty' => 2])
            ->assertRedirect(route('customer.cart.index'));

        // Customer clicks "Mua ngay" on buyNowItem (1x = 350,000 VND)
        $this->actingAs($customer)
            ->post(route('customer.cart.store'), [
                'sku_id' => $buyNowItem['sku']->id,
                'qty' => 1,
                'buy_now' => 1,
            ])
            ->assertRedirect(route('customer.checkout.index', ['sku_ids' => [$buyNowItem['sku']->id]]));

        // Checkout page shows only buyNowItem and preserves notice about remaining cart items
        $this->actingAs($customer)
            ->get(route('customer.checkout.index', ['sku_ids' => [$buyNowItem['sku']->id]]))
            ->assertOk()
            ->assertSee($buyNowItem['product']->name)
            ->assertDontSee($oldItem['product']->name)
            ->assertSee('vẫn được giữ nguyên');

        // Voucher min_order=500k must fail against isolated 350k selection (even though full cart is 750k)
        $this->actingAs($customer)
            ->postJson(route('customer.checkout.voucher-preview'), [
                'voucher_code' => $voucher->code,
                'selected_sku_ids' => [$buyNowItem['sku']->id],
            ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Place order for ONLY buyNowItem
        $this->actingAs($customer)
            ->post(route('customer.checkout.store'), [
                'address_id' => $address->id,
                'idempotency_key' => (string) Str::uuid(),
                'payment_method' => 'cod',
                'selected_sku_ids' => [$buyNowItem['sku']->id],
            ])
            ->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertSame(350000, (int) $order->subtotal);
        $this->assertSame(350000, (int) $order->grand_total);
        $this->assertDatabaseHas('order_items', [
            'sku_id' => $buyNowItem['sku']->id,
            'qty' => 1,
        ]);
        $this->assertDatabaseMissing('order_items', [
            'sku_id' => $oldItem['sku']->id,
        ]);

        // Old item remains untouched in cart_items; checked-out item was removed
        $this->assertDatabaseHas('cart_items', [
            'sku_id' => $oldItem['sku']->id,
            'qty' => 2,
        ]);
        $this->assertDatabaseMissing('cart_items', [
            'sku_id' => $buyNowItem['sku']->id,
        ]);
    }

    public function test_vendor_rejecting_all_vendor_orders_restores_voucher_while_partial_rejection_keeps_it(): void
    {
        $customer = User::factory()->customer()->create();
        $vendorOne = Vendor::factory()->approved()->create(['store_name' => 'Shop One '.Str::random(4)]);
        $vendorTwo = Vendor::factory()->approved()->create(['store_name' => 'Shop Two '.Str::random(4)]);
        $category = Category::query()->create(['name' => 'Chống nắng', 'slug' => 'chong-nang']);

        $itemOne = $this->createSellableProduct($vendorOne, $category, null, 'Kem chống nắng A', 400000);
        $itemTwo = $this->createSellableProduct($vendorTwo, $category, null, 'Kem chống nắng B', 400000);

        $address = Address::query()->create([
            'user_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0909888777',
            'line' => '25 Hai Bà Trưng',
            'ward' => 'Phường Bến Nghé',
            'city' => 'TP. Hồ Chí Minh',
            'is_default' => true,
        ]);

        $singleVoucher = Voucher::query()->create([
            'code' => 'REJECTBACK',
            'type' => 'fixed',
            'value' => 40000,
            'min_order' => 200000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 5,
            'used_count' => 0,
            'status' => 'active',
        ]);

        // Case 1: Single-vendor order rejected by vendor -> parent becomes cancelled -> voucher restored
        $this->actingAs($customer)->post(route('customer.cart.store'), ['sku_id' => $itemOne['sku']->id, 'qty' => 1]);
        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'address_id' => $address->id,
            'idempotency_key' => (string) Str::uuid(),
            'voucher_code' => $singleVoucher->code,
            'payment_method' => 'cod',
        ])->assertRedirect();

        $singleOrder = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $singleVo = $singleOrder->vendorOrders()->firstOrFail();
        $this->assertSame(1, $singleVoucher->fresh()->used_count);

        $this->actingAs($vendorOne->owner)
            ->post(route('vendor.orders.transition', $singleVo), [
                'status' => 'rejected',
                'reason' => 'Hết lô hàng đạt chuẩn kiểm định',
            ])
            ->assertRedirect();

        $this->assertSame('cancelled', $singleOrder->fresh()->status);
        $this->assertSame(0, $singleVoucher->fresh()->used_count);
        $this->assertDatabaseMissing('voucher_redemptions', ['order_id' => $singleOrder->id]);

        // Case 2: Multi-vendor order where only one vendor rejects -> parent is processing -> voucher stays redeemed
        $multiVoucher = Voucher::query()->create([
            'code' => 'MULTISTAY',
            'type' => 'fixed',
            'value' => 50000,
            'min_order' => 500000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 5,
            'used_count' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($customer)->post(route('customer.cart.store'), ['sku_id' => $itemOne['sku']->id, 'qty' => 1]);
        $this->actingAs($customer)->post(route('customer.cart.store'), ['sku_id' => $itemTwo['sku']->id, 'qty' => 1]);
        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'address_id' => $address->id,
            'idempotency_key' => (string) Str::uuid(),
            'voucher_code' => $multiVoucher->code,
            'payment_method' => 'cod',
        ])->assertRedirect();

        $multiOrder = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $vo1 = $multiOrder->vendorOrders()->where('vendor_id', $vendorOne->id)->firstOrFail();
        $vo2 = $multiOrder->vendorOrders()->where('vendor_id', $vendorTwo->id)->firstOrFail();

        $this->actingAs($vendorOne->owner)
            ->post(route('vendor.orders.transition', $vo1), [
                'status' => 'rejected',
                'reason' => 'Tạm ngưng lô hàng này',
            ])
            ->assertRedirect();

        $this->actingAs($vendorTwo->owner)
            ->post(route('vendor.orders.transition', $vo2), [
                'status' => 'confirmed',
            ])
            ->assertRedirect();

        $this->assertSame('processing', $multiOrder->fresh()->status);
        $this->assertSame(1, $multiVoucher->fresh()->used_count);
        $this->assertDatabaseHas('voucher_redemptions', ['order_id' => $multiOrder->id]);
    }

    public function test_catalog_store_and_pdp_render_unified_dual_buttons_and_quick_buy_modal(): void
    {
        $customer = User::factory()->customer()->create();
        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Unified Beauty Store']);
        $category = Category::query()->create(['name' => 'Trang điểm', 'slug' => 'trang-diem']);
        $brand = Brand::query()->create(['name' => 'MAC', 'slug' => 'mac']);
        $item = $this->createSellableProduct($vendor, $category, $brand, 'Son lì MAC Ruby Woo', 580000);

        // Catalog listing uses unified card + quick-buy modal
        $this->actingAs($customer)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('bp-pcard__actions')
            ->assertSee('Thêm vào giỏ')
            ->assertSee('Mua ngay')
            ->assertSee('bp-quick-buy-modal')
            ->assertSee('bp-quickbuy-catalog')
            ->assertSee($item['sku']->sku_code)
            ->assertSee('quick-buy-modal.js');

        // Storefront listing uses unified card + quick-buy modal
        $this->actingAs($customer)
            ->get(route('stores.show', $vendor))
            ->assertOk()
            ->assertSee('bp-pcard__actions')
            ->assertSee('Thêm vào giỏ')
            ->assertSee('Mua ngay')
            ->assertSee('bp-quick-buy-modal')
            ->assertSee('bp-quickbuy-catalog')
            ->assertSee($item['sku']->sku_code)
            ->assertSee('quick-buy-modal.js');

        // Product Detail Page renders both "Thêm vào giỏ" and "Mua ngay"
        $this->actingAs($customer)
            ->get(route('catalog.show', $item['product']->slug))
            ->assertOk()
            ->assertSee('bp-pdp-submit')
            ->assertSee('bp-pdp-buy-now')
            ->assertSee('Thêm vào giỏ')
            ->assertSee('Mua ngay');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchSuggestAndAjaxCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_suggest_returns_only_public_visible_products_brands_and_ingredients(): void
    {
        $vendor = Vendor::factory()->approved()->create();
        $category = Category::query()->create(['name' => 'Serum', 'slug' => 'serum']);
        $brand = Brand::query()->create(['name' => 'Innisfree', 'slug' => 'innisfree']);
        Ingredient::query()->create(['display_name' => 'Niacinamide', 'inci_name' => 'Niacinamide']);

        $visible = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Innisfree Green Tea Serum',
            'slug' => 'innisfree-green-tea-serum',
            'status' => 'approved',
        ]);
        Sku::query()->create([
            'product_id' => $visible->id,
            'sku_code' => 'INN-GTS-01',
            'variant_name' => '80ml',
            'price' => 450000,
            'is_active' => true,
        ]);

        // Draft product must NOT appear in suggestions
        $draft = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Innisfree Secret Draft',
            'slug' => 'innisfree-secret-draft',
            'status' => 'draft',
        ]);
        Sku::query()->create([
            'product_id' => $draft->id,
            'sku_code' => 'INN-DRF-01',
            'variant_name' => '30ml',
            'price' => 200000,
            'is_active' => true,
        ]);

        // Too short (< 2 chars) returns empty
        $this->getJson(route('search.suggest', ['q' => 'i']))
            ->assertOk()
            ->assertExactJson(['products' => [], 'brands' => [], 'ingredients' => []]);

        // Matching brand + visible product only
        $this->getJson(route('search.suggest', ['q' => 'Innisfree']))
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Innisfree Green Tea Serum')
            ->assertJsonPath('brands.0.name', 'Innisfree');

        // Matching ingredient
        $this->getJson(route('search.suggest', ['q' => 'Niac']))
            ->assertOk()
            ->assertJsonPath('ingredients.0.name', 'Niacinamide');
    }

    public function test_ajax_cart_store_returns_json_count_and_catalog_renders_filter_chips(): void
    {
        $customer = User::factory()->customer()->create();
        $vendor = Vendor::factory()->approved()->create();
        $category = Category::query()->create(['name' => 'Kem dưỡng', 'slug' => 'kem-duong']);
        $brand = Brand::query()->create(['name' => 'CeraVe', 'slug' => 'cerave']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'CeraVe Moisturising Cream',
            'slug' => 'cerave-cream',
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'CRV-01',
            'variant_name' => '50ml',
            'price' => 300000,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-CRV-01',
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 10,
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        // JSON add-to-cart (matches browser fetch with X-Requested-With)
        $this->actingAs($customer)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson(route('customer.cart.store'), ['sku_id' => $sku->id, 'qty' => 2])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'cart_count' => 2,
            ]);

        // Catalog renders breadcrumbs + removable active filter chips
        $this->get(route('catalog.index', ['q' => 'CeraVe', 'brand_id' => $brand->id, 'in_stock' => 1]))
            ->assertOk()
            ->assertSee('bp-breadcrumb')
            ->assertSee('bp-filter-chips')
            ->assertSee('Xóa tất cả')
            ->assertSee('Chỉ còn hàng');
    }

    public function test_homepage_renders_dual_action_buttons_quick_buy_modal_and_buy_now_redirects_to_checkout(): void
    {
        $customer = User::factory()->customer()->create();
        $vendor = Vendor::factory()->approved()->create();
        $category = Category::query()->create(['name' => 'Làm sạch', 'slug' => 'lam-sach']);
        $brand = Brand::query()->create(['name' => 'Klairs', 'slug' => 'klairs']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Klairs Gentle Black Deep Cleansing Oil',
            'slug' => 'klairs-gentle-black-oil',
            'status' => 'approved',
        ]);

        $skuSmall = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'KLR-OIL-30',
            'variant_name' => 'Chai mini 30ml',
            'size' => '30ml',
            'price' => 145000,
            'is_active' => true,
        ]);
        $skuFull = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'KLR-OIL-150',
            'variant_name' => 'Chai fullsize 150ml',
            'size' => '150ml',
            'price' => 375000,
            'is_active' => true,
        ]);

        foreach ([$skuSmall, $skuFull] as $sku) {
            Batch::query()->create([
                'sku_id' => $sku->id,
                'batch_no' => 'LOT-'.$sku->sku_code,
                'mfg_date' => now()->subMonth()->toDateString(),
                'exp_date' => now()->addYear()->toDateString(),
                'qty_received' => 25,
                'qty_on_hand' => 25,
                'qty_reserved' => 0,
                'status' => 'active',
            ]);
        }

        // Homepage shows both buttons, variant catalog JSON, modal markup, and JS asset
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Thêm vào giỏ')
            ->assertSee('Mua ngay')
            ->assertSee('bp-quick-buy-modal')
            ->assertSee('bp-quickbuy-catalog')
            ->assertSee('KLR-OIL-30')
            ->assertSee('KLR-OIL-150')
            ->assertSee('quick-buy-modal.js');

        // Submitting "Mua ngay" from the pop-up adds the chosen variant and redirects straight to isolated checkout
        $this->actingAs($customer)
            ->post(route('customer.cart.store'), [
                'sku_id' => $skuFull->id,
                'qty' => 2,
                'buy_now' => 1,
            ])
            ->assertRedirect(route('customer.checkout.index', ['sku_ids' => [$skuFull->id]]));

        $this->assertDatabaseHas('cart_items', [
            'sku_id' => $skuFull->id,
            'qty' => 2,
        ]);
    }
}

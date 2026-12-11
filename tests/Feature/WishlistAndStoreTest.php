<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistAndStoreTest extends TestCase
{
    use RefreshDatabase;

    private function createSellableProduct(Vendor $vendor, string $name, string $slug): Product
    {
        $category = Category::query()->firstOrCreate(['slug' => 'duong-da'], ['name' => 'Dưỡng da']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => $slug,
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => strtoupper($slug),
            'variant_name' => '50ml',
            'price' => 280000,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-'.$sku->id,
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 12,
            'qty_on_hand' => 12,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        return $product;
    }

    public function test_customer_can_toggle_wishlist_via_html_and_json_and_view_page(): void
    {
        $customer = User::factory()->customer()->create();
        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Rose Store']);
        $product = $this->createSellableProduct($vendor, 'Kem Dưỡng Hoa Hồng', 'kem-duong-hoa-hong');

        // JSON add
        $this->actingAs($customer)
            ->postJson(route('customer.wishlist.toggle', $product))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'wishlisted' => true,
                'count' => 1,
            ]);

        $this->actingAs($customer)
            ->get(route('customer.wishlist.index'))
            ->assertOk()
            ->assertSee('Kem Dưỡng Hoa Hồng')
            ->assertSee('Rose Store');

        // HTML untoggle
        $this->actingAs($customer)
            ->from(route('customer.wishlist.index'))
            ->post(route('customer.wishlist.toggle', $product))
            ->assertRedirect(route('customer.wishlist.index'));

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_public_store_page_renders_approved_vendor_and_blocks_unapproved_or_locked(): void
    {
        $approvedVendor = Vendor::factory()->approved()->create(['store_name' => 'Lumina Beauty']);
        $pendingVendor = Vendor::factory()->pending()->create(['store_name' => 'Pending Shop']);
        $lockedOwner = User::factory()->vendor()->locked()->create();
        $lockedVendor = Vendor::factory()->approved()->create([
            'owner_user_id' => $lockedOwner->id,
            'store_name' => 'Locked Shop',
        ]);

        $this->createSellableProduct($approvedVendor, 'Toner Rau Má', 'toner-rau-ma');

        $this->get(route('stores.show', $approvedVendor))
            ->assertOk()
            ->assertSee('Lumina Beauty')
            ->assertSee('Toner Rau Má');

        $this->get(route('stores.show', $pendingVendor))->assertNotFound();
        $this->get(route('stores.show', $lockedVendor))->assertNotFound();
    }
}

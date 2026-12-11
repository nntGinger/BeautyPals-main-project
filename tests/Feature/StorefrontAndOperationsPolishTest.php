<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Models\Address;
use App\Models\Batch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Services\SettlementService;
use App\Support\InventoryDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorefrontAndOperationsPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_pages_enforce_visibility_and_complete_end_to_end_shopping_flow(): void
    {
        CommissionRule::query()->create([
            'category_id' => null,
            'rate' => '10.00',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $category = Category::query()->create(['name' => 'Serum', 'slug' => 'serum']);
        $brand = Brand::query()->create(['name' => 'BeautyLab', 'slug' => 'beautylab']);
        $ingredient = Ingredient::query()->create([
            'inci_name' => 'Niacinamide',
            'display_name' => 'Niacinamide',
        ]);
        $ingredient->aliases()->create(['alias' => 'Vitamin B3']);

        $approvedVendor = Vendor::factory()->approved()->create(['store_name' => 'Glow Official']);
        $pendingVendor = Vendor::factory()->pending()->create(['store_name' => 'Pending Store']);

        $visibleProduct = Product::query()->create([
            'vendor_id' => $approvedVendor->id,
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Tinh Chất Niacinamide Sáng Da',
            'slug' => 'tinh-chat-niacinamide-sang-da',
            'description' => 'Làm sáng da an toàn.',
            'status' => 'approved',
        ]);
        $visibleProduct->ingredients()->attach($ingredient->id, ['position' => 1, 'concentration' => 10]);

        $sku = Sku::query()->create([
            'product_id' => $visibleProduct->id,
            'sku_code' => 'GLOW-NIA-30',
            'variant_name' => 'Chai 30ml',
            'price' => 250000,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-GLOW-01',
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addMonths(6)->toDateString(),
            'qty_received' => 20,
            'qty_on_hand' => 15,
            'qty_reserved' => 3,
            'status' => 'active',
        ]);

        // Expired batch must not count toward displayed available stock.
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-GLOW-EXP',
            'mfg_date' => now()->subYear()->toDateString(),
            'exp_date' => InventoryDate::today(),
            'qty_received' => 50,
            'qty_on_hand' => 50,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        $draftProduct = Product::query()->create([
            'vendor_id' => $approvedVendor->id,
            'category_id' => $category->id,
            'name' => 'Sản phẩm nháp',
            'slug' => 'san-pham-nhap',
            'status' => 'draft',
        ]);
        Sku::query()->create([
            'product_id' => $draftProduct->id,
            'sku_code' => 'DRAFT-01',
            'variant_name' => 'Mặc định',
            'price' => 100000,
            'is_active' => true,
        ]);

        $pendingVendorProduct = Product::query()->create([
            'vendor_id' => $pendingVendor->id,
            'category_id' => $category->id,
            'name' => 'Sản phẩm shop chưa duyệt',
            'slug' => 'san-pham-shop-chua-duyet',
            'status' => 'approved',
        ]);
        Sku::query()->create([
            'product_id' => $pendingVendorProduct->id,
            'sku_code' => 'PEND-01',
            'variant_name' => 'Mặc định',
            'price' => 150000,
            'is_active' => true,
        ]);

        // Guest browses catalog and sees only approved product from approved vendor.
        $this->get(route('catalog.index', ['q' => 'Niacinamide', 'in_stock' => 1]))
            ->assertOk()
            ->assertSee('Tinh Chất Niacinamide Sáng Da')
            ->assertDontSee('Sản phẩm nháp')
            ->assertDontSee('Sản phẩm shop chưa duyệt');

        // Invalid sort redirects cleanly with validation errors.
        $this->get(route('catalog.index', ['sort' => 'invalid_sort']))
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHasErrors('sort');

        // Visibility enforced on product detail page.
        $this->get(route('catalog.show', $visibleProduct->slug))
            ->assertOk()
            ->assertSee('GLOW-NIA-30')
            ->assertSee('Còn 12 sản phẩm')
            ->assertSee('Vitamin B3')
            ->assertSee('Đăng nhập để mua');

        $this->get(route('catalog.show', $draftProduct->slug))->assertNotFound();
        $this->get(route('catalog.show', $pendingVendorProduct->slug))->assertNotFound();

        // Newly registered customer can add to cart, add shipping address inline at checkout, and place COD order.
        $this->post('/register', [
            'name' => 'Khách Mới',
            'email' => 'fresh.customer@beautypals.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect('/customer');

        $this->post(route('customer.cart.store'), ['sku_id' => $sku->id, 'qty' => 2])
            ->assertRedirect(route('customer.cart.index'));

        $this->get(route('customer.checkout.index'))
            ->assertOk()
            ->assertSee('Lưu địa chỉ &amp; Tiếp tục đặt hàng', false);

        $this->post(route('customer.addresses.store'), [
            'receiver' => 'Khách Mới',
            'phone' => '0901234567',
            'line' => '10 Lê Lợi',
            'ward' => 'Phường Bến Thành',
            'district' => 'Quận 1',
            'city' => 'TP. Hồ Chí Minh',
            'is_default' => '1',
            'redirect_to' => 'checkout',
        ])->assertRedirect(route('customer.checkout.index'));

        $address = Address::query()->firstOrFail();

        $this->post(route('customer.checkout.store'), [
            'address_id' => $address->id,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('vendor_orders', [
            'vendor_id' => $approvedVendor->id,
            'subtotal' => 500000,
            'commission_amount' => 50000,
        ]);
    }

    public function test_customer_address_crud_manages_single_default_and_enforces_ownership(): void
    {
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        // Address book form uses post-merger 2-tier fields (no Quận / Huyện) + pre-merger address note.
        $this->actingAs($customerA)->get(route('customer.addresses.index'))
            ->assertOk()
            ->assertSee('Địa chỉ mới:')
            ->assertSee('Địa chỉ trước khi sáp nhập')
            ->assertDontSee('Quận / Huyện');

        // First address automatically becomes default (submitted without district, with pre-merger address).
        $this->actingAs($customerA)->post(route('customer.addresses.store'), [
            'receiver' => 'Nguyễn A',
            'phone' => '0900000011',
            'line' => '1 Đường 1',
            'ward' => 'Phường Sài Gòn',
            'city' => 'TP.HCM',
            'pre_merger_address' => '1 Đường 1, Phường Bến Nghé, Quận 1, TP.HCM',
        ])->assertRedirect(route('customer.addresses.index'));

        $first = Address::query()->where('user_id', $customerA->id)->firstOrFail();
        $this->assertTrue($first->is_default);
        $this->assertSame($customerA->id, (int) $first->default_user_id);
        $this->assertNull($first->district);
        $this->assertSame('1 Đường 1, Phường Bến Nghé, Quận 1, TP.HCM', $first->pre_merger_address);
        $this->assertSame('1 Đường 1, Phường Sài Gòn, TP.HCM', $first->formattedAddress());
        $this->assertSame(
            '1 Đường 1, Phường Sài Gòn, TP.HCM (Trước sáp nhập: 1 Đường 1, Phường Bến Nghé, Quận 1, TP.HCM)',
            $first->fullSnapshot(),
        );

        // Second address marked default replaces first atomically.
        $this->actingAs($customerA)->post(route('customer.addresses.store'), [
            'receiver' => 'Nguyễn A2',
            'phone' => '0900000022',
            'line' => '2 Đường 2',
            'ward' => 'Phường 2',
            'city' => 'TP.HCM',
            'is_default' => '1',
        ])->assertRedirect(route('customer.addresses.index'));

        $second = Address::query()->where('user_id', $customerA->id)->where('id', '!=', $first->id)->firstOrFail();
        $this->assertFalse($first->fresh()->is_default);
        $this->assertNull($first->fresh()->default_user_id);
        $this->assertTrue($second->is_default);

        // Customer B cannot mutate Customer A's address.
        $this->actingAs($customerB)->put(route('customer.addresses.update', $first), [
            'receiver' => 'Hacker',
            'phone' => '0909999999',
            'line' => 'X',
            'ward' => 'X',
            'city' => 'X',
        ])->assertForbidden();
        $this->actingAs($customerB)->post(route('customer.addresses.default', $first))->assertForbidden();
        $this->actingAs($customerB)->delete(route('customer.addresses.destroy', $first))->assertForbidden();

        // Updating and switching default works for owner.
        $this->actingAs($customerA)->put(route('customer.addresses.update', $first), [
            'receiver' => 'Nguyễn A Updated',
            'phone' => '0900000099',
            'line' => '11 Đường 1',
            'ward' => 'Phường Sài Gòn',
            'city' => 'TP.HCM',
            'pre_merger_address' => '11 Đường 1, Phường 1, Quận 1, TP.HCM',
            'is_default' => '1',
        ])->assertRedirect(route('customer.addresses.index'));

        $this->assertTrue($first->fresh()->is_default);
        $this->assertSame('11 Đường 1, Phường 1, Quận 1, TP.HCM', $first->fresh()->pre_merger_address);
        $this->assertFalse($second->fresh()->is_default);

        // Deleting current default promotes the remaining address to default.
        $this->actingAs($customerA)->delete(route('customer.addresses.destroy', $first))
            ->assertRedirect(route('customer.addresses.index'));

        $this->assertDatabaseMissing('addresses', ['id' => $first->id]);
        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_vendor_can_create_inbound_batch_with_validation_and_ownership_checks(): void
    {
        $category = Category::query()->create(['name' => 'Cleanser', 'slug' => 'cleanser']);
        $vendorA = Vendor::factory()->approved()->create();
        $vendorB = Vendor::factory()->approved()->create();

        $productA = Product::query()->create([
            'vendor_id' => $vendorA->id,
            'category_id' => $category->id,
            'name' => 'Sữa Rửa Mặt A',
            'slug' => 'sua-rua-mat-a',
            'status' => 'approved',
        ]);
        $skuA = Sku::query()->create([
            'product_id' => $productA->id,
            'sku_code' => 'SRM-A-100',
            'variant_name' => 'Chai 100ml',
            'price' => 180000,
            'is_active' => true,
        ]);

        $this->actingAs($vendorA->owner)->get(route('vendor.inventory.create'))
            ->assertOk()
            ->assertSee('SRM-A-100');

        $mfg = now('Asia/Ho_Chi_Minh')->subWeek()->toDateString();
        $exp = now('Asia/Ho_Chi_Minh')->addYear()->toDateString();

        $this->actingAs($vendorA->owner)->post(route('vendor.inventory.store'), [
            'sku_id' => $skuA->id,
            'batch_no' => 'LOT-INBOUND-01',
            'mfg_date' => $mfg,
            'exp_date' => $exp,
            'qty_received' => 80,
            'reason' => 'Nhập đợt đầu tháng',
        ])->assertRedirect();

        $batch = Batch::query()->where('batch_no', 'LOT-INBOUND-01')->firstOrFail();
        $this->assertSame(80, $batch->qty_received);
        $this->assertSame(80, $batch->qty_on_hand);
        $this->assertSame(0, $batch->qty_reserved);
        $this->assertSame('active', $batch->status);
        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'type' => 'inbound_purchase',
            'qty' => 80,
            'reason' => 'Nhập đợt đầu tháng',
            'created_by' => $vendorA->owner->id,
        ]);

        // Duplicate batch_no for same SKU is rejected cleanly.
        $this->actingAs($vendorA->owner)->post(route('vendor.inventory.store'), [
            'sku_id' => $skuA->id,
            'batch_no' => 'LOT-INBOUND-01',
            'mfg_date' => $mfg,
            'exp_date' => $exp,
            'qty_received' => 10,
        ])->assertSessionHasErrors('batch_no');

        // Expired exp_date (today) is rejected.
        $this->actingAs($vendorA->owner)->post(route('vendor.inventory.store'), [
            'sku_id' => $skuA->id,
            'batch_no' => 'LOT-INBOUND-EXPIRED',
            'mfg_date' => $mfg,
            'exp_date' => InventoryDate::today(),
            'qty_received' => 10,
        ])->assertSessionHasErrors('exp_date');

        // Vendor B cannot add batch to Vendor A's SKU.
        $this->actingAs($vendorB->owner)->post(route('vendor.inventory.store'), [
            'sku_id' => $skuA->id,
            'batch_no' => 'LOT-CROSS-VENDOR',
            'mfg_date' => $mfg,
            'exp_date' => $exp,
            'qty_received' => 10,
        ])->assertForbidden();
    }

    public function test_auto_complete_and_settlement_respect_open_and_refunded_return_requests(): void
    {
        $vendor = Vendor::factory()->approved()->create();
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();

        $order = Order::query()->create([
            'order_code' => 'ORD-RET-001',
            'customer_id' => $customer->id,
            'receiver' => 'Customer',
            'phone' => '0900000001',
            'address_text' => '123 Nguyễn Huệ',
            'subtotal' => 450000,
            'grand_total' => 450000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'status' => 'processing',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => Carbon::parse('2026-05-01 10:00:00'),
        ]);

        $vendorOrder = VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-RET-001',
            'status' => OrderStatus::DELIVERED->value,
            'subtotal' => 450000,
            'total' => 450000,
            'commission_amount' => 45000,
            'delivered_at' => Carbon::parse('2026-05-02 10:00:00'),
        ]);

        $returnRequest = ReturnRequest::query()->create([
            'vendor_order_id' => $vendorOrder->id,
            'customer_id' => $customer->id,
            'reason' => 'Sản phẩm bị móp vỏ',
            'status' => ReturnStatus::REQUESTED->value,
            'refund_amount' => 0,
        ]);

        // Travel past 7-day cutoff: open return request holds auto-completion.
        $this->travelTo(Carbon::parse('2026-05-12 10:00:00'));
        $this->artisan('orders:complete')->assertSuccessful();
        $this->assertSame(OrderStatus::DELIVERED->value, $vendorOrder->fresh()->status);

        // Once return request is refunded, auto-complete succeeds and settlement deducts refunded amount.
        $returnRequest->update([
            'status' => ReturnStatus::REFUNDED->value,
            'refund_amount' => 200000,
        ]);

        $this->artisan('orders:complete')->assertSuccessful();
        $this->assertSame(OrderStatus::COMPLETED->value, $vendorOrder->fresh()->status);

        $this->actingAs($admin);
        $settlement = app(SettlementService::class)->generate('2026-05-01', '2026-05-31')->sole()->fresh();

        $this->assertSame(450000, $settlement->gross_sales);
        $this->assertSame(45000, $settlement->commission_total);
        $this->assertSame(200000, $settlement->refund_total);
        $this->assertSame(205000, $settlement->net_payable);
        $this->assertSame(205000, $settlement->net_payout);

        $line = $settlement->lines()->sole();
        $this->assertSame(200000, $line->refund);
        $this->assertSame(205000, $line->net);

        // A completed order that still has an open return request is excluded from settlement generation.
        $order2 = Order::query()->create([
            'order_code' => 'ORD-RET-002',
            'customer_id' => $customer->id,
            'receiver' => 'Customer',
            'phone' => '0900000001',
            'address_text' => '123 Nguyễn Huệ',
            'subtotal' => 300000,
            'grand_total' => 300000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'status' => 'completed',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => Carbon::parse('2026-05-10 10:00:00'),
        ]);
        $vendorOrder2 = VendorOrder::query()->create([
            'order_id' => $order2->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-RET-002',
            'status' => OrderStatus::COMPLETED->value,
            'subtotal' => 300000,
            'total' => 300000,
            'commission_amount' => 30000,
            'completed_at' => Carbon::parse('2026-05-15 10:00:00'),
        ]);
        ReturnRequest::query()->create([
            'vendor_order_id' => $vendorOrder2->id,
            'customer_id' => $customer->id,
            'reason' => 'Đang khiếu nại',
            'status' => ReturnStatus::INSPECTED->value,
            'refund_amount' => 0,
        ]);

        $this->assertTrue(app(SettlementService::class)->generate('2026-05-01', '2026-05-31')->isEmpty());
        $this->assertDatabaseMissing('settlement_lines', ['vendor_order_id' => $vendorOrder2->id]);
    }

    public function test_custom_404_error_page_renders_cleanly(): void
    {
        $this->get('/duong-dan-khong-ton-tai-uat')
            ->assertNotFound()
            ->assertSee('HTTP 404')
            ->assertSee('Khám phá sản phẩm');
    }

    public function test_ui_ux_fixes_render_single_footer_vendor_links_header_badges_and_single_login_error(): void
    {
        // Guest sees single app-footer and Vendor registration link across home, login, and register.
        $home = $this->get('/')->assertOk();
        $home->assertSee('app-footer')
            ->assertDontSee('page-footer')
            ->assertSee(route('vendor.register.form'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('vendor.register.form'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('vendor.register.form'));

        // Failed login renders only a single flash-error block (no duplicate global flash error).
        $loginFailHtml = $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login'), ['email' => 'missing@beautypals.test', 'password' => 'wrong'])
            ->getContent();
        $this->assertSame(1, substr_count((string) $loginFailHtml, 'class="flash-error"'));

        // Customer sees live unread notification count and cart item count badges in header.
        $customer = User::factory()->customer()->create();
        $vendor = Vendor::factory()->approved()->create();
        $category = Category::query()->create(['name' => 'Toner', 'slug' => 'toner']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Toner Dịu Nhẹ',
            'slug' => 'toner-diu-nhe',
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'TNR-01',
            'variant_name' => '200ml',
            'price' => 220000,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-TNR-01',
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 10,
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        $customer->userNotifications()->create([
            'type' => 'order_status_updated',
            'data' => ['title' => 'Đơn mới', 'message' => 'Đơn hàng đã xác nhận.'],
        ]);

        $this->actingAs($customer)->post(route('customer.cart.store'), ['sku_id' => $sku->id, 'qty' => 3])
            ->assertRedirect(route('customer.cart.index'));

        $this->actingAs($customer)->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="1 thông báo chưa đọc"', false)
            ->assertSee('aria-label="3 sản phẩm trong giỏ"', false);
    }

    public function test_customer_profile_page_displays_summary_and_updates_info_and_password_safely(): void
    {
        $customer = User::factory()->customer()->create([
            'name' => 'Nguyễn Thu Hà',
            'email' => 'thuha@beautypals.test',
            'phone' => '0901112222',
            'password' => 'OldPass123!',
        ]);

        Address::query()->create([
            'user_id' => $customer->id,
            'receiver' => 'Nguyễn Thu Hà',
            'phone' => '0901112222',
            'line' => '12 Lê Lợi',
            'ward' => 'Phường Bến Nghé',
            'district' => 'Quận 1',
            'city' => 'TP. Hồ Chí Minh',
            'is_default' => true,
            'default_user_id' => $customer->id,
        ]);

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Thông tin cá nhân')
            ->assertSee('Bảo mật &amp; Đổi mật khẩu', false)
            ->assertSee('12 Lê Lợi')
            ->assertSee('thuha@beautypals.test');

        // Update name + phone; injected privileged fields must be ignored.
        $this->actingAs($customer)
            ->put(route('customer.profile.update'), [
                'name' => 'Nguyễn Thu Hà (Updated)',
                'phone' => '0909888777',
                'role' => 'admin',
                'status' => 'locked',
                'email' => 'hacked@beautypals.test',
            ])
            ->assertRedirect(route('customer.dashboard'));

        $customer->refresh();
        $this->assertSame('Nguyễn Thu Hà (Updated)', $customer->name);
        $this->assertSame('0909888777', $customer->phone);
        $this->assertSame('customer', $customer->role);
        $this->assertSame('active', $customer->status);
        $this->assertSame('thuha@beautypals.test', $customer->email);

        // Wrong current password rejected
        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'WrongPass999!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertSessionHasErrors('current_password', null, 'passwordUpdate');

        // Correct current password updates hash
        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'OldPass123!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertRedirect(route('customer.dashboard'));

        $customer->refresh();
        $this->assertTrue(Hash::check('NewPass123!', $customer->password));
    }

    public function test_homepage_redesign_and_footer_policy_strip_placement(): void
    {
        $parentCategory = Category::query()->create(['name' => 'Chăm sóc da mặt', 'slug' => 'cham-soc-da-mat']);
        $leafCategory = Category::query()->create([
            'name' => 'Serum & Tinh chất',
            'slug' => 'serum-tinh-chat',
            'parent_id' => $parentCategory->id,
        ]);
        $brand = Brand::query()->create(['name' => 'Innisfree', 'slug' => 'innisfree']);
        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Rose Atelier Store']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $leafCategory->id,
            'brand_id' => $brand->id,
            'name' => 'Serum Trà Xanh Cấp Ẩm',
            'slug' => 'serum-tra-xanh-cap-am',
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'SRM-GRT-01',
            'variant_name' => '80ml',
            'price' => 450000,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-SRM-01',
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 15,
            'qty_on_hand' => 15,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        // 1. Homepage renders live products, categories, brands, vendors & footer policy strip, never Sellzy.
        $homeHtml = (string) $this->get('/')
            ->assertOk()
            ->assertSee('BeautyPals')
            ->assertDontSee('Sellzy')
            ->assertDontSee('Sàn đa nhà bán')
            ->assertDontSee('Trở thành nhà bán')
            ->assertDontSee('Georgia')
            ->assertSee('Be Vietnam Pro')
            ->assertSee('bp-sf-search')
            ->assertSee('Khám phá danh mục')
            ->assertSee('bp-hero-slider')
            ->assertSee('bp-notched')
            ->assertSee('bp-tabbed-products')
            ->assertSee('app-footer__dark')
            ->assertSee('images/brands/innisfree.png')
            ->assertSee('bp-home-brands-marquee')
            ->assertSee('Serum Trà Xanh Cấp Ẩm')
            ->assertSee('Serum &amp; Tinh chất', false)
            ->assertSee('Innisfree')
            ->assertSee('Rose Atelier Store')
            ->assertSee('Chính hãng kiểm duyệt')
            ->assertSee('Xuất kho chuẩn FEFO')
            ->assertSee('Đổi trả trong 7 ngày')
            ->assertSee('Thanh toán an toàn')
            ->getContent();

        $this->assertSame(1, substr_count($homeHtml, 'class="bp-trust-grid"'));
        $this->assertGreaterThan(strpos($homeHtml, '<footer class="app-footer">'), strpos($homeHtml, 'class="bp-trust-grid"'));

        // 2. Product detail keeps policy strip strictly inside website footer (not inside main body).
        $productHtml = (string) $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Serum Trà Xanh Cấp Ẩm')
            ->getContent();

        $this->assertSame(1, substr_count($productHtml, 'class="bp-trust-grid"'));
        $this->assertGreaterThan(strpos($productHtml, '<footer class="app-footer">'), strpos($productHtml, 'class="bp-trust-grid"'));

        // 3. Order detail keeps policy strip strictly inside website footer (not inside main body).
        $customer = User::factory()->customer()->create();
        $order = Order::query()->create([
            'order_code' => 'ORD-HOME-001',
            'customer_id' => $customer->id,
            'receiver' => 'Minh Anh',
            'phone' => '0901234567',
            'address_text' => '10 Nguyễn Huệ, Quận 1, TP.HCM',
            'subtotal' => 450000,
            'grand_total' => 450000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => OrderStatus::PENDING->value,
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now(),
        ]);
        VendorOrder::query()->create([
            'order_id' => $order->id,
            'vendor_id' => $vendor->id,
            'vo_code' => 'VO-HOME-001',
            'status' => OrderStatus::PENDING->value,
            'subtotal' => 450000,
            'total' => 450000,
            'commission_amount' => 45000,
        ]);

        $orderHtml = (string) $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($orderHtml, 'class="bp-trust-grid"'));
        $this->assertGreaterThan(strpos($orderHtml, '<footer class="app-footer">'), strpos($orderHtml, 'class="bp-trust-grid"'));

        // 4. Admin area uses compact footer without storefront policy strip or inline SVG.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('class="bp-trust-grid"', false)
            ->assertDontSee('<svg', false);
    }
}

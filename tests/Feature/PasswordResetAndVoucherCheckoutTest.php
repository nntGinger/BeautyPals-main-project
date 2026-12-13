<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Batch;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetAndVoucherCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function seedCartForCustomer(User $customer, int $price = 400000, int $qty = 1): array
    {
        CommissionRule::query()->firstOrCreate(
            ['category_id' => null, 'effective_from' => '2026-01-01'],
            ['rate' => '10.00', 'is_active' => true]
        );

        $vendor = Vendor::factory()->approved()->create(['store_name' => 'Shop '.Str::random(5)]);
        $category = Category::query()->firstOrCreate(['slug' => 'serum-test'], ['name' => 'Serum']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Tinh chất dưỡng ẩm '.Str::random(4),
            'slug' => 'tinh-chat-'.Str::random(6),
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'SKU-'.Str::random(6),
            'variant_name' => '50ml',
            'price' => $price,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-'.Str::random(6),
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 20,
            'qty_on_hand' => 20,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        $address = Address::query()->create([
            'user_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0901234567',
            'line' => '10 Nguyễn Huệ',
            'ward' => 'Phường Sài Gòn',
            'city' => 'TP.HCM',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('customer.cart.store'), ['sku_id' => $sku->id, 'qty' => $qty])
            ->assertRedirect(route('customer.cart.index'));

        return compact('vendor', 'product', 'sku', 'address');
    }

    public function test_guest_can_request_and_complete_password_reset(): void
    {
        $user = User::factory()->customer()->create([
            'email' => 'resetme@beautypals.test',
            'password' => 'OldPassword123!',
        ]);

        $this->get(route('password.request'))->assertOk()->assertSee('Quên mật khẩu');

        $this->post(route('password.email'), ['email' => 'resetme@beautypals.test'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Đặt lại mật khẩu mới');

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'BrandNewPass123!',
            'password_confirmation' => 'BrandNewPass123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('BrandNewPass123!', $user->fresh()->password));
    }

    public function test_voucher_validation_checkout_redemption_and_cancellation_restore(): void
    {
        $customer = User::factory()->customer()->create();
        $ctx = $this->seedCartForCustomer($customer, 600000, 1);

        $voucher = Voucher::query()->create([
            'code' => 'BEAUTY10',
            'type' => 'percent',
            'value' => 10,
            'max_discount' => 50000,
            'min_order' => 300000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 2,
            'used_count' => 0,
            'status' => 'active',
        ]);

        $expired = Voucher::query()->create([
            'code' => 'EXPIRED99',
            'type' => 'fixed',
            'value' => 50000,
            'min_order' => 0,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
            'usage_limit' => 10,
            'used_count' => 0,
            'status' => 'active',
        ]);

        // Preview valid voucher (10% of 600k = 60k, capped at 50k -> grand_total 550k)
        $this->actingAs($customer)
            ->postJson(route('customer.checkout.voucher-preview'), ['voucher_code' => 'beauty10'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'code' => 'BEAUTY10',
                'discount' => 50000,
                'grand_total' => 550000,
            ]);

        // Preview expired voucher fails cleanly
        $this->actingAs($customer)
            ->postJson(route('customer.checkout.voucher-preview'), ['voucher_code' => $expired->code])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Place order with BEAUTY10
        $this->actingAs($customer)
            ->post(route('customer.checkout.store'), [
                'address_id' => $ctx['address']->id,
                'idempotency_key' => (string) Str::uuid(),
                'voucher_code' => 'BEAUTY10',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertSame(600000, $order->subtotal);
        $this->assertSame(50000, $order->discount_total);
        $this->assertSame(550000, $order->grand_total);
        $this->assertSame($voucher->id, $order->voucher_id);
        // Platform-funded: vendor_order subtotal/total stays intact
        $this->assertSame(0, $order->vendorOrders()->firstOrFail()->discount);
        $this->assertSame(600000, $order->vendorOrders()->firstOrFail()->total);
        $this->assertSame(1, $voucher->fresh()->used_count);

        // Reusing the same voucher by same customer is rejected while redemption exists
        $this->actingAs($customer)->post(route('customer.cart.store'), ['sku_id' => $ctx['sku']->id, 'qty' => 1]);
        $this->actingAs($customer)
            ->postJson(route('customer.checkout.voucher-preview'), ['voucher_code' => 'BEAUTY10'])
            ->assertStatus(422);

        // Cancelling full order restores voucher usage_count and removes redemption
        $this->actingAs($customer)
            ->post(route('customer.orders.cancel', $order), ['reason' => 'Đổi ý'])
            ->assertRedirect(route('customer.orders.show', $order));

        $this->assertSame(0, $voucher->fresh()->used_count);
        $this->assertDatabaseMissing('voucher_redemptions', ['order_id' => $order->id]);

        // Customer can now apply BEAUTY10 again
        $this->actingAs($customer)
            ->postJson(route('customer.checkout.voucher-preview'), ['voucher_code' => 'BEAUTY10'])
            ->assertOk()
            ->assertJson(['ok' => true, 'discount' => 50000]);
    }

    public function test_customer_can_checkout_with_simulated_online_payment_gateway(): void
    {
        $customer = User::factory()->customer()->create();
        $ctx = $this->seedCartForCustomer($customer, 350000, 1);

        $response = $this->actingAs($customer)
            ->post(route('customer.checkout.store'), [
                'address_id' => $ctx['address']->id,
                'idempotency_key' => (string) Str::uuid(),
                'payment_method' => 'mock_gateway',
            ]);

        $order = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $payment = Payment::query()->where('order_id', $order->id)->where('method', 'mock_gateway')->firstOrFail();

        $this->assertSame('mock_gateway', $order->payment_method);
        $this->assertSame(350000, (int) $payment->amount);
        $response->assertRedirect(route('customer.payments.gateway', $payment));
    }

    public function test_customer_can_stack_one_freeship_and_one_product_voucher_and_restore_both_on_cancel(): void
    {
        $customer = User::factory()->customer()->create();
        $ctx = $this->seedCartForCustomer($customer, 500000, 1);

        $productVoucher = Voucher::query()->create([
            'code' => 'BEAUTY10',
            'type' => 'percent',
            'value' => 10,
            'max_discount' => 100000,
            'min_order' => 300000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 10,
            'used_count' => 0,
            'status' => 'active',
        ]);

        $freeshipVoucher = Voucher::query()->create([
            'code' => 'FREESHIP30K',
            'type' => 'fixed',
            'value' => 30000,
            'max_discount' => 30000,
            'min_order' => 100000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 10,
            'used_count' => 0,
            'status' => 'active',
        ]);

        // Checkout page displays both voucher lists.
        $this->actingAs($customer)
            ->get(route('customer.checkout.index'))
            ->assertOk()
            ->assertSee('Mã Freeship')
            ->assertSee('Mã giảm giá sản phẩm')
            ->assertSee('FREESHIP30K')
            ->assertSee('BEAUTY10');

        // Preview stacked vouchers: 10% of 500k (50k) + 30k freeship = 80k discount -> 420k grand_total.
        $this->actingAs($customer)
            ->postJson(route('customer.checkout.voucher-preview'), [
                'voucher_code' => 'BEAUTY10',
                'freeship_voucher_code' => 'FREESHIP30K',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'product_discount' => 50000,
                'freeship_discount' => 30000,
                'discount' => 80000,
                'grand_total' => 420000,
            ]);

        // Place order with both vouchers.
        $this->actingAs($customer)
            ->post(route('customer.checkout.store'), [
                'address_id' => $ctx['address']->id,
                'idempotency_key' => (string) Str::uuid(),
                'voucher_code' => 'BEAUTY10',
                'freeship_voucher_code' => 'FREESHIP30K',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertSame(80000, (int) $order->discount_total);
        $this->assertSame(420000, (int) $order->grand_total);
        $this->assertSame(1, (int) $productVoucher->fresh()->used_count);
        $this->assertSame(1, (int) $freeshipVoucher->fresh()->used_count);
        $this->assertDatabaseCount('voucher_redemptions', 2);

        // Cancelling full order restores both vouchers.
        $this->actingAs($customer)
            ->post(route('customer.orders.cancel', $order), ['reason' => 'Đổi ý'])
            ->assertRedirect(route('customer.orders.show', $order));

        $this->assertSame(0, (int) $productVoucher->fresh()->used_count);
        $this->assertSame(0, (int) $freeshipVoucher->fresh()->used_count);
        $this->assertDatabaseCount('voucher_redemptions', 0);
    }
}

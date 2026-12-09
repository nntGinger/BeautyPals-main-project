<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Batch;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class Fe2AuthProfileAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_lockout_countdown_blocks_after_five_failures_even_with_correct_password(): void
    {
        $this->freezeTime();
        $user = User::factory()->customer()->create([
            'email' => 'fe2-lockout@beautypals.test',
            'password' => 'CorrectPass123!',
        ]);

        // Attempts 1..4 report 4 -> 1 remaining attempts.
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'WrongPass999!',
            ])->assertSessionHasErrors('email');

            $expectedRemaining = 5 - $attempt;
            $this->assertStringContainsString("còn {$expectedRemaining} lần", session('errors')->first('email'));
        }

        // 5th failure triggers 15:00 server countdown.
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'WrongPass999!',
        ])->assertSessionHasErrors('email');

        $this->get(route('login'))
            ->assertOk()
            ->assertViewHas('lockoutSeconds', 900)
            ->assertSee('data-login-countdown="900"', false)
            ->assertSee('15:00');

        // Correct password is still blocked while waiting.
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'CorrectPass123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_fe2_01_forgot_and_reset_password_full_flow_with_real_token_and_validation(): void
    {
        Notification::fake();

        $user = User::factory()->customer()->create([
            'email' => 'fe2-reset@beautypals.test',
            'password' => 'InitialPass123!',
        ]);

        // 1. Login page includes visible link to Forgot Password.
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'))
            ->assertSee('Quên mật khẩu?');

        // 2. Forgot password form renders 200 and avoids duplicate error blocks on invalid input.
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Quên mật khẩu');

        $invalidForgotHtml = (string) $this->followingRedirects()
            ->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'not-an-email'])
            ->getContent();
        $this->assertSame(0, substr_count($invalidForgotHtml, 'class="flash-error"'));
        $this->assertSame(1, substr_count($invalidForgotHtml, 'Địa chỉ email không đúng định dạng.'));

        // 3. Requesting reset link with mixed-case/padded email dispatches ResetPassword notification AND exposes direct button in local/testing log mailer.
        $forgotResponse = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => '  FE2-RESET@BeautyPals.TEST  ']);

        $forgotResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status')
            ->assertSessionHas('demo_reset_url');

        $demoResetUrl = (string) session('demo_reset_url');

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken): bool {
            $capturedToken = $notification->token;

            return is_string($capturedToken) && $capturedToken !== '';
        });
        $this->assertNotNull($capturedToken);
        $this->assertSame(route('password.reset', ['token' => $capturedToken, 'email' => $user->email]), $demoResetUrl);

        // 3b. Following redirect renders the clickable button directly on /forgot-password (no log file needed).
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Đặt lại mật khẩu ngay →');

        // 3c. Unknown email must NOT expose any reset button.
        $this->post(route('password.email'), ['email' => 'unknown-user@beautypals.test'])
            ->assertRedirect()
            ->assertSessionMissing('demo_reset_url');

        // 4. Clicking the direct button URL renders 200 with email prefilled and new-password inputs.
        $this->get($demoResetUrl)
            ->assertOk()
            ->assertSee('Đặt lại mật khẩu mới')
            ->assertSee($user->email)
            ->assertSee('autocomplete="new-password"', false);

        // 5. Invalid token is rejected cleanly with single inline error.
        $badTokenHtml = (string) $this->followingRedirects()
            ->from(route('password.reset', ['token' => 'wrong-token', 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => 'wrong-token',
                'email' => $user->email,
                'password' => 'ResetPass123!',
                'password_confirmation' => 'ResetPass123!',
            ])
            ->getContent();
        $this->assertSame(0, substr_count($badTokenHtml, 'class="flash-error"'));
        $this->assertStringContainsString('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.', $badTokenHtml);

        // 6. Simulate prior 5-attempt lockout on login, then reset with valid token -> lockout cleared & login works immediately.
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'BadPass!']);
        }

        $this->post(route('password.store'), [
            'token' => $capturedToken,
            'email' => '  FE2-RESET@BeautyPals.TEST ',
            'password' => 'ResetPass123!',
            'password_confirmation' => 'ResetPass123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('ResetPass123!', $user->fresh()->password));

        // 7. Token cannot be reused a second time.
        $this->post(route('password.store'), [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'AnotherPass123!',
            'password_confirmation' => 'AnotherPass123!',
        ])->assertSessionHasErrors('email');

        // 8. Can immediately log in with new password (old password fails).
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'InitialPass123!',
        ])->assertSessionHasErrors('email');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'ResetPass123!',
        ])->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_fe2_02_customer_area_exposes_profile_and_change_password_flows(): void
    {
        $customer = User::factory()->customer()->create([
            'name' => 'Trần Minh Châu',
            'email' => 'fe2-profile@beautypals.test',
            'phone' => '0901234567',
            'password' => 'CurrentPass123!',
        ]);

        // Both /customer and /customer/profile render Profile + Change Password sections and top nav link.
        foreach ([route('customer.dashboard'), route('customer.profile.show')] as $url) {
            $this->actingAs($customer)
                ->get($url)
                ->assertOk()
                ->assertSee('Hồ sơ cá nhân')
                ->assertSee('Thông tin cá nhân')
                ->assertSee('Bảo mật &amp; Đổi mật khẩu', false)
                ->assertSee(route('customer.profile.update'))
                ->assertSee(route('customer.profile.password'));
        }

        // Invalid phone rejected in default error bag.
        $this->actingAs($customer)
            ->from(route('customer.dashboard'))
            ->put(route('customer.profile.update'), [
                'name' => 'Trần Minh Châu',
                'phone' => 'abc',
            ])
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHasErrors('phone');

        // Valid profile update persists trimmed values and ignores privileged fields.
        $this->actingAs($customer)
            ->put(route('customer.profile.update'), [
                'name' => '  Trần Minh Châu Mới  ',
                'phone' => ' 0912345678 ',
                'email' => 'attacker@beautypals.test',
                'role' => 'admin',
            ])
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHas('status');

        $customer->refresh();
        $this->assertSame('Trần Minh Châu Mới', $customer->name);
        $this->assertSame('0912345678', $customer->phone);
        $this->assertSame('fe2-profile@beautypals.test', $customer->email);
        $this->assertSame('customer', $customer->role);

        // Wrong current password or short/mismatched new password rejected in passwordUpdate bag.
        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'WrongCurrent123!',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertSessionHasErrors('current_password', null, 'passwordUpdate');

        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'CurrentPass123!',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors('password', null, 'passwordUpdate');

        // Valid password change updates hash, rotates session, and allows fresh login with new password.
        $oldSessionId = session()->getId();
        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'CurrentPass123!',
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHas('status');

        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertTrue(Hash::check('NewSecret123!', $customer->fresh()->password));

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'NewSecret123!',
        ])->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_fe2_03_post_merger_address_allows_empty_district_and_saves_pre_merger_address_end_to_end(): void
    {
        if (! CommissionRule::query()->whereNull('category_id')->exists()) {
            CommissionRule::query()->create([
                'category_id' => null,
                'rate' => '10.00',
                'effective_from' => '2026-01-01',
                'is_active' => true,
            ]);
        }

        $customer = User::factory()->customer()->create();

        // 1. Address book page shows post-merger inputs (no required Quận/Huyện) + pre_merger_address field.
        $this->actingAs($customer)
            ->get(route('customer.addresses.index'))
            ->assertOk()
            ->assertSee('Địa chỉ mới:')
            ->assertSee('name="pre_merger_address"', false)
            ->assertSee('Địa chỉ trước khi sáp nhập (không bắt buộc)')
            ->assertDontSee('Quận / Huyện');

        // 2. Submitting with district explicitly empty string succeeds and stores null district + pre_merger_address.
        $this->actingAs($customer)
            ->post(route('customer.addresses.store'), [
                'receiver' => 'Nguyễn An',
                'phone' => '0901122334',
                'line' => '123 Nguyễn Huệ',
                'ward' => 'Phường Sài Gòn',
                'district' => '',
                'city' => 'TP. Hồ Chí Minh',
                'pre_merger_address' => '123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh',
            ])
            ->assertRedirect(route('customer.addresses.index'))
            ->assertSessionHasNoErrors();

        $addr1 = Address::query()->where('user_id', $customer->id)->firstOrFail();
        $this->assertNull($addr1->district);
        $this->assertSame('123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh', $addr1->pre_merger_address);
        $this->assertSame('123 Nguyễn Huệ, Phường Sài Gòn, TP. Hồ Chí Minh', $addr1->formattedAddress());

        // 3. Submitting with district omitted AND pre_merger_address blank also succeeds.
        $this->actingAs($customer)
            ->post(route('customer.addresses.store'), [
                'receiver' => 'Nguyễn Bình',
                'phone' => '0902233445',
                'line' => '45 Lê Lợi',
                'ward' => 'Phường Bến Thành',
                'city' => 'TP. Hồ Chí Minh',
                'pre_merger_address' => '',
            ])
            ->assertRedirect(route('customer.addresses.index'))
            ->assertSessionHasNoErrors();

        $addr2 = Address::query()->where('user_id', $customer->id)->where('id', '!=', $addr1->id)->firstOrFail();
        $this->assertNull($addr2->district);
        $this->assertNull($addr2->pre_merger_address);

        // 4. Editing address without district updates pre_merger_address cleanly.
        $this->actingAs($customer)
            ->put(route('customer.addresses.update', $addr2), [
                'receiver' => 'Nguyễn Bình',
                'phone' => '0902233445',
                'line' => '45 Lê Lợi',
                'ward' => 'Phường Bến Thành',
                'city' => 'TP. Hồ Chí Minh',
                'pre_merger_address' => '45 Lê Lợi, Phường Bến Thành, Quận 1, TP. Hồ Chí Minh',
            ])
            ->assertRedirect(route('customer.addresses.index'))
            ->assertSessionHasNoErrors();
        $this->assertSame('45 Lê Lợi, Phường Bến Thành, Quận 1, TP. Hồ Chí Minh', $addr2->fresh()->pre_merger_address);

        // 5. Checkout displays both new address and pre_merger_address and persists fullSnapshot into order.
        $vendor = Vendor::factory()->approved()->create();
        $category = Category::query()->create(['name' => 'Toner FE2', 'slug' => 'toner-fe2']);
        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Toner Cấp Ẩm FE2',
            'slug' => 'toner-cap-am-fe2',
            'status' => 'approved',
        ]);
        $sku = Sku::query()->create([
            'product_id' => $product->id,
            'sku_code' => 'FE2-TNR-01',
            'variant_name' => '150ml',
            'price' => 240000,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'sku_id' => $sku->id,
            'batch_no' => 'LOT-FE2-01',
            'mfg_date' => now()->subMonth()->toDateString(),
            'exp_date' => now()->addYear()->toDateString(),
            'qty_received' => 10,
            'qty_on_hand' => 10,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($customer)
            ->post(route('customer.cart.store'), ['sku_id' => $sku->id, 'qty' => 1])
            ->assertRedirect(route('customer.cart.index'));

        $this->actingAs($customer)
            ->get(route('customer.checkout.index'))
            ->assertOk()
            ->assertSee('123 Nguyễn Huệ, Phường Sài Gòn, TP. Hồ Chí Minh')
            ->assertSee('Địa chỉ trước khi sáp nhập: 123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh');

        $this->actingAs($customer)
            ->post(route('customer.checkout.store'), [
                'address_id' => $addr1->id,
                'idempotency_key' => (string) Str::uuid(),
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertSame(
            '123 Nguyễn Huệ, Phường Sài Gòn, TP. Hồ Chí Minh (Trước sáp nhập: 123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh)',
            $order->address_text
        );
    }
}

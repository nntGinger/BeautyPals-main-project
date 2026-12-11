<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerAccountAndAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_reset_customer_password_with_a_single_use_email_link(): void
    {
        Notification::fake();
        $customer = User::factory()->customer()->create();
        $vendor = User::factory()->vendor()->create();
        $this->get(route('login'))->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee('Gửi liên kết');

        $form = route('password.request');
        $post = route('password.email');
        $this->post($post, ['email' => strtoupper($customer->email)])->assertRedirect($form);
        $notice = session('status');
        $this->assertNotEmpty($notice);
        $this->post($post, ['email' => $vendor->email])->assertSessionHas('status', $notice);
        $this->post($post, ['email' => 'missing-customer@beautypals.test'])->assertSessionHas('status', $notice);
        $this->post($post, ['email' => $customer->email])->assertSessionHas('status', $notice);
        Notification::assertSentTimes(ResetPassword::class, 1);
        Notification::assertNotSentTo($vendor, ResetPassword::class);
        $notification = Notification::sent($customer, ResetPassword::class)->sole();
        $resetUrl = route('password.reset', ['token' => $notification->token, 'email' => $customer->email]);
        $this->assertSame(rtrim(config('app.url'), '/').parse_url($resetUrl, PHP_URL_PATH).'?'.parse_url($resetUrl, PHP_URL_QUERY),
            $notification->toMail($customer)->actionUrl);
        $this->get($resetUrl)->assertOk()->assertSee('Đặt lại mật khẩu');

        $payload = [
            'token' => $notification->token,
            'email' => $customer->email,
            'password' => 'NewCustomerPassword!',
            'password_confirmation' => 'NewCustomerPassword!',
        ];
        $this->from($resetUrl)->post(route('password.update'), [...$payload, 'password_confirmation' => 'Mismatch!'])
            ->assertRedirect($resetUrl)->assertSessionHasErrors('password');
        $this->assertNull(session()->getOldInput('token'));
        $this->post(route('password.update'), $payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($payload['password'], $customer->fresh()->password));
        $this->get($resetUrl)->assertRedirect($form)->assertSessionHas('error');
        $this->post(route('password.update'), $payload)->assertRedirect($form)->assertSessionHas('error');
        $this->post(route('login'), ['email' => $customer->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $customer->email, 'password' => $payload['password']])->assertRedirect('/customer');
    }

    public function test_expired_link_cannot_be_used_to_reset_password(): void
    {
        $customer = User::factory()->customer()->create();
        $token = Password::createToken($customer);
        DB::table('password_reset_tokens')->where('email', $customer->email)->update(['created_at' => now()->subHours(2)]);
        $this->get(route('password.reset', ['token' => $token, 'email' => $customer->email]))
            ->assertRedirect(route('password.request'))->assertSessionHas('error');
        $this->post(route('password.update'), [
            'email' => $customer->email,
            'token' => $token,
            'password' => 'LaterPassword!',
            'password_confirmation' => 'LaterPassword!',
        ])->assertRedirect(route('password.request'))->assertSessionHas('error');
        $this->assertTrue(Hash::check('password', $customer->fresh()->password));
    }

    public function test_customer_can_update_profile_and_change_password_after_confirming_current_password(): void
    {
        $customer = User::factory()->customer()->create();
        $profile = route('customer.profile.edit');
        $this->get($profile)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->vendor()->create())->get($profile)->assertForbidden();
        $this->actingAs($customer)->get('/customer')->assertSee($profile);
        $this->get($profile)->assertOk()->assertSee('Lưu hồ sơ')->assertSee('Đổi mật khẩu');
        $this->patch(route('customer.profile.update'), [
            'name' => 'Khách FE-2',
            'phone' => '0901234567',
            'email' => 'ignored@beautypals.test',
            'role' => 'admin',
        ])->assertRedirect($profile);
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'email' => $customer->email,
            'name' => 'Khách FE-2',
            'phone' => '0901234567',
            'role' => 'customer',
        ]);

        $token = Password::createToken($customer);
        $passwordUrl = route('customer.password.update');
        $data = ['password' => 'ChangedPassword!', 'password_confirmation' => 'ChangedPassword!'];
        $this->from($profile)->put($passwordUrl, [...$data, 'current_password' => 'wrong'])
            ->assertRedirect($profile)->assertSessionHasErrorsIn('passwordChange', 'current_password');
        $this->assertTrue(Hash::check('password', $customer->fresh()->password));
        $this->put($passwordUrl, [...$data, 'current_password' => 'password'])->assertRedirect($profile);
        $this->assertAuthenticatedAs($customer);
        $this->assertTrue(Hash::check($data['password'], $customer->fresh()->password));
        $this->assertFalse(Password::tokenExists($customer, $token));
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $customer->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $customer->email, 'password' => $data['password']])->assertRedirect('/customer');
    }

    public function test_post_merger_address_saves_without_district_and_preserves_legacy_address_on_edit(): void
    {
        $customer = User::factory()->customer()->create();
        $index = route('customer.addresses.index');
        $data = [
            'receiver' => 'Khách FE-2',
            'phone' => '0901234567',
            'line' => '10 Lê Lợi',
            'ward' => 'Phường Sài Gòn',
            'city' => 'TP. Hồ Chí Minh',
            'legacy_address' => '10 Lê Lợi, Quận 1',
        ];
        $this->actingAs($customer)->post(route('customer.addresses.store'), $data)->assertRedirect($index);
        $address = $customer->addresses()->sole();
        $this->assertNull($address->district);
        $this->assertTrue($address->is_default);
        $this->assertSame($data['legacy_address'], $address->legacy_address);
        $this->get($index)->assertOk()->assertSee('Địa chỉ trước khi sáp nhập')->assertSee($data['legacy_address'])
            ->assertSee('10 Lê Lợi, Phường Sài Gòn, TP. Hồ Chí Minh');
        $this->put(route('customer.addresses.update', $address), [
            ...$data, 'line' => '12 Lê Lợi', 'district' => '', 'legacy_address' => '12 Lê Lợi, Quận 1',
        ])->assertRedirect($index);
        $this->assertDatabaseHas('addresses', [
            'id' => $address->id, 'district' => null, 'legacy_address' => '12 Lê Lợi, Quận 1', 'is_default' => true,
        ]);
    }
}

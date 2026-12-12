<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserPasswordService;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const INVALID_LINK = 'Liên kết đặt lại mật khẩu không hợp lệ, đã hết hạn hoặc đã được sử dụng.';

    public function requestLink(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $email = $request->validate(
            ['email' => ['required', 'email', 'max:190']],
            [
                'email.required' => 'Vui lòng nhập địa chỉ email đã đăng ký.',
                'email.email' => 'Địa chỉ email không đúng định dạng.',
            ],
        )['email'];
        $credentials = $this->credentials($email);
        $demoResetUrl = null;
        $exposeDemoLink = app()->environment(['local', 'testing'])
            && in_array((string) config('mail.default'), ['log', 'array'], true);

        if ($exposeDemoLink) {
            Password::sendResetLink(
                $credentials,
                function (User $user, string $token) use (&$demoResetUrl): void {
                    $user->sendPasswordResetNotification($token);
                    event(new PasswordResetLinkSent($user));
                    $demoResetUrl = route('password.reset', [
                        'token' => $token,
                        'email' => $user->email,
                    ]);
                }
            );
        } else {
            Password::sendResetLink($credentials);
        }

        $response = to_route('password.request')->with(
            'status', 'Nếu email thuộc tài khoản khách hàng đang hoạt động, bạn sẽ nhận được liên kết đặt lại mật khẩu.'
        );

        if ($demoResetUrl !== null) {
            $response->with('demo_reset_url', $demoResetUrl);
        }

        return $response;
    }

    public function edit(Request $request, string $token): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), ['email' => ['required', 'string', 'email', 'max:190']]);
        if ($validator->fails()) {
            return to_route('password.request')->with('error', self::INVALID_LINK);
        }

        $user = User::query()->where($this->credentials($validator->validated()['email']))->first();
        if (! $user || ! Password::tokenExists($user, $token)) {
            return to_route('password.request')->with('error', self::INVALID_LINK);
        }

        return view('auth.reset-password', ['token' => $token, 'email' => $user->email]);
    }

    public function update(Request $request, UserPasswordService $passwords): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
        ]);
        $credentials = [...$data, ...$this->credentials($data['email'])];

        // Serialize password changes so a reset token is consumed only once.
        $status = DB::transaction(function () use ($passwords, $credentials) {
            if (! User::query()->where($this->credentials($credentials['email']))->lockForUpdate()->first()) {
                return Password::INVALID_USER;
            }

            return Password::reset($credentials, function (User $user, string $password) use ($passwords): void {
                $passwords->replace($user, $password);
                DB::afterCommit(fn () => event(new PasswordReset($user)));
            });
        }, 3);

        if ($status !== Password::PASSWORD_RESET) {
            return to_route('password.request')->with('error', self::INVALID_LINK);
        }

        return to_route('login')->with('status', 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }

    private function credentials(string $email): array
    {
        return ['email' => Str::lower($email), 'role' => 'customer', 'status' => 'active'];
    }
}

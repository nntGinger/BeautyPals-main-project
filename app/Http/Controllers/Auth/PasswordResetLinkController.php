<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email đã đăng ký.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
        ]);

        $demoResetUrl = null;
        $exposeDemoLink = app()->environment(['local', 'testing'])
            && in_array((string) config('mail.default'), ['log', 'array'], true);

        if ($exposeDemoLink) {
            Password::sendResetLink(
                ['email' => $validated['email']],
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
            Password::sendResetLink(['email' => $validated['email']]);
        }

        $response = back()->with(
            'status',
            'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được gửi.'
        );

        if ($demoResetUrl !== null) {
            $response->with('demo_reset_url', $demoResetUrl);
        }

        return $response;
    }
}

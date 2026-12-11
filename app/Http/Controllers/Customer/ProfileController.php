<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserPasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('customer.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.max' => 'Họ tên tối đa 120 ký tự.',
            'phone.max' => 'Số điện thoại tối đa 20 ký tự.',
        ]);

        $request->user()->update($data);

        return to_route('customer.profile.edit')->with('status', 'Đã cập nhật hồ sơ.');
    }

    public function updatePassword(Request $request, UserPasswordService $passwords): RedirectResponse
    {
        $data = $request->validateWithBag('passwordChange', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRule::min(8)],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
        ]);

        DB::transaction(function () use ($data, $passwords, $request): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            if (! Hash::check($data['current_password'], $user->getAuthPassword())) {
                throw ValidationException::withMessages(['current_password' => 'Mật khẩu hiện tại không đúng.'])
                    ->errorBag('passwordChange');
            }

            $passwords->replace($user, $data['password']);
            Password::deleteToken($user);
        }, 3);

        $request->session()->regenerate(true);

        return to_route('customer.profile.edit')->with('status', 'Đã đổi mật khẩu.');
    }
}

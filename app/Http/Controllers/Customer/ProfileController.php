<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserPasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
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
        if ($request->isMethod('PATCH')) {
            return $this->updateProfile($request);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s().]{8,20}$/'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.max' => 'Họ và tên tối đa 120 ký tự.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.max' => 'Số điện thoại tối đa 20 ký tự.',
        ]);

        $user = $request->user();
        $user->update([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) && trim($validated['phone']) !== ''
                ? trim($validated['phone'])
                : null,
        ]);

        return redirect()
            ->route('customer.dashboard')
            ->with('status', 'Đã cập nhật thông tin tài khoản thành công.');
    }

    public function updatePassword(Request $request, UserPasswordService $passwords): RedirectResponse
    {
        $validated = $request->validateWithBag('passwordChange', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRule::min(8)],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
        ]);

        DB::transaction(function () use ($validated, $passwords, $request): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);

            if (! Hash::check($validated['current_password'], $user->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'current_password' => 'Mật khẩu hiện tại không đúng.',
                ])->errorBag('passwordChange');
            }

            $passwords->replace($user, $validated['password']);
            PasswordBroker::deleteToken($user);
        }, 3);

        $request->session()->regenerate(true);

        return to_route('customer.profile.edit')
            ->with('status', 'Đã đổi mật khẩu.');
    }

    public function updateDashboardPassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'password.min' => 'Mật khẩu mới cần ít nhất 8 ký tự.',
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        $request->session()->regenerate();

        return redirect()
            ->route('customer.dashboard')
            ->with('status', 'Đã đổi mật khẩu thành công.');
    }

    private function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.max' => 'Họ tên tối đa 120 ký tự.',
            'phone.max' => 'Số điện thoại tối đa 20 ký tự.',
        ]);

        $request->user()->update($validated);

        return to_route('customer.profile.edit')
            ->with('status', 'Đã cập nhật hồ sơ.');
    }
}

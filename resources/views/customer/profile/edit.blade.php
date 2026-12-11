@extends('layouts.app')

@section('title', 'Hồ sơ khách hàng — BeautyPals')

@section('content')
    <section class="card">
        <a href="{{ route('customer.dashboard') }}">Quay lại khu vực khách hàng</a>
        <h1>Hồ sơ khách hàng</h1>

        <form method="POST" action="{{ route('customer.profile.update') }}" class="stack">
            @csrf
            @method('PATCH')

            <label for="profile-name">Họ tên</label>
            <input id="profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" autocomplete="name" required>
            @error('name', 'profile') <p class="error" role="alert">{{ $message }}</p> @enderror

            <label for="profile-email">Email đăng nhập</label>
            <input id="profile-email" type="email" value="{{ $user->email }}" readonly>

            <label for="profile-phone">Số điện thoại (không bắt buộc)</label>
            <input id="profile-phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="20" autocomplete="tel">
            @error('phone', 'profile') <p class="error" role="alert">{{ $message }}</p> @enderror

            <p><button type="submit">Lưu hồ sơ</button></p>
        </form>
    </section>

    <section id="doi-mat-khau" class="card" style="margin-top: 1.25rem;">
        <h2>Đổi mật khẩu</h2>
        <form method="POST" action="{{ route('customer.password.update') }}" class="stack">
            @csrf
            @method('PUT')

            <label for="current-password">Mật khẩu hiện tại</label>
            <x-password-input id="current-password" name="current_password" label="mật khẩu hiện tại" />
            @error('current_password', 'passwordChange') <p class="error" role="alert">{{ $message }}</p> @enderror

            <label for="new-password">Mật khẩu mới</label>
            <x-password-input id="new-password" name="password" autocomplete="new-password" label="mật khẩu mới" minlength="8" />
            @error('password', 'passwordChange') <p class="error" role="alert">{{ $message }}</p> @enderror

            <label for="confirm-password">Xác nhận mật khẩu mới</label>
            <x-password-input id="confirm-password" name="password_confirmation" autocomplete="new-password"
                label="xác nhận mật khẩu mới" minlength="8" />

            <p><button type="submit">Đổi mật khẩu</button></p>
        </form>
    </section>
@endsection

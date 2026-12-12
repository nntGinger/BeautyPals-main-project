@extends('layouts.app')

@section('title', 'Đăng ký Customer')

@section('content')
    <div class="card">
        <h1>Đăng ký tài khoản Customer</h1>
        <p class="muted">Tạo tài khoản để mua sắm tại BeautyPals. Mật khẩu cần ít nhất 8 ký tự.</p>

        <form method="POST" action="{{ route('register') }}" class="stack">
            @csrf
            <p class="muted">Các trường có dấu * là bắt buộc.</p>
            <div>
                <label for="name">Họ tên *</label>
                <input id="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
                @error('name') <p class="error" id="name-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email">Email *</label>
                <input id="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
                @error('email') <p class="error" id="email-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone">Số điện thoại (không bắt buộc)</label>
                <input id="phone" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                @error('phone') <p class="error" id="phone-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password">Mật khẩu *</label>
                <x-password-input id="password" :aria-invalid="$errors->has('password') ? 'true' : null" :aria-describedby="$errors->has('password') ? 'password-error' : null" name="password" autocomplete="new-password" minlength="8" />
                @error('password') <p class="error" id="password-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation">Xác nhận mật khẩu *</label>
                <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" label="xác nhận mật khẩu" minlength="8" />
            </div>
            <button type="submit">Tạo tài khoản</button>
        </form>
        <p class="meta">
            Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a>
            · Bạn muốn bán hàng? <a href="{{ route('vendor.register.form') }}">Đăng ký mở gian hàng</a>
        </p>
    </div>
@endsection

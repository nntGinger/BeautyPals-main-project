@extends('layouts.app')

@section('title', 'Đặt lại mật khẩu — BeautyPals')
@section('suppress_global_errors', '1')

@section('content')
    <div class="card">
        <h1>Đặt lại mật khẩu mới</h1>
        <p class="muted">Nhập mật khẩu mới tối thiểu 8 ký tự cho tài khoản BeautyPals của bạn.</p>

        @error('token')
            <div class="flash-error" role="alert">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('password.update') }}" class="stack">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="reset-email">Email</label>
                <input id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                @error('email')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="reset-password">Mật khẩu mới</label>
                <x-password-input id="reset-password" name="password" autocomplete="new-password" label="mật khẩu mới" minlength="8" />
                @error('password')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="reset-password-confirmation">Xác nhận mật khẩu mới</label>
                <x-password-input id="reset-password-confirmation" name="password_confirmation" autocomplete="new-password" label="xác nhận mật khẩu mới" minlength="8" />
            </div>

            <button type="submit">Cập nhật mật khẩu mới</button>
        </form>

        <p class="meta">
            <a href="{{ route('login') }}">← Quay lại đăng nhập</a>
        </p>
    </div>
@endsection


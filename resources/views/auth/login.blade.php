@extends('layouts.app')

@section('title', 'Đăng nhập')
@section('suppress_global_errors', '1')

@section('content')
    <div class="card">
        <h1>Đăng nhập</h1>
        <p class="muted">Tài khoản nhập sai {{ config('auth.lockout.max_attempts', 5) }} lần sẽ tạm hoãn đăng nhập trong {{ (int) ceil(config('auth.lockout.decay_seconds', 900) / 60) }} phút. Các tài khoản khác vẫn đăng nhập bình thường.</p>

        @if ($lockoutSeconds > 0)
            <div class="flash-error" data-login-countdown="{{ $lockoutSeconds }}" data-lockout-email="{{ $lockoutEmail }}">
                <span data-lockout-message>Tài khoản này tạm hoãn đăng nhập. Thử lại sau </span>
                <strong class="lockout-clock" role="timer" aria-label="Thời gian chờ đăng nhập còn lại" data-lockout-clock>{{ sprintf('%02d:%02d', intdiv($lockoutSeconds, 60), $lockoutSeconds % 60) }}</strong>
                <p class="meta" data-lockout-note>Bạn vẫn có thể đăng nhập bằng tài khoản khác.</p>
                <noscript>Thời gian được cập nhật khi bạn tải lại trang.</noscript>
            </div>
        @endif

        @php($showLoginError = $errors->any() && ($lockoutSeconds <= 0 || strtolower(old('email', '')) !== strtolower($lockoutEmail)))
        @if ($showLoginError)
            <div id="login-errors" class="flash-error" role="alert" tabindex="-1" data-validation-summary>{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="stack">
            @csrf
            <p class="muted">Các trường có dấu * là bắt buộc.</p>
            <div>
                <label for="email">Email *</label>
                <input id="email" @if ($showLoginError) aria-describedby="login-errors" @endif type="email" name="email" value="{{ old('email', $lockoutEmail) }}" required autofocus autocomplete="username">
            </div>
            <div>
                <label for="password">Mật khẩu *</label>
                <x-password-input id="password" name="password" :aria-describedby="$showLoginError ? 'login-errors' : null" />
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <label style="font-weight: 500; margin: 0;">
                    <input id="login-remember" type="checkbox" name="remember" value="1" style="width: auto;"> Ghi nhớ đăng nhập
                </label>
                <a href="{{ route('password.request') }}" style="font-size: 0.88rem; font-weight: 600;">Quên mật khẩu?</a>
            </div>
            <button type="submit">Đăng nhập</button>
        </form>
        <p class="meta"><a href="{{ route('password.request') }}">Quên mật khẩu?</a></p>
        <p class="meta">
            Chưa có tài khoản?
            <a href="{{ route('register') }}">Đăng ký Customer</a>
            ·
            <a href="{{ route('vendor.register.form') }}">Đăng ký mở gian hàng (Vendor)</a>
        </p>
    </div>
@endsection

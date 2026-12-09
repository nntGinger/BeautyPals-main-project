@extends('layouts.app')

@section('title', 'Quên mật khẩu — BeautyPals')
@section('suppress_global_errors', '1')

@section('content')
    <div class="card">
        <h1>Quên mật khẩu</h1>
        <p class="muted">Nhập địa chỉ email tài khoản BeautyPals của bạn. Chúng tôi sẽ gửi liên kết để đặt lại mật khẩu mới.</p>

        @if (session('demo_reset_url'))
            <div role="region" aria-label="Liên kết đặt lại mật khẩu" style="margin: 1rem 0; padding: 1rem 1.15rem; border-radius: 14px; background: #fdf3f5; border: 1px solid #f0c9d0; display: grid; gap: 0.65rem;">
                <div>
                    <strong style="color: var(--accent-dark); display: block; margin-bottom: 0.25rem;">Liên kết đặt lại mật khẩu đã sẵn sàng</strong>
                    <span class="muted" style="font-size: 0.88rem;">Môi trường cục bộ đang dùng hộp thư mô phỏng — bấm trực tiếp nút bên dưới để đặt lại mật khẩu mới:</span>
                </div>
                <div>
                    <a class="btn" href="{{ session('demo_reset_url') }}">Đặt lại mật khẩu ngay →</a>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="stack">
            @csrf
            <div>
                <label for="forgot-email">Email đã đăng ký</label>
                <input id="forgot-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                @error('email')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit">Gửi liên kết đặt lại mật khẩu</button>
        </form>

        <p class="meta">
            Nhớ lại mật khẩu? <a href="{{ route('login') }}">Quay lại đăng nhập</a>
        </p>
    </div>
@endsection


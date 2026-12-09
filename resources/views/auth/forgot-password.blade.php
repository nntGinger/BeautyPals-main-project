@extends('layouts.app')

@section('title', 'Quên mật khẩu — BeautyPals')
@section('suppress_global_errors', '1')

@section('content')
    <div class="card">
        <h1>Quên mật khẩu</h1>
        <p class="muted">Nhập địa chỉ email tài khoản BeautyPals của bạn. Chúng tôi sẽ gửi liên kết để đặt lại mật khẩu mới.</p>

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


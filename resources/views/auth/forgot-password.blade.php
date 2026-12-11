@extends('layouts.app')

@section('title', 'Quên mật khẩu — BeautyPals')

@section('content')
    <section class="card">
        <h1>Quên mật khẩu</h1>
        <p class="muted">Nhập email của tài khoản khách hàng để nhận liên kết đặt lại mật khẩu.</p>

        <form method="POST" action="{{ route('password.email') }}" class="stack">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="190" autocomplete="email" required>
            <p><button type="submit">Gửi liên kết</button></p>
        </form>

        <a href="{{ route('login') }}">Quay lại đăng nhập</a>
    </section>
@endsection

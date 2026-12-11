@extends('layouts.app')

@section('title', 'Đặt lại mật khẩu — BeautyPals')

@push('styles')
    <meta name="referrer" content="no-referrer">
@endpush

@section('content')
    <section class="card">
        <h1>Đặt lại mật khẩu</h1>
        <form method="POST" action="{{ route('password.update') }}" class="stack">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ $email }}" autocomplete="username" readonly>

            <label for="password">Mật khẩu mới</label>
            <x-password-input id="password" name="password" autocomplete="new-password" label="mật khẩu mới" minlength="8" />

            <label for="password_confirmation">Xác nhận mật khẩu mới</label>
            <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                label="xác nhận mật khẩu mới" minlength="8" />

            <p><button type="submit">Đặt lại mật khẩu</button></p>
        </form>
    </section>
@endsection

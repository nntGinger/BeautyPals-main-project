@extends('layouts.app')

@section('title', 'Khu vực khách hàng')

@section('content')
    <div class="card card--wide">
        <h1>Xin chào, {{ $user->name }}</h1>
        <p class="muted">Quản lý mua sắm, giỏ hàng, đơn hàng, sổ địa chỉ và yêu cầu trả hàng của bạn tại đây.</p>

        <div style="margin-top: 1.25rem; display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <a class="btn" href="{{ route('catalog.index') }}">Khám phá sản phẩm</a>
            <a class="btn btn-ghost" href="{{ route('customer.cart.index') }}">Giỏ hàng của tôi</a>
            <a class="btn btn-ghost" href="{{ route('customer.orders.index') }}">Đơn hàng của tôi</a>
            <a class="btn btn-ghost" href="{{ route('customer.addresses.index') }}">Sổ địa chỉ</a>
            <a class="btn btn-ghost" href="{{ route('customer.return-requests.index') }}">Yêu cầu trả hàng</a>
            <a class="btn btn-ghost" href="{{ route('customer.payments.simulator') }}">Thanh toán trực tuyến (Mô phỏng)</a>
            <a class="btn btn-ghost" href="{{ route('customer.profile.edit') }}">Hồ sơ</a>
            <a class="btn btn-ghost" href="{{ route('customer.profile.edit') }}#doi-mat-khau">Đổi mật khẩu</a>
        </div>
    </div>
@endsection

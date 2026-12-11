@extends('layouts.app')

@section('title', 'Đăng ký cửa hàng – BeautyPals')

@section('content')
<div class="card" style="max-width:560px;margin:0 auto;">
    <h1>Đăng ký cửa hàng</h1>
    <p class="muted">Điền thông tin để mở cửa hàng trên BeautyPals. Hồ sơ sẽ được Admin xét duyệt.</p>

    @include('partials.flash')

    <form method="POST" action="{{ route('vendor.register.store') }}" enctype="multipart/form-data">
        @csrf
        <p class="muted">Các trường có dấu * là bắt buộc.</p>

        <fieldset style="border:0;padding:0;margin-bottom:1.2rem;">
            <legend style="font-weight:700;font-size:1rem;margin-bottom:.5rem;">Thông tin tài khoản</legend>

            <label for="name">Họ và tên *</label>
            <input id="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror type="text" name="name" value="{{ old('name') }}" required autofocus>
            @error('name') <p class="error" id="name-error">{{ $message }}</p> @enderror

            <label for="email">Email *</label>
            <input id="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror type="email" name="email" value="{{ old('email') }}" required>
            @error('email') <p class="error" id="email-error">{{ $message }}</p> @enderror

            <label for="phone">Số điện thoại</label>
            <input id="phone" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror type="text" name="phone" value="{{ old('phone') }}">
            @error('phone') <p class="error" id="phone-error">{{ $message }}</p> @enderror

            <label for="password">Mật khẩu *</label>
            <input id="password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror type="password" name="password" required autocomplete="new-password">
            @error('password') <p class="error" id="password-error">{{ $message }}</p> @enderror

            <label for="password_confirmation">Nhập lại mật khẩu *</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
        </fieldset>

        <fieldset style="border:0;padding:0;">
            <legend style="font-weight:700;font-size:1rem;margin-bottom:.5rem;">Thông tin cửa hàng</legend>

            <label for="store_name">Tên cửa hàng *</label>
            <input id="store_name" @error('store_name') aria-invalid="true" aria-describedby="store_name-error" @enderror type="text" name="store_name" value="{{ old('store_name') }}" required>
            @error('store_name') <p class="error" id="store_name-error">{{ $message }}</p> @enderror

            <label for="tax_code">Mã số thuế *</label>
            <input id="tax_code" @error('tax_code') aria-invalid="true" aria-describedby="tax_code-error" @enderror type="text" name="tax_code" value="{{ old('tax_code') }}" required>
            @error('tax_code') <p class="error" id="tax_code-error">{{ $message }}</p> @enderror

            <label for="address">Địa chỉ kinh doanh</label>
            <input id="address" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror type="text" name="address" value="{{ old('address') }}">
            @error('address') <p class="error" id="address-error">{{ $message }}</p> @enderror

            <label for="license_file">Giấy phép kinh doanh * <span class="muted" style="font-weight:400;">(PDF / JPG / PNG, tối đa 5 MB)</span></label>
            <input id="license_file" @error('license_file') aria-invalid="true" aria-describedby="license_file-error" @enderror type="file" name="license_file" accept=".pdf,.jpg,.jpeg,.png" required style="padding:.4rem .2rem;">
            @error('license_file') <p class="error" id="license_file-error">{{ $message }}</p> @enderror
        </fieldset>

        <button type="submit" style="margin-top:1.2rem;width:100%;">Gửi hồ sơ đăng ký</button>
    </form>

    <p style="margin-top:1rem;text-align:center;" class="vendor-registration-note muted">
        Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a>
    </p>
</div>
@endsection


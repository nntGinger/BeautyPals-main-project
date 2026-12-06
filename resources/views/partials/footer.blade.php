<footer class="app-footer">
    <div class="app-footer__inner">
        <span>&copy; {{ date('Y') }} {{ config('app.name', 'BeautyPals') }} · Mỹ phẩm chính hãng, minh bạch thành phần &amp; hạn sử dụng.</span>
        <span class="app-footer__links">
            <a href="{{ route('catalog.index') }}">Sản phẩm</a>
            @guest
                <span aria-hidden="true">·</span>
                <a href="{{ route('vendor.register.form') }}">Đăng ký mở gian hàng</a>
            @endguest
        </span>
    </div>
</footer>

@php
    $isAdminArea = auth()->check() && auth()->user()->isAdmin() && request()->is('admin', 'admin/*');
@endphp

<footer class="app-footer">
    @if (! $isAdminArea)
        <div class="app-footer__bridge-wrap">
            <div class="app-footer__bridge">
                <section class="bp-trust-grid" aria-label="Chính sách và cam kết BeautyPals">
                    <article class="bp-trust-card">
                        <span class="bp-trust-card__icon" aria-hidden="true">✓</span>
                        <h3>Chính hãng kiểm duyệt</h3>
                        <p>Gian hàng và sản phẩm đều được BeautyPals kiểm duyệt giấy phép &amp; thành phần.</p>
                    </article>
                    <article class="bp-trust-card">
                        <span class="bp-trust-card__icon" aria-hidden="true">◷</span>
                        <h3>Xuất kho chuẩn FEFO</h3>
                        <p>Quản lý chặt theo từng lô &amp; hạn sử dụng, luôn ưu tiên lô còn hạn chuẩn.</p>
                    </article>
                    <article class="bp-trust-card">
                        <span class="bp-trust-card__icon" aria-hidden="true">↺</span>
                        <h3>Đổi trả trong 7 ngày</h3>
                        <p>Gửi yêu cầu trả hàng trực tuyến trong vòng 7 ngày kể từ khi nhận hàng.</p>
                    </article>
                    <article class="bp-trust-card">
                        <span class="bp-trust-card__icon" aria-hidden="true">₫</span>
                        <h3>Thanh toán an toàn</h3>
                        <p>Hỗ trợ thanh toán khi nhận hàng (COD) và đối soát minh bạch từng đơn.</p>
                    </article>
                </section>
            </div>
        </div>

        <div class="app-footer__dark">
            <div class="app-footer__main app-footer__main--dark">
                <div class="app-footer__container app-footer__cols">
                    <div class="app-footer__brand-col">
                        <a class="brand brand--light" href="{{ route('home') }}">Beauty<span>Pals.</span></a>
                        <p>Hệ thống mua sắm mỹ phẩm chính hãng với bảng thành phần INCI minh bạch và quy chuẩn quản lý lô hạn sử dụng FEFO.</p>
                        <div class="app-footer__contact">
                            <span>Hỗ trợ: support@beautypals.vn</span>
                            <span>08:00 – 21:00 (Thứ 2 – Chủ nhật)</span>
                        </div>
                    </div>

                    <div class="app-footer__col">
                        <h4>Khám phá</h4>
                        <ul>
                            <li><a href="{{ route('catalog.index') }}">Tất cả sản phẩm</a></li>
                            <li><a href="{{ route('catalog.index', ['in_stock' => 1]) }}">Sản phẩm còn hàng</a></li>
                            <li><a href="{{ route('catalog.index', ['sort' => 'newest']) }}">Mới lên sàn</a></li>
                        </ul>
                    </div>

                    <div class="app-footer__col">
                        <h4>Tài khoản &amp; Đối tác</h4>
                        <ul>
                            @auth
                                <li><a href="{{ auth()->user()->homePath() }}">Khu vực của tôi</a></li>
                                <li><a href="{{ route('notifications.index') }}">Thông báo</a></li>
                            @else
                                <li><a href="{{ route('login') }}">Đăng nhập</a></li>
                                <li><a href="{{ route('register') }}">Đăng ký khách hàng</a></li>
                                <li><a href="{{ route('vendor.register.form') }}">Đăng ký mở gian hàng</a></li>
                            @endauth
                        </ul>
                    </div>

                    <div class="app-footer__col">
                        <h4>Chính sách mua sắm</h4>
                        <ul>
                            <li>Kiểm duyệt giấy phép gian hàng</li>
                            <li>Tra cứu thành phần INCI &amp; Alias</li>
                            <li>Xuất kho chuẩn lô FEFO</li>
                            <li>Hoàn trả hàng trong 7 ngày</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="app-footer__bottom app-footer__bottom--dark">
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
            </div>
        </div>
    @else
        <div class="app-footer__bottom">
            <div class="app-footer__inner">
                <span>&copy; {{ date('Y') }} {{ config('app.name', 'BeautyPals') }} · Mỹ phẩm chính hãng, minh bạch thành phần &amp; hạn sử dụng.</span>
                <span class="app-footer__links">
                    <a href="{{ route('catalog.index') }}">Sản phẩm</a>
                </span>
            </div>
        </div>
    @endif
</footer>

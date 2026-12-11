<div class="bp-qb-backdrop" id="bp-quick-buy-modal" hidden>
    <div class="bp-qb-dialog" role="dialog" aria-modal="true" aria-labelledby="bp-qb-title">
        <button type="button" class="bp-qb-close" id="bp-qb-close" aria-label="Đóng cửa sổ chọn phân loại">×</button>

        <div class="bp-qb-head">
            <div class="bp-qb-thumb">
                <img id="bp-qb-img" src="" alt="" hidden>
                <span id="bp-qb-img-fallback">BP</span>
            </div>

            <div class="bp-qb-head-info">
                <span class="bp-qb-brand" id="bp-qb-brand">BeautyPals</span>
                <h2 class="bp-qb-title" id="bp-qb-title">Chọn phân loại sản phẩm</h2>
                <div class="bp-qb-price-row">
                    <strong class="bp-qb-price" id="bp-qb-price">0 ₫</strong>
                    <span class="bp-qb-stock" id="bp-qb-stock">Còn hàng</span>
                </div>
            </div>
        </div>

        <div class="bp-qb-body">
            <div>
                <div class="bp-qb-label">
                    <span>Phân loại / Dung tích:</span>
                    <strong id="bp-qb-selected-label">—</strong>
                </div>
                <div class="bp-qb-variants" id="bp-qb-variants" role="radiogroup" aria-label="Chọn phân loại sản phẩm"></div>
            </div>

            <div class="bp-qb-meta">
                <span>Mã SKU: <code id="bp-qb-sku-code">—</code></span>
                <span>HSD gần nhất: <strong id="bp-qb-expiry">—</strong></span>
                <span>Gian hàng: <strong id="bp-qb-store">—</strong></span>
            </div>

            <div class="bp-qb-qty-row">
                <label for="bp-qb-qty-input">Số lượng</label>
                <div class="bp-qb-stepper">
                    <button type="button" id="bp-qb-qty-dec" aria-label="Giảm số lượng">−</button>
                    <input id="bp-qb-qty-input" type="number" min="1" max="1" value="1" step="1">
                    <button type="button" id="bp-qb-qty-inc" aria-label="Tăng số lượng">+</button>
                </div>
            </div>

            <p class="error" id="bp-qb-error" role="alert" style="margin: 0;" hidden></p>
        </div>

        <div class="bp-qb-footer">
            @auth
                @if (auth()->user()->isCustomer())
                    <form method="POST" action="{{ route('customer.cart.store') }}" id="bp-qb-form" class="bp-qb-form">
                        @csrf
                        <input type="hidden" name="sku_id" id="bp-qb-sku-input" value="">
                        <input type="hidden" name="qty" id="bp-qb-qty-hidden" value="1">
                        <input type="hidden" name="buy_now" id="bp-qb-buy-now" value="1">

                        <button type="button" class="bp-qb-btn bp-qb-btn--cart" id="bp-qb-add-btn">
                            Thêm vào giỏ hàng
                        </button>
                        <button type="submit" class="bp-qb-btn bp-qb-btn--buy" id="bp-qb-buy-btn">
                            Mua ngay
                        </button>
                    </form>
                @else
                    <div class="bp-qb-guest-box">
                        <p class="muted" style="margin: 0; font-size: 0.84rem;">
                            Tài khoản {{ auth()->user()->role }} đang xem trước (chỉ khách hàng mới đặt mua).
                        </p>
                        <a class="btn" id="bp-qb-pdp-link" href="{{ route('catalog.index') }}">Xem chi tiết sản phẩm</a>
                    </div>
                @endif
            @else
                <div class="bp-qb-guest-actions">
                    <a class="bp-qb-btn bp-qb-btn--cart" id="bp-qb-pdp-link" href="{{ route('catalog.index') }}">
                        Xem chi tiết
                    </a>
                    <a class="bp-qb-btn bp-qb-btn--buy" href="{{ route('login') }}">
                        Đăng nhập để mua ngay
                    </a>
                </div>
            @endauth
        </div>
    </div>
</div>


@extends('layouts.app')

@section('title', 'Thanh toán COD — BeautyPals')

@push('styles')
<style>
    .bp-co {
        display: grid;
        gap: 1.5rem;
    }

    .bp-co__head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .bp-co__head h1 {
        margin: 0;
        font-size: clamp(1.5rem, 2.5vw, 1.95rem);
    }

    .bp-co__head p {
        margin: 0.3rem 0 0;
        color: var(--muted);
        font-size: 0.92rem;
    }

    /* Sellzy 12-Column Checkout Split (Left Shipping & Payment | Right Sticky Cart + Order Summary) */
    .bp-co__grid {
        display: grid;
        grid-template-columns: minmax(0, 1.32fr) minmax(330px, 0.95fr);
        gap: 1.5rem;
        align-items: start;
    }

    .bp-co__left {
        display: grid;
        gap: 1.5rem;
        min-width: 0;
    }

    .bp-co__addresses {
        display: grid;
        gap: 0.85rem;
        border: 0;
        padding: 0;
        margin: 0;
    }

    .bp-co__address {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 1rem 1.1rem;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: #fff;
        cursor: pointer;
        margin: 0;
        font-weight: 400;
        transition: border-color 0.15s ease, background 0.15s ease;
    }

    .bp-co__address:hover,
    .bp-co__address:has(input:checked) {
        border-color: var(--accent);
        background: #fff8f8;
    }

    .bp-co__address input[type="radio"] {
        width: 18px;
        height: 18px;
        margin: 3px 0 0;
        flex: none;
        accent-color: var(--accent);
    }

    .bp-co__address-info {
        min-width: 0;
        display: grid;
        gap: 0.28rem;
        font-size: 0.9rem;
        line-height: 1.5;
    }

    .bp-co__address-name {
        font-weight: 700;
        color: var(--ink);
    }

    .bp-co__tag {
        display: inline-flex;
        align-items: center;
        margin-left: 0.35rem;
        padding: 0.16rem 0.58rem;
        border-radius: 999px;
        background: var(--bp-blush);
        color: var(--accent-dark);
        font-size: 0.72rem;
        font-weight: 700;
    }

    .bp-co__address-detail {
        color: var(--muted);
        overflow-wrap: anywhere;
    }

    /* Sellzy Payment Method Box */
    .bp-co__pay-option {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 1.05rem 1.15rem;
        border: 1.5px solid var(--accent);
        border-radius: 14px;
        background: #fff8f8;
    }

    .bp-co__pay-radio {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 5px solid var(--accent);
        background: #fff;
        margin-top: 2px;
        flex: none;
    }

    .bp-co__pay-option strong {
        display: block;
        color: var(--ink);
        font-size: 0.95rem;
        margin-bottom: 0.25rem;
    }

    .bp-co__pay-option p {
        margin: 0;
        color: var(--muted);
        font-size: 0.85rem;
        line-height: 1.55;
    }

    /* Right Sticky Cart Items + Tinted Summary Card */
    .bp-co__right {
        position: sticky;
        top: 1.25rem;
        display: grid;
        gap: 1.25rem;
    }

    .bp-co__cart-box {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 20px;
        padding: 1.35rem;
        box-shadow: var(--bp-shadow-sm);
        display: grid;
        gap: 1.2rem;
    }

    .bp-co__cart-title {
        margin: 0;
        font-size: 1.08rem;
        color: var(--ink);
    }

    .bp-co__vendor-box {
        border: 1px solid var(--line);
        border-radius: 14px;
        overflow: hidden;
    }

    .bp-co__vendor-head {
        padding: 0.65rem 0.95rem;
        background: var(--bp-blush);
        border-bottom: 1px solid var(--line);
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--accent-dark);
        display: flex;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .bp-co__item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.85rem;
        padding: 0.8rem 0.95rem;
        border-bottom: 1px solid var(--line);
        font-size: 0.86rem;
    }

    .bp-co__item:last-of-type {
        border-bottom: 0;
    }

    .bp-co__item-name {
        margin: 0 0 0.22rem;
        font-weight: 700;
        color: var(--ink);
        line-height: 1.4;
    }

    .bp-co__item-meta {
        margin: 0;
        color: var(--muted);
        font-size: 0.78rem;
        line-height: 1.45;
    }

    .bp-co__item-price {
        font-weight: 700;
        color: var(--ink);
        white-space: nowrap;
    }

    .bp-co__vendor-sub {
        display: flex;
        justify-content: space-between;
        padding: 0.6rem 0.95rem;
        background: var(--bp-cream);
        border-top: 1px solid var(--line);
        font-size: 0.82rem;
        color: var(--muted);
    }

    .bp-co__vendor-sub strong {
        color: var(--ink);
    }

    /* Sellzy Tinted Order Summary Box */
    .bp-co__summary {
        background: var(--bg);
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 1.25rem;
        display: grid;
        gap: 0.85rem;
    }

    .bp-co__summary h3 {
        margin: 0;
        font-size: 1rem;
        color: var(--ink);
    }

    .bp-co__summary-rows {
        display: grid;
        gap: 0.55rem;
        padding-bottom: 0.85rem;
        border-bottom: 1px solid var(--line);
        font-size: 0.88rem;
    }

    .bp-co__summary-row {
        display: flex;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .bp-co__summary-row span {
        color: var(--muted);
    }

    .bp-co__summary-total {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 0.75rem;
        font-weight: 700;
        font-size: 1rem;
    }

    .bp-co__summary-total strong {
        color: var(--accent-dark);
        font-size: 1.4rem;
        font-variant-numeric: tabular-nums;
    }

    .bp-co__submit {
        width: 100%;
        padding: 0.9rem 1.25rem;
        border-radius: 999px;
        font-size: 0.96rem;
        font-weight: 700;
    }

    .bp-co__submit:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .bp-co__form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.9rem 1rem;
    }

    .bp-co__form-grid label {
        margin: 0 0 0.35rem;
        font-size: 0.84rem;
    }

    .bp-co__form-grid input {
        padding: 0.68rem 0.9rem;
        border-radius: 12px;
        font-size: 0.92rem;
    }

    .bp-vgroup {
        display: grid;
        gap: 0.55rem;
        margin-top: 1rem;
    }

    .bp-vgroup__title {
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--ink);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .bp-vgroup__hint {
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--muted);
    }

    .bp-vlist {
        display: grid;
        gap: 0.55rem;
    }

    .bp-vcard {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        padding: 0.75rem 0.95rem;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: #fff;
        transition: border-color 0.15s ease, background 0.15s ease;
    }

    .bp-vcard.is-selected {
        border-color: var(--accent);
        background: #fff8f8;
    }

    .bp-vcard.is-disabled {
        opacity: 0.62;
        background: #faf7f5;
    }

    .bp-vcard__info {
        min-width: 0;
        display: grid;
        gap: 0.18rem;
    }

    .bp-vcard__code {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--ink);
    }

    .bp-vcard__badge {
        display: inline-flex;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
        background: var(--bp-blush);
        color: var(--accent-dark);
    }

    .bp-vcard__badge--ship {
        background: #e5f4eb;
        color: #236542;
    }

    .bp-vcard__desc {
        font-size: 0.8rem;
        color: var(--muted);
    }

    .bp-vcard__btn {
        flex-shrink: 0;
        padding: 0.38rem 0.85rem;
        font-size: 0.8rem;
        border-radius: 999px;
    }

    .bp-vcard.is-selected .bp-vcard__btn {
        background: var(--accent);
        color: #fff;
        border-color: var(--accent);
    }

    @media (max-width: 960px) {
        .bp-co__grid {
            grid-template-columns: 1fr;
        }

        .bp-co__right {
            position: static;
        }
    }

    @media (max-width: 600px) {
        .bp-co__form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="bp-co">
    <nav class="bp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span class="bp-breadcrumb__sep" aria-hidden="true">/</span>
        <a href="{{ route('customer.cart.index') }}">Giỏ hàng</a>
        <span class="bp-breadcrumb__sep" aria-hidden="true">/</span>
        <span class="bp-breadcrumb__current">Thanh toán</span>
    </nav>

    <header class="bp-co__head">
        <div>
            <h1>Xác nhận đặt hàng</h1>
            <p>Chọn địa chỉ giao hàng, kiểm tra đơn theo từng gian hàng và hoàn tất đặt hàng COD.</p>
        </div>
        <a href="{{ route('customer.cart.index') }}" class="btn btn-ghost">← Quay lại giỏ hàng</a>
    </header>

    @error('cart')
        <div class="flash-error" role="alert">{{ $message }}</div>
    @enderror

    @error('idempotency_key')
        <div class="flash-error" role="alert">{{ $message }}</div>
    @enderror

    @if (! empty($selectedSkuIds) && ($unselectedCartCount ?? 0) > 0)
        <div class="flash-success" role="status" style="background: #fdf3f5; border-color: #f0c9d0; color: var(--ink);">
            Bạn đang thanh toán riêng <strong>{{ $cartData['total_quantity'] }} sản phẩm đã chọn</strong>.
            {{ $unselectedCartCount }} sản phẩm khác trong giỏ hàng vẫn được giữ nguyên.
        </div>
    @endif

    @if ($addresses->isEmpty())
        <section class="bp-sz-card">
            <div class="bp-sz-card__head">
                <div>
                    <h2>01. Thêm địa chỉ nhận hàng</h2>
                    <p class="bp-sz-card__sub">Thêm địa chỉ giao hàng bên dưới để tiếp tục đặt hàng COD ngay lập tức.</p>
                </div>
                <a href="{{ route('customer.addresses.index') }}" style="font-size: 0.86rem; font-weight: 600;">Quản lý sổ địa chỉ</a>
            </div>

            <div class="bp-sz-card__body">
                <form method="POST" action="{{ route('customer.addresses.store') }}">
                    @csrf
                    <input type="hidden" name="redirect_to" value="checkout">
                    <input type="hidden" name="is_default" value="1">
                    @foreach (($selectedSkuIds ?? []) as $sid)
                        <input type="hidden" name="sku_ids[]" value="{{ $sid }}">
                    @endforeach

                    <p style="margin: 0 0 1rem; padding: 0.75rem 1rem; border-radius: 12px; background: #fdf3f5; border: 1px solid #f2d5da; font-size: 0.86rem; line-height: 1.55;">
                        <strong style="color: var(--accent-dark);">Địa chỉ mới:</strong> Nhập theo đơn vị hành chính mới sau sáp nhập (Số nhà/tên đường, Phường/Xã, Tỉnh/Thành phố). Bạn có thể ghi thêm địa chỉ trước khi sáp nhập ở ô bên dưới.
                    </p>

                    <div class="bp-co__form-grid">
                        <div>
                            <label for="co-receiver">Người nhận *</label>
                            <input id="co-receiver" @error('receiver') aria-invalid="true" aria-describedby="co-receiver-error" @enderror type="text" name="receiver" value="{{ old('receiver', auth()->user()->name) }}" maxlength="120" required>
                            @error('receiver') <p class="error" id="co-receiver-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="co-phone">Số điện thoại *</label>
                            <input id="co-phone" @error('phone') aria-invalid="true" aria-describedby="co-phone-error" @enderror type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}" maxlength="20" required>
                            @error('phone') <p class="error" id="co-phone-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="co-line">Số nhà, tên đường (địa chỉ mới) *</label>
                            <input id="co-line" @error('line') aria-invalid="true" aria-describedby="co-line-error" @enderror type="text" name="line" value="{{ old('line') }}" maxlength="255" placeholder="VD: 123 Nguyễn Huệ" required>
                            @error('line') <p class="error" id="co-line-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="co-ward">Phường / Xã (địa chỉ mới) *</label>
                            <input id="co-ward" @error('ward') aria-invalid="true" aria-describedby="co-ward-error" @enderror type="text" name="ward" value="{{ old('ward') }}" maxlength="100" placeholder="VD: Phường Sài Gòn" required>
                            @error('ward') <p class="error" id="co-ward-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="co-city">Tỉnh / Thành phố (địa chỉ mới) *</label>
                            <input id="co-city" @error('city') aria-invalid="true" aria-describedby="co-city-error" @enderror type="text" name="city" value="{{ old('city') }}" maxlength="100" placeholder="VD: TP. Hồ Chí Minh" required>
                            @error('city') <p class="error" id="co-city-error">{{ $message }}</p> @enderror
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label for="co-pre-merger">Địa chỉ trước khi sáp nhập (không bắt buộc)</label>
                            <input id="co-pre-merger" @error('pre_merger_address') aria-invalid="true" aria-describedby="co-pre-merger-error" @enderror type="text" name="pre_merger_address" value="{{ old('pre_merger_address') }}" maxlength="255" placeholder="VD: 123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh">
                            @error('pre_merger_address') <p class="error" id="co-pre-merger-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div style="margin-top: 1.25rem; display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <button type="submit">Lưu địa chỉ &amp; Tiếp tục đặt hàng</button>
                        <a href="{{ route('customer.addresses.index') }}" class="btn btn-ghost">Quản lý sổ địa chỉ</a>
                    </div>
                </form>
            </div>
        </section>
    @else
        <form id="bp-checkout-form" method="POST" action="{{ route('customer.checkout.store') }}">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
            @foreach (($selectedSkuIds ?? []) as $sid)
                <input type="hidden" name="selected_sku_ids[]" value="{{ $sid }}">
            @endforeach

            <div class="bp-co__grid">
                {{-- Left Column: Shipping Address & Payment Method --}}
                <div class="bp-co__left">
                    <section class="bp-sz-card">
                        <div class="bp-sz-card__head">
                            <div>
                                <h2 id="checkout-address-heading">01. Địa chỉ nhận hàng</h2>
                                <p class="bp-sz-card__sub">Chọn địa chỉ giao hàng cho đơn BeautyPals của bạn.</p>
                            </div>
                            <a href="{{ route('customer.addresses.index') }}" style="font-size: 0.85rem; font-weight: 700;">+ Quản lý địa chỉ</a>
                        </div>

                        <div class="bp-sz-card__body">
                            @error('address_id')
                                <p class="error" id="address-error" role="alert" style="margin-bottom: 0.85rem;">{{ $message }}</p>
                            @enderror

                            <fieldset class="bp-co__addresses" aria-labelledby="checkout-address-heading" @error('address_id') aria-describedby="address-error" @enderror>
                                @foreach ($addresses as $address)
                                    <label class="bp-co__address" for="checkout-address-{{ $address->id }}">
                                        <input
                                            id="checkout-address-{{ $address->id }}"
                                            type="radio"
                                            name="address_id"
                                            @error('address_id') aria-invalid="true" aria-describedby="address-error" @enderror
                                            value="{{ $address->id }}"
                                            @checked((string) old('address_id', $addresses->first()->id) === (string) $address->id)
                                            required
                                        >
                                        <span class="bp-co__address-info">
                                            <span>
                                                <span class="bp-co__address-name">{{ $address->receiver }}</span>
                                                @if ($address->is_default)
                                                    <span class="bp-co__tag">Mặc định</span>
                                                @endif
                                            </span>
                                            <span>{{ $address->phone }}</span>
                                            <span class="bp-co__address-detail">
                                                {{ $address->formattedAddress() }}
                                            </span>
                                            @if (filled($address->pre_merger_address))
                                                <span class="bp-co__address-detail" style="font-size: 0.82rem;">
                                                    Địa chỉ trước khi sáp nhập: {{ $address->pre_merger_address }}
                                                </span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </fieldset>
                        </div>
                    </section>

                    <section class="bp-sz-card">
                        <div class="bp-sz-card__head">
                            <div>
                                <h2>02. Phương thức thanh toán</h2>
                                <p class="bp-sz-card__sub">An toàn, minh bạch và giữ chỗ tồn kho tự động theo lô FEFO.</p>
                            </div>
                        </div>

                        <div class="bp-sz-card__body" style="display: grid; gap: 0.75rem;">
                            @php $selectedPay = old('payment_method', 'cod'); @endphp

                            <label class="bp-co__address" style="cursor: pointer;">
                                <input type="radio" name="payment_method" value="cod" @checked($selectedPay === 'cod')>
                                <span class="bp-co__address-info">
                                    <span class="bp-co__address-name">Thanh toán khi nhận hàng (COD)</span>
                                    <span class="bp-co__address-detail">Kiểm tra kiện hàng và thanh toán trực tiếp khi giao. Tự động tách đơn theo từng gian hàng.</span>
                                </span>
                            </label>

                            <label class="bp-co__address" style="cursor: pointer;">
                                <input type="radio" name="payment_method" value="mock_gateway" @checked($selectedPay === 'mock_gateway')>
                                <span class="bp-co__address-info">
                                    <span class="bp-co__address-name">Thanh toán trực tuyến (Cổng mô phỏng)</span>
                                    <span class="bp-co__address-detail">Chuyển sang cổng thanh toán mô phỏng ký chữ ký HMAC-SHA256 ngay sau khi tạo đơn.</span>
                                </span>
                            </label>

                            <label class="bp-co__address" style="cursor: pointer;">
                                <input type="radio" name="payment_method" value="vnpay" @checked($selectedPay === 'vnpay')>
                                <span class="bp-co__address-info">
                                    <span class="bp-co__address-name">VNPay (Mô phỏng)</span>
                                    <span class="bp-co__address-detail">Khởi tạo phiên thanh toán VNPay mô phỏng và xác nhận giao dịch tức thì.</span>
                                </span>
                            </label>

                            <label class="bp-co__address" style="cursor: pointer;">
                                <input type="radio" name="payment_method" value="momo" @checked($selectedPay === 'momo')>
                                <span class="bp-co__address-info">
                                    <span class="bp-co__address-name">Ví MoMo (Mô phỏng)</span>
                                    <span class="bp-co__address-detail">Khởi tạo phiên thanh toán ví điện tử MoMo mô phỏng an toàn.</span>
                                </span>
                            </label>
                        </div>
                    </section>

                    <section class="bp-sz-card">
                        <div class="bp-sz-card__head">
                            <div>
                                <h2>03. Mã giảm giá (Voucher)</h2>
                                <p class="bp-sz-card__sub">Chọn tối đa <strong>1 mã Freeship</strong> và <strong>1 mã giảm giá sản phẩm</strong> trên cùng một đơn hàng.</p>
                            </div>
                        </div>

                        <div class="bp-sz-card__body">
                            <input
                                id="bp-freeship-voucher-code"
                                type="hidden"
                                name="freeship_voucher_code"
                                value="{{ old('freeship_voucher_code') }}"
                            >

                            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                                <label for="bp-voucher-code" hidden>Mã giảm giá</label>
                                <input
                                    id="bp-voucher-code"
                                    type="text"
                                    name="voucher_code"
                                    value="{{ old('voucher_code') }}"
                                    maxlength="40"
                                    placeholder="Nhập mã giảm giá sản phẩm (VD: BEAUTY10, WELCOME50)"
                                    style="flex: 1; min-width: 200px; text-transform: uppercase;"
                                >
                                <button type="button" id="bp-voucher-apply" class="btn-ghost" style="border-radius: 10px; padding: 0.6rem 1.15rem;">
                                    Áp dụng
                                </button>
                            </div>

                            @error('voucher_code')
                                <p class="error" role="alert" style="margin-top: 0.5rem;">{{ $message }}</p>
                            @enderror
                            @error('freeship_voucher_code')
                                <p class="error" role="alert" style="margin-top: 0.5rem;">{{ $message }}</p>
                            @enderror
                            <p id="bp-voucher-feedback" style="margin: 0.55rem 0 0; font-size: 0.84rem;" aria-live="polite"></p>

                            @php
                                $baseSubtotal = (int) $cartData['grand_total'];
                                $usedIds = $usedVoucherIds ?? [];
                            @endphp

                            @if (isset($freeshipVouchers) && $freeshipVouchers->isNotEmpty())
                                <div class="bp-vgroup">
                                    <div class="bp-vgroup__title">
                                        <span>Mã Freeship</span>
                                        <span class="bp-vgroup__hint">Chọn tối đa 1 mã</span>
                                    </div>
                                    <div class="bp-vlist">
                                        @foreach ($freeshipVouchers as $v)
                                            @php
                                                $isUsed = in_array($v->id, $usedIds, true);
                                                $isLimitReached = $v->usage_limit !== null && (int) $v->used_count >= (int) $v->usage_limit;
                                                $meetsMin = $baseSubtotal >= (int) $v->min_order;
                                                $canUse = ! $isUsed && ! $isLimitReached && $meetsMin;
                                                $reason = $isUsed ? 'Đã sử dụng' : ($isLimitReached ? 'Hết lượt' : (! $meetsMin ? 'Đơn tối thiểu '.number_format((int) $v->min_order, 0, ',', '.').' ₫' : ''));
                                            @endphp
                                            <div class="bp-vcard {{ ! $canUse ? 'is-disabled' : '' }}" data-voucher-card="freeship" data-voucher-code="{{ $v->code }}">
                                                <div class="bp-vcard__info">
                                                    <span class="bp-vcard__code">
                                                        <span>{{ $v->code }}</span>
                                                        <span class="bp-vcard__badge bp-vcard__badge--ship">Freeship</span>
                                                    </span>
                                                    <span class="bp-vcard__desc">
                                                        Giảm {{ number_format((int) $v->value, 0, ',', '.') }} ₫ · Đơn từ {{ number_format((int) $v->min_order, 0, ',', '.') }} ₫
                                                        @if ($reason !== '')
                                                            · <strong style="color: var(--danger);">{{ $reason }}</strong>
                                                        @endif
                                                    </span>
                                                </div>
                                                <button
                                                    type="button"
                                                    class="btn-ghost bp-vcard__btn"
                                                    data-pick-freeship="{{ $v->code }}"
                                                    @disabled(! $canUse)
                                                >
                                                    Chọn
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if (isset($productVouchers) && $productVouchers->isNotEmpty())
                                <div class="bp-vgroup">
                                    <div class="bp-vgroup__title">
                                        <span>Mã giảm giá sản phẩm</span>
                                        <span class="bp-vgroup__hint">Chọn tối đa 1 mã</span>
                                    </div>
                                    <div class="bp-vlist">
                                        @foreach ($productVouchers as $v)
                                            @php
                                                $isUsed = in_array($v->id, $usedIds, true);
                                                $isLimitReached = $v->usage_limit !== null && (int) $v->used_count >= (int) $v->usage_limit;
                                                $meetsMin = $baseSubtotal >= (int) $v->min_order;
                                                $canUse = ! $isUsed && ! $isLimitReached && $meetsMin;
                                                $reason = $isUsed ? 'Đã sử dụng' : ($isLimitReached ? 'Hết lượt' : (! $meetsMin ? 'Đơn tối thiểu '.number_format((int) $v->min_order, 0, ',', '.').' ₫' : ''));
                                                $benefit = $v->type === 'percent'
                                                    ? 'Giảm '.(int) $v->value.'%'.($v->max_discount ? ' (tối đa '.number_format((int) $v->max_discount, 0, ',', '.').' ₫)' : '')
                                                    : 'Giảm '.number_format((int) $v->value, 0, ',', '.').' ₫';
                                            @endphp
                                            <div class="bp-vcard {{ ! $canUse ? 'is-disabled' : '' }}" data-voucher-card="product" data-voucher-code="{{ $v->code }}">
                                                <div class="bp-vcard__info">
                                                    <span class="bp-vcard__code">
                                                        <span>{{ $v->code }}</span>
                                                        <span class="bp-vcard__badge">Giảm giá</span>
                                                    </span>
                                                    <span class="bp-vcard__desc">
                                                        {{ $benefit }} · Đơn từ {{ number_format((int) $v->min_order, 0, ',', '.') }} ₫
                                                        @if ($reason !== '')
                                                            · <strong style="color: var(--danger);">{{ $reason }}</strong>
                                                        @endif
                                                    </span>
                                                </div>
                                                <button
                                                    type="button"
                                                    class="btn-ghost bp-vcard__btn"
                                                    data-pick-voucher="{{ $v->code }}"
                                                    @disabled(! $canUse)
                                                >
                                                    Chọn
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                {{-- Right Sticky Column: Cart Items + Tinted Order Summary --}}
                <aside class="bp-co__right">
                    <div class="bp-co__cart-box">
                        <h2 class="bp-co__cart-title">Sản phẩm trong đơn ({{ $cartData['total_quantity'] }})</h2>

                        @foreach ($cartData['vendors'] as $group)
                            <div class="bp-co__vendor-box">
                                <div class="bp-co__vendor-head">
                                    <span>{{ $group['vendor_name'] }}</span>
                                    <span>{{ count($group['items']) }} mặt hàng</span>
                                </div>

                                @foreach ($group['items'] as $item)
                                    <div class="bp-co__item">
                                        <div>
                                            <p class="bp-co__item-name">{{ $item['product_name'] }}</p>
                                            <p class="bp-co__item-meta">
                                                {{ $item['variant_name'] ?: 'Mặc định' }} · SKU: {{ $item['sku_code'] }} · SL: {{ $item['qty'] }}
                                            </p>
                                        </div>
                                        <span class="bp-co__item-price">
                                            {{ number_format($item['line_total'], 0, ',', '.') }} ₫
                                        </span>
                                    </div>
                                @endforeach

                                <div class="bp-co__vendor-sub">
                                    <span>Tạm tính gian hàng</span>
                                    <strong>{{ number_format($group['subtotal'], 0, ',', '.') }} ₫</strong>
                                </div>
                            </div>
                        @endforeach

                        <div class="bp-co__summary">
                            <h3>Tóm tắt đơn hàng</h3>

                            <div class="bp-co__summary-rows">
                                <div class="bp-co__summary-row">
                                    <span>Tổng số sản phẩm</span>
                                    <strong>{{ $cartData['total_quantity'] }}</strong>
                                </div>
                                <div class="bp-co__summary-row">
                                    <span>Số gian hàng</span>
                                    <strong>{{ count($cartData['vendors']) }}</strong>
                                </div>
                                <div class="bp-co__summary-row">
                                    <span>Tạm tính</span>
                                    <strong>{{ number_format($cartData['grand_total'], 0, ',', '.') }} ₫</strong>
                                </div>
                                <div class="bp-co__summary-row">
                                    <span>Giảm giá voucher</span>
                                    <strong id="bp-summary-discount" style="color: var(--ok);">0 ₫</strong>
                                </div>
                                <div class="bp-co__summary-row">
                                    <span>Phí vận chuyển</span>
                                    <strong>0 ₫</strong>
                                </div>
                            </div>

                            <div class="bp-co__summary-total">
                                <span>Tổng thanh toán</span>
                                <strong id="bp-summary-grand-total" data-base-total="{{ (int) $cartData['grand_total'] }}">{{ number_format($cartData['grand_total'], 0, ',', '.') }} ₫</strong>
                            </div>

                            <button type="submit" id="bp-checkout-submit" class="bp-co__submit">
                                Đặt hàng COD
                            </button>

                            <p style="margin: 0; font-size: 0.76rem; color: var(--muted); line-height: 1.5; text-align: center;">
                                Đơn hàng được bảo vệ chống trùng lặp giao dịch và giữ chỗ FEFO tự động.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('bp-checkout-form');
        const button = document.getElementById('bp-checkout-submit');
        const voucherInput = document.getElementById('bp-voucher-code');
        const freeshipInput = document.getElementById('bp-freeship-voucher-code');
        const voucherApply = document.getElementById('bp-voucher-apply');
        const voucherFeedback = document.getElementById('bp-voucher-feedback');
        const discountEl = document.getElementById('bp-summary-discount');
        const totalEl = document.getElementById('bp-summary-grand-total');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const fmt = (n) => Number(n || 0).toLocaleString('vi-VN') + ' ₫';

        const selectedSkuIds = @json($selectedSkuIds ?? []);

        function syncVoucherCards() {
            const prodCode = (voucherInput?.value || '').trim().toUpperCase();
            const shipCode = (freeshipInput?.value || '').trim().toUpperCase();

            document.querySelectorAll('[data-voucher-card="product"]').forEach((card) => {
                const active = prodCode !== '' && card.dataset.voucherCode === prodCode;
                card.classList.toggle('is-selected', active);
                const btn = card.querySelector('[data-pick-voucher]');
                if (btn) btn.textContent = active ? 'Đang chọn' : 'Chọn';
            });

            document.querySelectorAll('[data-voucher-card="freeship"]').forEach((card) => {
                const active = shipCode !== '' && card.dataset.voucherCode === shipCode;
                card.classList.toggle('is-selected', active);
                const btn = card.querySelector('[data-pick-freeship]');
                if (btn) btn.textContent = active ? 'Đang chọn' : 'Chọn';
            });
        }

        async function previewVoucher() {
            if (!voucherFeedback) return;
            const code = (voucherInput?.value || '').trim().toUpperCase();
            const freeshipCode = (freeshipInput?.value || '').trim().toUpperCase();
            const baseTotal = Number(totalEl?.dataset.baseTotal || 0);
            syncVoucherCards();

            if (!code && !freeshipCode) {
                if (discountEl) discountEl.textContent = '0 ₫';
                if (totalEl) totalEl.textContent = fmt(baseTotal);
                voucherFeedback.textContent = '';
                return;
            }

            voucherFeedback.style.color = 'var(--muted)';
            voucherFeedback.textContent = 'Đang kiểm tra mã giảm giá...';

            try {
                const payload = {
                    voucher_code: code,
                    freeship_voucher_code: freeshipCode,
                };
                if (Array.isArray(selectedSkuIds) && selectedSkuIds.length > 0) {
                    payload.selected_sku_ids = selectedSkuIds;
                }
                const res = await fetch('{{ route('customer.checkout.voucher-preview') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    if (discountEl) discountEl.textContent = '0 ₫';
                    if (totalEl) totalEl.textContent = fmt(baseTotal);
                    voucherFeedback.style.color = 'var(--danger)';
                    voucherFeedback.textContent = data.message || 'Mã giảm giá không hợp lệ.';
                    return;
                }

                if (discountEl) discountEl.textContent = data.discount > 0 ? '-' + fmt(data.discount) : '0 ₫';
                if (totalEl) totalEl.textContent = fmt(data.grand_total);
                voucherFeedback.style.color = 'var(--ok)';
                voucherFeedback.textContent = data.message;
            } catch {
                voucherFeedback.style.color = 'var(--danger)';
                voucherFeedback.textContent = 'Không thể kiểm tra mã giảm giá lúc này.';
            }
        }

        if (voucherApply) {
            voucherApply.addEventListener('click', previewVoucher);
        }
        document.querySelectorAll('[data-pick-voucher]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!voucherInput) return;
                const picked = (btn.getAttribute('data-pick-voucher') || '').toUpperCase();
                const current = voucherInput.value.trim().toUpperCase();
                voucherInput.value = current === picked ? '' : picked;
                previewVoucher();
            });
        });
        document.querySelectorAll('[data-pick-freeship]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!freeshipInput) return;
                const picked = (btn.getAttribute('data-pick-freeship') || '').toUpperCase();
                const current = freeshipInput.value.trim().toUpperCase();
                freeshipInput.value = current === picked ? '' : picked;
                previewVoucher();
            });
        });
        syncVoucherCards();

        if (!form || !button) {
            return;
        }

        const updateSubmitLabel = () => {
            const checked = form.querySelector('input[name="payment_method"]:checked');
            const label = checked && checked.value !== 'cod' ? 'Đặt hàng & Thanh toán trực tuyến' : 'Đặt hàng COD';
            button.textContent = label;
            button.dataset.defaultLabel = label;
        };
        form.querySelectorAll('input[name="payment_method"]').forEach((r) => r.addEventListener('change', updateSubmitLabel));
        updateSubmitLabel();

        form.addEventListener('submit', (event) => {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            if (!form.checkValidity()) {
                return;
            }

            form.dataset.submitting = 'true';
            button.disabled = true;
            button.textContent = 'Đang xử lý đơn hàng...';
        });

        window.addEventListener('pageshow', () => {
            form.dataset.submitting = 'false';
            button.disabled = false;
            button.textContent = button.dataset.defaultLabel || 'Đặt hàng COD';
        });
    })();
</script>
@endpush

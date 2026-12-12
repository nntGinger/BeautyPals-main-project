@extends('layouts.app')

@section('title', $product->name . ' — BeautyPals')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($product->description ?: $product->name . ' chính hãng minh bạch bảng thành phần INCI tại BeautyPals.')), 155))

@push('meta')
    @php
        $ogImgUrl = \App\Support\MediaUrl::product($product->images->first()?->path);
        $ogPrice = (int) ($product->skus->first()?->price ?? 0);
    @endphp
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $product->name }} — BeautyPals">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) ($product->description ?: $product->name)), 155) }}">
    <meta property="og:url" content="{{ route('catalog.show', $product->slug) }}">
    @if ($ogImgUrl)
        <meta property="og:image" content="{{ url($ogImgUrl) }}">
    @endif
    @if ($ogPrice > 0)
        <meta property="product:price:amount" content="{{ $ogPrice }}">
        <meta property="product:price:currency" content="VND">
    @endif
@endpush

@push('styles')
<style>
    .bp-pdp {
        display: grid;
        gap: 1.75rem;
        grid-template-columns: minmax(0, 1fr);
    }

    /* Sellzy 2-Column Product Hero (Vertical Thumb Rail + Rounded-3xl Showcase | Purchase Card) */
    .bp-pdp__hero {
        display: grid;
        grid-template-columns: minmax(0, 1.06fr) minmax(0, 1fr);
        gap: 2rem;
        align-items: start;
    }

    .bp-pdp__gallery {
        display: flex;
        gap: 1rem;
        align-items: flex-start;
    }

    .bp-pdp__thumbs {
        width: 88px;
        flex: none;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }

    .bp-pdp__thumb-btn {
        width: 88px;
        height: 88px;
        padding: 4px;
        border: 2px solid var(--line);
        border-radius: 14px;
        background: #fff;
        cursor: pointer;
        overflow: hidden;
        opacity: 0.7;
        transition: border-color 0.15s ease, opacity 0.15s ease;
    }

    .bp-pdp__thumb-btn.is-active,
    .bp-pdp__thumb-btn:hover {
        border-color: var(--accent-dark);
        opacity: 1;
    }

    .bp-pdp__thumb-btn img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }

    .bp-pdp__stage {
        position: relative;
        flex: 1;
        min-width: 0;
        aspect-ratio: 1 / 1;
        border-radius: 24px;
        border: 1px solid var(--line);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent-dark);
        font-weight: 700;
        letter-spacing: 0.1em;
        overflow: hidden;
        box-shadow: var(--bp-shadow-sm);
    }

    .bp-pdp__stage img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #fff;
        padding: 1rem;
        display: block;
    }

    .bp-pdp__nav-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 40px;
        height: 40px;
        padding: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid var(--line);
        color: var(--ink);
        font-size: 1.1rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(43, 33, 28, 0.08);
    }

    .bp-pdp__nav-btn:hover {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }

    .bp-pdp__nav-btn--prev { left: 12px; }
    .bp-pdp__nav-btn--next { right: 12px; }

    /* Right Sellzy Purchase Card */
    .bp-pdp__buy-card {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 24px;
        padding: 1.75rem;
        box-shadow: var(--bp-shadow-sm);
        display: grid;
        gap: 1.15rem;
    }

    .bp-pdp__top-tags {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .bp-pdp__tag {
        display: inline-flex;
        align-items: center;
        padding: 0.28rem 0.75rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        background: var(--bp-blush);
        color: var(--accent-dark);
    }

    .bp-pdp__tag--ok {
        background: #e5f4eb;
        color: #236542;
    }

    .bp-pdp__tag--danger {
        background: #fde7e5;
        color: var(--danger);
    }

    .bp-pdp__title {
        margin: 0;
        font-size: clamp(1.45rem, 2.5vw, 1.9rem);
        line-height: 1.3;
        color: var(--ink);
    }

    .bp-pdp__price-bar {
        display: flex;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .bp-pdp__price {
        font-size: clamp(1.55rem, 2.6vw, 2rem);
        font-weight: 800;
        color: var(--accent-dark);
        font-variant-numeric: tabular-nums;
    }

    .bp-pdp__stock-note {
        font-size: 0.88rem;
        font-weight: 600;
    }

    .bp-pdp__badges {
        display: flex;
        gap: 0.45rem;
        flex-wrap: wrap;
    }

    .bp-pdp__badge {
        padding: 0.25rem 0.72rem;
        border-radius: 999px;
        background: var(--bg);
        border: 1px solid var(--line);
        color: var(--ink);
        font-size: 0.8rem;
        font-weight: 600;
    }

    /* Dashed Purchase Block (Signature Sellzy PDP Divider) */
    .bp-pdp__purchase {
        padding: 1.25rem 0;
        border-top: 1px dashed var(--line);
        border-bottom: 1px dashed var(--line);
        display: grid;
        gap: 1.1rem;
    }

    .bp-pdp__field-label {
        margin: 0 0 0.55rem;
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--ink);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
    }

    .bp-pdp__sku-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
    }

    .bp-pdp__sku-pill {
        padding: 0.52rem 1.05rem;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: #fff;
        color: var(--ink);
        font-size: 0.86rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .bp-pdp__sku-pill:hover {
        border-color: var(--accent);
        background: var(--bp-blush);
        color: var(--accent-dark);
    }

    .bp-pdp__sku-pill.is-active {
        border-color: var(--accent);
        background: var(--accent);
        color: #fff;
    }

    .bp-pdp__sku-pill.is-oos {
        opacity: 0.6;
    }

    .bp-pdp__cart-row {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        flex-wrap: wrap;
    }

    .bp-pdp__cart-row label {
        margin: 0;
    }

    .bp-pdp__stepper {
        display: inline-flex;
        align-items: center;
        border: 1px solid var(--line);
        border-radius: 999px;
        background: #fff;
        padding: 0.2rem 0.35rem;
    }

    .bp-pdp__stepper button {
        width: 36px;
        height: 36px;
        padding: 0;
        border-radius: 50%;
        background: transparent;
        color: var(--ink);
        font-size: 1.1rem;
        font-weight: 700;
    }

    .bp-pdp__stepper button:hover {
        background: var(--bp-blush);
        color: var(--accent-dark);
    }

    .bp-pdp__stepper input[type="number"] {
        width: 58px;
        border: 0;
        padding: 0.35rem 0.25rem;
        text-align: center;
        font-weight: 700;
        font-size: 0.96rem;
        background: transparent;
    }

    .bp-pdp__stepper input[type="number"]:focus {
        outline: none;
    }

    .bp-pdp__cta-group {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.65rem;
        flex: 1;
        min-width: 240px;
    }

    .bp-pdp__cta {
        width: 100%;
        padding: 0.85rem 1.15rem;
        border-radius: 999px;
        font-size: 0.94rem;
        font-weight: 700;
        text-align: center;
        white-space: nowrap;
        border: 1.5px solid var(--accent);
    }

    .bp-pdp__cta--cart {
        background: var(--bp-blush);
        border-color: var(--bp-blush-strong);
        color: var(--accent-dark);
    }

    .bp-pdp__cta--cart:hover {
        background: #f5d8dd;
        border-color: var(--accent);
        color: var(--accent-dark);
    }

    .bp-pdp__cta--buy {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }

    .bp-pdp__cta--buy:hover {
        background: var(--accent-dark);
        border-color: var(--accent-dark);
        color: #fff;
    }

    .bp-pdp__cta:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    @media (max-width: 480px) {
        .bp-pdp__cta-group {
            grid-template-columns: 1fr;
            min-width: 100%;
        }
    }

    .bp-pdp__meta-list {
        display: grid;
        gap: 0.55rem;
        font-size: 0.88rem;
    }

    .bp-pdp__meta-row {
        display: flex;
        align-items: baseline;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .bp-pdp__meta-row span {
        color: var(--muted);
        min-width: 118px;
    }

    /* Sellzy Tabbed Details Card */
    .bp-pdp__tabs-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 1rem 1.4rem 0;
        border-bottom: 1px solid var(--line);
        background: var(--bp-cream);
    }

    .bp-pdp__tab-btn {
        padding: 0.7rem 1.15rem;
        border-radius: 12px 12px 0 0;
        border: 1px solid transparent;
        border-bottom: 0;
        background: transparent;
        color: var(--muted);
        font-size: 0.92rem;
        font-weight: 700;
        cursor: pointer;
    }

    .bp-pdp__tab-btn:hover {
        background: var(--bp-blush);
        color: var(--accent-dark);
    }

    .bp-pdp__tab-btn.is-active {
        background: #fff;
        color: var(--accent-dark);
        border-color: var(--line);
        margin-bottom: -1px;
        padding-bottom: calc(0.7rem + 1px);
    }

    .bp-pdp__tab-panel {
        padding: 1.5rem;
    }

    .bp-pdp__tab-panel[data-tab-hidden="true"] {
        display: none;
    }

    .bp-pdp__table-wrap {
        overflow-x: auto;
    }

    .bp-pdp__table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.92rem;
    }

    .bp-pdp__table th {
        padding: 0.75rem 0.85rem;
        background: var(--bg);
        color: var(--muted);
        font-size: 0.8rem;
        font-weight: 700;
        text-align: left;
        border-bottom: 1px solid var(--line);
        white-space: nowrap;
    }

    .bp-pdp__table td {
        padding: 0.85rem;
        border-bottom: 1px solid var(--line);
        vertical-align: middle;
    }

    .bp-pdp__table tr:last-child td {
        border-bottom: 0;
    }

    @media (max-width: 980px) {
        .bp-pdp__hero {
            grid-template-columns: minmax(0, 1fr);
        }

        .bp-pdp__gallery {
            flex-direction: column-reverse;
        }

        .bp-pdp__thumbs {
            width: 100%;
            flex-direction: row;
            flex-wrap: wrap;
        }

        .bp-pdp__thumb-btn {
            width: 72px;
            height: 72px;
        }
    }

    @media (max-width: 560px) {
        .bp-pdp__buy-card,
        .bp-pdp__tab-panel {
            padding: 1.15rem;
        }
    }
</style>
@endpush

@section('content')
@php
    $existingImages = $product->images->filter(
        fn ($img) => \App\Support\MediaUrl::product($img->path) !== null
    )->values();

    $defaultSku = $product->skus->first(fn ($s) => (int) ($skuAvailability[$s->id] ?? 0) > 0)
        ?? $product->skus->first();
    $defaultAvail = $defaultSku ? (int) ($skuAvailability[$defaultSku->id] ?? 0) : 0;
    $defaultExpiry = $defaultSku ? ($nearestExpiry[$defaultSku->id] ?? null) : null;
    $totalProductStock = collect($skuAvailability)->sum();
@endphp

<div class="bp-pdp">
    @include('partials.breadcrumbs', [
        'items' => array_values(array_filter([
            ['label' => 'Trang chủ', 'url' => route('home')],
            ['label' => 'Sản phẩm', 'url' => route('catalog.index')],
            $product->category ? ['label' => $product->category->name, 'url' => route('catalog.index', ['category_id' => $product->category->id])] : null,
            ['label' => $product->name],
        ])),
    ])

    {{-- 1. Sellzy 2-Column Product Hero --}}
    <section class="bp-pdp__hero">
        <div class="bp-pdp__gallery">
            @if ($existingImages->count() > 1)
                <div class="bp-pdp__thumbs" role="list" aria-label="Ảnh thu nhỏ sản phẩm">
                    @foreach ($existingImages as $index => $image)
                        @php $imgUrl = \App\Support\MediaUrl::product($image->path); @endphp
                        <button
                            type="button"
                            class="bp-pdp__thumb-btn {{ $index === 0 ? 'is-active' : '' }}"
                            data-bp-gallery-src="{{ $imgUrl }}"
                            data-bp-gallery-index="{{ $index }}"
                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                            aria-label="Xem ảnh {{ $index + 1 }} của {{ $product->name }}"
                        >
                            <img src="{{ $imgUrl }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="bp-pdp__stage">
                @if ($existingImages->isNotEmpty())
                    <img id="bp-pdp-main-img" src="{{ \App\Support\MediaUrl::product($existingImages->first()->path) }}" alt="{{ $product->name }}">
                @else
                    <span>BEAUTYPALS</span>
                @endif

                @if ($existingImages->count() > 1)
                    <button type="button" class="bp-pdp__nav-btn bp-pdp__nav-btn--prev" id="bp-pdp-prev" aria-label="Ảnh trước">‹</button>
                    <button type="button" class="bp-pdp__nav-btn bp-pdp__nav-btn--next" id="bp-pdp-next" aria-label="Ảnh tiếp theo">›</button>
                @endif
            </div>
        </div>

        <div class="bp-pdp__buy-card">
            <div class="bp-pdp__top-tags">
                <span class="bp-pdp__tag">{{ $product->brand?->name ?: 'BeautyPals' }}</span>
                @if ($product->category)
                    <span class="bp-pdp__tag" style="background: var(--bg); color: var(--muted);">{{ $product->category->name }}</span>
                @endif
                <span class="bp-pdp__tag {{ $totalProductStock > 0 ? 'bp-pdp__tag--ok' : 'bp-pdp__tag--danger' }}">
                    {{ $totalProductStock > 0 ? 'Còn hàng' : 'Tạm hết hàng' }}
                </span>
            </div>

            <h1 class="bp-pdp__title">{{ $product->name }}</h1>

            @if (($reviewSummary['count'] ?? 0) > 0)
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; margin-top: -0.35rem;">
                    <span style="color: #d9822b; font-weight: 700;">★ {{ number_format((float) $reviewSummary['avg'], 1) }}</span>
                    <span class="muted">({{ $reviewSummary['count'] }} đánh giá từ khách đã mua)</span>
                </div>
            @endif

            @if ($defaultSku)
                <div class="bp-pdp__price-bar">
                    <span class="bp-pdp__price" id="bp-pdp-price">
                        {{ number_format((int) $defaultSku->price, 0, ',', '.') }} ₫
                    </span>
                    <span class="bp-pdp__stock-note" id="bp-pdp-stock-text" style="color: {{ $defaultAvail > 0 ? 'var(--ok)' : 'var(--danger)' }};">
                        @if ($defaultAvail > 0)
                            Còn {{ $defaultAvail }} sản phẩm
                        @else
                            Tạm hết hàng
                        @endif
                    </span>
                </div>
            @endif

            @if ($product->skinTypes->isNotEmpty())
                <div class="bp-pdp__badges">
                    @foreach ($product->skinTypes as $skinType)
                        <span class="bp-pdp__badge">{{ $skinType->name }}</span>
                    @endforeach
                </div>
            @endif

            @if ($product->description)
                <p style="margin: 0; line-height: 1.65; color: var(--muted); font-size: 0.94rem;">
                    {{ $product->description }}
                </p>
            @endif

            {{-- Dashed Purchase Section --}}
            <div class="bp-pdp__purchase">
                @if ($product->skus->isNotEmpty())
                    <div>
                        <p class="bp-pdp__field-label">
                            <span>Phiên bản / Dung tích:</span>
                            <span class="muted" style="font-weight: 500; font-size: 0.82rem;" id="bp-pdp-variant-label">
                                {{ $defaultSku?->variant_name ?: 'Phiên bản mặc định' }}
                            </span>
                        </p>

                        <div class="bp-pdp__sku-pills" role="radiogroup" aria-label="Chọn phiên bản sản phẩm">
                            @foreach ($product->skus as $sku)
                                @php
                                    $available = (int) ($skuAvailability[$sku->id] ?? 0);
                                    $expiry = $nearestExpiry[$sku->id] ?? null;
                                    $isSelected = $defaultSku && $defaultSku->id === $sku->id;
                                @endphp
                                <button
                                    type="button"
                                    class="bp-pdp__sku-pill {{ $isSelected ? 'is-active' : '' }} {{ $available <= 0 ? 'is-oos' : '' }}"
                                    data-sku-id="{{ $sku->id }}"
                                    data-sku-code="{{ $sku->sku_code }}"
                                    data-sku-variant="{{ $sku->variant_name ?: 'Phiên bản mặc định' }}"
                                    data-sku-price="{{ number_format((int) $sku->price, 0, ',', '.') }} ₫"
                                    data-sku-available="{{ $available }}"
                                    data-sku-expiry="{{ $expiry ? $expiry->format('d/m/Y') : '—' }}"
                                >
                                    {{ $sku->variant_name ?: 'Mặc định' }}@if ($sku->size && ! str_contains((string) $sku->variant_name, (string) $sku->size)) ({{ $sku->size }})@endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        @auth
                            @if (auth()->user()->isCustomer())
                                <form method="POST" action="{{ route('customer.cart.store') }}" class="bp-pdp__cart-row" id="bp-pdp-cart-form" data-ajax-cart>
                                    @csrf
                                    <input type="hidden" name="sku_id" id="bp-pdp-sku-input" value="{{ $defaultSku?->id }}">

                                    <div class="bp-pdp__stepper">
                                        <button type="button" id="bp-qty-dec" aria-label="Giảm số lượng">−</button>
                                        <label for="bp-pdp-qty">Số lượng</label>
                                        <input
                                            id="bp-pdp-qty"
                                            type="number"
                                            name="qty"
                                            value="1"
                                            min="1"
                                            max="{{ max(1, $defaultAvail) }}"
                                            step="1"
                                            required
                                        >
                                        <button type="button" id="bp-qty-inc" aria-label="Tăng số lượng">+</button>
                                    </div>

                                    <div class="bp-pdp__cta-group">
                                        <button
                                            type="submit"
                                            class="bp-pdp__cta bp-pdp__cta--cart"
                                            id="bp-pdp-submit"
                                            @disabled($defaultAvail <= 0)
                                        >
                                            {{ $defaultAvail > 0 ? 'Thêm vào giỏ' : 'Tạm hết hàng' }}
                                        </button>
                                        <button
                                            type="submit"
                                            name="buy_now"
                                            value="1"
                                            class="bp-pdp__cta bp-pdp__cta--buy"
                                            id="bp-pdp-buy-now"
                                            @disabled($defaultAvail <= 0)
                                        >
                                            Mua ngay
                                        </button>
                                    </div>
                                </form>

                                <form method="POST" action="{{ route('customer.wishlist.toggle', $product) }}" data-wishlist-form style="margin-top: 0.65rem;">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="btn-ghost {{ ! empty($isWishlisted) ? 'is-active' : '' }}"
                                        data-wishlist-text
                                        aria-pressed="{{ ! empty($isWishlisted) ? 'true' : 'false' }}"
                                        style="width: 100%; border-radius: 999px; font-size: 0.88rem;"
                                    >
                                        {{ ! empty($isWishlisted) ? '♥ Đã yêu thích' : '♡ Yêu thích' }}
                                    </button>
                                </form>
                            @else
                                <p class="muted" style="margin: 0; font-size: 0.9rem;">
                                    Bạn đang xem ở chế độ {{ auth()->user()->role }} (chỉ tài khoản khách hàng mới có thể đặt mua).
                                </p>
                            @endif
                        @else
                            <div class="bp-pdp__cart-row">
                                <a class="btn bp-pdp__cta" href="{{ route('login') }}">Đăng nhập để mua</a>
                                <a class="btn btn-ghost" href="{{ route('register') }}">Tạo tài khoản</a>
                            </div>
                        @endauth
                    </div>
                @endif
            </div>

            {{-- Product Extra Metadata --}}
            <div class="bp-pdp__meta-list">
                <div class="bp-pdp__meta-row">
                    <span>Mã SKU:</span>
                    <strong id="bp-pdp-sku-code"><code>{{ $defaultSku?->sku_code ?? '—' }}</code></strong>
                </div>
                <div class="bp-pdp__meta-row">
                    <span>HSD gần nhất:</span>
                    <strong id="bp-pdp-expiry">{{ $defaultExpiry ? $defaultExpiry->format('d/m/Y') : '—' }}</strong>
                </div>
                <div class="bp-pdp__meta-row">
                    <span>Gian hàng:</span>
                    <strong>
                        @if ($product->vendor)
                            <a href="{{ route('stores.show', $product->vendor) }}">{{ $product->vendor->store_name }}</a>
                        @else
                            —
                        @endif
                    </strong>
                </div>
                <div class="bp-pdp__meta-row">
                    <span>Danh mục:</span>
                    <strong>{{ $product->category?->name ?? '—' }}</strong>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Sellzy Tabbed Product Info (Ingredients INCI / Versions & Stock / Description) --}}
    <section class="bp-sz-card">
        <div class="bp-pdp__tabs-bar" role="tablist" aria-label="Thông tin chi tiết sản phẩm">
            <button type="button" class="bp-pdp__tab-btn is-active" role="tab" aria-selected="true" data-bp-tab="inci">
                Bảng thành phần (INCI)
            </button>
            <button type="button" class="bp-pdp__tab-btn" role="tab" aria-selected="false" data-bp-tab="skus">
                Phiên bản &amp; Tồn kho ({{ $product->skus->count() }})
            </button>
            <button type="button" class="bp-pdp__tab-btn" role="tab" aria-selected="false" data-bp-tab="desc">
                Mô tả sản phẩm
            </button>
            <button type="button" class="bp-pdp__tab-btn" role="tab" aria-selected="false" data-bp-tab="reviews">
                Đánh giá ({{ $reviewSummary['count'] ?? 0 }})
            </button>
        </div>

        <div class="bp-pdp__tab-panel" data-bp-panel="inci" role="tabpanel">
            @if ($product->ingredients->isEmpty())
                <p class="muted" style="margin: 0;">Sản phẩm chưa cập nhật danh sách thành phần chi tiết.</p>
            @else
                <div class="bp-pdp__table-wrap" data-scroll-region role="region" aria-label="Bảng thành phần sản phẩm">
                    <table class="bp-pdp__table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Tên hiển thị</th>
                                <th>Tên chuẩn INCI</th>
                                <th>Tên gọi khác (Alias)</th>
                                <th>Nồng độ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($product->ingredients as $ingredient)
                                <tr>
                                    <td>{{ $ingredient->pivot?->position ?? $loop->iteration }}</td>
                                    <td><strong>{{ $ingredient->display_name }}</strong></td>
                                    <td><code>{{ $ingredient->inci_name }}</code></td>
                                    <td>{{ $ingredient->aliases->pluck('alias')->implode(', ') ?: '—' }}</td>
                                    <td>{{ $ingredient->pivot?->concentration !== null ? $ingredient->pivot->concentration . '%' : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="bp-pdp__tab-panel" data-bp-panel="skus" data-tab-hidden="true" role="tabpanel">
            <div class="bp-pdp__table-wrap">
                <table class="bp-pdp__table">
                    <thead>
                        <tr>
                            <th>Phiên bản</th>
                            <th>Mã SKU</th>
                            <th>Giá bán</th>
                            <th>Tồn khả dụng</th>
                            <th>HSD gần nhất</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($product->skus as $sku)
                            @php
                                $avail = (int) ($skuAvailability[$sku->id] ?? 0);
                                $exp = $nearestExpiry[$sku->id] ?? null;
                            @endphp
                            <tr>
                                <td><strong>{{ $sku->variant_name ?: 'Phiên bản mặc định' }}</strong>@if ($sku->size) <span class="muted">({{ $sku->size }})</span>@endif</td>
                                <td><code>{{ $sku->sku_code }}</code></td>
                                <td style="font-weight: 700; color: var(--accent-dark);">{{ number_format((int) $sku->price, 0, ',', '.') }} ₫</td>
                                <td>
                                    @if ($avail > 0)
                                        <span style="color: var(--ok); font-weight: 600;">Còn {{ $avail }} sản phẩm</span>
                                    @else
                                        <span style="color: var(--danger); font-weight: 600;">Tạm hết hàng</span>
                                    @endif
                                </td>
                                <td>{{ $exp ? $exp->format('d/m/Y') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bp-pdp__tab-panel" data-bp-panel="desc" data-tab-hidden="true" role="tabpanel">
            <p style="margin: 0; line-height: 1.75; color: var(--ink);">
                {{ $product->description ?: 'Đang cập nhật mô tả chi tiết cho sản phẩm này.' }}
            </p>
        </div>

        <div class="bp-pdp__tab-panel" data-bp-panel="reviews" data-tab-hidden="true" role="tabpanel" id="product-reviews">
            @php
                $revCount = (int) ($reviewSummary['count'] ?? 0);
                $revAvg = (float) ($reviewSummary['avg'] ?? 0);
                $revDist = $reviewSummary['distribution'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
            @endphp
            @if ($revCount === 0)
                <p class="muted" style="margin: 0;">Sản phẩm chưa có đánh giá. Khách hàng đã nhận hàng có thể gửi đánh giá trong trang chi tiết đơn hàng.</p>
            @else
                <div class="bp-review-overview">
                    <div class="bp-review-score">
                        <strong>{{ number_format($revAvg, 1, ',', '.') }} / 5 sao</strong>
                        <div style="color: #d9822b; font-size: 1.1rem; margin: 0.25rem 0;">
                            @for ($s = 1; $s <= 5; $s++)
                                <span>{{ $s <= round($revAvg) ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <span class="muted" style="font-size: 0.84rem;">{{ $revCount }} đánh giá đã xác minh</span>
                    </div>

                    <div class="bp-review-bars">
                        @foreach ([5, 4, 3, 2, 1] as $star)
                            @php
                                $cnt = (int) ($revDist[$star] ?? 0);
                                $pct = $revCount > 0 ? (int) round(($cnt / $revCount) * 100) : 0;
                            @endphp
                            <div class="bp-review-bar-row">
                                <span>{{ $star }} ★</span>
                                <div class="bp-review-bar-track"><span style="width: {{ $pct }}%"></span></div>
                                <span style="text-align: right;">{{ $cnt }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bp-review-list">
                    @foreach ($reviews as $review)
                        <article class="bp-review-item">
                            <div class="bp-review-item__head">
                                <div>
                                    <strong>{{ $review->customer?->name ?? 'Khách hàng BeautyPals' }}</strong>
                                    <span class="bp-pdp__badge" style="margin-left: 0.35rem; font-size: 0.72rem; padding: 0.12rem 0.5rem;">Đã mua hàng</span>
                                    <span style="color: #d9822b; margin-left: 0.45rem; font-weight: 700;">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}</span>
                                </div>
                                <span class="muted" style="font-size: 0.8rem;">{{ $review->created_at?->format('d/m/Y') }}</span>
                            </div>
                            @if ($review->comment)
                                <p style="margin: 0; line-height: 1.6; color: var(--ink); font-size: 0.92rem;">{{ $review->comment }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>

                @if ($reviews->hasPages())
                    <div class="operations-pagination">
                        @if ($reviews->previousPageUrl())
                            <a class="btn btn-ghost" href="{{ $reviews->previousPageUrl() }}#product-reviews">« Trang trước</a>
                        @endif
                        <span>Trang {{ $reviews->currentPage() }} / {{ $reviews->lastPage() }}</span>
                        @if ($reviews->nextPageUrl())
                            <a class="btn btn-ghost" href="{{ $reviews->nextPageUrl() }}#product-reviews">Trang sau »</a>
                        @endif
                    </div>
                @endif
            @endif
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Gallery thumbnails + prev/next arrows
    const mainImg = document.getElementById('bp-pdp-main-img');
    const thumbBtns = Array.from(document.querySelectorAll('[data-bp-gallery-src]'));
    let activeIdx = 0;

    function showSlide(idx) {
        if (!mainImg || !thumbBtns.length) return;
        activeIdx = (idx + thumbBtns.length) % thumbBtns.length;
        mainImg.src = thumbBtns[activeIdx].getAttribute('data-bp-gallery-src');
        thumbBtns.forEach((thumbnail, index) => {
            const active = index === activeIdx;
            thumbnail.classList.toggle('is-active', active);
            thumbnail.setAttribute('aria-pressed', String(active));
        });
    }

    thumbBtns.forEach((btn, idx) => btn.addEventListener('click', () => showSlide(idx)));
    const prevBtn = document.getElementById('bp-pdp-prev');
    const nextBtn = document.getElementById('bp-pdp-next');
    if (prevBtn) prevBtn.addEventListener('click', () => showSlide(activeIdx - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => showSlide(activeIdx + 1));

    // 2. SKU pill selector + quantity stepper
    const skuPills = document.querySelectorAll('.bp-pdp__sku-pill');
    const priceEl = document.getElementById('bp-pdp-price');
    const stockEl = document.getElementById('bp-pdp-stock-text');
    const variantLabelEl = document.getElementById('bp-pdp-variant-label');
    const skuCodeEl = document.getElementById('bp-pdp-sku-code');
    const expiryEl = document.getElementById('bp-pdp-expiry');
    const skuInput = document.getElementById('bp-pdp-sku-input');
    const qtyInput = document.getElementById('bp-pdp-qty');
    const submitBtn = document.getElementById('bp-pdp-submit');
    const buyNowBtn = document.getElementById('bp-pdp-buy-now');

    skuPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            skuPills.forEach((p) => p.classList.remove('is-active'));
            pill.classList.add('is-active');

            const avail = parseInt(pill.dataset.skuAvailable || '0', 10);
            if (priceEl) priceEl.textContent = pill.dataset.skuPrice;
            if (variantLabelEl) variantLabelEl.textContent = pill.dataset.skuVariant;
            if (skuCodeEl) skuCodeEl.innerHTML = '<code>' + pill.dataset.skuCode + '</code>';
            if (expiryEl) expiryEl.textContent = pill.dataset.skuExpiry;
            if (stockEl) {
                stockEl.textContent = avail > 0 ? ('Còn ' + avail + ' sản phẩm') : 'Tạm hết hàng';
                stockEl.style.color = avail > 0 ? 'var(--ok)' : 'var(--danger)';
            }
            if (skuInput) skuInput.value = pill.dataset.skuId;
            if (qtyInput) {
                qtyInput.max = String(Math.max(1, avail));
                if (parseInt(qtyInput.value || '1', 10) > Math.max(1, avail)) {
                    qtyInput.value = String(Math.max(1, avail));
                }
            }
            if (submitBtn) {
                submitBtn.disabled = avail <= 0;
                submitBtn.textContent = avail > 0 ? 'Thêm vào giỏ' : 'Tạm hết hàng';
            }
            if (buyNowBtn) {
                buyNowBtn.disabled = avail <= 0;
            }
        });
    });

    const decBtn = document.getElementById('bp-qty-dec');
    const incBtn = document.getElementById('bp-qty-inc');
    if (decBtn && qtyInput) {
        decBtn.addEventListener('click', () => {
            const v = Math.max(1, parseInt(qtyInput.value || '1', 10) - 1);
            qtyInput.value = String(v);
        });
    }
    if (incBtn && qtyInput) {
        incBtn.addEventListener('click', () => {
            const max = parseInt(qtyInput.max || '99', 10);
            const v = Math.min(max, parseInt(qtyInput.value || '1', 10) + 1);
            qtyInput.value = String(v);
        });
    }

    // 3. Tabs
    const tabBtns = document.querySelectorAll('[data-bp-tab]');
    const tabPanels = document.querySelectorAll('[data-bp-panel]');
    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-bp-tab');
            tabBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            tabPanels.forEach((panel) => {
                panel.setAttribute('data-tab-hidden', panel.getAttribute('data-bp-panel') === target ? 'false' : 'true');
            });
        });
    });
});
</script>
@endpush

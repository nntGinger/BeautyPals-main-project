@php
    $imgUrl = \App\Support\MediaUrl::product($item->image_path ?? null);
    $inStock = (bool) $item->in_stock;
    $badgeText = $badgeLabel ?? ($inStock ? 'Còn hàng' : 'Hết hàng');
    $badgeClass = ! $inStock
        ? 'bp-pcard__badge--out'
        : (($badgeLabel ?? null) === 'MỚI' ? 'bp-pcard__badge--new' : 'bp-pcard__badge--in');
    $canQuickAdd = auth()->check()
        && auth()->user()->isCustomer()
        && $inStock
        && (int) ($item->sku_count ?? 1) === 1
        && ! empty($item->default_sku_id);
    $reviewCount = (int) ($item->review_count ?? 0);
    $avgRating = (float) ($item->avg_rating ?? 0);
    $filledStars = $reviewCount > 0 ? (int) round($avgRating) : 0;
    $soldQty = (int) ($item->sold_qty ?? 0);
    $availStock = (int) ($item->available_stock ?? 0);
    $stockTotal = max(1, $soldQty + $availStock);
    $stockPct = $availStock > 0 ? min(100, max(12, (int) round(($soldQty / $stockTotal) * 100))) : 100;
    $inWishlist = in_array((int) $item->id, $wishlistedIds ?? [], true);
@endphp

<article class="bp-pcard {{ ! empty($elevated) ? 'bp-pcard--elevated' : '' }}" style="position: relative;"
         @if (! empty($withFilterAttrs))
             data-parent-cat="{{ (int) ($item->parent_category_id ?? 0) }}"
             data-leaf-cat="{{ (int) ($item->category_id ?? 0) }}"
         @endif>
    @auth
        @if (auth()->user()->isCustomer())
            <form method="POST" action="{{ route('customer.wishlist.toggle', $item->id) }}" data-wishlist-form class="bp-wish-float-form" style="top: 1.25rem; right: 1.25rem;">
                @csrf
                <button type="submit" class="bp-wish-icon-btn {{ $inWishlist ? 'is-active' : '' }}" aria-pressed="{{ $inWishlist ? 'true' : 'false' }}" aria-label="{{ $inWishlist ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}">
                    {{ $inWishlist ? '♥' : '♡' }}
                </button>
            </form>
        @endif
    @endauth
    <a class="bp-pcard__media" href="{{ route('catalog.show', $item->slug) }}">
        @if ($imgUrl)
            <img src="{{ $imgUrl }}" alt="{{ $item->name }}" width="260" height="260" loading="lazy" decoding="async">
        @else
            <span class="bp-pcard__placeholder">BEAUTYPALS</span>
        @endif
        <span class="bp-pcard__badge {{ $badgeClass }}">{{ $badgeText }}</span>
    </a>

    <div class="bp-pcard__body">
        <div class="bp-pcard__meta">{{ $item->brand_name ?: 'BeautyPals' }} · {{ $item->category_name }}</div>

        <h3 class="bp-pcard__title">
            <a href="{{ route('catalog.show', $item->slug) }}">{{ $item->name }}</a>
        </h3>

        <div class="bp-pcard__rating">
            @if ($reviewCount > 0)
                <span class="bp-pcard__stars" aria-label="{{ number_format($avgRating, 1) }} trên 5 sao">
                    @for ($s = 1; $s <= 5; $s++)
                        <span class="{{ $s <= $filledStars ? 'is-on' : 'is-off' }}" aria-hidden="true">★</span>
                    @endfor
                </span>
                <span class="bp-pcard__rating-text">{{ number_format($avgRating, 1) }} ({{ $reviewCount }})</span>
            @else
                <span class="bp-pcard__verified">✓ Đã kiểm duyệt INCI</span>
            @endif
        </div>

        <div class="bp-pcard__store">
            Gian hàng:
            @if (! empty($item->vendor_id))
                <a href="{{ route('stores.show', $item->vendor_id) }}">{{ $item->vendor_name }}</a>
            @else
                {{ $item->vendor_name }}
            @endif
        </div>

        <div class="bp-pcard__price">{{ number_format((int) $item->price, 0, ',', '.') }} ₫</div>

        @if (! empty($showStockMeter))
            <div class="bp-pcard__stock">
                <div class="bp-pcard__stock-bar">
                    <span style="width: {{ $stockPct }}%"></span>
                </div>
                <div class="bp-pcard__stock-meta">
                    <span>Đã bán: <strong>{{ $soldQty }}</strong></span>
                    <span>Còn sẵn: <strong>{{ $availStock }}</strong></span>
                </div>
            </div>
        @endif

        <div class="bp-pcard__action">
            @if ($inStock)
                <div class="bp-pcard__actions">
                    @if ($canQuickAdd)
                        <form method="POST" action="{{ route('customer.cart.store') }}" data-ajax-cart>
                            @csrf
                            <input type="hidden" name="sku_id" value="{{ $item->default_sku_id }}">
                            <input type="hidden" name="qty" value="1">
                            <button type="submit" class="bp-pcard__btn bp-pcard__btn--cart" aria-label="Thêm {{ $item->name }} vào giỏ hàng">
                                Thêm vào giỏ
                            </button>
                        </form>
                    @else
                        <button
                            type="button"
                            class="bp-pcard__btn bp-pcard__btn--cart"
                            data-open-quick-buy="{{ $item->id }}"
                            data-quick-mode="cart"
                            aria-label="Chọn phân loại để thêm {{ $item->name }} vào giỏ hàng"
                        >
                            Thêm vào giỏ
                        </button>
                    @endif

                    <button
                        type="button"
                        class="bp-pcard__btn bp-pcard__btn--buy"
                        data-open-quick-buy="{{ $item->id }}"
                        data-quick-mode="buy"
                        aria-label="Mua ngay {{ $item->name }}"
                    >
                        Mua ngay
                    </button>
                </div>
            @else
                <a class="bp-pcard__btn bp-pcard__btn--muted" href="{{ route('catalog.show', $item->slug) }}">Tạm hết hàng</a>
            @endif
        </div>
    </div>
</article>


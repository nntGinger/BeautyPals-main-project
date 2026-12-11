@extends('layouts.app')

@section('title', $product->name . ' — BeautyPals')

@push('styles')
<style>
    .bp-pdp {
        display: grid;
        gap: 1.5rem;
        grid-template-columns: minmax(0, 1fr);
    }

    .bp-pdp__hero {
        display: grid;
        grid-template-columns: minmax(260px, 380px) minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
    }

    .bp-pdp__gallery {
        display: grid;
        gap: 0.75rem;
    }

    .bp-pdp__image {
        aspect-ratio: 1 / 1;
        border-radius: 16px;
        border: 1px solid var(--line);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent-dark);
        font-weight: 700;
        letter-spacing: 0.1em;
        overflow: hidden;
    }

    .bp-pdp__image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #fff;
        padding: 0.75rem;
        box-sizing: border-box;
        display: block;
    }

    .bp-pdp__thumbs {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .bp-pdp__thumb-btn {
        padding: 0;
        border: 2px solid var(--line);
        border-radius: 10px;
        background: #fff;
        cursor: pointer;
        overflow: hidden;
        width: 68px;
        height: 68px;
    }

    .bp-pdp__thumb-btn.is-active,
    .bp-pdp__thumb-btn:hover {
        border-color: var(--accent-dark);
    }

    .bp-pdp__thumbs img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #fff;
        display: block;
    }

    .bp-pdp__badges {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin: 0.65rem 0 1rem;
    }

    .bp-pdp__badge {
        padding: 0.25rem 0.7rem;
        border-radius: 999px;
        background: #faf1ef;
        color: var(--accent-dark);
        font-size: 0.82rem;
        font-weight: 600;
    }

    .bp-pdp__sku-list {
        display: grid;
        gap: 0.9rem;
        margin-top: 1.25rem;
    }

    .bp-pdp__sku {
        border: 1px solid var(--line);
        border-radius: 14px;
        min-width: 0;
        overflow-wrap: anywhere;
        padding: 1rem 1.15rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
        background: #fffdfb;
    }

    .bp-pdp__sku-price {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--accent-dark);
    }

    .bp-pdp__cart-form {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    .bp-pdp__cart-form label { margin: 0; }

    .bp-pdp__cart-form input[type="number"] {
        width: 78px;
        padding: 0.5rem 0.6rem;
        border: 1px solid var(--line);
        border-radius: 10px;
        text-align: center;
        font: inherit;
    }

    .bp-pdp__table-wrap {
        overflow-x: auto;
    }

    .bp-pdp__table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.94rem;
    }

    .bp-pdp__table th,
    .bp-pdp__table td {
        padding: 0.65rem 0.75rem;
        border-bottom: 1px solid var(--line);
        text-align: left;
    }

    @@media (max-width: 760px) {
        .bp-pdp__hero {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>
@endpush

@section('content')
@php
    $existingImages = $product->images->filter(
        fn ($img) => ! empty($img->path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($img->path)
    )->values();
@endphp

<div class="bp-pdp">
    <p style="margin: 0;">
        <a href="{{ route('catalog.index') }}">← Quay lại danh mục sản phẩm</a>
    </p>

    <section class="card bp-pdp__hero">
        <div class="bp-pdp__gallery">
            <div class="bp-pdp__image">
                @if ($existingImages->isNotEmpty())
                    <img id="bp-pdp-main-img" src="{{ \Illuminate\Support\Facades\Storage::url($existingImages->first()->path) }}" alt="{{ $product->name }}">
                @else
                    <span>BEAUTYPALS</span>
                @endif
            </div>

            @if ($existingImages->count() > 1)
                <div class="bp-pdp__thumbs">
                    @foreach ($existingImages as $index => $image)
                        @php $imgUrl = \Illuminate\Support\Facades\Storage::url($image->path); @endphp
                        <button
                            type="button"
                            class="bp-pdp__thumb-btn {{ $index === 0 ? 'is-active' : '' }}"
                            data-bp-gallery-src="{{ $imgUrl }}"
                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                            aria-label="Xem ảnh {{ $index + 1 }} của {{ $product->name }}"
                        >
                            <img src="{{ $imgUrl }}" alt="{{ $product->name }}">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <p class="muted" style="margin: 0 0 0.35rem;">
                {{ $product->brand?->name ?: 'BeautyPals' }} · {{ $product->category?->name }}
            </p>
            <h1 style="margin: 0 0 0.5rem;">{{ $product->name }}</h1>
            @if (auth()->user()?->isCustomer())
                <x-wishlist-button :product-id="$product->id" :product-name="$product->name" :saved="$saved" />
            @endif
            <p class="muted" style="margin: 0;">
                Gian hàng: <strong>{{ $product->vendor?->store_name }}</strong>
            </p>

            @if ($product->skinTypes->isNotEmpty())
                <div class="bp-pdp__badges">
                    @foreach ($product->skinTypes as $skinType)
                        <span class="bp-pdp__badge">{{ $skinType->name }}</span>
                    @endforeach
                </div>
            @endif

            @if ($product->description)
                <p style="line-height: 1.65; color: var(--ink);">{{ $product->description }}</p>
            @endif

            <h2 style="font-size: 1.1rem; margin: 1.25rem 0 0.5rem;">Phiên bản &amp; Đặt mua</h2>

            <div class="bp-pdp__sku-list">
                @foreach ($product->skus as $sku)
                    @php
                        $available = (int) ($skuAvailability[$sku->id] ?? 0);
                        $expiry = $nearestExpiry[$sku->id] ?? null;
                    @endphp
                    <div class="bp-pdp__sku">
                        <div>
                            <div style="font-weight: 700;">
                                {{ $sku->variant_name ?: 'Phiên bản mặc định' }}
                                @if ($sku->size)
                                    <span class="muted" style="font-weight: 400;">({{ $sku->size }})</span>
                                @endif
                            </div>
                            <div class="muted" style="font-size: 0.85rem;">
                                SKU: <code>{{ $sku->sku_code }}</code>
                                ·
                                @if ($available > 0)
                                    <span style="color: var(--ok); font-weight: 600;">Còn {{ $available }} sản phẩm</span>
                                    @if ($expiry)
                                        · HSD gần nhất: {{ $expiry->format('d/m/Y') }}
                                    @endif
                                @else
                                    <span style="color: var(--danger); font-weight: 600;">Tạm hết hàng</span>
                                @endif
                            </div>
                            <div class="bp-pdp__sku-price">
                                {{ number_format((int) $sku->price, 0, ',', '.') }} ₫
                            </div>
                        </div>

                        <div>
                            @auth
                                @if (auth()->user()->isCustomer())
                                    @if ($available > 0)
                                        <form method="POST" action="{{ route('customer.cart.store') }}" class="bp-pdp__cart-form">
                                            @csrf
                                            <input type="hidden" name="sku_id" value="{{ $sku->id }}">
                                            <label for="qty-sku-{{ $sku->id }}">Số lượng</label>
                                            <input
                                                id="qty-sku-{{ $sku->id }}"
                                                type="number"
                                                name="qty"
                                                value="1"
                                                min="1"
                                                max="{{ $available }}"
                                                step="1"
                                                required
                                            >
                                            <button type="submit">Thêm vào giỏ</button>
                                        </form>
                                    @else
                                        <button type="button" disabled style="opacity: 0.55; cursor: not-allowed;">Tạm hết hàng</button>
                                    @endif
                                @else
                                    <span class="muted" style="font-size: 0.85rem;">Chế độ xem trước</span>
                                @endif
                            @else
                                <a class="btn" href="{{ route('login') }}">Đăng nhập để mua</a>
                            @endauth
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="card">
        <h2 style="margin-top: 0;">Bảng thành phần (INCI)</h2>
        @if ($product->ingredients->isEmpty())
            <p class="muted" style="margin-bottom: 0;">Sản phẩm chưa cập nhật danh sách thành phần chi tiết.</p>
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
                                <td>
                                    {{ $ingredient->aliases->pluck('alias')->implode(', ') ?: '—' }}
                                </td>
                                <td>
                                    {{ $ingredient->pivot?->concentration !== null ? $ingredient->pivot->concentration . '%' : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section id="reviews" class="card">
        <h2>Đánh giá sản phẩm</h2>
        @if ($reviews->total() > 0)
            <p><strong>{{ number_format((float) $averageRating, 1, ',', '.') }} / 5 sao</strong> · {{ $reviews->total() }} đánh giá</p>
        @else
            <p class="muted">Sản phẩm chưa có đánh giá.</p>
        @endif

        @foreach ($reviews as $review)
            <article class="product-review">
                <strong>{{ $review->customer->name }}</strong>
                <span class="muted">· Đã mua hàng · {{ $review->created_at->format('d/m/Y') }}</span>
                <div><x-rating-stars :rating="$review->rating" /> {{ $review->rating }}/5 sao</div>
                @if ($review->comment)
                    <p>{{ $review->comment }}</p>
                @endif
            </article>
        @endforeach

        @include('vendor.partials.pagination', ['paginator' => $reviews])
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mainImg = document.getElementById('bp-pdp-main-img');
    const thumbBtns = document.querySelectorAll('[data-bp-gallery-src]');
    if (!mainImg || !thumbBtns.length) return;
    thumbBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            mainImg.src = btn.getAttribute('data-bp-gallery-src');
            thumbBtns.forEach(function (thumbnail) {
                const active = thumbnail === btn;
                thumbnail.classList.toggle('is-active', active);
                thumbnail.setAttribute('aria-pressed', String(active));
            });
        });
    });
});
</script>
@endpush


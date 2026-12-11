@extends('layouts.app')

@section('title', 'Khám phá sản phẩm — BeautyPals')

@push('styles')
<style>
    .bp-catalog {
        display: grid;
        gap: 1.5rem;
    }

    .bp-catalog__header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .bp-catalog__header h1 {
        margin: 0.25rem 0 0.4rem;
        font-size: clamp(1.6rem, 3vw, 2.1rem);
    }

    .bp-catalog__filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 0.9rem;
        align-items: end;
    }

    .bp-catalog__filters label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--muted);
        margin-bottom: 0.35rem;
    }

    .bp-catalog__filters input[type="text"],
    .bp-catalog__filters input[type="number"],
    .bp-catalog__filters select {
        width: 100%;
        padding: 0.6rem 0.75rem;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: #fff;
        font: inherit;
        color: var(--ink);
    }

    .bp-catalog__check {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.55rem 0;
        font-size: 0.92rem;
        color: var(--ink);
        cursor: pointer;
    }

    .bp-catalog__check input {
        width: auto;
        margin: 0;
    }

    .bp-catalog__filter-actions {
        display: flex;
        gap: 0.6rem;
        align-items: center;
        flex-wrap: wrap;
    }

    .bp-catalog__grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 1.15rem;
    }

    .bp-product-card {
        display: flex;
        flex-direction: column;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 16px;
        overflow: hidden;
        transition: border-color 0.15s ease, transform 0.15s ease;
    }

    .bp-product-card:hover {
        border-color: var(--accent);
        transform: translateY(-2px);
    }

    .bp-product-card__media {
        aspect-ratio: 4 / 3;
        background: #fff;
        border-bottom: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent-dark);
        font-weight: 700;
        letter-spacing: 0.08em;
        position: relative;
        overflow: hidden;
    }

    .bp-product-card__media img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #fff;
        padding: 0.5rem;
        box-sizing: border-box;
        display: block;
    }

    .bp-product-card__stock {
        position: absolute;
        top: 0.65rem;
        right: 0.65rem;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .bp-product-card__stock--in {
        background: #e6f4ec;
        color: #28754f;
    }

    .bp-product-card__stock--out {
        background: #fdeceb;
        color: var(--danger);
    }

    .bp-product-card__body {
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        flex: 1;
    }

    .bp-product-card__meta {
        font-size: 0.8rem;
        color: var(--muted);
    }

    .bp-product-card__title {
        margin: 0;
        font-size: 1rem;
        line-height: 1.4;
        color: var(--ink);
    }

    .bp-product-card__title a {
        color: inherit;
    }

    .bp-product-card__store {
        font-size: 0.84rem;
        color: var(--muted);
        margin-top: auto;
    }

    .bp-product-card__footer {
        flex-wrap: wrap;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.6rem;
        padding-top: 0.65rem;
        margin-top: 0.35rem;
        border-top: 1px solid var(--line);
    }

    .bp-product-card__price {
        font-weight: 700;
        font-size: 1.05rem;
        color: var(--accent-dark);
    }

    .bp-catalog__pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding-top: 0.5rem;
    }
</style>
@endpush

@section('content')
<div class="bp-catalog">
    <div class="bp-catalog__header">
        <div>
            <p class="eyebrow">Danh mục mỹ phẩm</p>
            <h1>Khám phá sản phẩm BeautyPals</h1>
            <p class="muted" style="margin: 0;">
                Hiển thị {{ $products->total() }} sản phẩm chính hãng đã kiểm duyệt từ các gian hàng đối tác.
            </p>
        </div>
        @auth
            @if (auth()->user()->isCustomer())
                <a class="btn btn-ghost" href="{{ route('customer.cart.index') }}">Xem giỏ hàng</a>
            @endif
        @endauth
    </div>

    <section class="card">
        <form method="GET" action="{{ route('catalog.index') }}" class="bp-catalog__filters">
            <div>
                <label for="catalog-q">Từ khóa</label>
                <input
                    id="catalog-q"
                    type="text"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    maxlength="100"
                    placeholder="Tên sản phẩm, thương hiệu..."
                >
            </div>

            <div>
                <label for="catalog-category">Danh mục</label>
                <select id="catalog-category" name="category_id">
                    <option value="">Tất cả danh mục</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="catalog-brand">Thương hiệu</label>
                <select id="catalog-brand" name="brand_id">
                    <option value="">Tất cả thương hiệu</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((int) ($filters['brand_id'] ?? 0) === $brand->id)>
                            {{ $brand->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="catalog-min-price">Giá tối thiểu (₫)</label>
                <input
                    id="catalog-min-price"
                    type="number"
                    name="min_price"
                    min="0"
                    step="1000"
                    value="{{ $filters['min_price'] ?? '' }}"
                    placeholder="VD: 100000"
                >
            </div>

            <div>
                <label for="catalog-max-price">Giá tối đa (₫)</label>
                <input
                    id="catalog-max-price"
                    type="number"
                    name="max_price"
                    min="0"
                    step="1000"
                    value="{{ $filters['max_price'] ?? '' }}"
                    placeholder="VD: 800000"
                >
            </div>

            <div>
                <label for="catalog-sort">Sắp xếp</label>
                <select id="catalog-sort" name="sort">
                    <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Mới nhất</option>
                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá thấp đến cao</option>
                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá cao đến thấp</option>
                    <option value="name_asc" @selected(($filters['sort'] ?? '') === 'name_asc')>Tên A → Z</option>
                    <option value="name_desc" @selected(($filters['sort'] ?? '') === 'name_desc')>Tên Z → A</option>
                </select>
            </div>

            <div>
                <label class="bp-catalog__check">
                    <input id="catalog-in-stock" type="checkbox" name="in_stock" value="1" @checked(! empty($filters['in_stock']))>
                    <span>Chỉ sản phẩm còn hàng</span>
                </label>
            </div>

            <div class="bp-catalog__filter-actions">
                <button type="submit">Lọc sản phẩm</button>
                <a class="btn btn-ghost" href="{{ route('catalog.index') }}">Đặt lại</a>
            </div>
        </form>
    </section>

    @if ($products->isEmpty())
        <section class="card" style="text-align: center; padding: 3rem 1.5rem;">
            <h2 style="margin-top: 0;">Không tìm thấy sản phẩm phù hợp</h2>
            <p class="muted">Hãy thử điều chỉnh từ khóa hoặc nới rộng bộ lọc giá và danh mục.</p>
            <a class="btn" href="{{ route('catalog.index') }}">Xem tất cả sản phẩm</a>
        </section>
    @else
        <div class="bp-catalog__grid">
            @foreach ($products as $item)
                @php
                    $hasImage = ! empty($item->image_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->image_path);
                    $inStock = (bool) $item->in_stock;
                @endphp
                <article class="bp-product-card">
                    <a class="bp-product-card__media" href="{{ route('catalog.show', $item->slug) }}">
                        @if ($hasImage)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($item->image_path) }}" alt="{{ $item->name }}">
                        @else
                            <span>BEAUTYPALS</span>
                        @endif
                        <span class="bp-product-card__stock {{ $inStock ? 'bp-product-card__stock--in' : 'bp-product-card__stock--out' }}">
                            {{ $inStock ? 'Còn hàng' : 'Hết hàng' }}
                        </span>
                    </a>

                    <div class="bp-product-card__body">
                        <div class="bp-product-card__meta">
                            {{ $item->brand_name ?: 'BeautyPals' }} · {{ $item->category_name }}
                        </div>

                        <h2 class="bp-product-card__title">
                            <a href="{{ route('catalog.show', $item->slug) }}">{{ $item->name }}</a>
                        </h2>

                        <div class="bp-product-card__store">
                            Gian hàng: {{ $item->vendor_name }}
                        </div>

                        <div class="bp-product-card__footer">
                            <span class="bp-product-card__price">
                                {{ number_format((int) $item->price, 0, ',', '.') }} ₫
                            </span>
                            <a class="btn btn-ghost" style="padding: 0.4rem 0.75rem; font-size: 0.85rem;" href="{{ route('catalog.show', $item->slug) }}">
                                Chi tiết
                            </a>
                            @if (auth()->user()?->isCustomer())
                                <x-wishlist-button :product-id="$item->id" :product-name="$item->name" :saved="$savedIds->has($item->id)" />
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($products->hasPages())
            <nav class="bp-catalog__pagination" aria-label="Phân trang sản phẩm">
                @if ($products->onFirstPage())
                    <span class="btn btn-ghost" style="opacity: 0.5; pointer-events: none;">« Trang trước</span>
                @else
                    <a class="btn btn-ghost" href="{{ $products->previousPageUrl() }}">« Trang trước</a>
                @endif

                <span class="muted">Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>

                @if ($products->hasMorePages())
                    <a class="btn btn-ghost" href="{{ $products->nextPageUrl() }}">Trang sau »</a>
                @else
                    <span class="btn btn-ghost" style="opacity: 0.5; pointer-events: none;">Trang sau »</span>
                @endif
            </nav>
        @endif
    @endif
</div>
@endsection


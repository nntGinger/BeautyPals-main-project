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
        grid-template-columns: repeat(auto-fill, minmax(258px, 1fr));
        gap: 1.15rem;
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
@php
    $activeChips = [];
    $baseQuery = collect($filters)->except('page')->all();
    if (! empty($filters['q'])) {
        $activeChips[] = ['label' => 'Từ khóa: "'.$filters['q'].'"', 'url' => route('catalog.index', collect($baseQuery)->except('q')->all())];
    }
    if (! empty($filters['category_id'])) {
        $catObj = $categories->firstWhere('id', (int) $filters['category_id']);
        $activeChips[] = ['label' => 'Danh mục: '.($catObj?->name ?? '#'.$filters['category_id']), 'url' => route('catalog.index', collect($baseQuery)->except(['category_id', 'include_descendants'])->all())];
    }
    if (! empty($filters['brand_id'])) {
        $brandObj = $brands->firstWhere('id', (int) $filters['brand_id']);
        $activeChips[] = ['label' => 'Thương hiệu: '.($brandObj?->name ?? '#'.$filters['brand_id']), 'url' => route('catalog.index', collect($baseQuery)->except('brand_id')->all())];
    }
    if (isset($filters['min_price'])) {
        $activeChips[] = ['label' => 'Giá từ: '.number_format((int) $filters['min_price'], 0, ',', '.').' ₫', 'url' => route('catalog.index', collect($baseQuery)->except('min_price')->all())];
    }
    if (isset($filters['max_price'])) {
        $activeChips[] = ['label' => 'Giá đến: '.number_format((int) $filters['max_price'], 0, ',', '.').' ₫', 'url' => route('catalog.index', collect($baseQuery)->except('max_price')->all())];
    }
    if (! empty($filters['in_stock'])) {
        $activeChips[] = ['label' => 'Chỉ còn hàng', 'url' => route('catalog.index', collect($baseQuery)->except('in_stock')->all())];
    }
@endphp
<div class="bp-catalog">
    @include('partials.breadcrumbs', [
        'items' => [
            ['label' => 'Trang chủ', 'url' => route('home')],
            ['label' => 'Sản phẩm'],
        ],
    ])

    <div class="bp-catalog__header">
        <div>
            <p class="eyebrow">Danh mục mỹ phẩm</p>
            <h1>Khám phá sản phẩm BeautyPals</h1>
            <p class="muted" style="margin: 0;">
                Hiển thị {{ $products->total() }} sản phẩm chính hãng đã kiểm duyệt từ các gian hàng đối tác.
            </p>
        </div>
    </div>

    @if (! empty($activeChips))
        <div class="bp-filter-chips" aria-label="Bộ lọc đang áp dụng">
            @foreach ($activeChips as $chip)
                <a class="bp-filter-chip" href="{{ $chip['url'] }}">
                    <span>{{ $chip['label'] }}</span>
                    <span aria-hidden="true">×</span>
                </a>
            @endforeach
            <a href="{{ route('catalog.index') }}" style="font-size: 0.84rem; font-weight: 700; margin-left: 0.35rem;">Xóa tất cả</a>
        </div>
    @endif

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
                @include('partials.home-product-card', [
                    'item' => $item,
                ])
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

<script type="application/json" id="bp-quickbuy-catalog">@json($quickBuyCatalog ?? [])</script>
@include('partials.quick-buy-modal')
<script src="{{ asset('js/quick-buy-modal.js') }}" defer></script>
@endsection


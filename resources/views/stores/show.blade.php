@extends('layouts.app')

@section('title', $vendor->store_name . ' — Gian hàng đối tác BeautyPals')

@push('styles')
<style>
    .bp-store { display: grid; gap: 1.75rem; }
    .bp-store__hero {
        background: linear-gradient(135deg, #fdf3f5 0%, #f8e5e8 55%, #f5e8de 100%);
        border: 1px solid var(--bp-blush-strong);
        border-radius: 24px;
        padding: 1.75rem 2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
        flex-wrap: wrap;
    }
    .bp-store__identity { display: flex; align-items: center; gap: 1.15rem; }
    .bp-store__avatar {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--accent), var(--accent-dark));
        color: #fff;
        font-size: 1.75rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 12px 26px rgba(163, 68, 82, 0.22);
    }
    .bp-store__stats { display: flex; gap: 1rem; flex-wrap: wrap; }
    .bp-store__stat {
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(196, 92, 106, 0.16);
        border-radius: 16px;
        padding: 0.8rem 1.15rem;
        min-width: 132px;
    }
    .bp-store__stat strong { display: block; font-size: 1.2rem; color: var(--accent-dark); }
    .bp-store__stat span { font-size: 0.78rem; color: var(--muted); }
    .bp-store__toolbar {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 1rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem;
        flex-wrap: wrap;
    }
    .bp-store__form { display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; flex: 1; }
    .bp-store__form input[type="search"],
    .bp-store__form select {
        width: auto;
        min-width: 180px;
        padding: 0.55rem 0.85rem;
        border-radius: 10px;
        border: 1px solid var(--line);
        font-size: 0.9rem;
    }
    .bp-store__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(258px, 1fr)); gap: 1.15rem; }
</style>
@endpush

@section('content')
<div class="bp-store">
    @include('partials.breadcrumbs', [
        'items' => [
            ['label' => 'Trang chủ', 'url' => route('home')],
            ['label' => 'Sản phẩm', 'url' => route('catalog.index')],
            ['label' => $vendor->store_name],
        ],
    ])

    <section class="bp-store__hero">
        <div class="bp-store__identity">
            <span class="bp-store__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($vendor->store_name, 0, 1)) }}</span>
            <div>
                <span class="eyebrow">Gian hàng đối tác đã xác minh</span>
                <h1 style="margin: 0.25rem 0 0.35rem;">{{ $vendor->store_name }}</h1>
                <p class="muted" style="margin: 0; font-size: 0.88rem;">
                    @if ($vendor->address)
                        {{ $vendor->address }} ·
                    @endif
                    Đã kiểm duyệt giấy phép kinh doanh &amp; quy chuẩn lô FEFO
                </p>
            </div>
        </div>

        <div class="bp-store__stats">
            <div class="bp-store__stat">
                <strong>{{ $products->total() }}</strong>
                <span>Sản phẩm đang bán</span>
            </div>
            <div class="bp-store__stat">
                <strong>{{ $reviewCount > 0 ? number_format($avgRating, 1) . ' ★' : 'Chưa có' }}</strong>
                <span>{{ $reviewCount }} đánh giá</span>
            </div>
        </div>
    </section>

    <section class="bp-store__toolbar">
        <form method="GET" action="{{ route('stores.show', $vendor) }}" class="bp-store__form">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm trong gian hàng...">
            <select name="sort" aria-label="Sắp xếp">
                <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Mới nhất</option>
                <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá thấp đến cao</option>
                <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá cao đến thấp</option>
                <option value="name_asc" @selected(($filters['sort'] ?? '') === 'name_asc')>Tên A → Z</option>
            </select>
            <label style="display: inline-flex; align-items: center; gap: 0.4rem; margin: 0; font-weight: 500; font-size: 0.88rem;">
                <input type="checkbox" name="in_stock" value="1" @checked(! empty($filters['in_stock'])) style="width: auto;">
                <span>Chỉ còn hàng</span>
            </label>
            <button type="submit" style="padding: 0.55rem 1.1rem; font-size: 0.88rem;">Lọc</button>
            @if (! empty($filters['q']) || ! empty($filters['in_stock']))
                <a class="btn btn-ghost" style="padding: 0.5rem 0.9rem; font-size: 0.86rem;" href="{{ route('stores.show', $vendor) }}">Đặt lại</a>
            @endif
        </form>
    </section>

    @if ($products->isEmpty())
        <section class="card" style="text-align: center; padding: 3rem 1.5rem;">
            <h2 style="margin-top: 0;">Gian hàng chưa có sản phẩm phù hợp</h2>
            <p class="muted">Hãy thử từ khóa khác hoặc khám phá toàn bộ sản phẩm trên BeautyPals.</p>
            <a class="btn" href="{{ route('catalog.index') }}">Xem tất cả sản phẩm</a>
        </section>
    @else
        <div class="bp-store__grid">
            @foreach ($products as $item)
                @include('partials.home-product-card', [
                    'item' => $item,
                ])
            @endforeach
        </div>

        @if ($products->hasPages())
            <div class="operations-pagination">
                @if ($products->previousPageUrl())
                    <a class="btn btn-ghost" href="{{ $products->previousPageUrl() }}">« Trang trước</a>
                @endif
                <span>Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>
                @if ($products->nextPageUrl())
                    <a class="btn btn-ghost" href="{{ $products->nextPageUrl() }}">Trang sau »</a>
                @endif
            </div>
        @endif
    @endif
</div>

<script type="application/json" id="bp-quickbuy-catalog">@json($quickBuyCatalog ?? [])</script>
@include('partials.quick-buy-modal')
<script src="{{ asset('js/quick-buy-modal.js') }}" defer></script>
@endsection

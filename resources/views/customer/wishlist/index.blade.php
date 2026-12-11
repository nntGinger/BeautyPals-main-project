@extends('layouts.app')

@section('title', 'Sản phẩm yêu thích — BeautyPals')

@push('styles')
<style>
    .bp-wish { display: grid; gap: 1.5rem; }
    .bp-wish__head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .bp-wish__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1.15rem; }
    .bp-wish__card { background: #fff; border: 1px solid var(--line); border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; transition: border-color .2s ease, transform .2s ease, box-shadow .2s ease; }
    .bp-wish__card:hover { border-color: var(--accent); transform: translateY(-2px); box-shadow: var(--bp-shadow-md); }
    .bp-wish__media { position: relative; aspect-ratio: 1 / 1; background: #fdf3f5; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .bp-wish__media img { width: 100%; height: 100%; object-fit: contain; padding: 0.75rem; background: #fff; display: block; }
    .bp-wish__body { padding: 1rem; display: flex; flex-direction: column; gap: 0.4rem; flex: 1; }
    .bp-wish__meta { font-size: 0.78rem; color: var(--muted); }
    .bp-wish__title { margin: 0; font-size: 0.96rem; line-height: 1.4; }
    .bp-wish__title a { color: var(--ink); }
    .bp-wish__title a:hover { color: var(--accent-dark); text-decoration: none; }
    .bp-wish__price { font-size: 1.06rem; font-weight: 800; color: var(--accent-dark); font-variant-numeric: tabular-nums; margin-top: auto; padding-top: 0.45rem; }
    .bp-wish__actions { display: flex; gap: 0.55rem; align-items: center; margin-top: 0.65rem; }
    .bp-wish__actions form { margin: 0; }
</style>
@endpush

@section('content')
<div class="bp-wish">
    <div class="bp-wish__head">
        <div>
            <p class="eyebrow">Tài khoản khách hàng</p>
            <h1 style="margin: 0.2rem 0 0.3rem;">Sản phẩm yêu thích ({{ $products->total() }})</h1>
            <p class="muted" style="margin: 0;">Lưu lại những sản phẩm bạn quan tâm để dễ dàng theo dõi giá và đặt mua.</p>
        </div>
        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <a class="btn btn-ghost" href="{{ route('catalog.index') }}">Khám phá thêm</a>
            <a class="btn btn-ghost" href="{{ route('customer.dashboard') }}">← Khu vực của tôi</a>
        </div>
    </div>

    @if ($products->isEmpty())
        <section class="card" style="text-align: center; padding: 3rem 1.5rem;">
            <h2 style="margin-top: 0;">Danh sách yêu thích đang trống</h2>
            <p class="muted" style="margin-bottom: 1.25rem;">Hãy nhấn biểu tượng ♡ trên các sản phẩm yêu thích để lưu lại tại đây.</p>
            <a class="btn" href="{{ route('catalog.index') }}">Khám phá sản phẩm</a>
        </section>
    @else
        <div class="bp-wish__grid">
            @foreach ($products as $item)
                @php
                    $isPublished = ! isset($publishedIds) || $publishedIds->has($item->id);
                    $imgUrl = $isPublished ? \App\Support\MediaUrl::product($item->image_path ?? null) : null;
                    $inStock = (bool) $item->in_stock;
                @endphp
                <article class="bp-wish__card">
                    @if ($isPublished)
                        <a class="bp-wish__media" href="{{ route('catalog.show', $item->slug) }}">
                            @if ($imgUrl)
                                <img src="{{ $imgUrl }}" alt="{{ $item->name }}" loading="lazy" decoding="async">
                            @else
                                <span style="font-weight: 800; color: var(--accent-dark);">BEAUTYPALS</span>
                            @endif
                        </a>
                        <div class="bp-wish__body">
                            <div class="bp-wish__meta">{{ $item->brand_name ?: 'BeautyPals' }} · {{ $item->category_name }}</div>
                            <h2 class="bp-wish__title">
                                <a href="{{ route('catalog.show', $item->slug) }}">{{ $item->name }}</a>
                            </h2>
                            <div class="bp-wish__meta">
                                Gian hàng: <a href="{{ route('stores.show', $item->vendor_id) }}">{{ $item->vendor_name }}</a>
                                · <strong style="color: {{ $inStock ? 'var(--ok)' : 'var(--danger)' }};">{{ $inStock ? 'Còn hàng' : 'Hết hàng' }}</strong>
                            </div>
                            <div class="bp-wish__price">{{ number_format((int) $item->price, 0, ',', '.') }} ₫</div>
                            <div class="bp-wish__actions">
                                <a class="btn" style="flex: 1; text-align: center; padding: 0.52rem 0.9rem; font-size: 0.85rem;" href="{{ route('catalog.show', $item->slug) }}">
                                    Xem sản phẩm
                                </a>
                                <form method="POST" action="{{ route('customer.wishlist.toggle', $item->id) }}">
                                    @csrf
                                    <button type="submit" class="btn-ghost" style="padding: 0.5rem 0.85rem; font-size: 0.84rem; color: var(--danger); border-color: #f3c4c0;">
                                        Bỏ lưu
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="bp-wish__body">
                            <div class="bp-wish__meta">Sản phẩm không còn hiển thị</div>
                            <div class="bp-wish__actions">
                                <form method="POST" action="{{ route('customer.wishlist.destroy', $item->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost" style="padding: 0.5rem 0.85rem; font-size: 0.84rem; color: var(--danger); border-color: #f3c4c0;">
                                        Bỏ lưu
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </article>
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
@endsection

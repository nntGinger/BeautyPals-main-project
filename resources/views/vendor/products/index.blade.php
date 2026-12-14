@extends('layouts.app')

@section('title', 'Sản phẩm của tôi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vendor-operations.css') }}">
    <style>
        .product-catalog { padding: clamp(1rem, 2.2vw, 1.5rem); }
        .product-heading-actions { display: flex; align-items: center; gap: .65rem; flex-wrap: wrap; flex-shrink: 0; }
        .product-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.15rem; }
        .product-tile { min-width: 0; display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--line); border-radius: 16px; background: #fff; transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
        .product-tile:hover { border-color: #d9b8bf; transform: translateY(-2px); box-shadow: 0 12px 26px rgba(43, 33, 28, .08); }
        .product-photo { display: flex; align-items: center; justify-content: center; aspect-ratio: 1 / 1; padding: 1rem; background: #fff; border-bottom: 1px solid #f2ebe6; color: var(--muted); overflow: hidden; text-decoration: none; }
        .product-photo--empty { background: #faf6f3; }
        .product-photo img { width: 100%; height: 100%; object-fit: contain; display: block; transition: transform .22s ease; }
        .product-tile:hover .product-photo img { transform: scale(1.03); }
        .product-photo-placeholder { display: grid; justify-items: center; gap: .55rem; font-size: .82rem; color: var(--muted); }
        .product-photo-placeholder svg { width: 38px; height: 38px; color: #b7aaa4; }
        .product-info { display: flex; flex-direction: column; flex: 1; gap: .55rem; padding: 1rem; }
        .product-meta-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem; flex-wrap: wrap; }
        .product-attributes { margin: 0; padding: .24rem .58rem; border-radius: 999px; background: #f8f3ef; color: var(--muted); font-size: .74rem; font-weight: 600; white-space: nowrap; }
        .product-name { margin: .15rem 0 0; font-size: .95rem; font-weight: 700; line-height: 1.44; min-height: 2.88em; }
        .product-name a { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: var(--ink); text-decoration: none; overflow-wrap: anywhere; }
        .product-name a:hover { color: var(--accent-dark); text-decoration: none; }
        .product-brand { margin: 0; color: var(--muted); font-size: .8rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .product-price-block { margin-top: auto; padding-top: .7rem; border-top: 1px solid #f2ebe6; }
        .product-price-label { display: block; margin-bottom: .22rem; font-size: .73rem; color: var(--muted); }
        .product-price { margin: 0; color: var(--accent-dark); font-size: .96rem; font-weight: 700; line-height: 1.35; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
        .product-tile-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem; margin-top: .45rem; }
        .product-action-btn { display: inline-flex; align-items: center; justify-content: center; padding: .48rem .65rem; border-radius: 10px; border: 1px solid var(--line); background: #fff; color: var(--ink); font-size: .82rem; font-weight: 600; text-decoration: none; transition: background-color .15s ease, border-color .15s ease, color .15s ease; }
        .product-action-btn:hover { background: #faf6f3; border-color: #d6c3b8; color: var(--ink); text-decoration: none; }
        .product-action-btn--primary { border-color: #e6c6cc; background: #fdf4f6; color: var(--accent-dark); }
        .product-action-btn--primary:hover { background: #fae7eb; border-color: #d49ba6; color: var(--accent-dark); }
        .product-empty-state { grid-column: 1 / -1; text-align: center; padding: 2.5rem 1rem; color: var(--muted); }
        .product-pagination { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: center; margin-top: 1.5rem; }
        @media (max-width: 1079px) { .product-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 819px) { .product-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .85rem; } .product-info { padding: .85rem; } }
        @media (max-width: 479px) { .product-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
    <div class="operations-heading">
        <div>
            <p class="eyebrow">Quản lý cửa hàng</p>
            <h1>Sản phẩm của tôi</h1>
            <p class="muted">{{ $products->total() }} sản phẩm thuộc cửa hàng của bạn.</p>
        </div>
        <div class="product-heading-actions">
            <a class="btn" href="{{ route('vendor.products.create') }}">+ Thêm sản phẩm</a>
            <a class="btn btn-ghost" href="{{ route('vendor.inventory.index') }}">Quản lý tồn kho</a>
        </div>
    </div>

    <section class="operations-panel product-catalog">
        <div class="product-grid">
            @forelse ($products as $product)
                @php
                    $imageUrl = $product->images
                        ->map(fn ($img) => \App\Support\MediaUrl::product($img->path))
                        ->first(fn ($url) => $url !== null);
                @endphp
                <article class="product-tile">
                    <a class="product-photo {{ $imageUrl ? '' : 'product-photo--empty' }}" href="{{ route('vendor.products.show', $product) }}" aria-label="{{ $imageUrl ? $product->name : 'Chưa có ảnh: ' . $product->name }}">
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy" width="400" height="400">
                        @else
                            <span class="product-photo-placeholder">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>
                                <span>Chưa có ảnh</span>
                            </span>
                        @endif
                    </a>
                    <div class="product-info">
                        <div class="product-meta-row">
                            <x-product-status :status="$product->status" />
                            <span class="product-attributes">{{ $product->skus_count }} Thuộc tính</span>
                        </div>
                        <h2 class="product-name">
                            <a href="{{ route('vendor.products.show', $product) }}" title="{{ $product->name }}">{{ $product->name }}</a>
                        </h2>
                        <p class="product-brand" title="Thương hiệu: {{ $product->brand?->name ?? 'Chưa có thương hiệu' }}">
                            Thương hiệu: {{ $product->brand?->name ?? 'Chưa có thương hiệu' }}
                        </p>
                        <div class="product-price-block">
                            <span class="product-price-label">Giá bán</span>
                            <p class="product-price">
                                @if ($product->skus_min_price === null)
                                    Chưa có giá
                                @else
                                    {{ number_format($product->skus_min_price, 0, ',', '.') }} ₫@if ($product->skus_min_price != $product->skus_max_price) – {{ number_format($product->skus_max_price, 0, ',', '.') }} ₫@endif
                                @endif
                            </p>
                        </div>
                        <div class="product-tile-actions">
                            <a class="product-action-btn" href="{{ route('vendor.products.show', $product) }}">Chi tiết</a>
                            <a class="product-action-btn product-action-btn--primary" href="{{ route('vendor.products.edit', $product) }}">Chỉnh sửa</a>
                        </div>
                    </div>
                </article>
            @empty
                <p class="product-empty-state">Cửa hàng chưa có sản phẩm.</p>
            @endforelse
        </div>
        @if ($products->hasPages())
            <nav aria-label="Phân trang sản phẩm" class="product-pagination">
                @if ($products->previousPageUrl())
                    <a class="btn btn-ghost" href="{{ $products->previousPageUrl() }}" rel="prev">Trang trước</a>
                @endif
                <span>Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>
                @if ($products->nextPageUrl())
                    <a class="btn btn-ghost" href="{{ $products->nextPageUrl() }}" rel="next">Trang sau</a>
                @endif
            </nav>
        @endif
    </section>
@endsection

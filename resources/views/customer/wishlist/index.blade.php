@extends('layouts.app')

@section('title', 'Danh sách yêu thích — BeautyPals')

@section('content')
    <section class="card" data-wishlist-list data-empty-url="{{ $products->previousPageUrl() ?? route('customer.wishlist.index') }}">
        <h1>Danh sách yêu thích</h1>
        <p class="muted" data-wishlist-empty @if ($products->isNotEmpty()) hidden @endif>Trang này chưa có sản phẩm yêu thích.</p>
        <ul class="wishlist-list">
            @foreach ($products as $product)
                <li data-wishlist-row class="wishlist-row">
                    @if ($publishedIds->has($product->id))
                        <a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a>
                    @else
                        <span class="muted">Sản phẩm không còn hiển thị</span>
                    @endif
                    <x-wishlist-button :product-id="$product->id"
                        :product-name="$publishedIds->has($product->id) ? $product->name : 'sản phẩm không còn hiển thị'" :saved="true" />
                </li>
            @endforeach
        </ul>
        @include('vendor.partials.pagination', ['paginator' => $products])
        <a href="{{ route('catalog.index') }}">Khám phá sản phẩm</a>
    </section>
@endsection

@extends('layouts.app')

@section('title', 'Viết đánh giá — BeautyPals')
@section('suppress_global_errors', '1')

@section('content')
    <section class="card">
        <a href="{{ route('customer.orders.show', $item->vendorOrder->order) }}">← Quay lại đơn hàng</a>
        <h1>Viết đánh giá</h1>
        <p>{{ $item->product_name }} · {{ $item->sku_code }}</p>

        <form method="POST" action="{{ route('customer.reviews.store', $item) }}" class="product-review-form">
            @csrf
            <label for="rating">Số sao</label>
            <select id="rating" name="rating" required>
                <option value="">Chọn số sao</option>
                @foreach (range(5, 1) as $stars)
                    <option value="{{ $stars }}" @selected((string) old('rating') === (string) $stars)>{{ $stars }} sao · {{ str_repeat('★', $stars) }}{{ str_repeat('☆', 5 - $stars) }}</option>
                @endforeach
            </select>
            @error('rating') <p class="error" role="alert">{{ $message }}</p> @enderror

            <label for="comment">Nội dung (không bắt buộc)</label>
            <textarea id="comment" name="comment" rows="5" maxlength="2000">{{ old('comment') }}</textarea>
            @error('comment') <p class="error" role="alert">{{ $message }}</p> @enderror

            <button type="submit">Gửi đánh giá</button>
        </form>
    </section>
@endsection

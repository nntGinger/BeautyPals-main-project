@extends('layouts.app')

@section('title', 'Viết đánh giá — BeautyPals')

@section('content')
    <section class="card">
        <a href="{{ route('customer.orders.show', $item->vendorOrder->order) }}">← Quay lại đơn hàng</a>
        <h1>Viết đánh giá</h1>
        <p>{{ $item->product_name }} · {{ $item->sku_code }}</p>

        <form method="POST" action="{{ route('customer.reviews.store', $item) }}" class="product-review-form">
            @csrf
            <label for="rating">Số sao (bắt buộc)</label>
            <select id="rating" name="rating" required @error('rating') aria-invalid="true" aria-describedby="review-rating-error" @enderror>
                <option value="">Chọn số sao</option>
                @foreach (range(5, 1) as $stars)
                    <option value="{{ $stars }}" @selected((string) old('rating') === (string) $stars)>{{ $stars }} sao · {{ str_repeat('★', $stars) }}{{ str_repeat('☆', 5 - $stars) }}</option>
                @endforeach
            </select>
            @error('rating') <p class="error" id="review-rating-error">{{ $message }}</p> @enderror

            <label for="comment">Nội dung (không bắt buộc)</label>
            <textarea id="comment" name="comment" rows="5" maxlength="2000" @error('comment') aria-invalid="true" aria-describedby="review-comment-error" @enderror>{{ old('comment') }}</textarea>
            @error('comment') <p class="error" id="review-comment-error">{{ $message }}</p> @enderror

            <button type="submit">Gửi đánh giá</button>
        </form>
    </section>
@endsection

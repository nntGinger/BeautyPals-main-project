@extends('layouts.app')

@section('title', 'Kiểm duyệt đánh giá — Admin BeautyPals')

@section('content')
<div class="operations-page">
    <div class="operations-heading">
        <div>
            <p class="eyebrow">Quản trị nội dung</p>
            <h1>Kiểm duyệt đánh giá sản phẩm</h1>
            <p class="muted" style="margin: 0;">Theo dõi, ẩn hoặc hiển thị lại đánh giá từ khách hàng. Mọi thao tác đều ghi Audit Log.</p>
        </div>
    </div>

    <section class="operations-panel" style="margin-bottom: 1.25rem;">
        <form method="GET" action="{{ route('admin.reviews.index') }}" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 220px;">
                <label for="rev-q" style="margin-top: 0;">Tìm kiếm</label>
                <input id="rev-q" type="search" name="q" value="{{ $q }}" placeholder="Tên sản phẩm, khách hàng, nội dung...">
            </div>
            <div style="min-width: 180px;">
                <label for="rev-status" style="margin-top: 0;">Trạng thái</label>
                <select id="rev-status" name="status" style="width: 100%; padding: 0.7rem 0.8rem; border: 1px solid var(--line); border-radius: 10px;">
                    <option value="">Tất cả</option>
                    <option value="visible" @selected($status === 'visible')>Đang hiển thị</option>
                    <option value="hidden" @selected($status === 'hidden')>Đã ẩn</option>
                </select>
            </div>
            <button type="submit">Lọc</button>
            @if ($q !== '' || $status !== '')
                <a class="btn btn-ghost" href="{{ route('admin.reviews.index') }}">Đặt lại</a>
            @endif
        </form>
    </section>

    <section class="operations-panel">
        @if ($reviews->isEmpty())
            <p class="muted" style="margin: 0;">Chưa có đánh giá nào phù hợp điều kiện lọc.</p>
        @else
            <div class="operations-table-wrap">
                <table class="operations-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Sản phẩm</th>
                            <th>Khách hàng</th>
                            <th>Điểm</th>
                            <th>Nội dung</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reviews as $review)
                            <tr>
                                <td>#{{ $review->id }}</td>
                                <td>
                                    @if ($review->product)
                                        <a href="{{ route('catalog.show', $review->product->slug) }}">{{ $review->product->name }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $review->customer?->name ?? '—' }}</strong>
                                    <div class="muted" style="font-size: 0.8rem;">{{ $review->customer?->email ?? '' }}</div>
                                </td>
                                <td style="white-space: nowrap; font-weight: 700; color: #b86a17;">{{ $review->rating }} / 5 ★</td>
                                <td style="max-width: 340px;">{{ $review->comment ?: 'Không có bình luận' }}</td>
                                <td>
                                    <span class="order-status {{ $review->status === 'visible' ? 'order-status--completed' : 'order-status--cancelled' }}">
                                        {{ $review->status === 'visible' ? 'Hiển thị' : 'Đã ẩn' }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                                        @csrf
                                        <button type="submit" class="btn-ghost" style="padding: 0.4rem 0.85rem; font-size: 0.82rem;">
                                            {{ $review->status === 'visible' ? 'Ẩn đánh giá' : 'Hiện lại' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($reviews->hasPages())
                <div class="operations-pagination">
                    @if ($reviews->previousPageUrl())
                        <a class="btn btn-ghost" href="{{ $reviews->previousPageUrl() }}">« Trang trước</a>
                    @endif
                    <span>Trang {{ $reviews->currentPage() }} / {{ $reviews->lastPage() }}</span>
                    @if ($reviews->nextPageUrl())
                        <a class="btn btn-ghost" href="{{ $reviews->nextPageUrl() }}">Trang sau »</a>
                    @endif
                </div>
            @endif
        @endif
    </section>
</div>
@endsection


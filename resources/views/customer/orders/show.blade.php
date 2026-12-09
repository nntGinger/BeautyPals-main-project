@extends('layouts.app')

@section('title', 'Chi tiết đơn hàng - BeautyPals')

@push('styles')
<style>
    .bp-detail {
        display: grid;
        gap: 22px;
    }

    .bp-detail__back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 600;
        color: #a34d61;
        margin-bottom: 4px;
    }

    .bp-detail__heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
    }

    .bp-detail__heading h1 {
        margin: 0 0 8px;
        font-size: clamp(24px, 4vw, 32px);
        color: #39272f;
    }

    .bp-detail__subtitle {
        color: #826e78;
        font-size: 14px;
        line-height: 1.6;
    }

    .bp-detail__badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 700;
        background: #fce9ee;
        color: #a34d61;
    }

    .bp-detail__badge--success {
        background: #e4f5e9;
        color: #257547;
    }

    .bp-detail__badge--danger {
        background: #fee8e8;
        color: #b33d45;
    }

    .bp-detail__panel {
        background: #fff;
        border: 1px solid #f0dfe4;
        border-radius: 20px;
        padding: 22px;
        box-shadow: 0 10px 32px rgba(99, 51, 68, .05);
    }

    .bp-detail__panel h2 {
        font-size: 18px;
        color: #39272f;
        margin: 0 0 18px;
    }

    .bp-detail__columns {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }

    .bp-detail__info {
        display: grid;
        gap: 14px;
    }

    .bp-detail__label {
        color: #907d85;
        font-size: 13px;
        margin-bottom: 4px;
    }

    .bp-detail__value {
        font-weight: 600;
        color: #403039;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .bp-detail__vendor-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding-bottom: 16px;
        border-bottom: 1px solid #f3e6e9;
    }

    .bp-detail__vendor-name {
        font-size: 17px;
        font-weight: 700;
        color: #39272f;
    }

    .bp-detail__vendor-code {
        color: #907d85;
        font-size: 13px;
        margin-top: 5px;
    }

    .bp-detail__items {
        display: grid;
        gap: 0;
    }

    .bp-detail__item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        padding: 16px 0;
        border-bottom: 1px solid #f5eaed;
    }

    .bp-detail__item-name {
        font-weight: 700;
        margin-bottom: 6px;
        overflow-wrap: anywhere;
    }

    .bp-detail__item-meta {
        color: #907d85;
        font-size: 13px;
        line-height: 1.7;
    }

    .bp-detail__price {
        font-weight: 700;
        color: #ae5268;
        white-space: nowrap;
        text-align: right;
    }

    .bp-detail__vendor-total {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding-top: 16px;
        font-weight: 700;
    }

    .bp-detail__progress {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: .45rem;
        padding: 0;
        margin: 0 0 1rem;
        list-style: none;
    }

    .bp-detail__progress li {
        border-top: 4px solid var(--line);
        padding-top: .4rem;
        font-size: .85rem;
        color: var(--muted);
    }

    .bp-detail__progress .is-reached { border-color: var(--accent-dark); }
    .bp-detail__progress [aria-current="step"] { color: var(--accent-dark); font-weight: 700; }
    .bp-detail__review { margin: .7rem 0; }
    .bp-detail__review form { display: grid; gap: .5rem; margin-top: .5rem; }
    .bp-detail__review textarea { width: 100%; font: inherit; }
    .bp-detail__review fieldset { min-width: 0; padding: .4rem .65rem; }
    .bp-detail__stars { display: flex; flex-wrap: wrap; gap: .25rem .45rem; }
    .bp-detail__stars label {
        display: inline-flex;
        align-items: center;
        gap: .15rem;
        margin: 0;
        color: var(--accent-dark);
        font-size: .9rem;
    }
    .bp-detail__stars input { width: auto; accent-color: var(--accent-dark); }

    .bp-detail__timeline {
        margin: 14px 0 0 6px;
        padding: 0 0 0 25px;
        border-left: 2px solid #eed5dd;
        list-style: none;
    }

    .bp-detail__event {
        position: relative;
        padding: 0 0 22px 0;
    }

    .bp-detail__event:last-child {
        padding-bottom: 0;
    }

    .bp-detail__event::before {
        content: "";
        position: absolute;
        left: -33px;
        top: 3px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #c96882;
        border: 3px solid #fff;
        box-shadow: 0 0 0 2px #eed5dd;
    }

    .bp-detail__event-title {
        font-weight: 700;
        color: #47353e;
    }

    .bp-detail__event-time {
        color: #907d85;
        font-size: 12px;
        margin-top: 5px;
    }

    .bp-detail__event-note {
        color: #6d5b64;
        font-size: 13px;
        margin-top: 7px;
        line-height: 1.6;
    }

    .bp-detail__summary {
        display: grid;
        gap: 12px;
    }

    .bp-detail__summary-row {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        color: #796872;
    }

    .bp-detail__summary-row strong {
        color: #403039;
    }

    .bp-detail__summary-row--final {
        border-top: 1px solid #f0dfe4;
        padding-top: 15px;
        margin-top: 4px;
        font-size: 18px;
        font-weight: 700;
        color: #39272f;
    }

    .bp-detail__summary-row--final strong {
        color: #ad4d66;
    }

    .bp-detail__cancel-panel {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }

    .bp-detail__cancel-description {
        margin: 0;
        color: #6d5b64;
        font-size: 14px;
        line-height: 1.7;
    }

    .bp-detail__cancel-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #bc405a;
        border-radius: 12px;
        background: #bc405a;
        color: #fff;
        padding: 12px 20px;
        font: inherit;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
    }

    .bp-detail__cancel-button:hover:not(:disabled) {
        background: #a22f49;
    }

    .bp-detail__cancel-button:focus-visible {
        outline: 3px solid #f1adc0;
        outline-offset: 3px;
    }

    .bp-detail__cancel-button:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .bp-detail__notice {
        border-radius: 12px;
        background: #fff7ed;
        border: 1px solid #f5dfbb;
        color: #79562f;
        padding: 13px 16px;
        font-size: 13px;
        line-height: 1.7;
    }

    @@media (max-width: 650px) {
        .bp-detail__columns {
            grid-template-columns: 1fr;
        }

        .bp-detail__panel {
            padding: 18px;
            border-radius: 16px;
        }

        .bp-detail__item {
            flex-direction: column;
            gap: 8px;
        }

        .bp-detail__price {
            text-align: left;
        }
    }
</style>
@endpush

@section('content')
@php
    $statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'processing' => 'Đang xử lý',
    'packed' => 'Đã đóng gói',
    'shipped' => 'Đang giao hàng',
    'delivered' => 'Đã giao hàng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
    'rejected' => 'Bị từ chối',
];

    $statusClasses = [
        'delivered' => 'bp-detail__badge--success',
        'completed' => 'bp-detail__badge--success',
        'cancelled' => 'bp-detail__badge--danger',
        'rejected' => 'bp-detail__badge--danger',
    ];

    $money = fn ($amount) => number_format((int) $amount, 0, ',', '.') . ' ₫';

    $orderStatus = $order->status ?? 'pending';
@endphp

<div class="bp-detail">

    <a class="bp-detail__back" href="{{ route('customer.orders.index') }}">
        ← Quay lại đơn hàng của tôi
    </a>

    <div class="bp-detail__heading">
        <div>
            <h1>Chi tiết đơn hàng</h1>

            <div class="bp-detail__subtitle">
                Mã đơn hàng: <strong>{{ $order->order_code }}</strong>

                @if ($order->placed_at)
                    <div>
                        Ngày đặt:
                        {{ $order->placed_at->format('d/m/Y H:i') }}
                    </div>
                @endif
            </div>
        </div>

        <span class="bp-detail__badge {{ $statusClasses[$orderStatus] ?? '' }}">
            {{ $statusLabels[$orderStatus] ?? 'Chưa xác định' }}
        </span>
    </div>

    <div class="bp-detail__columns">
        <section class="bp-detail__panel">
            <h2>Thông tin nhận hàng</h2>

            <div class="bp-detail__info">
                <div>
                    <div class="bp-detail__label">Người nhận</div>
                    <div class="bp-detail__value">{{ $order->receiver }}</div>
                </div>

                <div>
                    <div class="bp-detail__label">Số điện thoại</div>
                    <div class="bp-detail__value">{{ $order->phone }}</div>
                </div>

                <div>
                    <div class="bp-detail__label">Địa chỉ giao hàng</div>
                    <div class="bp-detail__value">
                        {{ $order->address_text }}
                    </div>
                </div>
            </div>
        </section>

        <section class="bp-detail__panel">
            <h2>Thông tin thanh toán</h2>

            <div class="bp-detail__info">
                <div>
                    <div class="bp-detail__label">Phương thức</div>
                    <div class="bp-detail__value">
                        {{ strtoupper((string) $order->payment_method) === 'COD'
                            ? 'Thanh toán khi nhận hàng (COD)'
                            : ($order->payment_method ?: 'Chưa xác định') }}
                    </div>
                </div>

                <div>
                    <div class="bp-detail__label">Trạng thái thanh toán</div>
                    <div class="bp-detail__value">
                        @switch($order->payment_status)
                            @case('paid')
                                Đã thanh toán
                                @break
                            @case('unpaid')
                            @case('pending')
                                Chưa thanh toán
                                @break
                            @default
                                {{ $order->payment_status ?: 'Chưa xác định' }}
                        @endswitch
                    </div>
                </div>

                <div>
                    <div class="bp-detail__label">Số cửa hàng</div>
                    <div class="bp-detail__value">
                        {{ $order->vendorOrders->count() }}
                    </div>
                </div>
            </div>
        </section>
    </div>

    @forelse ($order->vendorOrders as $vendorOrder)
        @php
            $vendorStatus = $vendorOrder->status ?? 'pending';
            $progress = match ($vendorStatus) {
                'pending' => 0,
                'confirmed', 'packed' => 1,
                'shipped' => 2,
                'delivered', 'completed' => 3,
                default => null,
            };
            $steps = ['Đặt hàng', 'Đã xác nhận', 'Đang giao', 'Đã giao'];
        @endphp

        <section class="bp-detail__panel">
            <div class="bp-detail__vendor-head">
                <div>
                    <div class="bp-detail__vendor-name">
                        {{ $vendorOrder->vendor?->store_name ?? 'Cửa hàng' }}
                    </div>

                    <div class="bp-detail__vendor-code">
                        Đơn của cửa hàng: {{ $vendorOrder->vo_code }}
                    </div>
                </div>

                <span class="bp-detail__badge {{ $statusClasses[$vendorStatus] ?? '' }}">
                    {{ $statusLabels[$vendorStatus] ?? 'Chưa xác định' }}
                </span>
            </div>

            @if ($progress !== null)
                <ol class="bp-detail__progress" aria-label="Tiến trình đơn {{ $vendorOrder->vo_code }}">
                    @foreach ($steps as $step => $label)
                        <li @class(['is-reached' => $step <= $progress]) @if ($step === $progress) aria-current="step" @endif>
                            {{ $label }}
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="bp-detail__items">
                @forelse ($vendorOrder->items as $item)
                    <div class="bp-detail__item">
                        <div>
                            <div class="bp-detail__item-name">
                                {{ $item->product_name }}
                            </div>

                            <div class="bp-detail__item-meta">
                                SKU: {{ $item->sku_code }}
                                <div>
                                    Số lượng: {{ $item->qty }}
                                    × {{ $money($item->unit_price) }}
                                </div>
                            </div>

                            @if (in_array($vendorStatus, ['delivered', 'completed'], true))
                                @php $editingItem = (int) old('review_item_id') === $item->id; @endphp
                                <details class="bp-detail__review" @if ($editingItem && $errors->any()) open @endif>
                                    <summary>
                                        @if ($item->review)
                                            Sửa đánh giá ({{ $item->review->rating }}/5 sao)
                                        @else
                                            Đánh giá sản phẩm
                                        @endif
                                    </summary>
                                    <form method="POST" action="{{ route('customer.orders.items.review', [$order, $item]) }}">
                                        @csrf
                                        <input type="hidden" name="review_item_id" value="{{ $item->id }}">
                                        <fieldset>
                                            <legend>Số sao</legend>
                                            <div class="bp-detail__stars">
                                                @for ($rating = 1; $rating <= 5; $rating++)
                                                    <label>
                                                        <input type="radio" name="rating" value="{{ $rating }}" required
                                                               aria-label="{{ $rating }} sao"
                                                               @checked((int) ($editingItem ? old('rating') : $item->review?->rating) === $rating)>
                                                        <span aria-hidden="true">{{ $rating }} ★</span>
                                                    </label>
                                                @endfor
                                            </div>
                                            @if ($editingItem)
                                                @error('rating') <p class="error" role="alert">{{ $message }}</p> @enderror
                                            @endif
                                        </fieldset>
                                        <label for="review-comment-{{ $item->id }}">Nhận xét (không bắt buộc)</label>
                                        <textarea id="review-comment-{{ $item->id }}" name="comment" maxlength="1000" rows="2">{{ $editingItem ? old('comment') : $item->review?->comment }}</textarea>
                                        @if ($editingItem)
                                            @error('comment') <p class="error" role="alert">{{ $message }}</p> @enderror
                                        @endif
                                        <button type="submit">Lưu đánh giá</button>
                                    </form>
                                </details>
                            @endif
                        </div>

                        <div class="bp-detail__price">
                            {{ $money($item->line_total) }}
                        </div>
                    </div>
                @empty
                    <p class="bp-detail__subtitle">
                        Chưa có thông tin sản phẩm.
                    </p>
                @endforelse
            </div>

            <div class="bp-detail__vendor-total">
                <span>Tổng đơn của cửa hàng</span>
                <span class="bp-detail__price">
                    {{ $money($vendorOrder->total) }}
                </span>
            </div>
            @if ($vendorStatus === 'delivered' && $vendorOrder->delivered_at?->betweenIncluded(now()->subDays(7), now()) && $vendorOrder->items->isNotEmpty())
                <details>
                    <summary>Yêu cầu trả hàng</summary>
                    <form method="POST" action="{{ route('customer.return-requests.store', $vendorOrder) }}" data-return-form="customer">
                        @csrf
                        @foreach ($vendorOrder->items as $item)
                            <label>{{ $item->product_name }} · {{ $item->sku_code }}
                                <input type="number" min="0" max="{{ $item->qty }}" value="0" required data-order-item="{{ $item->id }}">
                            </label>
                        @endforeach
                        <label>Lý do trả hàng
                            <input name="reason" required maxlength="500">
                        </label>
                        <p class="error" role="alert" data-return-error></p>
                        <button>Gửi yêu cầu</button>
                    </form>
                </details>
                @pushOnce('scripts')
                    <script src="{{ asset('js/return-forms.js') }}" defer></script>
                @endPushOnce
            @endif
        </section>

        <section class="bp-detail__panel">
            <h2>
                Lịch sử trạng thái —
                {{ $vendorOrder->vendor?->store_name ?? 'Cửa hàng' }}
            </h2>

            <ol class="bp-detail__timeline">
                @if ($order->placed_at)
                    <li class="bp-detail__event">
                        <div class="bp-detail__event-title">
                            Đơn hàng được tạo
                        </div>

                        <div class="bp-detail__event-time">
                            {{ $order->placed_at->format('d/m/Y H:i') }}
                        </div>
                    </li>
                @endif

                @forelse ($vendorOrder->statusHistories as $history)
                    <li class="bp-detail__event">
                        <div class="bp-detail__event-title">
                            {{ $statusLabels[$history->to_status]
                                ?? $history->to_status
                                ?? 'Cập nhật trạng thái' }}
                        </div>

                        @if ($history->created_at)
                            <div class="bp-detail__event-time">
                                {{ $history->created_at->format('d/m/Y H:i') }}
                            </div>
                        @endif

                        @if ($history->note)
                            <div class="bp-detail__event-note">
                                {{ $history->note }}
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="bp-detail__event">
                        <div class="bp-detail__event-note">
                            Chưa có lịch sử cập nhật trạng thái.
                        </div>
                    </li>
                @endforelse
            </ol>

            @if ($vendorOrder->tracking_code)
                <div class="bp-detail__notice" style="margin-top: 20px;">
                    Mã vận đơn:
                    <strong>{{ $vendorOrder->tracking_code }}</strong>
                </div>
            @endif
        </section>
    @empty
        <section class="bp-detail__panel">
            <p class="bp-detail__subtitle">
                Đơn hàng chưa có thông tin cửa hàng.
            </p>
        </section>
    @endforelse

    <section class="bp-detail__panel">
        <h2>Tổng kết đơn hàng</h2>

        <div class="bp-detail__summary">
            <div class="bp-detail__summary-row">
                <span>Tạm tính</span>
                <strong>{{ $money($order->subtotal) }}</strong>
            </div>

            <div class="bp-detail__summary-row">
                <span>Phí vận chuyển</span>
                <strong>{{ $money($order->shipping_total) }}</strong>
            </div>

            <div class="bp-detail__summary-row">
                <span>Giảm giá</span>
                <strong>-{{ $money($order->discount_total) }}</strong>
            </div>

            <div class="bp-detail__summary-row bp-detail__summary-row--final">
                <span>Tổng thanh toán</span>
                <strong>{{ $money($order->grand_total) }}</strong>
            </div>
        </div>
    </section>

    @if ($canCancel)
        <section class="bp-detail__panel">
            <h2>Hủy đơn hàng</h2>

            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" class="bp-detail__cancel-panel">
                @csrf

                <div style="flex: 1; min-width: 240px;">
                    <p class="bp-detail__cancel-description">
                        Tất cả đơn con đang ở trạng thái chờ xác nhận. Hủy đơn sẽ hoàn trả toàn bộ tồn kho đang giữ chỗ.
                    </p>
                    <label for="cancel-reason" style="display:block; margin-top:10px; font-size:13px; color:#6d5b64;">
                        Lý do hủy (tùy chọn)
                    </label>
                    <input
                        id="cancel-reason"
                        type="text"
                        name="reason"
                        maxlength="255"
                        value="{{ old('reason') }}"
                        placeholder="Ví dụ: Đổi sản phẩm khác hoặc cập nhật địa chỉ"
                        style="width:100%; margin-top:6px; padding:10px 12px; border:1px solid #eadbe0; border-radius:10px;"
                    >
                    @error('reason')
                        <p class="error" style="margin-top:6px;" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="bp-detail__cancel-button"
                    onclick="return confirm('Bạn chắc chắn muốn hủy toàn bộ đơn hàng này?')"
                >
                    Hủy đơn hàng
                </button>
            </form>
        </section>
    @endif

</div>
@endsection

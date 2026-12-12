@extends('layouts.app')

@section('title', 'Chi tiết đơn hàng — BeautyPals')

@push('styles')
<style>
    .bp-ord {
        display: grid;
        gap: 1.5rem;
    }

    /* Sellzy Order Successful Centered Celebration Hero */
    .bp-ord-hero {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 24px;
        padding: 2rem 1.5rem;
        text-align: center;
        box-shadow: var(--bp-shadow-sm);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.75rem;
    }

    .bp-ord-hero__icon {
        width: 68px;
        height: 68px;
        border-radius: 50%;
        background: #e5f4eb;
        border: 6px solid #f2faf5;
        color: var(--ok);
        font-size: 1.75rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .bp-ord-hero h1 {
        margin: 0;
        font-size: clamp(1.5rem, 3vw, 2rem);
        color: var(--ink);
    }

    .bp-ord-hero p {
        margin: 0;
        max-width: 560px;
        color: var(--muted);
        line-height: 1.65;
        font-size: 0.94rem;
    }

    .bp-ord-hero__actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.7rem;
        margin-top: 0.5rem;
    }

    .bp-ord-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .bp-ord-heading h1 {
        margin: 0 0 0.35rem;
        font-size: clamp(1.45rem, 2.5vw, 1.9rem);
    }

    .bp-ord-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.35rem 0.85rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        background: var(--bp-blush);
        color: var(--accent-dark);
        white-space: nowrap;
    }

    .bp-ord-badge--success {
        background: #e5f4eb;
        color: #236542;
    }

    .bp-ord-badge--danger {
        background: #fde7e5;
        color: var(--danger);
    }

    /* Sellzy 2-Column Split (Left Order Info + Shipment | Right Items + Summary) */
    .bp-ord-grid {
        display: grid;
        grid-template-columns: minmax(290px, 0.92fr) minmax(0, 1.38fr);
        gap: 1.5rem;
        align-items: start;
    }

    .bp-ord-col {
        display: grid;
        gap: 1.25rem;
        min-width: 0;
    }

    .bp-ord-kv {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: 0.85rem;
        font-size: 0.9rem;
    }

    .bp-ord-kv li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        padding-bottom: 0.7rem;
        border-bottom: 1px dashed var(--line);
    }

    .bp-ord-kv li:last-child {
        padding-bottom: 0;
        border-bottom: 0;
    }

    .bp-ord-kv__label {
        color: var(--muted);
    }

    .bp-ord-kv__val {
        font-weight: 700;
        color: var(--ink);
        text-align: right;
        overflow-wrap: anywhere;
    }

    .bp-ord-ship-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: 0.9rem;
        font-size: 0.9rem;
    }

    .bp-ord-ship-list li {
        display: flex;
        align-items: flex-start;
        gap: 0.7rem;
        color: var(--ink);
        line-height: 1.5;
    }

    .bp-ord-ship-dot {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--bp-blush);
        color: var(--accent-dark);
        font-size: 0.78rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: none;
    }

    /* Right Items & Timeline */
    .bp-ord-items {
        border: 1px solid var(--line);
        border-radius: 14px;
        overflow: hidden;
    }

    .bp-ord-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        padding: 0.95rem 1.05rem;
        border-bottom: 1px solid var(--line);
    }

    .bp-ord-item:last-child {
        border-bottom: 0;
    }

    .bp-ord-item__name {
        font-weight: 700;
        color: var(--ink);
        margin-bottom: 0.25rem;
    }

    .bp-ord-item__meta {
        font-size: 0.82rem;
        color: var(--muted);
        line-height: 1.55;
    }

    .bp-ord-item__price {
        font-weight: 700;
        color: var(--accent-dark);
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .bp-ord-vo-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 0.9rem;
        padding-top: 0.8rem;
        border-top: 1px solid var(--line);
        font-weight: 700;
        font-size: 0.94rem;
    }

    .bp-ord-timeline {
        margin: 1rem 0 0 0.45rem;
        padding: 0 0 0 1.45rem;
        border-left: 2px solid var(--bp-blush-strong);
        list-style: none;
    }

    .bp-ord-event {
        position: relative;
        padding-bottom: 1.15rem;
    }

    .bp-ord-event:last-child {
        padding-bottom: 0;
    }

    .bp-ord-event::before {
        content: "";
        position: absolute;
        left: -1.85rem;
        top: 0.2rem;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: var(--accent);
        border: 3px solid #fff;
        box-shadow: 0 0 0 2px var(--bp-blush-strong);
    }

    .bp-ord-event__title {
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--ink);
    }

    .bp-ord-event__time {
        font-size: 0.78rem;
        color: var(--muted);
        margin-top: 0.2rem;
    }

    .bp-ord-event__note {
        font-size: 0.84rem;
        color: var(--muted);
        margin-top: 0.3rem;
        line-height: 1.5;
    }

    /* Sellzy Tinted Summary Box */
    .bp-ord-summary {
        background: var(--bg);
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 1.35rem;
        display: grid;
        gap: 0.75rem;
    }

    .bp-ord-summary h2 {
        margin: 0 0 0.25rem;
        font-size: 1.05rem;
    }

    .bp-ord-summary__row {
        display: flex;
        justify-content: space-between;
        font-size: 0.92rem;
        color: var(--muted);
    }

    .bp-ord-summary__row strong {
        color: var(--ink);
        font-variant-numeric: tabular-nums;
    }

    .bp-ord-summary__total {
        border-top: 1px solid var(--line);
        padding-top: 0.85rem;
        margin-top: 0.2rem;
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        font-weight: 700;
        font-size: 1rem;
    }

    .bp-ord-summary__total strong {
        color: var(--accent-dark);
        font-size: 1.35rem;
        font-variant-numeric: tabular-nums;
    }

    .bp-ord-return-box {
        margin-top: 1rem;
        padding: 1rem;
        border-radius: 12px;
        border: 1px solid var(--line);
        background: var(--bp-cream);
    }

    .bp-ord-return-box summary {
        font-weight: 700;
        color: var(--accent-dark);
        cursor: pointer;
    }

    .bp-ord-notice {
        margin-top: 0.9rem;
        border-radius: 12px;
        background: #fff7ed;
        border: 1px solid #f5dfbb;
        color: #79562f;
        padding: 0.75rem 1rem;
        font-size: 0.85rem;
    }

    .bp-ord-cancel-btn {
        width: 100%;
        background: var(--danger);
        color: #fff;
        border-radius: 999px;
        padding: 0.75rem 1.2rem;
        margin-top: 0.85rem;
    }

    .bp-ord-cancel-btn:hover {
        background: #941b12;
    }

    @media (max-width: 940px) {
        .bp-ord-grid {
            grid-template-columns: 1fr;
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
        'delivered' => 'bp-ord-badge--success',
        'completed' => 'bp-ord-badge--success',
        'cancelled' => 'bp-ord-badge--danger',
        'rejected' => 'bp-ord-badge--danger',
    ];

    $money = fn ($amount) => number_format((int) $amount, 0, ',', '.') . ' ₫';
    $orderStatus = $order->status ?? 'pending';
    $isJustPlaced = session()->has('status') && str_contains((string) session('status'), 'Đặt hàng');
@endphp

<div class="bp-ord">
    @include('partials.breadcrumbs', [
        'items' => [
            ['label' => 'Trang chủ', 'url' => route('home')],
            ['label' => 'Đơn hàng của tôi', 'url' => route('customer.orders.index')],
            ['label' => $order->order_code],
        ],
    ])

    @if ($isJustPlaced)
        {{-- Sellzy Order Successful Centered Celebration Hero --}}
        <section class="bp-ord-hero" aria-label="Xác nhận đặt hàng thành công">
            <span class="bp-ord-hero__icon" aria-hidden="true">✓</span>
            <h1>Cảm ơn bạn đã đặt hàng!</h1>
            <p>
                BeautyPals đã tiếp nhận đơn hàng <strong>{{ $order->order_code }}</strong> và chuyển thông tin tới các gian hàng đối tác để xác nhận &amp; đóng gói theo chuẩn FEFO.
            </p>
            <div class="bp-ord-hero__actions">
                <a class="btn" href="{{ route('catalog.index') }}">Tiếp tục mua sắm</a>
                <a class="btn btn-ghost" href="{{ route('customer.orders.index') }}">Đơn hàng của tôi</a>
            </div>
        </section>
    @else
        <div class="bp-ord-heading">
            <div>
                <h1>Chi tiết đơn hàng {{ $order->order_code }}</h1>
                <p class="muted" style="margin: 0;">
                    @if ($order->placed_at)
                        Đặt lúc {{ $order->placed_at->format('d/m/Y H:i') }} ·
                    @endif
                    {{ $order->vendorOrders->count() }} kiện hàng từ gian hàng đối tác
                </p>
            </div>
            <span class="bp-ord-badge {{ $statusClasses[$orderStatus] ?? '' }}">
                {{ $statusLabels[$orderStatus] ?? 'Chưa xác định' }}
            </span>
        </div>
    @endif

    {{-- Sellzy 2-Column Layout --}}
    <div class="bp-ord-grid">
        {{-- Left Column: Order Details + Shipment Address + Cancel --}}
        <div class="bp-ord-col">
            <section class="bp-sz-card">
                <div class="bp-sz-card__head">
                    <h2>Chi tiết đơn hàng</h2>
                </div>
                <div class="bp-sz-card__body">
                    <ul class="bp-ord-kv">
                        <li>
                            <span class="bp-ord-kv__label">Mã đơn hàng</span>
                            <span class="bp-ord-kv__val">{{ $order->order_code }}</span>
                        </li>
                        <li>
                            <span class="bp-ord-kv__label">Trạng thái</span>
                            <span class="bp-ord-badge {{ $statusClasses[$orderStatus] ?? '' }}">
                                {{ $statusLabels[$orderStatus] ?? 'Chưa xác định' }}
                            </span>
                        </li>
                        <li>
                            <span class="bp-ord-kv__label">Tổng thanh toán</span>
                            <span class="bp-ord-kv__val" style="color: var(--accent-dark);">{{ $money($order->grand_total) }}</span>
                        </li>
                        <li>
                            <span class="bp-ord-kv__label">Phương thức</span>
                            <span class="bp-ord-kv__val">
                                {{ strtoupper((string) $order->payment_method) === 'COD'
                                    ? 'Thanh toán khi nhận hàng (COD)'
                                    : ($order->payment_method ?: 'Chưa xác định') }}
                            </span>
                        </li>
                        <li>
                            <span class="bp-ord-kv__label">Thanh toán</span>
                            <span class="bp-ord-kv__val">
                                @switch($order->payment_status)
                                    @case('paid') Đã thanh toán @break
                                    @case('unpaid')
                                    @case('pending') Chưa thanh toán @break
                                    @default {{ $order->payment_status ?: 'Chưa xác định' }}
                                @endswitch
                            </span>
                        </li>
                        @if ($order->placed_at)
                            <li>
                                <span class="bp-ord-kv__label">Ngày đặt</span>
                                <span class="bp-ord-kv__val">{{ $order->placed_at->format('d/m/Y H:i') }}</span>
                            </li>
                        @endif
                    </ul>
                </div>
            </section>

            <section class="bp-sz-card">
                <div class="bp-sz-card__head">
                    <h2>Thông tin nhận hàng</h2>
                </div>
                <div class="bp-sz-card__body">
                    <ul class="bp-ord-ship-list">
                        <li>
                            <span class="bp-ord-ship-dot" aria-hidden="true">◎</span>
                            <div>
                                <div class="muted" style="font-size: 0.78rem;">Người nhận</div>
                                <strong>{{ $order->receiver }}</strong>
                            </div>
                        </li>
                        <li>
                            <span class="bp-ord-ship-dot" aria-hidden="true">☎</span>
                            <div>
                                <div class="muted" style="font-size: 0.78rem;">Số điện thoại</div>
                                <strong>{{ $order->phone }}</strong>
                            </div>
                        </li>
                        <li>
                            <span class="bp-ord-ship-dot" aria-hidden="true">⌂</span>
                            <div>
                                <div class="muted" style="font-size: 0.78rem;">Địa chỉ giao hàng</div>
                                <strong>{{ $order->address_text }}</strong>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            @if ($canCancel)
                <section class="bp-sz-card">
                    <div class="bp-sz-card__head">
                        <h2>Hủy đơn hàng</h2>
                    </div>
                    <div class="bp-sz-card__body">
                        <p class="muted" style="margin: 0 0 0.75rem; font-size: 0.86rem; line-height: 1.6;">
                            Tất cả kiện hàng đang chờ xác nhận. Hủy đơn sẽ hoàn trả toàn bộ tồn kho đang giữ chỗ.
                        </p>
                        <form method="POST" action="{{ route('customer.orders.cancel', $order) }}">
                            @csrf
                            <label for="cancel-reason" style="margin-top: 0; font-size: 0.85rem;">Lý do hủy (tùy chọn)</label>
                            <input
                                id="cancel-reason"
                                type="text"
                                name="reason"
                                maxlength="255"
                                value="{{ old('reason') }}"
                                placeholder="Ví dụ: Đổi sản phẩm khác hoặc cập nhật địa chỉ"
                            >
                            @error('reason')
                                <p class="error" role="alert">{{ $message }}</p>
                            @enderror
                            <button
                                type="submit"
                                class="bp-ord-cancel-btn"
                                onclick="return confirm('Bạn chắc chắn muốn hủy toàn bộ đơn hàng này?')"
                            >
                                Hủy đơn hàng
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        </div>

        {{-- Right Column: Vendor Shipments, Items, Timeline & Order Summary --}}
        <div class="bp-ord-col">
            @forelse ($order->vendorOrders as $vendorOrder)
                @php
                    $vendorStatus = $vendorOrder->status ?? 'pending';
                @endphp

                <section class="bp-sz-card">
                    <div class="bp-sz-card__head">
                        <div>
                            <h2>{{ $vendorOrder->vendor?->store_name ?? 'Cửa hàng' }}</h2>
                            <p class="bp-sz-card__sub">Mã kiện: <code>{{ $vendorOrder->vo_code }}</code></p>
                        </div>
                        <span class="bp-ord-badge {{ $statusClasses[$vendorStatus] ?? '' }}">
                            {{ $statusLabels[$vendorStatus] ?? 'Chưa xác định' }}
                        </span>
                    </div>

                    <div class="bp-sz-card__body">
                        <div class="bp-ord-items">
                            @forelse ($vendorOrder->items as $item)
                                <div class="bp-ord-item" style="flex-direction: column; align-items: stretch; gap: 0.65rem;">
                                    <div style="display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start;">
                                        <div>
                                            <div class="bp-ord-item__name">{{ $item->product_name }}</div>
                                            <div class="bp-ord-item__meta">
                                                SKU: <code>{{ $item->sku_code }}</code> · Số lượng: {{ $item->qty }} × {{ $money($item->unit_price) }}
                                            </div>
                                        </div>
                                        <div class="bp-ord-item__price">{{ $money($item->line_total) }}</div>
                                    </div>

                                    @if (in_array($vendorStatus, ['delivered', 'completed'], true))
                                        @if ($item->review)
                                            <div style="padding: 0.65rem 0.85rem; border-radius: 10px; background: #fdf9f7; border: 1px solid var(--line); font-size: 0.84rem;">
                                                <strong style="color: #b86a17;">Đã đánh giá: {{ $item->review->rating }}/5 {{ str_repeat('★', (int) $item->review->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $item->review->rating)) }}</strong>
                                                @if ($item->review->comment)
                                                    <div class="muted" style="margin-top: 0.2rem;">{{ $item->review->comment }}</div>
                                                @endif
                                            </div>
                                        @else
                                            <details style="padding: 0.65rem 0.85rem; border-radius: 10px; background: #fdf3f5; border: 1px solid #f2d5da;">
                                                <summary style="cursor: pointer; font-size: 0.85rem; font-weight: 700; color: var(--accent-dark);">
                                                    ★ Viết đánh giá sản phẩm này
                                                </summary>
                                                <div style="margin-top: 0.45rem; font-size: 0.8rem;">
                                                    <a href="{{ route('customer.reviews.create', $item) }}">Mở biểu mẫu đánh giá đầy đủ →</a>
                                                </div>
                                                <form method="POST" action="{{ route('customer.order-items.review.store', $item) }}" data-once style="margin-top: 0.75rem; display: grid; gap: 0.6rem;">
                                                    @csrf
                                                    <div>
                                                        <label for="rev-rating-{{ $item->id }}" style="margin: 0 0 0.25rem; font-size: 0.84rem;">Số sao *</label>
                                                        <select id="rev-rating-{{ $item->id }}" name="rating" required style="width: auto; min-width: 180px; padding: 0.5rem 0.75rem; border-radius: 8px; border: 1px solid var(--line);">
                                                            <option value="5">5 sao — Rất hài lòng</option>
                                                            <option value="4">4 sao — Hài lòng</option>
                                                            <option value="3">3 sao — Bình thường</option>
                                                            <option value="2">2 sao — Chưa hài lòng</option>
                                                            <option value="1">1 sao — Rất không hài lòng</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label for="rev-comment-{{ $item->id }}" style="margin: 0 0 0.25rem; font-size: 0.84rem;">Nhận xét (tùy chọn)</label>
                                                        <textarea id="rev-comment-{{ $item->id }}" name="comment" rows="2" maxlength="1000" placeholder="Chia sẻ cảm nhận về chất lượng sản phẩm..." style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 8px; border: 1px solid var(--line); font: inherit;"></textarea>
                                                    </div>
                                                    <div>
                                                        <button type="submit" style="padding: 0.5rem 1rem; font-size: 0.84rem;">Gửi đánh giá</button>
                                                    </div>
                                                </form>
                                            </details>
                                        @endif
                                    @endif
                                </div>
                            @empty
                                <div class="bp-ord-item muted">Chưa có thông tin sản phẩm.</div>
                            @endforelse
                        </div>

                        <div class="bp-ord-vo-foot">
                            <span>Tổng đơn của cửa hàng</span>
                            <span class="bp-ord-item__price">{{ $money($vendorOrder->total) }}</span>
                        </div>

                        @if ($vendorOrder->tracking_code)
                            <div class="bp-ord-notice">
                                Mã vận đơn: <strong>{{ $vendorOrder->tracking_code }}</strong>
                            </div>
                        @endif

                        @if ($vendorStatus === 'delivered' && $vendorOrder->delivered_at?->betweenIncluded(now()->subDays(7), now()) && $vendorOrder->items->isNotEmpty())
                            <details class="bp-ord-return-box">
                                <summary>Yêu cầu trả hàng (trong 7 ngày)</summary>
                                <form method="POST" action="{{ route('customer.return-requests.store', $vendorOrder) }}" data-return-form="customer" style="margin-top: 0.75rem;">
                                    @csrf
                                    @foreach ($vendorOrder->items as $item)
                                        <label>{{ $item->product_name }} · {{ $item->sku_code }}
                                            <input id="return-qty-{{ $item->id }}" type="number" min="0" max="{{ $item->qty }}" value="0" required data-order-item="{{ $item->id }}">
                                        </label>
                                    @endforeach
                                    <label for="return-reason-{{ $vendorOrder->id }}">Lý do trả hàng *
                                        <input id="return-reason-{{ $vendorOrder->id }}" name="reason" required maxlength="500">
                                    </label>
                                    <p class="error" role="alert" tabindex="-1" data-return-error></p>
                                    <button style="margin-top: 0.75rem;">Gửi yêu cầu</button>
                                </form>
                            </details>
                            @pushOnce('scripts')
                                <script src="{{ asset('js/return-forms.js') }}" defer></script>
                            @endPushOnce
                        @endif

                        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px dashed var(--line);">
                            <h3 style="margin: 0; font-size: 0.94rem;">Lịch sử trạng thái</h3>
                            <ol class="bp-ord-timeline">
                                @if ($order->placed_at)
                                    <li class="bp-ord-event">
                                        <div class="bp-ord-event__title">Đơn hàng được tạo</div>
                                        <div class="bp-ord-event__time">{{ $order->placed_at->format('d/m/Y H:i') }}</div>
                                    </li>
                                @endif

                                @forelse ($vendorOrder->statusHistories as $history)
                                    <li class="bp-ord-event">
                                        <div class="bp-ord-event__title">
                                            {{ $statusLabels[$history->to_status] ?? $history->to_status ?? 'Cập nhật trạng thái' }}
                                        </div>
                                        @if ($history->created_at)
                                            <div class="bp-ord-event__time">{{ $history->created_at->format('d/m/Y H:i') }}</div>
                                        @endif
                                        @if ($history->note)
                                            <div class="bp-ord-event__note">{{ $history->note }}</div>
                                        @endif
                                    </li>
                                @empty
                                    <li class="bp-ord-event">
                                        <div class="bp-ord-event__note">Đang chờ gian hàng xác nhận đơn.</div>
                                    </li>
                                @endforelse
                            </ol>
                        </div>
                    </div>
                </section>
            @empty
                <section class="bp-sz-card">
                    <div class="bp-sz-card__body muted">Đơn hàng chưa có thông tin cửa hàng.</div>
                </section>
            @endforelse

            {{-- Sellzy Tinted Order Summary --}}
            <section class="bp-ord-summary">
                <h2>Tổng kết đơn hàng</h2>
                <div class="bp-ord-summary__row">
                    <span>Tạm tính</span>
                    <strong>{{ $money($order->subtotal) }}</strong>
                </div>
                <div class="bp-ord-summary__row">
                    <span>Phí vận chuyển</span>
                    <strong>{{ $money($order->shipping_total) }}</strong>
                </div>
                <div class="bp-ord-summary__row">
                    <span>Giảm giá</span>
                    <strong>-{{ $money($order->discount_total) }}</strong>
                </div>
                <div class="bp-ord-summary__total">
                    <span>Tổng thanh toán</span>
                    <strong>{{ $money($order->grand_total) }}</strong>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

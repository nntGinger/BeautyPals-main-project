@extends('layouts.app')

@section('title', 'Giỏ hàng của tôi — BeautyPals')

@push('styles')
<style>
    .bp-cart { display: grid; gap: 1.5rem; }
    .bp-cart__header { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; }
    .bp-cart__header h1 { font-size: clamp(1.5rem, 2.5vw, 2rem); margin: 0.2rem 0 0.35rem; }
    .bp-cart__layout { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(300px, 0.85fr); gap: 1.5rem; align-items: start; }
    .bp-cart__left { display: grid; gap: 1.25rem; }
    .bp-cart__vendor { background: #fff; border: 1px solid var(--line); border-radius: 20px; overflow: hidden; box-shadow: var(--bp-shadow-sm); }
    .bp-cart__vendor-head {
        padding: 1rem 1.35rem;
        background: #fdf6f4;
        border-bottom: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .bp-cart__vendor-head h2 { margin: 0; font-size: 1.02rem; }
    .bp-cart__vendor-head h2 a { color: var(--ink); }
    .bp-cart__vendor-head h2 a:hover { color: var(--accent-dark); text-decoration: none; }
    .bp-cart__tag { font-size: 0.75rem; font-weight: 700; border-radius: 999px; background: var(--bp-blush-strong); color: var(--accent-dark); padding: 0.25rem 0.7rem; }
    .bp-cart__item {
        padding: 1.15rem 1.35rem;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 1.15rem;
        border-bottom: 1px solid var(--line);
    }
    .bp-cart__select-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 0.8rem 1.25rem;
        font-size: 0.9rem;
    }
    .bp-cart__check-label {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        margin: 0;
        font-weight: 700;
        cursor: pointer;
    }
    .bp-cart__check {
        width: 18px;
        height: 18px;
        margin: 0;
        flex: none;
        accent-color: var(--accent);
        cursor: pointer;
    }
    .bp-cart__vendor-head-left {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
    }
    .bp-cart__product { display: flex; align-items: flex-start; gap: 0.9rem; min-width: 0; }
    .bp-cart__thumb {
        flex: 0 0 84px;
        width: 84px;
        height: 84px;
        border-radius: 14px;
        border: 1px solid var(--line);
        background: #fdf3f5;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent-dark);
        font-weight: 800;
        text-decoration: none;
    }
    .bp-cart__thumb img { width: 100%; height: 100%; object-fit: contain; padding: 0.35rem; background: #fff; display: block; }
    .bp-cart__product h3 { margin: 0 0 0.35rem; font-size: 0.96rem; line-height: 1.42; overflow-wrap: anywhere; }
    .bp-cart__product h3 a { color: var(--ink); }
    .bp-cart__product h3 a:hover { color: var(--accent-dark); text-decoration: none; }
    .bp-cart__meta { margin: 0.15rem 0; color: var(--muted); font-size: 0.82rem; }
    .bp-cart__price { margin: 0.45rem 0 0; color: var(--accent-dark); font-weight: 800; font-size: 0.96rem; font-variant-numeric: tabular-nums; }
    .bp-cart__actions { display: flex; flex-direction: column; align-items: flex-end; gap: 0.55rem; }
    .bp-cart__quantity { display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; }
    .bp-cart__stepper {
        display: inline-flex;
        align-items: center;
        border: 1px solid var(--line);
        border-radius: 999px;
        background: #fff;
        overflow: hidden;
    }
    .bp-cart__step-btn {
        width: 32px;
        height: 34px;
        padding: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
        color: var(--ink);
        font-size: 1rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .bp-cart__step-btn:hover { background: var(--bp-blush); color: var(--accent-dark); }
    .bp-cart__stepper input {
        width: 52px;
        height: 34px;
        padding: 0 0.25rem;
        border: 0;
        border-left: 1px solid var(--line);
        border-right: 1px solid var(--line);
        border-radius: 0;
        text-align: center;
        font-size: 0.9rem;
        font-weight: 700;
    }
    .bp-cart__small-button { border-radius: 999px; padding: 0.48rem 0.9rem; font-size: 0.8rem; }
    .bp-cart__line-total { font-size: 0.94rem; font-weight: 800; color: var(--ink); font-variant-numeric: tabular-nums; }
    .bp-cart__remove { background: transparent; color: var(--danger); padding: 0.25rem 0.5rem; font-size: 0.8rem; }
    .bp-cart__remove:hover { background: #fff0ee; color: var(--danger); }
    .bp-cart__vendor-foot { padding: 0.9rem 1.35rem; display: flex; justify-content: space-between; align-items: center; background: #fff; font-size: 0.9rem; }
    .bp-cart__vendor-foot strong { color: var(--accent-dark); font-size: 1.05rem; font-variant-numeric: tabular-nums; }
    .bp-cart__summary {
        position: sticky;
        top: 150px;
        background: #fdf6f4;
        border: 1px solid var(--bp-blush-strong);
        border-radius: 22px;
        padding: 1.5rem;
        display: grid;
        gap: 0.85rem;
        box-shadow: var(--bp-shadow-sm);
    }
    .bp-cart__summary h2 { margin: 0; font-size: 1.18rem; }
    .bp-cart__summary-row { display: flex; justify-content: space-between; gap: 1rem; font-size: 0.9rem; color: var(--muted); }
    .bp-cart__summary-row strong { color: var(--ink); font-variant-numeric: tabular-nums; }
    .bp-cart__grand-total { border-top: 1px solid var(--line); padding-top: 0.95rem; margin-top: 0.25rem; font-weight: 700; color: var(--ink); align-items: baseline; }
    .bp-cart__grand-total strong { color: var(--accent-dark); font-size: 1.45rem; }
    .bp-cart__checkout { display: block; text-align: center; padding: 0.9rem 1.25rem; font-size: 0.96rem; margin-top: 0.35rem; }
    @media (max-width: 960px) {
        .bp-cart__layout { grid-template-columns: 1fr; }
        .bp-cart__summary { position: static; }
    }
    @media (max-width: 640px) {
        .bp-cart__item { grid-template-columns: 1fr; padding: 1rem; }
        .bp-cart__actions { align-items: flex-start; }
    }
</style>
@endpush

@section('content')
<div class="bp-cart">
    <header class="bp-cart__header">
        <div>
            <p class="eyebrow">BeautyPals Shopping</p>
            <h1>Giỏ hàng của tôi</h1>
            <p class="muted" style="margin: 0;">Quản lý sản phẩm theo từng gian hàng và kiểm tra tổng tiền trước khi đặt hàng.</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="btn btn-ghost">← Tiếp tục mua sắm</a>
    </header>

    @if (empty($cartData['vendors']))
        <section class="card" role="status" style="text-align: center; padding: 3.5rem 1.5rem;">
            <h2 style="margin: 0 0 0.65rem;">Giỏ hàng của bạn đang trống</h2>
            <p class="muted" style="margin: 0 0 1.5rem;">Hãy khám phá các sản phẩm chính hãng minh bạch thành phần INCI và thêm vào giỏ nhé.</p>
            <a href="{{ route('catalog.index') }}" class="btn">Khám phá sản phẩm</a>
        </section>
    @else
        <div class="bp-cart__select-bar">
            <label class="bp-cart__check-label">
                <input type="checkbox" class="bp-cart__check" id="bp-cart-select-all" checked>
                <span>Chọn tất cả ({{ $cartData['total_quantity'] }} sản phẩm · {{ count($cartData['vendors']) }} gian hàng)</span>
            </label>
            <span class="muted" id="bp-cart-select-hint" style="font-size: 0.84rem;">
                Bỏ chọn sản phẩm nếu bạn chỉ muốn thanh toán một phần giỏ hàng
            </span>
        </div>

        <div class="bp-cart__layout">
            <div class="bp-cart__left">
                @foreach ($cartData['vendors'] as $group)
                    <section class="bp-cart__vendor" aria-labelledby="vendor-{{ $group['vendor_id'] }}">
                        <header class="bp-cart__vendor-head">
                            <div class="bp-cart__vendor-head-left">
                                <input
                                    type="checkbox"
                                    class="bp-cart__check bp-cart__vendor-check"
                                    data-vendor-check="{{ $group['vendor_id'] }}"
                                    aria-label="Chọn tất cả sản phẩm từ {{ $group['vendor_name'] }}"
                                    checked
                                >
                                <h2 id="vendor-{{ $group['vendor_id'] }}">
                                    <a href="{{ route('stores.show', $group['vendor_id']) }}">{{ $group['vendor_name'] }} →</a>
                                </h2>
                            </div>
                            <span class="bp-cart__tag">Gian hàng đối tác</span>
                        </header>

                        @foreach ($group['items'] as $item)
                            @php
                                $imgUrl = \App\Support\MediaUrl::product($item['image_path'] ?? null);
                                $itemUrl = ! empty($item['product_slug']) ? route('catalog.show', $item['product_slug']) : route('catalog.index');
                            @endphp
                            <article class="bp-cart__item">
                                <div class="bp-cart__product">
                                    <input
                                        type="checkbox"
                                        class="bp-cart__check bp-cart__item-check"
                                        data-sku-id="{{ $item['sku_id'] }}"
                                        data-vendor-id="{{ $group['vendor_id'] }}"
                                        data-qty="{{ (int) $item['qty'] }}"
                                        data-line-total="{{ (int) $item['line_total'] }}"
                                        aria-label="Chọn {{ $item['product_name'] }} để thanh toán"
                                        style="margin-top: 0.35rem;"
                                        checked
                                    >
                                    <a class="bp-cart__thumb" href="{{ $itemUrl }}">
                                        @if ($imgUrl)
                                            <img src="{{ $imgUrl }}" alt="{{ $item['product_name'] }}" width="84" height="84" loading="lazy" decoding="async">
                                        @else
                                            <span>BP</span>
                                        @endif
                                    </a>

                                    <div>
                                        <h3><a href="{{ $itemUrl }}">{{ $item['product_name'] }}</a></h3>
                                        <p class="bp-cart__meta">Phân loại: {{ $item['variant_name'] ?: 'Mặc định' }}</p>
                                        <p class="bp-cart__meta">SKU: <code>{{ $item['sku_code'] }}</code></p>
                                        <p class="bp-cart__price">{{ number_format($item['unit_price'], 0, ',', '.') }} ₫</p>
                                    </div>
                                </div>

                                <div class="bp-cart__actions">
                                    <form method="POST" action="{{ route('customer.cart.update', $item['sku_id']) }}" class="bp-cart__quantity" data-once>
                                        @csrf
                                        @method('PUT')
                                        <label for="qty-{{ $item['cart_item_id'] }}" hidden>Số lượng</label>
                                        <div class="bp-cart__stepper">
                                            <button type="button" class="bp-cart__step-btn" data-step="-1" data-target="qty-{{ $item['cart_item_id'] }}" aria-label="Giảm số lượng">−</button>
                                            <input
                                                type="number"
                                                id="qty-{{ $item['cart_item_id'] }}"
                                                name="qty"
                                                value="{{ $item['qty'] }}"
                                                min="1"
                                                max="4294967295"
                                                step="1"
                                                required
                                            >
                                            <button type="button" class="bp-cart__step-btn" data-step="1" data-target="qty-{{ $item['cart_item_id'] }}" aria-label="Tăng số lượng">+</button>
                                        </div>
                                        <button type="submit" class="bp-cart__small-button">Cập nhật</button>
                                    </form>

                                    <div class="bp-cart__line-total">
                                        Thành tiền: {{ number_format($item['line_total'], 0, ',', '.') }} ₫
                                    </div>

                                    <form method="POST" action="{{ route('customer.cart.destroy', $item['sku_id']) }}" data-once>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bp-cart__remove" aria-label="Xóa sản phẩm {{ $item['product_name'] }} khỏi giỏ hàng">
                                            Xóa sản phẩm
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach

                        <footer class="bp-cart__vendor-foot">
                            <span class="muted">Tạm tính gian hàng</span>
                            <strong>{{ number_format($group['subtotal'], 0, ',', '.') }} ₫</strong>
                        </footer>
                    </section>
                @endforeach
            </div>

            <aside class="bp-cart__summary">
                <h2>Tổng kết giỏ hàng</h2>
                <div class="bp-cart__summary-row">
                    <span>Sản phẩm đã chọn</span>
                    <strong id="bp-cart-sel-qty">{{ $cartData['total_quantity'] }}</strong>
                </div>
                <div class="bp-cart__summary-row">
                    <span>Số gian hàng</span>
                    <strong id="bp-cart-sel-vendors">{{ count($cartData['vendors']) }}</strong>
                </div>
                <div class="bp-cart__summary-row">
                    <span>Phí vận chuyển</span>
                    <strong>0 ₫</strong>
                </div>
                <div class="bp-cart__summary-row bp-cart__grand-total">
                    <span>Tổng tiền sản phẩm</span>
                    <strong id="bp-cart-sel-total">{{ number_format($cartData['grand_total'], 0, ',', '.') }} ₫</strong>
                </div>

                <form method="GET" action="{{ route('customer.checkout.index') }}" id="bp-cart-checkout-form" style="margin: 0;">
                    <div id="bp-cart-selected-inputs"></div>
                    <button type="submit" class="btn bp-cart__checkout" id="bp-cart-checkout-btn" style="width: 100%;">
                        Tiến hành thanh toán
                    </button>
                </form>
                <p class="muted" style="margin: 0; font-size: 0.78rem; text-align: center;">
                    Hỗ trợ mã giảm giá (voucher), COD &amp; thanh toán trực tuyến ở bước tiếp theo.
                </p>
            </aside>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (() => {
        document.querySelectorAll('.bp-cart__step-btn[data-target]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.getAttribute('data-target'));
                if (!input) return;
                const delta = Number(btn.getAttribute('data-step') || 0);
                const next = Math.max(1, (parseInt(input.value || '1', 10) || 1) + delta);
                input.value = String(next);
            });
        });

        const selectAll = document.getElementById('bp-cart-select-all');
        const vendorChecks = Array.from(document.querySelectorAll('.bp-cart__vendor-check'));
        const itemChecks = Array.from(document.querySelectorAll('.bp-cart__item-check'));
        const selQtyEl = document.getElementById('bp-cart-sel-qty');
        const selVendorsEl = document.getElementById('bp-cart-sel-vendors');
        const selTotalEl = document.getElementById('bp-cart-sel-total');
        const hiddenWrap = document.getElementById('bp-cart-selected-inputs');
        const checkoutBtn = document.getElementById('bp-cart-checkout-btn');

        if (!itemChecks.length) return;

        const fmt = (n) => `${Number(n || 0).toLocaleString('vi-VN')} ₫`;

        function syncSelection() {
            let qty = 0;
            let total = 0;
            const vendors = new Set();
            const selectedSkus = [];

            itemChecks.forEach((cb) => {
                if (cb.checked) {
                    qty += Number(cb.dataset.qty || 0);
                    total += Number(cb.dataset.lineTotal || 0);
                    vendors.add(cb.dataset.vendorId);
                    selectedSkus.push(cb.dataset.skuId);
                }
            });

            vendorChecks.forEach((vcb) => {
                const vid = vcb.getAttribute('data-vendor-check');
                const vItems = itemChecks.filter((ic) => ic.dataset.vendorId === vid);
                const checkedCount = vItems.filter((ic) => ic.checked).length;
                vcb.checked = checkedCount === vItems.length && vItems.length > 0;
                vcb.indeterminate = checkedCount > 0 && checkedCount < vItems.length;
            });

            if (selectAll) {
                selectAll.checked = selectedSkus.length === itemChecks.length;
                selectAll.indeterminate = selectedSkus.length > 0 && selectedSkus.length < itemChecks.length;
            }

            if (selQtyEl) selQtyEl.textContent = String(qty);
            if (selVendorsEl) selVendorsEl.textContent = String(vendors.size);
            if (selTotalEl) selTotalEl.textContent = fmt(total);

            if (hiddenWrap) {
                hiddenWrap.innerHTML = '';
                if (selectedSkus.length > 0 && selectedSkus.length < itemChecks.length) {
                    selectedSkus.forEach((skuId) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'sku_ids[]';
                        input.value = String(skuId);
                        hiddenWrap.appendChild(input);
                    });
                }
            }

            if (checkoutBtn) {
                checkoutBtn.disabled = selectedSkus.length === 0;
                checkoutBtn.textContent = selectedSkus.length === 0
                    ? 'Vui lòng chọn ít nhất 1 sản phẩm'
                    : (selectedSkus.length < itemChecks.length
                        ? `Thanh toán ${qty} sản phẩm đã chọn`
                        : 'Tiến hành thanh toán');
            }
        }

        selectAll?.addEventListener('change', () => {
            itemChecks.forEach((cb) => { cb.checked = selectAll.checked; });
            syncSelection();
        });

        vendorChecks.forEach((vcb) => {
            vcb.addEventListener('change', () => {
                const vid = vcb.getAttribute('data-vendor-check');
                itemChecks.forEach((cb) => {
                    if (cb.dataset.vendorId === vid) cb.checked = vcb.checked;
                });
                syncSelection();
            });
        });

        itemChecks.forEach((cb) => cb.addEventListener('change', syncSelection));
        syncSelection();
    })();
</script>
@endpush

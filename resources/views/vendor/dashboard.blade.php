@extends('layouts.app')

@section('title', 'Tổng quan cửa hàng | BeautyPals')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vendor-operations.css') }}">

    <style>
        .bp-vd {
            color: var(--ink);
        }

        .bp-vd-grid {
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            gap: 1.5rem;
            align-items: start;
        }

        /* Sellzy Vendor Sticky Left Menu Card */
        .bp-vd-sidebar {
            position: sticky;
            top: 1.25rem;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 1.15rem;
            box-shadow: var(--bp-shadow-sm);
        }

        .bp-vd-store-head {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding-bottom: 1rem;
            margin-bottom: 0.85rem;
            border-bottom: 1px solid var(--line);
        }

        .bp-vd-store-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            color: #fff;
            font-size: 1.15rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .bp-vd-store-meta {
            min-width: 0;
        }

        .bp-vd-store-meta strong {
            display: block;
            font-size: 0.95rem;
            color: var(--ink);
            overflow-wrap: anywhere;
        }

        .bp-vd-store-badge {
            display: inline-flex;
            align-items: center;
            margin-top: 0.3rem;
            padding: 0.18rem 0.55rem;
            border-radius: 999px;
            background: #e5f4eb;
            color: #236542;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .bp-vd-menu {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 0.3rem;
        }

        .bp-vd-menu a,
        .bp-vd-menu button {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.78rem 0.95rem;
            border-radius: 12px;
            border: 0;
            background: transparent;
            color: var(--ink);
            font-size: 0.9rem;
            font-weight: 600;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .bp-vd-menu a:hover,
        .bp-vd-menu button:hover {
            background: var(--bp-blush);
            color: var(--accent-dark);
            text-decoration: none;
        }

        .bp-vd-menu a.is-active {
            background: var(--accent);
            color: #fff;
        }

        .bp-vd-menu__icon {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: var(--bp-blush);
            color: var(--accent-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.82rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .bp-vd-menu a.is-active .bp-vd-menu__icon {
            background: rgba(255, 255, 255, 0.22);
            color: #fff;
        }

        /* Right Content Pane */
        .bp-vd-main {
            display: grid;
            gap: 1.5rem;
            min-width: 0;
        }

        .bp-vd-welcome {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .bp-vd-welcome h1 {
            margin: 0;
            font-size: clamp(1.45rem, 2.5vw, 1.85rem);
        }

        .bp-vd-welcome p {
            margin: 0.3rem 0 0;
            color: var(--muted);
            font-size: 0.9rem;
        }

        .bp-vd-welcome__cta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
        }

        /* Sellzy Horizontal Icon-Circle KPI Cards */
        .bp-vd-kpis {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .bp-vd-kpi {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 1.25rem 1.35rem;
            display: flex;
            align-items: center;
            gap: 1.1rem;
            box-shadow: var(--bp-shadow-sm);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .bp-vd-kpi:hover {
            border-color: var(--accent);
            box-shadow: var(--bp-shadow-md);
        }

        .bp-vd-kpi__circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--bp-blush);
            border: 1px solid var(--bp-blush-strong);
            color: var(--accent-dark);
            font-size: 1.3rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .bp-vd-kpi--accent .bp-vd-kpi__circle {
            background: linear-gradient(135deg, var(--accent), var(--accent-dark));
            border-color: transparent;
            color: #fff;
        }

        .bp-vd-kpi__text {
            min-width: 0;
        }

        .bp-vd-kpi__label {
            display: block;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--muted);
        }

        .bp-vd-kpi__value {
            display: block;
            margin-top: 0.25rem;
            font-size: clamp(1.25rem, 2vw, 1.55rem);
            font-weight: 800;
            color: var(--ink);
            font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
        }

        .bp-vd-kpi__note {
            display: block;
            margin-top: 0.25rem;
            font-size: 0.75rem;
            color: var(--muted);
        }

        /* 2-Column Analytics & Store Summary Row */
        .bp-vd-analytics {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr);
            gap: 1.25rem;
        }

        .bp-vd-chart {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 0.65rem;
            align-items: end;
            height: 170px;
            padding: 1rem 0.5rem 0.35rem;
            border-bottom: 1px solid var(--line);
            margin-bottom: 1rem;
        }

        .bp-vd-chart__col {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 100%;
            gap: 0.4rem;
        }

        .bp-vd-chart__bar-wrap {
            width: 100%;
            max-width: 34px;
            height: 120px;
            background: var(--bp-blush);
            border-radius: 10px;
            display: flex;
            align-items: flex-end;
            overflow: hidden;
        }

        .bp-vd-chart__value {
            font-size: 0.68rem;
            font-weight: 700;
            color: var(--ink);
            white-space: nowrap;
        }

        .bp-vd-chart__bar {
            width: 100%;
            border-radius: 10px;
            background: linear-gradient(180deg, var(--accent), var(--accent-dark));
            min-height: 4px;
        }

        .bp-vd-chart__day {
            font-size: 0.74rem;
            color: var(--muted);
            font-weight: 600;
        }

        .bp-vd-info-grid {
            display: grid;
            gap: 0.8rem;
        }

        .bp-vd-info-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 0.75rem;
            padding: 0.75rem 0.9rem;
            border-radius: 12px;
            background: var(--bp-cream);
            border: 1px solid var(--line);
            font-size: 0.87rem;
        }

        .bp-vd-info-row span {
            color: var(--muted);
        }

        .bp-vd-info-row strong {
            color: var(--ink);
            text-align: right;
            overflow-wrap: anywhere;
        }

        .bp-vd-empty {
            padding: 2rem 1rem !important;
            text-align: center;
            color: var(--muted);
        }

        @media (max-width: 1040px) {
            .bp-vd-grid {
                grid-template-columns: 1fr;
            }

            .bp-vd-sidebar {
                position: static;
            }

            .bp-vd-menu {
                grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
            }
        }

        @media (max-width: 820px) {
            .bp-vd-analytics {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .bp-vd-kpis {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $maxDailyNet = max(1, (int) collect($dailyRevenue)->max('net'));
    @endphp

    <div class="bp-vd">
        <nav class="bp-breadcrumb" aria-label="Đường dẫn">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span class="bp-breadcrumb__sep" aria-hidden="true">/</span>
            <span class="bp-breadcrumb__current">Vendor Dashboard</span>
        </nav>

        <div class="bp-vd-grid">
            {{-- Sellzy Sticky Left Navigation Card --}}
            <aside class="bp-vd-sidebar" aria-label="Điều hướng gian hàng">
                <div class="bp-vd-store-head">
                    <span class="bp-vd-store-avatar" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($vendor->store_name, 0, 1)) }}
                    </span>
                    <div class="bp-vd-store-meta">
                        <strong>{{ $vendor->store_name }}</strong>
                        @if ($vendor->status === 'approved')
                            <span class="bp-vd-store-badge">Gian hàng đã duyệt</span>
                        @endif
                    </div>
                </div>

                <ul class="bp-vd-menu">
                    <li>
                        <a href="{{ route('vendor.dashboard') }}" class="is-active" aria-current="page">
                            <span class="bp-vd-menu__icon" aria-hidden="true">◫</span>
                            <span>Tổng quan</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('vendor.products.index') }}">
                            <span class="bp-vd-menu__icon" aria-hidden="true">✦</span>
                            <span>Sản phẩm của tôi</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('vendor.orders.index') }}">
                            <span class="bp-vd-menu__icon" aria-hidden="true">▣</span>
                            <span>Đơn hàng</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('vendor.inventory.index') }}">
                            <span class="bp-vd-menu__icon" aria-hidden="true">▤</span>
                            <span>Tồn kho theo lô</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('vendor.return-requests.index') }}">
                            <span class="bp-vd-menu__icon" aria-hidden="true">↺</span>
                            <span>Trả hàng</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('vendor.settlements.index') }}">
                            <span class="bp-vd-menu__icon" aria-hidden="true">₫</span>
                            <span>Đối soát doanh thu</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('notifications.index') }}">
                            <span class="bp-vd-menu__icon" aria-hidden="true">•</span>
                            <span>Thông báo</span>
                        </a>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                            @csrf
                            <button type="submit">
                                <span class="bp-vd-menu__icon" aria-hidden="true">↪</span>
                                <span>Đăng xuất</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </aside>

            {{-- Right Main Workspace --}}
            <div class="bp-vd-main">
                <header class="bp-vd-welcome">
                    <div>
                        <h1>Tổng quan cửa hàng</h1>
                        <p>Xin chào, <strong>{{ $user->name }}</strong> · Quản lý gian hàng <strong>{{ $vendor->store_name }}</strong>.</p>
                    </div>
                    <div class="bp-vd-welcome__cta">
                        <a class="btn" href="{{ route('vendor.products.create') }}">+ Thêm sản phẩm</a>
                        <a class="btn btn-ghost" href="{{ route('vendor.inventory.create') }}">+ Nhập lô mới</a>
                    </div>
                </header>

                {{-- 1. Sellzy Icon-Circle KPI Cards --}}
                <section aria-labelledby="vendor-kpi-heading">
                    <h2 id="vendor-kpi-heading" hidden>Tổng quan kinh doanh</h2>

                    <div class="bp-vd-kpis">
                        <article class="bp-vd-kpi bp-vd-kpi--accent">
                            <span class="bp-vd-kpi__circle" aria-hidden="true">₫</span>
                            <div class="bp-vd-kpi__text">
                                <span class="bp-vd-kpi__label">Doanh thu sau hoa hồng</span>
                                <strong class="bp-vd-kpi__value">{{ number_format((int) $netRevenue, 0, ',', '.') }} ₫</strong>
                                <span class="bp-vd-kpi__note">Từ kiện hàng hoàn tất</span>
                            </div>
                        </article>

                        <article class="bp-vd-kpi">
                            <span class="bp-vd-kpi__circle" aria-hidden="true">✓</span>
                            <div class="bp-vd-kpi__text">
                                <span class="bp-vd-kpi__label">Đơn hàng hoàn tất</span>
                                <strong class="bp-vd-kpi__value">{{ number_format((int) $completedOrdersCount, 0, ',', '.') }}</strong>
                                <span class="bp-vd-kpi__note">Số kiện hàng đã hoàn tất</span>
                            </div>
                        </article>

                        <article class="bp-vd-kpi">
                            <span class="bp-vd-kpi__circle" aria-hidden="true">✦</span>
                            <div class="bp-vd-kpi__text">
                                <span class="bp-vd-kpi__label">Sản phẩm đã bán</span>
                                <strong class="bp-vd-kpi__value">{{ number_format((int) $soldItemsCount, 0, ',', '.') }}</strong>
                                <span class="bp-vd-kpi__note">Tổng số lượng sản phẩm đã giao</span>
                            </div>
                        </article>

                        <article class="bp-vd-kpi">
                            <span class="bp-vd-kpi__circle" aria-hidden="true">⏱</span>
                            <div class="bp-vd-kpi__text">
                                <span class="bp-vd-kpi__label">Chờ chi trả</span>
                                <strong class="bp-vd-kpi__value">{{ number_format((int) $pendingPayout, 0, ',', '.') }} ₫</strong>
                                <span class="bp-vd-kpi__note">Tổng kỳ đối soát pending</span>
                            </div>
                        </article>
                    </div>
                </section>

                {{-- 1b. Expiring FEFO Batches Alert (<= 30 days) --}}
                <section class="bp-sz-card" aria-labelledby="vendor-fefo-alert-heading">
                    <div class="bp-sz-card__head">
                        <div>
                            <h2 id="vendor-fefo-alert-heading">
                                Lô sắp hết hạn (≤ 30 ngày)
                                @if (($expiringBatchesCount ?? 0) > 0)
                                    <span style="margin-left: 0.4rem; padding: 0.18rem 0.6rem; border-radius: 999px; background: #fde7e5; color: var(--danger); font-size: 0.78rem;">
                                        {{ $expiringBatchesCount }} lô cần chú ý
                                    </span>
                                @endif
                            </h2>
                            <p class="bp-sz-card__sub">Các lô hàng đang bán có hạn sử dụng còn dưới 30 ngày theo nguyên tắc FEFO.</p>
                        </div>
                        <a class="btn btn-ghost" style="padding: 0.45rem 0.9rem; font-size: 0.84rem;" href="{{ route('vendor.inventory.index') }}">Quản lý tồn kho →</a>
                    </div>
                    <div class="bp-sz-card__body">
                        @if (($expiringBatchesCount ?? 0) === 0)
                            <p class="muted" style="margin: 0; font-size: 0.9rem;">✓ Hiện không có lô tồn kho nào sắp hết hạn trong 30 ngày tới.</p>
                        @else
                            <div class="operations-table-wrap">
                                <table class="operations-table">
                                    <thead>
                                        <tr>
                                            <th>Mã lô</th>
                                            <th>Sản phẩm / SKU</th>
                                            <th>Tồn khả dụng</th>
                                            <th>Hạn sử dụng</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($expiringBatches as $batch)
                                            <tr>
                                                <td><a href="{{ route('vendor.inventory.show', $batch) }}"><code>{{ $batch->batch_no }}</code></a></td>
                                                <td>{{ $batch->sku?->product?->name ?? '—' }} <span class="muted">({{ $batch->sku?->sku_code }})</span></td>
                                                <td><strong>{{ max(0, (int) $batch->qty_on_hand - (int) $batch->qty_reserved) }}</strong></td>
                                                <td style="color: var(--danger); font-weight: 700;">{{ $batch->exp_date?->format('d/m/Y') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- 2. Sellzy 2-Column Analytics & Store Summary Row --}}
                <section class="bp-vd-analytics">
                    <div class="bp-sz-card">
                        <div class="bp-sz-card__head">
                            <div>
                                <h2 id="vendor-daily-revenue-heading">Doanh thu thuần 7 ngày gần nhất</h2>
                                <p class="bp-sz-card__sub">7 ngày gần nhất tính đến hôm nay, trừ hoa hồng.</p>
                            </div>
                        </div>
                        <div class="bp-sz-card__body">
                            <div class="bp-vd-chart" role="img" aria-label="Biểu đồ doanh thu thuần 7 ngày gần nhất">
                                @foreach ($dailyRevenue as $day)
                                    @php
                                        $pct = (int) $day['net'] > 0 ? max(8, round(((int) $day['net'] / $maxDailyNet) * 100)) : 4;
                                        $formattedNet = number_format((int) $day['net'], 0, ',', '.') . ' ₫';
                                    @endphp
                                    <div
                                        class="bp-vd-chart__col"
                                        title="{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}: {{ $formattedNet }}"
                                        aria-label="{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}: {{ $formattedNet }}"
                                    >
                                        <span class="bp-vd-chart__value">{{ $formattedNet }}</span>
                                        <div class="bp-vd-chart__bar-wrap">
                                            <div class="bp-vd-chart__bar" style="height: {{ $pct }}%"></div>
                                        </div>
                                        <span class="bp-vd-chart__day">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m') }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="operations-table-wrap" role="region" aria-label="Bảng doanh thu 7 ngày gần nhất" tabindex="0">
                                <table class="operations-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Ngày</th>
                                            <th scope="col">Doanh thu thuần</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($dailyRevenue as $day)
                                            <tr>
                                                <td>{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}</td>
                                                <td class="money"><strong>{{ number_format((int) $day['net'], 0, ',', '.') }} ₫</strong></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="bp-sz-card">
                        <div class="bp-sz-card__head">
                            <div>
                                <h2 id="vendor-info-heading">Thông tin gian hàng</h2>
                                <p class="bp-sz-card__sub">Hồ sơ đối tác và trạng thái hoạt động.</p>
                            </div>
                        </div>
                        <div class="bp-sz-card__body">
                            <div class="bp-vd-info-grid">
                                <div class="bp-vd-info-row">
                                    <span>Tên cửa hàng</span>
                                    <strong>{{ $vendor->store_name }}</strong>
                                </div>
                                <div class="bp-vd-info-row">
                                    <span>Chủ sở hữu</span>
                                    <strong>{{ $user->name }}</strong>
                                </div>
                                <div class="bp-vd-info-row">
                                    <span>Email</span>
                                    <strong>{{ $user->email }}</strong>
                                </div>
                                <div class="bp-vd-info-row">
                                    <span>Trạng thái</span>
                                    <strong>{{ strtoupper($vendor->status) }}</strong>
                                </div>
                            </div>

                            <div style="display: grid; gap: 0.55rem; margin-top: 1.15rem;">
                                <a class="btn" style="text-align: center;" href="{{ route('vendor.orders.index') }}">Quản lý đơn hàng</a>
                                <a class="btn btn-ghost" style="text-align: center;" href="{{ route('vendor.inventory.index') }}">Quản lý tồn kho</a>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 3. Top 5 Trending Products Table --}}
                <section class="bp-sz-card" aria-labelledby="vendor-top-products-heading">
                    <div class="bp-sz-card__head">
                        <div>
                            <h2 id="vendor-top-products-heading">Top 5 sản phẩm bán chạy</h2>
                            <p class="bp-sz-card__sub">Xếp hạng theo số lượng sản phẩm trong các kiện hàng hoàn tất.</p>
                        </div>
                        <a class="btn btn-ghost" style="padding: 0.45rem 0.9rem; font-size: 0.84rem;" href="{{ route('vendor.products.index') }}">Xem sản phẩm</a>
                    </div>
                    <div class="bp-sz-card__body" style="padding-top: 0.75rem;">
                        <div class="operations-table-wrap" role="region" aria-label="Bảng Top 5 sản phẩm" tabindex="0">
                            <table class="operations-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Sản phẩm</th>
                                        <th scope="col">Số lượng bán</th>
                                        <th scope="col">Doanh thu dòng hàng</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($topProducts as $product)
                                        <tr>
                                            <td><strong>{{ $product['name'] }}</strong></td>
                                            <td>{{ number_format((int) $product['qty_sold'], 0, ',', '.') }}</td>
                                            <td class="money"><strong>{{ number_format((int) $product['revenue'], 0, ',', '.') }} ₫</strong></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="bp-vd-empty">Chưa có sản phẩm thuộc đơn hàng hoàn tất.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- 4. Recent Settlements Table --}}
                <section class="bp-sz-card" aria-labelledby="vendor-settlements-heading">
                    <div class="bp-sz-card__head">
                        <div>
                            <h2 id="vendor-settlements-heading">Đối soát doanh thu gần đây</h2>
                            <p class="bp-sz-card__sub">Năm kỳ đối soát mới nhất của cửa hàng.</p>
                        </div>
                        <a class="btn btn-ghost" style="padding: 0.45rem 0.9rem; font-size: 0.84rem;" href="{{ route('vendor.settlements.index') }}">Xem tất cả</a>
                    </div>
                    <div class="bp-sz-card__body" style="padding-top: 0.75rem;">
                        <div class="operations-table-wrap" role="region" aria-label="Bảng đối soát gần đây" tabindex="0">
                            <table class="operations-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Kỳ đối soát</th>
                                        <th scope="col">Số đơn</th>
                                        <th scope="col">Doanh thu gộp</th>
                                        <th scope="col">Hoa hồng sàn</th>
                                        <th scope="col">Thực nhận</th>
                                        <th scope="col">Trạng thái</th>
                                        <th scope="col">Chi tiết</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentSettlements as $settlement)
                                        <tr>
                                            <td>{{ $settlement->period_start?->format('d/m/Y') }} → {{ $settlement->period_end?->format('d/m/Y') }}</td>
                                            <td>{{ $settlement->lines_count }}</td>
                                            <td class="money">{{ number_format((int) $settlement->gross_sales, 0, ',', '.') }} ₫</td>
                                            <td class="money">{{ number_format((int) $settlement->commission_total, 0, ',', '.') }} ₫</td>
                                            <td class="money"><strong>{{ number_format((int) $settlement->net_payout, 0, ',', '.') }} ₫</strong></td>
                                            <td>
                                                <span class="order-status {{ $settlement->status === 'paid' ? 'order-status-completed' : 'order-status-pending' }}">
                                                    {{ strtoupper($settlement->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <a class="btn btn-ghost" style="padding: 0.35rem 0.8rem; font-size: 0.82rem;" href="{{ route('vendor.settlements.show', $settlement) }}">Xem</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="bp-vd-empty">Gian hàng chưa có kỳ đối soát nào.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection

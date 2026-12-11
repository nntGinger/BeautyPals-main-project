@extends('layouts.app')

@section('title', 'Tổng quan quản trị | BeautyPals')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vendor-operations.css') }}">

    <style>
        .bp-adm {
            display: grid;
            gap: 1.5rem;
            color: var(--ink);
        }

        .bp-adm-canvas {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--bp-shadow-sm);
            display: grid;
            gap: 1.5rem;
        }

        .bp-adm-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--line);
        }

        .bp-adm-head__eyebrow {
            margin: 0 0 0.25rem;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent-dark);
        }

        .bp-adm-head h1 {
            margin: 0;
            font-size: clamp(1.45rem, 2.4vw, 1.85rem);
            color: var(--ink);
        }

        .bp-adm-head p {
            margin: 0.35rem 0 0;
            font-size: 0.9rem;
            color: var(--muted);
        }

        .bp-adm-head__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
        }

        /* Sellzy-style 4-col Pastel KPI Grid adapted to BeautyPals warm palette */
        .bp-adm-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }

        .bp-adm-kpi {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 146px;
            padding: 1.25rem 1.3rem;
            border-radius: 16px;
            border: 1px solid rgba(43, 33, 28, 0.06);
            text-decoration: none;
            color: var(--ink);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        a.bp-adm-kpi:hover {
            transform: translateY(-2px);
            box-shadow: var(--bp-shadow-md);
            text-decoration: none;
        }

        .bp-adm-kpi--blush { background: #fae6e9; }
        .bp-adm-kpi--champagne { background: #f8efe0; }
        .bp-adm-kpi--peach { background: #fae8dd; }
        .bp-adm-kpi--sage { background: #e6f3eb; }
        .bp-adm-kpi--mauve { background: #f2e8ef; }
        .bp-adm-kpi--linen { background: #f5eee4; }
        .bp-adm-kpi--coral { background: #fbe6e4; }
        .bp-adm-kpi--sand { background: #f4ece6; }

        .bp-adm-kpi__top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.5rem;
        }

        .bp-adm-kpi__label {
            font-size: 0.84rem;
            font-weight: 600;
            color: #4f3e37;
        }

        .bp-adm-kpi__icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.78);
            color: var(--accent-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .bp-adm-kpi__value {
            margin: 0.85rem 0 0.5rem;
            font-size: clamp(1.25rem, 2vw, 1.65rem);
            font-weight: 800;
            line-height: 1.2;
            color: var(--ink);
            font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
        }

        .bp-adm-kpi__foot {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .bp-adm-kpi__note {
            margin: 0;
            font-size: 0.74rem;
            color: #6b5850;
            line-height: 1.4;
        }

        .bp-adm-kpi__pill {
            display: inline-flex;
            align-items: center;
            padding: 0.22rem 0.6rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.9);
            color: var(--accent-dark);
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* 2-Column Middle Section */
        .bp-adm-split {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 1.25rem;
        }

        .bp-adm-panel {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .bp-adm-panel__head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            padding: 1.05rem 1.35rem;
            border-bottom: 1px solid var(--line);
            background: #fff;
        }

        .bp-adm-panel__head h2 {
            margin: 0;
            font-size: 1.06rem;
            font-weight: 700;
            color: var(--ink);
        }

        .bp-adm-panel__head p {
            margin: 0.2rem 0 0;
            font-size: 0.82rem;
            color: var(--muted);
        }

        .bp-adm-panel__body {
            padding: 1.25rem 1.35rem;
        }

        .bp-adm-tasks {
            display: grid;
            gap: 0.75rem;
        }

        .bp-adm-task {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 0.9rem 1rem;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--bp-cream);
            color: var(--ink);
            text-decoration: none;
            transition: border-color 0.15s ease, background 0.15s ease;
        }

        .bp-adm-task:hover {
            border-color: var(--accent);
            background: var(--bp-blush);
            text-decoration: none;
        }

        .bp-adm-task__title {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--ink);
        }

        .bp-adm-task__desc {
            display: block;
            margin-top: 0.2rem;
            font-size: 0.78rem;
            color: var(--muted);
        }

        .bp-adm-task__badge {
            min-width: 40px;
            height: 36px;
            padding: 0 0.65rem;
            border-radius: 10px;
            background: var(--bp-blush);
            border: 1px solid var(--bp-blush-strong);
            color: var(--accent-dark);
            font-weight: 800;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }

        /* Fulfillment / Scale Bars (Sellzy progress rows) */
        .bp-adm-bars {
            display: grid;
            gap: 1.1rem;
        }

        .bp-adm-bar__row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 0.86rem;
            margin-bottom: 0.4rem;
        }

        .bp-adm-bar__row span {
            color: var(--muted);
            font-weight: 600;
        }

        .bp-adm-bar__row strong {
            color: var(--ink);
            font-variant-numeric: tabular-nums;
        }

        .bp-adm-bar__track {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: var(--bp-blush);
            overflow: hidden;
        }

        .bp-adm-bar__fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--accent), var(--accent-dark));
        }

        .bp-adm-bar__fill--ok {
            background: var(--ok);
        }

        /* Sellzy Clean Data Tables */
        .bp-adm-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .bp-adm-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
            font-variant-numeric: tabular-nums;
        }

        .bp-adm-table thead tr {
            background: var(--bg);
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }

        .bp-adm-table th {
            padding: 0.85rem 1rem;
            text-align: left;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--muted);
            white-space: nowrap;
        }

        .bp-adm-table td {
            padding: 0.95rem 1rem;
            border-bottom: 1px solid var(--line);
            vertical-align: middle;
        }

        .bp-adm-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .bp-adm-table tbody tr:hover {
            background: #fdf9f7;
        }

        .bp-adm-vendor-cell {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .bp-adm-rank {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: var(--bp-blush);
            color: var(--accent-dark);
            font-size: 0.76rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .bp-adm-status {
            display: inline-flex;
            align-items: center;
            padding: 0.28rem 0.7rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            white-space: nowrap;
            background: var(--bg);
            color: var(--ink);
        }

        .bp-adm-status--approved {
            background: #e5f4eb;
            color: #236542;
        }

        .bp-adm-status--pending {
            background: #fff2d9;
            color: #835617;
        }

        .bp-adm-status--rejected {
            background: #fde7e5;
            color: var(--danger);
        }

        .bp-adm-gmv-track {
            width: 110px;
            height: 6px;
            border-radius: 999px;
            background: var(--line);
            margin-top: 0.4rem;
            overflow: hidden;
        }

        .bp-adm-gmv-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--accent);
        }

        .bp-adm-empty {
            padding: 2rem 1rem !important;
            text-align: center;
            color: var(--muted);
        }

        .bp-adm-foot-note {
            padding: 0.85rem 1.35rem;
            border-top: 1px solid var(--line);
            background: var(--bp-cream);
            margin: 0;
            font-size: 0.79rem;
            color: var(--muted);
        }

        @media (max-width: 1180px) {
            .bp-adm-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 860px) {
            .bp-adm-split {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 560px) {
            .bp-adm-canvas {
                padding: 1rem;
            }

            .bp-adm-kpis {
                grid-template-columns: 1fr;
            }

            .bp-adm-table {
                min-width: 680px;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $totalOrdersSafe = max(1, (int) $orderCount);
        $activeRatio = min(100, round(((int) $activeVendorOrdersCount / max(1, (int) $vendorKpis->sum('total_orders_count'))) * 100));
        $commissionRateAvg = (int) $gmv > 0 ? round(((int) $platformRevenue / (int) $gmv) * 100, 1) : 0;
        $maxVendorGmv = max(1, (int) ($vendorKpis->max('active_gmv') ?? 0));
        $vendorStatusLabels = [
            'approved' => 'Đã duyệt',
            'pending' => 'Chờ duyệt',
            'rejected' => 'Từ chối',
            'suspended' => 'Tạm khóa',
        ];
    @endphp

    <div class="bp-adm">
        <div class="bp-adm-canvas">
            <header class="bp-adm-head">
                <div>
                    <p class="bp-adm-head__eyebrow">BeautyPals / Admin Dashboard</p>
                    <h1>Tổng quan vận hành</h1>
                    <p>Theo dõi hiệu quả kinh doanh, kiểm duyệt gian hàng và giám sát giao dịch toàn sàn.</p>
                </div>

                <div class="bp-adm-head__actions">
                    <a class="btn" href="{{ route('admin.orders.index') }}">Xem đơn hàng</a>
                    <a class="btn btn-ghost" href="{{ route('admin.settlements.index') }}">Đối soát &amp; Chi trả</a>
                </div>
            </header>

            {{-- 1. Sellzy Pastel KPI Grid (8 tiles in BeautyPals warm cosmetics palette) --}}
            <section aria-labelledby="admin-kpi-heading">
                <h2 id="admin-kpi-heading" hidden>Chỉ số hiệu quả kinh doanh toàn sàn</h2>

                <div class="bp-adm-kpis">
                    <article class="bp-adm-kpi bp-adm-kpi--blush">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">GMV toàn sàn</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">₫</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $gmv, 0, ',', '.') }} ₫</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">Tổng subtotal hợp lệ</p>
                            <span class="bp-adm-kpi__pill">Toàn sàn</span>
                        </div>
                    </article>

                    <article class="bp-adm-kpi bp-adm-kpi--champagne">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">Doanh thu hoa hồng sàn</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">%</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $platformRevenue, 0, ',', '.') }} ₫</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">Hoa hồng đơn hợp lệ</p>
                            <span class="bp-adm-kpi__pill">~{{ $commissionRateAvg }}%</span>
                        </div>
                    </article>

                    <article class="bp-adm-kpi bp-adm-kpi--peach">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">Tổng đơn hàng</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">#</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $orderCount, 0, ',', '.') }}</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">Đơn hàng cha đã tạo</p>
                            <span class="bp-adm-kpi__pill">Orders</span>
                        </div>
                    </article>

                    <article class="bp-adm-kpi bp-adm-kpi--sage">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">Kiện hàng hợp lệ</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">✓</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $activeVendorOrdersCount, 0, ',', '.') }}</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">Chưa hủy / từ chối</p>
                            <span class="bp-adm-kpi__pill">{{ $activeRatio }}%</span>
                        </div>
                    </article>

                    <a class="bp-adm-kpi bp-adm-kpi--mauve" href="{{ route('admin.vendors.index') }}">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">Vendor chờ duyệt</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">◈</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $pendingVendors, 0, ',', '.') }}</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">Hồ sơ cần xét duyệt</p>
                            <span class="bp-adm-kpi__pill">Xử lý →</span>
                        </div>
                    </a>

                    <a class="bp-adm-kpi bp-adm-kpi--linen" href="{{ route('admin.products.index') }}">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">Sản phẩm chờ duyệt</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">✦</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $pendingProductsCount, 0, ',', '.') }}</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">Đang chờ kiểm duyệt</p>
                            <span class="bp-adm-kpi__pill">Duyệt →</span>
                        </div>
                    </a>

                    <a class="bp-adm-kpi bp-adm-kpi--coral" href="{{ route('admin.users.index') }}">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">Tài khoản bị khóa</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">!</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $lockedUsersCount, 0, ',', '.') }}</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">Đang hạn chế truy cập</p>
                            <span class="bp-adm-kpi__pill">Kiểm tra →</span>
                        </div>
                    </a>

                    <article class="bp-adm-kpi bp-adm-kpi--sand">
                        <div class="bp-adm-kpi__top">
                            <span class="bp-adm-kpi__label">Người dùng &amp; Gian hàng</span>
                            <span class="bp-adm-kpi__icon" aria-hidden="true">◎</span>
                        </div>
                        <strong class="bp-adm-kpi__value">{{ number_format((int) $userCount, 0, ',', '.') }}</strong>
                        <div class="bp-adm-kpi__foot">
                            <p class="bp-adm-kpi__note">{{ number_format((int) $vendorCount, 0, ',', '.') }} gian hàng đối tác</p>
                            <span class="bp-adm-kpi__pill">Quy mô</span>
                        </div>
                    </article>
                </div>
            </section>

            {{-- 2. Operational Queue + Scale Progress Bars --}}
            <section class="bp-adm-split" aria-labelledby="admin-operations-heading">
                <div class="bp-adm-panel">
                    <div class="bp-adm-panel__head">
                        <div>
                            <h2 id="admin-operations-heading">Công việc cần theo dõi</h2>
                            <p>Chọn nhanh mục để xử lý kiểm duyệt và giám sát.</p>
                        </div>
                    </div>
                    <div class="bp-adm-panel__body">
                        <div class="bp-adm-tasks">
                            <a class="bp-adm-task" href="{{ route('admin.vendors.index') }}">
                                <span>
                                    <span class="bp-adm-task__title">Xét duyệt hồ sơ gian hàng</span>
                                    <span class="bp-adm-task__desc">Kiểm tra giấy phép kinh doanh và kích hoạt gian hàng mới</span>
                                </span>
                                <span class="bp-adm-task__badge">{{ number_format((int) $pendingVendors, 0, ',', '.') }}</span>
                            </a>

                            <a class="bp-adm-task" href="{{ route('admin.products.index') }}">
                                <span>
                                    <span class="bp-adm-task__title">Kiểm duyệt sản phẩm mới</span>
                                    <span class="bp-adm-task__desc">Rà soát thành phần INCI, hình ảnh và giá SKU trước khi lên sàn</span>
                                </span>
                                <span class="bp-adm-task__badge">{{ number_format((int) $pendingProductsCount, 0, ',', '.') }}</span>
                            </a>

                            <a class="bp-adm-task" href="{{ route('admin.return-requests.index') }}">
                                <span>
                                    <span class="bp-adm-task__title">Yêu cầu hoàn tiền &amp; trả hàng</span>
                                    <span class="bp-adm-task__desc">Xác nhận hoàn tiền sau khi gian hàng kiểm tra hàng trả</span>
                                </span>
                                <span class="bp-adm-task__badge">→</span>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="bp-adm-panel">
                    <div class="bp-adm-panel__head">
                        <div>
                            <h2>Chỉ số vận hành hệ thống</h2>
                            <p>Tổng quan tỷ lệ đơn hợp lệ và quy mô hoạt động.</p>
                        </div>
                    </div>
                    <div class="bp-adm-panel__body">
                        <div class="bp-adm-bars">
                            <div>
                                <div class="bp-adm-bar__row">
                                    <span>Tỷ lệ kiện hàng hợp lệ</span>
                                    <strong>{{ $activeRatio }}% ({{ number_format((int) $activeVendorOrdersCount, 0, ',', '.') }} kiện)</strong>
                                </div>
                                <div class="bp-adm-bar__track">
                                    <div class="bp-adm-bar__fill bp-adm-bar__fill--ok" style="width: {{ $activeRatio }}%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="bp-adm-bar__row">
                                    <span>Tỷ suất hoa hồng sàn bình quân</span>
                                    <strong>{{ $commissionRateAvg }}%</strong>
                                </div>
                                <div class="bp-adm-bar__track">
                                    <div class="bp-adm-bar__fill" style="width: {{ min(100, $commissionRateAvg * 4) }}%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="bp-adm-bar__row">
                                    <span>Tổng người dùng hoạt động</span>
                                    <strong>{{ number_format((int) $userCount, 0, ',', '.') }} tài khoản</strong>
                                </div>
                                <div class="bp-adm-bar__track">
                                    <div class="bp-adm-bar__fill" style="width: {{ $userCount > 0 ? round((max(0, $userCount - $lockedUsersCount) / $userCount) * 100) : 0 }}%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="bp-adm-bar__row">
                                    <span>Tổng gian hàng trên BeautyPals</span>
                                    <strong>{{ number_format((int) $vendorCount, 0, ',', '.') }} gian hàng</strong>
                                </div>
                                <div class="bp-adm-bar__track">
                                    <div class="bp-adm-bar__fill" style="width: {{ $vendorCount > 0 ? min(100, max(15, round((($vendorCount - $pendingVendors) / $vendorCount) * 100))) : 0 }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. Top 10 Vendors Table (Sellzy Clean Table Card) --}}
            <section class="bp-adm-panel" aria-labelledby="admin-vendors-heading">
                <div class="bp-adm-panel__head">
                    <div>
                        <h2 id="admin-vendors-heading">Top 10 gian hàng theo GMV</h2>
                        <p>So sánh hiệu suất kinh doanh, số kiện hàng hợp lệ và hoa hồng sàn.</p>
                    </div>
                    <a class="btn btn-ghost" href="{{ route('admin.vendors.index') }}">Quản lý gian hàng</a>
                </div>

                <div class="bp-adm-table-wrap" role="region" aria-label="Bảng xếp hạng gian hàng" tabindex="0">
                    <table class="bp-adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Gian hàng</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col">Tổng kiện</th>
                                <th scope="col">Kiện hợp lệ</th>
                                <th scope="col">GMV</th>
                                <th scope="col">Hoa hồng sàn</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vendorKpis as $vendorKpi)
                                @php
                                    $vendorGmv = (int) ($vendorKpi->active_gmv ?? 0);
                                    $gmvPercentage = round(min(100, max(0, $vendorGmv / $maxVendorGmv * 100)), 1);
                                    $vendorStatus = (string) $vendorKpi->status;
                                    $statusClass = match ($vendorStatus) {
                                        'approved' => 'bp-adm-status--approved',
                                        'pending' => 'bp-adm-status--pending',
                                        'rejected', 'suspended' => 'bp-adm-status--rejected',
                                        default => '',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="bp-adm-vendor-cell">
                                            <span class="bp-adm-rank" aria-hidden="true">{{ $loop->iteration }}</span>
                                            <a href="{{ route('admin.vendors.show', $vendorKpi) }}" style="font-weight: 700;">
                                                {{ $vendorKpi->store_name }}
                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="bp-adm-status {{ $statusClass }}">
                                            {{ $vendorStatusLabels[$vendorStatus] ?? strtoupper($vendorStatus) }}
                                        </span>
                                    </td>
                                    <td>{{ number_format((int) $vendorKpi->total_orders_count, 0, ',', '.') }}</td>
                                    <td>{{ number_format((int) $vendorKpi->active_orders_count, 0, ',', '.') }}</td>
                                    <td class="money">
                                        <strong>{{ number_format($vendorGmv, 0, ',', '.') }} ₫</strong>
                                        <div class="bp-adm-gmv-track" aria-hidden="true">
                                            <div class="bp-adm-gmv-fill" style="width: {{ $gmvPercentage }}%"></div>
                                        </div>
                                    </td>
                                    <td class="money">{{ number_format((int) $vendorKpi->active_commission, 0, ',', '.') }} ₫</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="bp-adm-empty">Chưa có dữ liệu gian hàng.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <p class="bp-adm-foot-note">
                    Thanh màu hồng biểu diễn tỷ lệ GMV tương đối so với gian hàng dẫn đầu. GMV không bao gồm kiện hàng đã hủy hoặc từ chối.
                </p>
            </section>

            {{-- 4. Recent Orders Table --}}
            <section class="bp-adm-panel" aria-labelledby="admin-recent-heading">
                <div class="bp-adm-panel__head">
                    <div>
                        <h2 id="admin-recent-heading">Đơn hàng gần đây</h2>
                        <p>Tám kiện hàng mới nhất được ghi nhận trên BeautyPals.</p>
                    </div>
                    <a class="btn btn-ghost" href="{{ route('admin.orders.index') }}">Tất cả đơn hàng</a>
                </div>

                <div class="bp-adm-table-wrap" role="region" aria-label="Bảng đơn hàng gần đây" tabindex="0">
                    <table class="bp-adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Mã kiện</th>
                                <th scope="col">Gian hàng</th>
                                <th scope="col">Người nhận</th>
                                <th scope="col">Tổng tiền</th>
                                <th scope="col">Hoa hồng</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentVendorOrders as $vendorOrder)
                                <tr>
                                    <td><code>{{ $vendorOrder->vo_code }}</code></td>
                                    <td>{{ $vendorOrder->vendor?->store_name ?? '—' }}</td>
                                    <td>{{ $vendorOrder->order?->receiver ?? '—' }}</td>
                                    <td class="money"><strong>{{ number_format((int) $vendorOrder->total, 0, ',', '.') }} ₫</strong></td>
                                    <td class="money">{{ number_format((int) $vendorOrder->commission_amount, 0, ',', '.') }} ₫</td>
                                    <td><x-order-status :status="$vendorOrder->status" /></td>
                                    <td>
                                        <a class="btn btn-ghost" style="padding: 0.35rem 0.85rem; font-size: 0.82rem;" href="{{ route('admin.orders.show', $vendorOrder) }}">Xem</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="bp-adm-empty">Chưa có đơn hàng nào trên hệ thống.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection

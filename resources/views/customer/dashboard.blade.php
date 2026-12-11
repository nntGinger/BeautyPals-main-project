@extends('layouts.app')

@section('title', 'Hồ sơ của tôi — BeautyPals')

@section('suppress_global_errors', '1')

@push('styles')
<style>
    .bp-prof {
        color: var(--ink);
    }

    .bp-prof-grid {
        display: grid;
        grid-template-columns: 276px minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
    }

    /* Sticky Left User Profile Card */
    .bp-prof-sidebar {
        position: sticky;
        top: 1.25rem;
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 20px;
        padding: 1.25rem;
        box-shadow: var(--bp-shadow-sm);
        display: grid;
        gap: 1rem;
    }

    .bp-prof-identity {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 0.45rem;
        padding-bottom: 1.05rem;
        border-bottom: 1px solid var(--line);
    }

    .bp-prof-avatar {
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--accent), var(--accent-dark));
        color: #fff;
        font-size: 1.85rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 20px rgba(196, 92, 106, 0.28);
        margin-bottom: 0.25rem;
    }

    .bp-prof-identity h2 {
        margin: 0;
        font-size: 1.08rem;
        color: var(--ink);
        overflow-wrap: anywhere;
    }

    .bp-prof-identity__email {
        margin: 0;
        font-size: 0.82rem;
        color: var(--muted);
        overflow-wrap: anywhere;
    }

    .bp-prof-badge {
        display: inline-flex;
        align-items: center;
        margin-top: 0.2rem;
        padding: 0.22rem 0.68rem;
        border-radius: 999px;
        background: var(--bp-blush);
        color: var(--accent-dark);
        font-size: 0.74rem;
        font-weight: 700;
    }

    .bp-prof-meta {
        display: grid;
        gap: 0.45rem;
        padding: 0.75rem 0.85rem;
        border-radius: 12px;
        background: var(--bg);
        font-size: 0.78rem;
        color: var(--muted);
    }

    .bp-prof-meta div {
        display: flex;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .bp-prof-meta strong {
        color: var(--ink);
    }

    .bp-prof-menu {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: 0.28rem;
    }

    .bp-prof-menu a,
    .bp-prof-menu button {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        padding: 0.72rem 0.9rem;
        border-radius: 12px;
        border: 0;
        background: transparent;
        color: var(--ink);
        font-size: 0.88rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .bp-prof-menu a:hover,
    .bp-prof-menu button:hover {
        background: var(--bp-blush);
        color: var(--accent-dark);
        text-decoration: none;
    }

    .bp-prof-menu a.is-active {
        background: var(--accent);
        color: #fff;
    }

    .bp-prof-menu__left {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
    }

    .bp-prof-menu__icon {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        background: var(--bp-blush);
        color: var(--accent-dark);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .bp-prof-menu a.is-active .bp-prof-menu__icon {
        background: rgba(255, 255, 255, 0.22);
        color: #fff;
    }

    .bp-prof-menu__count {
        font-size: 0.74rem;
        font-weight: 700;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
        background: var(--bg);
        color: var(--muted);
    }

    /* Right Workspace */
    .bp-prof-main {
        display: grid;
        gap: 1.4rem;
        min-width: 0;
    }

    .bp-prof-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.85rem;
    }

    .bp-prof-head h1 {
        margin: 0;
        font-size: clamp(1.45rem, 2.5vw, 1.85rem);
    }

    .bp-prof-head p {
        margin: 0.25rem 0 0;
        color: var(--muted);
        font-size: 0.9rem;
    }

    /* 4 Mini Profile Stats */
    .bp-prof-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.95rem;
    }

    .bp-prof-stat {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 1.05rem 1.1rem;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        box-shadow: var(--bp-shadow-sm);
    }

    .bp-prof-stat__icon {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: var(--bp-blush);
        border: 1px solid var(--bp-blush-strong);
        color: var(--accent-dark);
        font-size: 1.05rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .bp-prof-stat__label {
        display: block;
        font-size: 0.78rem;
        color: var(--muted);
        font-weight: 600;
    }

    .bp-prof-stat__val {
        display: block;
        margin-top: 0.15rem;
        font-size: 1.18rem;
        font-weight: 800;
        color: var(--ink);
        font-variant-numeric: tabular-nums;
    }

    /* 2-Column Forms Row (Personal Info + Security) */
    .bp-prof-forms {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
        align-items: start;
    }

    .bp-prof-field {
        margin-bottom: 0.95rem;
    }

    .bp-prof-field label {
        margin: 0 0 0.35rem;
        font-size: 0.85rem;
        color: var(--ink);
    }

    .bp-prof-field input {
        padding: 0.68rem 0.9rem;
        border-radius: 12px;
        font-size: 0.94rem;
    }

    .bp-prof-field input[readonly] {
        background: var(--bg);
        color: var(--muted);
        cursor: not-allowed;
    }

    /* Default Address Preview */
    .bp-prof-addr {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .bp-prof-addr__details {
        display: grid;
        gap: 0.3rem;
        font-size: 0.92rem;
    }

    .bp-prof-addr__tag {
        display: inline-flex;
        padding: 0.16rem 0.55rem;
        border-radius: 999px;
        background: var(--bp-blush);
        color: var(--accent-dark);
        font-size: 0.72rem;
        font-weight: 700;
        margin-left: 0.4rem;
    }

    /* Recent Orders Status Badge */
    .bp-prof-order-status {
        display: inline-flex;
        padding: 0.25rem 0.68rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        background: var(--bp-blush);
        color: var(--accent-dark);
        white-space: nowrap;
    }

    .bp-prof-order-status--ok {
        background: #e5f4eb;
        color: #236542;
    }

    .bp-prof-order-status--danger {
        background: #fde7e5;
        color: var(--danger);
    }

    @media (max-width: 1120px) {
        .bp-prof-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 980px) {
        .bp-prof-grid {
            grid-template-columns: 1fr;
        }

        .bp-prof-sidebar {
            position: static;
        }

        .bp-prof-menu {
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
        }
    }

    @media (max-width: 760px) {
        .bp-prof-forms {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 520px) {
        .bp-prof-stats {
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

    $statusClass = fn (?string $status) => match ($status) {
        'delivered', 'completed' => 'bp-prof-order-status--ok',
        'cancelled', 'rejected' => 'bp-prof-order-status--danger',
        default => '',
    };
@endphp

<div class="bp-prof">
    <nav class="bp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span class="bp-breadcrumb__sep" aria-hidden="true">/</span>
        <span class="bp-breadcrumb__current">Hồ sơ của tôi</span>
    </nav>

    <div class="bp-prof-grid">
        {{-- Sticky Left User Profile Card --}}
        <aside class="bp-prof-sidebar" aria-label="Điều hướng tài khoản cá nhân">
            <div class="bp-prof-identity">
                <span class="bp-prof-avatar" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>
                <h2>{{ $user->name }}</h2>
                <p class="bp-prof-identity__email">{{ $user->email }}</p>
                <span class="bp-prof-badge">Thành viên BeautyPals</span>
            </div>

            <div class="bp-prof-meta">
                <div>
                    <span>Trạng thái</span>
                    <strong style="color: var(--ok);">Đang hoạt động</strong>
                </div>
                @if ($user->created_at)
                    <div>
                        <span>Tham gia từ</span>
                        <strong>{{ $user->created_at->format('d/m/Y') }}</strong>
                    </div>
                @endif
                @if ($user->last_login_at)
                    <div>
                        <span>Đăng nhập gần nhất</span>
                        <strong>{{ $user->last_login_at->format('d/m/Y H:i') }}</strong>
                    </div>
                @endif
            </div>

            <ul class="bp-prof-menu">
                <li>
                    <a href="{{ route('customer.dashboard') }}#ho-so-ca-nhan" class="is-active" aria-current="page">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">◎</span>
                            <span>Hồ sơ cá nhân</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="#doi-mat-khau">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">⚿</span>
                            <span>Đổi mật khẩu</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('customer.orders.index') }}">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">▣</span>
                            <span>Đơn hàng của tôi</span>
                        </span>
                        <span class="bp-prof-menu__count">{{ $orderCount }}</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('customer.wishlist.index') }}">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">♡</span>
                            <span>Sản phẩm yêu thích</span>
                        </span>
                        <span class="bp-prof-menu__count">{{ $wishlistCount ?? 0 }}</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('customer.cart.index') }}">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">✦</span>
                            <span>Giỏ hàng của tôi</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('customer.addresses.index') }}">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">⌂</span>
                            <span>Sổ địa chỉ</span>
                        </span>
                        <span class="bp-prof-menu__count">{{ $addressCount }}</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('customer.return-requests.index') }}">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">↺</span>
                            <span>Yêu cầu trả hàng</span>
                        </span>
                        <span class="bp-prof-menu__count">{{ $returnRequestCount }}</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('customer.payments.simulator') }}">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">₫</span>
                            <span>Thanh toán trực tuyến</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('notifications.index') }}">
                        <span class="bp-prof-menu__left">
                            <span class="bp-prof-menu__icon" aria-hidden="true">•</span>
                            <span>Thông báo</span>
                        </span>
                    </a>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit">
                            <span class="bp-prof-menu__left">
                                <span class="bp-prof-menu__icon" aria-hidden="true">↪</span>
                                <span>Đăng xuất</span>
                            </span>
                        </button>
                    </form>
                </li>
            </ul>
        </aside>

        {{-- Right Profile Workspace --}}
        <div class="bp-prof-main">
            <header class="bp-prof-head">
                <div>
                    <h1>Xin chào, {{ $user->name }}</h1>
                    <p>Quản lý hồ sơ cá nhân, bảo mật tài khoản, địa chỉ giao hàng và đơn mua sắm của bạn.</p>
                </div>
                <a class="btn" href="{{ route('catalog.index') }}">Khám phá sản phẩm</a>
            </header>

            {{-- 1. Activity KPI Strip --}}
            <section class="bp-prof-stats" aria-label="Thống kê tài khoản">
                <article class="bp-prof-stat">
                    <span class="bp-prof-stat__icon" aria-hidden="true">▣</span>
                    <div>
                        <span class="bp-prof-stat__label">Tổng đơn hàng</span>
                        <strong class="bp-prof-stat__val">{{ number_format($orderCount, 0, ',', '.') }}</strong>
                    </div>
                </article>

                <article class="bp-prof-stat">
                    <span class="bp-prof-stat__icon" aria-hidden="true">◷</span>
                    <div>
                        <span class="bp-prof-stat__label">Đang xử lý</span>
                        <strong class="bp-prof-stat__val">{{ number_format($activeOrderCount, 0, ',', '.') }}</strong>
                    </div>
                </article>

                <article class="bp-prof-stat">
                    <span class="bp-prof-stat__icon" aria-hidden="true">₫</span>
                    <div>
                        <span class="bp-prof-stat__label">Tổng chi tiêu</span>
                        <strong class="bp-prof-stat__val">{{ number_format($totalSpent, 0, ',', '.') }} ₫</strong>
                    </div>
                </article>

                <article class="bp-prof-stat">
                    <span class="bp-prof-stat__icon" aria-hidden="true">⌂</span>
                    <div>
                        <span class="bp-prof-stat__label">Địa chỉ đã lưu</span>
                        <strong class="bp-prof-stat__val">{{ number_format($addressCount, 0, ',', '.') }}</strong>
                    </div>
                </article>
            </section>

            {{-- 2. Personal Info & Change Password Forms --}}
            <section class="bp-prof-forms">
                <div class="bp-sz-card" id="ho-so-ca-nhan">
                    <div class="bp-sz-card__head">
                        <div>
                            <h2>Thông tin cá nhân</h2>
                            <p class="bp-sz-card__sub">Cập nhật tên hiển thị và số điện thoại liên hệ của bạn.</p>
                        </div>
                    </div>
                    <div class="bp-sz-card__body">
                        <form method="POST" action="{{ route('customer.profile.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="bp-prof-field">
                                <label for="profile-name">Họ và tên *</label>
                                <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required>
                                @error('name')
                                    <p class="error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="bp-prof-field">
                                <label for="profile-email">Email đăng nhập</label>
                                <input id="profile-email" type="email" value="{{ $user->email }}" readonly>
                            </div>

                            <div class="bp-prof-field">
                                <label for="profile-phone">Số điện thoại</label>
                                <input id="profile-phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20" placeholder="VD: 0901234567">
                                @error('phone')
                                    <p class="error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit">Lưu thay đổi</button>
                        </form>
                    </div>
                </div>

                <div class="bp-sz-card" id="doi-mat-khau">
                    <div class="bp-sz-card__head">
                        <div>
                            <h2>Bảo mật &amp; Đổi mật khẩu</h2>
                            <p class="bp-sz-card__sub">Sử dụng mật khẩu tối thiểu 8 ký tự để bảo vệ tài khoản.</p>
                        </div>
                    </div>
                    <div class="bp-sz-card__body">
                        <form method="POST" action="{{ route('customer.profile.password') }}">
                            @csrf
                            @method('PUT')

                            <div class="bp-prof-field">
                                <label for="profile-current-password">Mật khẩu hiện tại *</label>
                                <x-password-input id="profile-current-password" name="current_password" autocomplete="current-password" label="mật khẩu hiện tại" />
                                @if ($errors->passwordUpdate->has('current_password'))
                                    <p class="error" role="alert">{{ $errors->passwordUpdate->first('current_password') }}</p>
                                @endif
                            </div>

                            <div class="bp-prof-field">
                                <label for="profile-new-password">Mật khẩu mới *</label>
                                <x-password-input id="profile-new-password" name="password" autocomplete="new-password" label="mật khẩu mới" minlength="8" />
                                @if ($errors->passwordUpdate->has('password'))
                                    <p class="error" role="alert">{{ $errors->passwordUpdate->first('password') }}</p>
                                @endif
                            </div>

                            <div class="bp-prof-field">
                                <label for="profile-confirm-password">Xác nhận mật khẩu mới *</label>
                                <x-password-input id="profile-confirm-password" name="password_confirmation" autocomplete="new-password" label="xác nhận mật khẩu mới" minlength="8" />
                            </div>

                            <button type="submit">Cập nhật mật khẩu</button>
                        </form>
                    </div>
                </div>
            </section>

            {{-- 3. Default Shipping Address Card --}}
            <section class="bp-sz-card">
                <div class="bp-sz-card__head">
                    <div>
                        <h2>Địa chỉ giao hàng mặc định</h2>
                        <p class="bp-sz-card__sub">Địa chỉ ưu tiên hiển thị sẵn khi bạn đặt hàng tại BeautyPals.</p>
                    </div>
                    <a class="btn btn-ghost" style="padding: 0.42rem 0.9rem; font-size: 0.84rem;" href="{{ route('customer.addresses.index') }}">Quản lý sổ địa chỉ</a>
                </div>
                <div class="bp-sz-card__body">
                    @if ($defaultAddress)
                        <div class="bp-prof-addr">
                            <div class="bp-prof-addr__details">
                                <div>
                                    <strong>{{ $defaultAddress->receiver }}</strong>
                                    @if ($defaultAddress->is_default)
                                        <span class="bp-prof-addr__tag">Mặc định</span>
                                    @endif
                                </div>
                                <div>{{ $defaultAddress->phone }}</div>
                                <div class="muted">
                                    {{ $defaultAddress->formattedAddress() }}
                                </div>
                                @if (filled($defaultAddress->pre_merger_address))
                                    <div class="muted" style="font-size: 0.84rem;">
                                        Địa chỉ trước khi sáp nhập: {{ $defaultAddress->pre_merger_address }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="bp-prof-addr">
                            <p class="muted" style="margin: 0;">Bạn chưa lưu địa chỉ giao hàng nào.</p>
                            <a class="btn" href="{{ route('customer.addresses.index') }}">+ Thêm địa chỉ mới</a>
                        </div>
                    @endif
                </div>
            </section>

            {{-- 4. Recent Orders Table --}}
            <section class="bp-sz-card">
                <div class="bp-sz-card__head">
                    <div>
                        <h2>Đơn hàng gần đây</h2>
                        <p class="bp-sz-card__sub">5 đơn mua sắm mới nhất của bạn trên BeautyPals.</p>
                    </div>
                    <a class="btn btn-ghost" style="padding: 0.42rem 0.9rem; font-size: 0.84rem;" href="{{ route('customer.orders.index') }}">Xem tất cả</a>
                </div>
                <div class="bp-sz-card__body" style="padding: 0;">
                    <div class="bp-table-wrap">
                        <table class="bp-table">
                            <thead>
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Ngày đặt</th>
                                    <th>Gian hàng</th>
                                    <th>Tổng thanh toán</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <td><strong><code>{{ $order->order_code }}</code></strong></td>
                                        <td>{{ $order->placed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>{{ $order->vendor_orders_count }} gian hàng</td>
                                        <td style="font-weight: 700; color: var(--accent-dark); white-space: nowrap;">
                                            {{ number_format((int) $order->grand_total, 0, ',', '.') }} ₫
                                        </td>
                                        <td>
                                            <span class="bp-prof-order-status {{ $statusClass($order->status) }}">
                                                {{ $statusLabels[$order->status] ?? $order->status }}
                                            </span>
                                        </td>
                                        <td>
                                            <a class="btn btn-ghost" style="padding: 0.32rem 0.8rem; font-size: 0.82rem;" href="{{ route('customer.orders.show', $order) }}">Chi tiết</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 2rem 1rem; color: var(--muted);">
                                            Bạn chưa có đơn hàng nào. <a href="{{ route('catalog.index') }}">Khám phá sản phẩm ngay →</a>
                                        </td>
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

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'BeautyPals — Sàn mua sắm mỹ phẩm chính hãng, minh bạch bảng thành phần INCI và quản lý lô hạn sử dụng chuẩn FEFO.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    @stack('meta')
    <title>@yield('title', 'BeautyPals')</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">

    <style>
        :root {
            --bg: #faf6f3;
            --card: #ffffff;
            --ink: #2b211c;
            --muted: #7a6a63;
            --line: #eadfd8;
            --accent: #c45c6a;
            --accent-action: #b65060;
            --control-line: #987d73;
            --accent-dark: #a34452;
            --ok: #2f7d57;
            --danger: #b42318;
            --font-sans: "Be Vietnam Pro", "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif;
            --font-display: "Be Vietnam Pro", "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        * { box-sizing: border-box; }
        [hidden] { display: none !important; }

        body {
            margin: 0;
            font-family: var(--font-sans);
            background: var(--bg);
            color: var(--ink);
        }

        a { color: var(--accent-dark); text-decoration: none; }
        a:hover { text-decoration: underline; }

        header.app-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            background: #fff;
            border-bottom: 1px solid var(--line);
        }

        .brand {
            font-weight: 700;
            color: var(--ink);
            font-size: 1.15rem;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: .6rem .9rem;
            flex-wrap: wrap;
            font-size: .92rem;
        }

        header.app-header .btn,
        header.app-header button {
            padding: .48rem .95rem;
            font-size: .88rem;
        }

        .nav form { margin: 0; }

        .nav-user {
            color: var(--muted);
            font-size: .86rem;
        }

        header.app-header .nav a[aria-current="page"] {
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 5px;
        }

        main {
            max-width: 880px;
            margin: 2rem auto;
            padding: 0 1rem 3rem;
        }

        /* Dashboard cần không gian rộng hơn cho KPI và bảng dữ liệu. */
        main.app-main--dashboard {
            max-width: 1200px;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 8px 24px rgba(43, 33, 28, .04);
        }

        h1 { margin: 0 0 .5rem; font-size: 1.6rem; }
        .muted { color: var(--muted); }

        label {
            display: block;
            font-weight: 600;
            margin: .9rem 0 .35rem;
        }

        input {
            width: 100%;
            padding: .7rem .8rem;
            border: 1px solid var(--line);
            border-radius: 10px;
            font-size: 1rem;
        }

        button, .btn {
            display: inline-block;
            border: 0;
            border-radius: 999px;
            padding: .7rem 1.2rem;
            background: var(--accent-action);
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        button:not(:where(.btn-ghost)):hover, .btn:not(:where(.btn-ghost)):hover {
            background: var(--accent-dark);
            text-decoration: none;
        }

        .btn-ghost {
            background: transparent;
            color: var(--ink);
            border: 1px solid var(--line);
        }

        .btn-ghost:hover {
            background: var(--bg);
            text-decoration: none;
        }

        .error {
            color: var(--danger);
            font-size: .92rem;
            margin: .35rem 0 0;
        }

        .flash-error {
            background: #fde7e5;
            color: var(--danger);
            padding: .75rem 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .stack { display: grid; gap: .4rem; }

        .flash-message {
            margin-bottom: 1rem;
            overflow-wrap: anywhere;
        }

        .flash-success {
            padding: .85rem 1rem;
            border: 1px solid #b7dfc8;
            border-radius: 10px;
            background: #e5f4eb;
            color: #236542;
        }

        select:focus-visible,
        textarea:focus-visible {
            outline: 3px solid var(--accent-dark);
            outline-offset: 4px;
        }

        .meta {
            margin-top: 1rem;
            font-size: .95rem;
        }

        /* Menu responsive cho tablet và điện thoại. */
        @media (max-width: 900px) {
            header.app-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 1rem;
            }

            header.app-header .nav {
                width: 100%;
                gap: .7rem;
            }
        }

        @media (max-width: 520px) {
            header.app-header .nav {
                gap: .65rem;
            }

            .nav-user {
                width: 100%;
            }

            main {
                margin-top: 1.25rem;
            }

            .card {
                padding: 1rem;
            }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('css/beautypals.css') }}?v={{ filemtime(public_path('css/beautypals.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/sellzy-theme.css') }}?v={{ filemtime(public_path('css/sellzy-theme.css')) }}">
    @stack('styles')
</head>

@php
    $isAdminShell = auth()->check() && auth()->user()->isAdmin() && request()->is('admin', 'admin/*');
    $isHomePage = request()->is('/');
    $isWideMain = request()->is('/', 'admin', 'vendor', 'vendor/*', 'customer', 'customer/dashboard', 'customer/profile', 'customer/cart', 'customer/wishlist', 'products', 'products/*', 'stores/*', 'customer/checkout', 'customer/orders/*');
@endphp

<body @if ($isAdminShell) class="bp-admin-body" @elseif ($isHomePage) class="bp-home-body" @endif>
<a class="skip-link" href="#main-content">Chuyển đến nội dung chính</a>
@if ($isAdminShell)
    <div class="bp-admin-shell">
        <div class="bp-admin-backdrop" id="bp-admin-backdrop" aria-hidden="true"></div>

        <aside class="bp-admin-sidebar" id="bp-admin-sidebar" aria-label="Điều hướng quản trị BeautyPals">
            <div class="bp-admin-sidebar__brand">
                <a class="bp-admin-sidebar__logo" href="{{ route('admin.dashboard') }}">
                    Beauty<span>Pals.</span>
                    <span class="bp-admin-sidebar__pill">Admin</span>
                </a>
                <button type="button" class="bp-admin-sidebar__close" id="bp-admin-sidebar-close" aria-label="Đóng menu">×</button>
            </div>

            <div class="bp-admin-sidebar__scroll">
                <div class="bp-admin-nav-group">
                    <div class="bp-admin-nav-group__label">Tổng quan</div>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.dashboard') }}"
                       @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">◫</span>
                            <span>Dashboard Admin</span>
                        </span>
                    </a>
                </div>

                <div class="bp-admin-nav-group">
                    <div class="bp-admin-nav-group__label">Quản lý sản phẩm</div>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.products.index') }}"
                       @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">✓</span>
                            <span>Duyệt sản phẩm</span>
                        </span>
                    </a>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.ingredients.index') }}"
                       @if (request()->routeIs('admin.ingredients.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">✦</span>
                            <span>Thành phần INCI</span>
                        </span>
                    </a>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.reviews.index') }}"
                       @if (request()->routeIs('admin.reviews.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">★</span>
                            <span>Đánh giá</span>
                        </span>
                    </a>
                </div>

                <div class="bp-admin-nav-group">
                    <div class="bp-admin-nav-group__label">Đơn hàng &amp; Hậu mãi</div>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.orders.index') }}"
                       @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">▣</span>
                            <span>Đơn hàng</span>
                        </span>
                    </a>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.return-requests.index') }}"
                       @if (request()->routeIs('admin.return-requests.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">↺</span>
                            <span>Hoàn tiền</span>
                        </span>
                    </a>
                </div>

                <div class="bp-admin-nav-group">
                    <div class="bp-admin-nav-group__label">Người dùng &amp; Gian hàng</div>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.vendors.index') }}"
                       @if (request()->routeIs('admin.vendors.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">◈</span>
                            <span>Quản lý Vendor</span>
                        </span>
                    </a>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.users.index') }}"
                       @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">◎</span>
                            <span>Tài khoản</span>
                        </span>
                    </a>
                </div>

                <div class="bp-admin-nav-group">
                    <div class="bp-admin-nav-group__label">Tài chính &amp; Kiểm toán</div>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.settlements.index') }}"
                       @if (request()->routeIs('admin.settlements.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">₫</span>
                            <span>Đối soát</span>
                        </span>
                    </a>
                    <a class="bp-admin-nav-link"
                       href="{{ route('admin.audit-logs.index') }}"
                       @if (request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">≡</span>
                            <span>Audit Log</span>
                        </span>
                    </a>
                </div>

                <div class="bp-admin-nav-group">
                    <div class="bp-admin-nav-group__label">Hệ thống</div>
                    <a class="bp-admin-nav-link"
                       href="{{ route('notifications.index') }}"
                       @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">•</span>
                            <span>Thông báo</span>
                        </span>
                        @if (($navUnreadNotifications ?? 0) > 0)
                            <span class="nav-badge" aria-label="{{ $navUnreadNotifications }} thông báo chưa đọc">
                                {{ $navUnreadNotifications > 99 ? '99+' : $navUnreadNotifications }}
                            </span>
                        @endif
                    </a>
                    <a class="bp-admin-nav-link" href="{{ route('catalog.index') }}">
                        <span class="bp-admin-nav-link__left">
                            <span class="bp-admin-nav-link__dot" aria-hidden="true">↗</span>
                            <span>Xem sàn BeautyPals</span>
                        </span>
                    </a>
                </div>
            </div>
        </aside>

        <div class="bp-admin-workspace">
            <header class="bp-admin-topbar">
                <div class="bp-admin-topbar__left">
                    <button type="button" class="bp-admin-menu-btn" id="bp-admin-sidebar-open" aria-label="Mở menu quản trị">☰</button>
                    <form method="GET" action="{{ route('admin.products.index') }}" class="bp-admin-search" role="search">
                        <label for="admin-topbar-search" hidden>Tìm nhanh sản phẩm</label>
                        <input id="admin-topbar-search" type="search" name="q" value="{{ request()->routeIs('admin.products.*') ? request('q') : '' }}" placeholder="Tìm kiếm sản phẩm kiểm duyệt...">
                    </form>
                </div>

                <div class="bp-admin-topbar__right">
                    <a class="bp-admin-topbar__notif" href="{{ route('notifications.index') }}">
                        <span>Thông báo</span>
                        @if (($navUnreadNotifications ?? 0) > 0)
                            <span class="nav-badge" aria-label="{{ $navUnreadNotifications }} thông báo chưa đọc">
                                {{ $navUnreadNotifications > 99 ? '99+' : $navUnreadNotifications }}
                            </span>
                        @endif
                    </a>

                    <div class="bp-admin-profile">
                        <span class="bp-admin-profile__avatar" aria-hidden="true">
                            {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <div class="bp-admin-profile__meta">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->role }}</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-ghost">Đăng xuất</button>
                    </form>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="bp-admin-content">
                @include('partials.flash')
                @yield('content')
            </main>

            @include('partials.footer')
        </div>
    </div>

    <script>
        (() => {
            const sidebar = document.getElementById('bp-admin-sidebar');
            const backdrop = document.getElementById('bp-admin-backdrop');
            const openBtn = document.getElementById('bp-admin-sidebar-open');
            const closeBtn = document.getElementById('bp-admin-sidebar-close');
            if (!sidebar || !backdrop || !openBtn) return;
            const close = () => { sidebar.classList.remove('is-open'); backdrop.classList.remove('is-open'); };
            openBtn.addEventListener('click', () => { sidebar.classList.add('is-open'); backdrop.classList.add('is-open'); });
            if (closeBtn) closeBtn.addEventListener('click', close);
            backdrop.addEventListener('click', close);
        })();
    </script>
@else
    <header class="app-header bp-sf-header">
        {{-- Tầng 1: Thanh tiện ích trên cùng --}}
        <div class="bp-sf-topbar">
            <div class="bp-sf-container bp-sf-topbar__inner">
                <div class="bp-sf-topbar__left">
                    <span class="bp-sf-topbar__pill">Chính hãng 100%</span>
                    <span>Minh bạch bảng thành phần INCI · Xuất kho chuẩn hạn FEFO</span>
                </div>

                <div class="bp-sf-topbar__right">
                    @auth
                        <span class="nav-user">
                            {{ auth()->user()->name }} ({{ auth()->user()->role }})
                        </span>
                        <span class="bp-sf-topbar__dot" aria-hidden="true">·</span>
                        <form method="POST" action="{{ route('logout') }}" class="bp-sf-logout-form">
                            @csrf
                            <button type="submit" class="bp-sf-topbar__logout">Đăng xuất</button>
                        </form>
                    @else
                        <a href="{{ route('vendor.register.form') }}"
                           @if (request()->routeIs('vendor.register.*')) aria-current="page" @endif>
                            Mở gian hàng
                        </a>
                        <span class="bp-sf-topbar__dot" aria-hidden="true">·</span>
                        <a href="{{ route('login') }}">Đăng nhập</a>
                        <span class="bp-sf-topbar__dot" aria-hidden="true">·</span>
                        <a href="{{ route('register') }}">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>

        {{-- Tầng 2: Logo + Thanh tìm kiếm sản phẩm/INCI + Cụm tài khoản / Thông báo / Giỏ hàng --}}
        <div class="bp-sf-mainbar">
            <div class="bp-sf-container bp-sf-mainbar__inner">
                <a class="brand bp-sf-logo" href="{{ route('home') }}">
                    Beauty<span>Pals.</span>
                </a>

                <form method="GET" action="{{ route('catalog.index') }}" class="bp-sf-search" role="search">
                    <label for="bp-global-search" hidden>Tìm kiếm sản phẩm mỹ phẩm</label>
                    <input
                        id="bp-global-search"
                        type="search"
                        name="q"
                        value="{{ request()->routeIs('catalog.*') ? request('q') : '' }}"
                        placeholder="Tìm kiếm mỹ phẩm, thương hiệu, hoạt chất INCI..."
                    >
                    <button type="submit" class="bp-sf-search__btn">Tìm kiếm</button>
                </form>

                <div class="bp-sf-actions">
                    @auth
                        <a class="bp-sf-action-pill"
                           href="{{ auth()->user()->homePath() }}"
                           @if (request()->is('admin', 'vendor', 'customer', 'customer/dashboard', 'customer/profile')) aria-current="page" @endif>
                            <span class="bp-sf-action-pill__icon" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="bp-sf-action-pill__text">
                                <small>Tài khoản</small>
                                <strong>
                                    @if (auth()->user()->isAdmin())
                                        Dashboard Admin
                                    @elseif (auth()->user()->isApprovedVendor())
                                        Dashboard Vendor
                                    @else
                                        Khu vực của tôi
                                    @endif
                                </strong>
                            </span>
                        </a>

                        <a class="bp-sf-icon-pill nav-link-badge"
                           href="{{ route('notifications.index') }}"
                           @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                            <span class="bp-sf-icon-pill__glyph" aria-hidden="true">✦</span>
                            <span>Thông báo</span>
                            @if (($navUnreadNotifications ?? 0) > 0)
                                <span class="nav-badge" aria-label="{{ $navUnreadNotifications }} thông báo chưa đọc">
                                    {{ $navUnreadNotifications > 99 ? '99+' : $navUnreadNotifications }}
                                </span>
                            @endif
                        </a>

                        @if (auth()->user()->isCustomer())
                            <a class="bp-sf-icon-pill nav-link-badge"
                               href="{{ route('customer.wishlist.index') }}"
                               @if (request()->routeIs('customer.wishlist.*')) aria-current="page" @endif>
                                <span class="bp-sf-icon-pill__glyph" aria-hidden="true">♡</span>
                                <span>Yêu thích</span>
                                <span class="nav-badge nav-badge--soft"
                                      data-wishlist-badge
                                      aria-label="{{ $navWishlistCount ?? 0 }} sản phẩm yêu thích"
                                      @if (($navWishlistCount ?? 0) <= 0) hidden @endif>
                                    {{ ($navWishlistCount ?? 0) > 99 ? '99+' : ($navWishlistCount ?? 0) }}
                                </span>
                            </a>

                            <a class="bp-sf-icon-pill nav-link-badge"
                               href="{{ route('customer.cart.index') }}"
                               @if (request()->routeIs('customer.cart.*')) aria-current="page" @endif>
                                <span class="bp-sf-icon-pill__glyph" aria-hidden="true">▤</span>
                                <span>Giỏ hàng</span>
                                <span class="nav-badge nav-badge--soft"
                                      data-cart-badge
                                      aria-label="{{ $navCartItemCount ?? 0 }} sản phẩm trong giỏ"
                                      @if (($navCartItemCount ?? 0) <= 0) hidden @endif>
                                    {{ ($navCartItemCount ?? 0) > 99 ? '99+' : ($navCartItemCount ?? 0) }}
                                </span>
                            </a>
                        @endif
                    @else
                        <a class="bp-sf-icon-pill" href="{{ route('login') }}">
                            <span>Đăng nhập</span>
                        </a>
                        <a class="btn bp-sf-register-btn" href="{{ route('register') }}">
                            Đăng ký
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        {{-- Tầng 3: Thanh điều hướng danh mục & tác vụ theo vai trò --}}
        <div class="bp-sf-catbar">
            <div class="bp-sf-container bp-sf-catbar__inner">
                @if (isset($navCategories) && $navCategories->isNotEmpty())
                    <div class="bp-cat-dropdown" id="bp-cat-dropdown">
                        <button type="button" class="bp-cat-dropdown__trigger" id="bp-cat-dropdown-btn" aria-expanded="false" aria-controls="bp-cat-dropdown-menu">
                            <span aria-hidden="true">☰</span>
                            <span>Khám phá danh mục</span>
                            <span class="bp-cat-dropdown__caret" aria-hidden="true">▾</span>
                        </button>
                        <div class="bp-cat-dropdown__menu" id="bp-cat-dropdown-menu" hidden>
                            @foreach ($navCategories as $rootCat)
                                <div class="bp-cat-dropdown__group">
                                    <a class="bp-cat-dropdown__parent" href="{{ route('catalog.index', ['category_id' => $rootCat->id, 'include_descendants' => 1]) }}">
                                        {{ $rootCat->name }}
                                    </a>
                                    @if ($rootCat->children->isNotEmpty())
                                        <div class="bp-cat-dropdown__children">
                                            @foreach ($rootCat->children as $childCat)
                                                <a href="{{ route('catalog.index', ['category_id' => $childCat->id]) }}">
                                                    {{ $childCat->name }}
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <button type="button" class="bp-sf-mobile-toggle" id="bp-sf-mobile-toggle" aria-expanded="false" aria-controls="bp-sf-nav-list">
                    <span aria-hidden="true">☰</span>
                    <span>Menu</span>
                </button>

                <nav class="nav bp-sf-nav" id="bp-sf-nav-list" aria-label="Điều hướng chính">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
                        Trang chủ
                    </a>
                    <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.*') && ! request()->has('category_id')) aria-current="page" @endif>
                        Sản phẩm
                    </a>

                    @if (isset($navCategories) && (! auth()->check() || ! (auth()->user()->isApprovedVendor() || auth()->user()->isAdmin())))
                        @foreach ($navCategories->take(3) as $rootCat)
                            <a href="{{ route('catalog.index', ['category_id' => $rootCat->id, 'include_descendants' => 1]) }}"
                               @if ((int) request('category_id') === (int) $rootCat->id) aria-current="page" @endif>
                                {{ $rootCat->name }}
                            </a>
                        @endforeach
                    @endif

                    @auth
                        @if (auth()->user()->isCustomer())
                            <span class="nav-sep" aria-hidden="true"></span>
                            <a href="{{ route('customer.dashboard') }}" @if (request()->routeIs('customer.dashboard', 'customer.profile.show')) aria-current="page" @endif>Hồ sơ</a>
                            <a href="{{ route('customer.orders.index') }}" @if (request()->routeIs('customer.orders.*')) aria-current="page" @endif>Đơn hàng</a>
                            <a href="{{ route('customer.wishlist.index') }}" @if (request()->routeIs('customer.wishlist.*')) aria-current="page" @endif>Yêu thích</a>
                            <a href="{{ route('customer.return-requests.index') }}" @if (request()->routeIs('customer.return-requests.*')) aria-current="page" @endif>Trả hàng</a>
                            <a href="{{ route('customer.addresses.index') }}" @if (request()->routeIs('customer.addresses.*')) aria-current="page" @endif>Địa chỉ</a>
                        @endif

                        @if (auth()->user()->isApprovedVendor())
                            <span class="nav-sep" aria-hidden="true"></span>
                            <a href="{{ route('vendor.products.index') }}" @if (request()->routeIs('vendor.products.*')) aria-current="page" @endif>Sản phẩm của tôi</a>
                            <a href="{{ route('vendor.orders.index') }}" @if (request()->routeIs('vendor.orders.*')) aria-current="page" @endif>Đơn hàng</a>
                            <a href="{{ route('vendor.inventory.index') }}" @if (request()->routeIs('vendor.inventory.*')) aria-current="page" @endif>Tồn kho</a>
                            <a href="{{ route('vendor.return-requests.index') }}" @if (request()->routeIs('vendor.return-requests.*')) aria-current="page" @endif>Trả hàng</a>
                            <a href="{{ route('vendor.settlements.index') }}" @if (request()->routeIs('vendor.settlements.*')) aria-current="page" @endif>Đối soát</a>
                        @endif

                        @if (auth()->user()->isAdmin())
                            <span class="nav-sep" aria-hidden="true"></span>
                            <a href="{{ route('admin.products.index') }}" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>Duyệt sản phẩm</a>
                            <a href="{{ route('admin.vendors.index') }}" @if (request()->routeIs('admin.vendors.*')) aria-current="page" @endif>Quản lý Vendor</a>
                            <a href="{{ route('admin.orders.index') }}" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>Đơn hàng</a>
                            <a href="{{ route('admin.return-requests.index') }}" @if (request()->routeIs('admin.return-requests.*')) aria-current="page" @endif>Hoàn tiền</a>
                            <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>Tài khoản</a>
                            <a href="{{ route('admin.settlements.index') }}" @if (request()->routeIs('admin.settlements.*')) aria-current="page" @endif>Đối soát</a>
                            <a href="{{ route('admin.ingredients.index') }}" @if (request()->routeIs('admin.ingredients.*')) aria-current="page" @endif>Thành phần</a>
                            <a href="{{ route('admin.audit-logs.index') }}" @if (request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif>Audit Log</a>
                        @endif
                    @else
                        <a href="{{ route('catalog.index', ['in_stock' => 1]) }}">Còn hàng</a>
                        <a href="{{ route('catalog.index', ['sort' => 'newest']) }}">Mới lên sàn</a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <script>
        (() => {
            const wrap = document.getElementById('bp-cat-dropdown');
            const btn = document.getElementById('bp-cat-dropdown-btn');
            const menu = document.getElementById('bp-cat-dropdown-menu');
            if (!wrap || !btn || !menu) return;
            const links = () => Array.from(menu.querySelectorAll('a'));
            const setOpen = (open, focusFirst = false) => {
                menu.hidden = !open;
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open && focusFirst) {
                    const list = links();
                    if (list[0]) list[0].focus();
                }
            };
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                setOpen(menu.hidden);
            });
            btn.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    setOpen(true, true);
                }
            });
            menu.addEventListener('keydown', (e) => {
                const list = links();
                if (!list.length) return;
                const idx = list.indexOf(document.activeElement);
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    list[(idx + 1) % list.length].focus();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    list[(idx - 1 + list.length) % list.length].focus();
                } else if (e.key === 'Home') {
                    e.preventDefault();
                    list[0].focus();
                } else if (e.key === 'End') {
                    e.preventDefault();
                    list[list.length - 1].focus();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    setOpen(false);
                    btn.focus();
                }
            });
            wrap.addEventListener('focusout', (e) => {
                if (!wrap.contains(e.relatedTarget)) setOpen(false);
            });
            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target)) setOpen(false);
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !menu.hidden) {
                    setOpen(false);
                    btn.focus();
                }
            });
        })();
        (() => {
            const btn = document.getElementById('bp-sf-mobile-toggle');
            const nav = document.getElementById('bp-sf-nav-list');
            if (!btn || !nav) return;
            btn.addEventListener('click', () => {
                const open = nav.classList.toggle('is-mobile-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        })();
    </script>

    <main id="main-content" tabindex="-1" @if ($isHomePage) class="app-main--dashboard app-main--home" @elseif ($isWideMain) class="app-main--dashboard app-main--wide" @endif>
        @include('partials.flash')
        @yield('content')
    </main>

    @include('partials.footer')
@endif

    <script src="{{ asset('js/password-toggle.js') }}" defer></script>
    <script src="{{ asset('js/login-countdown.js') }}" defer></script>
    <script src="{{ asset('js/wishlist-toggle.js') }}" defer></script>
    <script src="{{ asset('js/cart-ajax.js') }}" defer></script>
    <script src="{{ asset('js/search-suggest.js') }}" defer></script>
    <script src="{{ asset('js/form-guard.js') }}" defer></script>
    <script src="{{ asset('js/accessibility.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

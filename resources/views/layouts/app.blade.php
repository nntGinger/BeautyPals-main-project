<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BeautyPals')</title>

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
        }

        * { box-sizing: border-box; }
        [hidden] { display: none !important; }

        body {
            margin: 0;
            font-family: "Segoe UI", system-ui, sans-serif;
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

    <link rel="stylesheet" href="{{ asset('css/beautypals.css') }}">
    @stack('styles')
</head>

<body>
    <a class="skip-link" href="#main-content">Chuyển đến nội dung chính</a>
    <header class="app-header">
        <a class="brand" href="{{ route('home') }}">
            Beauty<span>Pals.</span>
        </a>

        <nav class="nav" aria-label="Điều hướng chính">
            <a href="{{ route('catalog.index') }}"
               @if (request()->routeIs('catalog.*'))
                   aria-current="page"
               @endif>
                Sản phẩm
            </a>

            @auth
                <span class="nav-user">
                    {{ auth()->user()->name }}
                    ({{ auth()->user()->role }})
                </span>

                {{-- Dashboard theo vai trò --}}
                <a href="{{ auth()->user()->homePath() }}"
                   @if (request()->is('admin', 'vendor', 'customer'))
                       aria-current="page"
                   @endif>
                    @if (auth()->user()->isAdmin())
                        Dashboard Admin
                    @elseif (auth()->user()->isApprovedVendor())
                        Dashboard Vendor
                    @else
                        Khu vực của tôi
                    @endif
                </a>

                {{-- Thông báo trong ứng dụng --}}
                <a class="nav-link-badge"
                   href="{{ route('notifications.index') }}"
                   @if (request()->routeIs('notifications.*'))
                       aria-current="page"
                   @endif>
                    <span>Thông báo</span>
                    @if (($navUnreadNotifications ?? 0) > 0)
                        <span class="nav-badge" aria-label="{{ $navUnreadNotifications }} thông báo chưa đọc">
                            {{ $navUnreadNotifications > 99 ? '99+' : $navUnreadNotifications }}
                        </span>
                    @endif
                </a>

                {{-- Menu Customer --}}
                @if (auth()->user()->isCustomer())
                    <a class="nav-link-badge" href="{{ route('customer.wishlist.index') }}"
                       @if (request()->routeIs('customer.wishlist.*')) aria-current="page" @endif>
                        <span>Yêu thích</span>
                        <span class="nav-badge" aria-live="polite" data-wishlist-count
                              aria-label="{{ $navWishlistCount }} sản phẩm yêu thích" @if ($navWishlistCount === 0) hidden @endif>
                            {{ $navWishlistCount > 99 ? '99+' : $navWishlistCount }}
                        </span>
                    </a>

                    <a class="nav-link-badge"
                       href="{{ route('customer.cart.index') }}"
                       @if (request()->routeIs('customer.cart.*'))
                           aria-current="page"
                       @endif>
                        <span>Giỏ hàng</span>
                        @if (($navCartItemCount ?? 0) > 0)
                            <span class="nav-badge nav-badge--soft" aria-label="{{ $navCartItemCount }} sản phẩm trong giỏ">
                                {{ $navCartItemCount > 99 ? '99+' : $navCartItemCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('customer.orders.index') }}"
                       @if (request()->routeIs('customer.orders.*'))
                           aria-current="page"
                       @endif>
                        Đơn hàng
                    </a>

                    <a href="{{ route('customer.return-requests.index') }}"
                       @if (request()->routeIs('customer.return-requests.*'))
                           aria-current="page"
                       @endif>
                        Trả hàng
                    </a>

                    <a href="{{ route('customer.addresses.index') }}"
                       @if (request()->routeIs('customer.addresses.*'))
                           aria-current="page"
                       @endif>
                        Địa chỉ
                    </a>
                @endif

                {{-- Menu Vendor đã được duyệt --}}
                @if (auth()->user()->isApprovedVendor())
                    <a href="{{ route('vendor.return-requests.index') }}"
                       @if (request()->routeIs('vendor.return-requests.*'))
                           aria-current="page"
                       @endif>
                        Trả hàng
                    </a>

                    <a href="{{ route('vendor.products.index') }}"
                       @if (request()->routeIs('vendor.products.*'))
                           aria-current="page"
                       @endif>
                        Sản phẩm của tôi
                    </a>

                    <a href="{{ route('vendor.orders.index') }}"
                       @if (request()->routeIs('vendor.orders.*'))
                           aria-current="page"
                       @endif>
                        Đơn hàng
                    </a>

                    <a href="{{ route('vendor.inventory.index') }}"
                       @if (request()->routeIs('vendor.inventory.*'))
                           aria-current="page"
                       @endif>
                        Tồn kho
                    </a>

                    <a href="{{ route('vendor.settlements.index') }}"
                       @if (request()->routeIs('vendor.settlements.*'))
                           aria-current="page"
                       @endif>
                        Đối soát
                    </a>
                @endif

                {{-- Menu Admin --}}
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.return-requests.index') }}"
                       @if (request()->routeIs('admin.return-requests.*'))
                           aria-current="page"
                       @endif>
                        Hoàn tiền
                    </a>

                    <a href="{{ route('admin.vendors.index') }}"
                       @if (request()->routeIs('admin.vendors.*'))
                           aria-current="page"
                       @endif>
                        Quản lý Vendor
                    </a>

                    <a href="{{ route('admin.orders.index') }}"
                       @if (request()->routeIs('admin.orders.*'))
                           aria-current="page"
                       @endif>
                        Đơn hàng
                    </a>

                    <a href="{{ route('admin.users.index') }}"
                       @if (request()->routeIs('admin.users.*'))
                           aria-current="page"
                       @endif>
                        Tài khoản
                    </a>

                    <a href="{{ route('admin.settlements.index') }}"
                       @if (request()->routeIs('admin.settlements.*'))
                           aria-current="page"
                       @endif>
                        Đối soát
                    </a>

                    <a href="{{ route('admin.audit-logs.index') }}"
                       @if (request()->routeIs('admin.audit-logs.*'))
                           aria-current="page"
                       @endif>
                        Audit Log
                    </a>

                    <a href="{{ route('admin.products.index') }}"
                       @if (request()->routeIs('admin.products.*'))
                           aria-current="page"
                       @endif>
                        Duyệt sản phẩm
                    </a>

                    <a href="{{ route('admin.ingredients.index') }}"
                       @if (request()->routeIs('admin.ingredients.*'))
                           aria-current="page"
                       @endif>
                        Thành phần
                    </a>
                @endif

                <span class="nav-sep" aria-hidden="true"></span>

                {{-- Đăng xuất --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost">
                        Đăng xuất
                    </button>
                </form>
            @else
                <a href="{{ route('vendor.register.form') }}"
                   @if (request()->routeIs('vendor.register.*'))
                       aria-current="page"
                   @endif>
                    Mở gian hàng
                </a>

                <a href="{{ route('login') }}">
                    Đăng nhập
                </a>

                <a class="btn" href="{{ route('register') }}">
                    Đăng ký
                </a>
            @endauth
        </nav>
    </header>

    <main id="main-content" tabindex="-1" @if (request()->is('admin', 'vendor')) class="app-main--dashboard" @endif>
        @include('partials.flash')
        @yield('content')
    </main>

    @include('partials.footer')

    <script src="{{ asset('js/password-toggle.js') }}" defer></script>
    <script src="{{ asset('js/login-countdown.js') }}" defer></script>
    <script src="{{ asset('js/accessibility.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

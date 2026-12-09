@extends('layouts.app')

@section('title', 'BeautyPals — Mỹ Phẩm Chính Hãng & Minh Bạch Thành Phần INCI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ @filemtime(public_path('css/home.css')) ?: 1 }}">
@endpush

@section('content')
@php
    $faceCare = $parentCategories->get('cham-soc-da-mat');
    $makeup = $parentCategories->get('trang-diem');
    $bodyCare = $parentCategories->get('cham-soc-co-the');

    // Pick distinct real products for hero slides & side visual cards
    $heroProduct1 = $allProducts->first();
    $heroProduct2 = $allProducts->first(fn ($p) => $p->id !== $heroProduct1?->id && str_contains(mb_strtolower($p->category_name ?? ''), 'chống nắng'))
        ?? $allProducts->get(1)
        ?? $heroProduct1;
    $heroProduct3 = $allProducts->first(fn ($p) => ($p->parent_category_id ?? null) === ($makeup?->id ?? -1))
        ?? $allProducts->get(2)
        ?? $heroProduct1;

    $sideSkincareProduct = $allProducts->first(fn ($p) => $p->id !== $heroProduct1?->id && ($p->parent_category_id ?? null) === ($faceCare?->id ?? -1))
        ?? $allProducts->get(3)
        ?? $heroProduct1;
    $sideMakeupProduct = $allProducts->first(fn ($p) => $p->id !== $heroProduct3?->id && ($p->parent_category_id ?? null) === ($makeup?->id ?? -1))
        ?? $allProducts->get(4)
        ?? $heroProduct2;
    $bodycarePromoProduct = $allProducts->first(fn ($p) => ($p->parent_category_id ?? null) === ($bodyCare?->id ?? -1))
        ?? $allProducts->get(5)
        ?? $heroProduct1;

    $heroSlides = [
        [
            'theme' => 'bp-hero-slide--1',
            'tag' => 'Chính hãng 100%',
            'pill' => 'Minh bạch INCI',
            'title' => 'Chăm chút vẻ đẹp. <em>Theo cách của bạn.</em>',
            'copy' => 'Khám phá bộ sưu tập mỹ phẩm chính hãng đã kiểm duyệt thành phần INCI và quản lý lô hạn sử dụng chuẩn FEFO.',
            'cta' => 'Khám phá ngay',
            'url' => route('catalog.index'),
            'model_image' => 'images/home/hero-model-skincare.webp',
            'model_alt' => 'Người mẫu cầm tinh chất dưỡng da BeautyPals',
            'chip_label' => 'Serum & Dưỡng ẩm',
            'chip_meta' => 'Chuẩn INCI',
        ],
        [
            'theme' => 'bp-hero-slide--2',
            'tag' => 'Chuẩn FEFO',
            'pill' => 'Bảo vệ làn da',
            'title' => 'Chống nắng & phục hồi <em>dịu nhẹ mỗi ngày.</em>',
            'copy' => 'Tuyển chọn kem chống nắng và dưỡng ẩm phục hồi hàng rào da từ các thương hiệu dược mỹ phẩm uy tín.',
            'cta' => 'Xem Skincare',
            'url' => $faceCare ? route('catalog.index', ['category_id' => $faceCare->id, 'include_descendants' => 1]) : route('catalog.index'),
            'model_image' => 'images/home/hero-model-sunscreen.webp',
            'model_alt' => 'Người mẫu cầm kem dưỡng và chống nắng hàng ngày',
            'chip_label' => 'Chống nắng & Phục hồi',
            'chip_meta' => 'Lô mới FEFO',
        ],
        [
            'theme' => 'bp-hero-slide--3',
            'tag' => 'Glow & Color',
            'pill' => 'Trang điểm rạng rỡ',
            'title' => 'Sắc màu tự tin <em>tỏa sáng tự nhiên.</em>',
            'copy' => 'Son lì chuẩn màu, kem nền kiềm dầu và phấn phủ mịn nhẹ sẵn hàng giao nhanh từ các gian hàng đối tác.',
            'cta' => 'Khám phá Makeup',
            'url' => $makeup ? route('catalog.index', ['category_id' => $makeup->id, 'include_descendants' => 1]) : route('catalog.index'),
            'model_image' => 'images/home/hero-model-makeup.webp',
            'model_alt' => 'Người mẫu cầm son lì và phấn trang điểm BeautyPals',
            'chip_label' => 'Son môi & Phấn nền',
            'chip_meta' => 'Bền màu',
        ],
    ];

    $trioShowcase = $allProducts->take(3);
@endphp

<div class="bp-home">
    {{-- =====================================================================
         SECTION 1: Bento Hero (8-col Multi-Slide Slider + 4-col 2 Visual Cards)
         ===================================================================== --}}
    <section class="bp-hero-grid" aria-label="Giới thiệu BeautyPals">
        <div class="bp-hero-slider" id="bp-hero-slider">
            <div class="bp-hero-slides">
                @foreach ($heroSlides as $idx => $slide)
                    <div class="bp-hero-slide {{ $slide['theme'] }} {{ $idx === 0 ? 'is-active' : '' }}" data-hero-slide="{{ $idx }}">
                        <div>
                            <span class="bp-hero-badge">
                                <strong>{{ $slide['tag'] }}</strong>
                                <span>{{ $slide['pill'] }}</span>
                            </span>

                            @if ($idx === 0)
                                <h1>{!! $slide['title'] !!}</h1>
                            @else
                                <div class="bp-hero-title">{!! $slide['title'] !!}</div>
                            @endif

                            <p class="bp-hero-copy">{{ $slide['copy'] }}</p>

                            <div class="bp-hero-actions">
                                <a class="bp-cta-pill" href="{{ $slide['url'] }}">
                                    <span>{{ $slide['cta'] }}</span>
                                    <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                                </a>
                                @guest
                                    <a class="btn btn-ghost" href="{{ route('register') }}">Tạo tài khoản</a>
                                @else
                                    <a class="btn btn-ghost" href="{{ auth()->user()->homePath() }}">Khu vực của tôi</a>
                                @endguest
                            </div>
                        </div>

                        <div class="bp-hero-visual">
                            <a class="bp-hero-model" href="{{ $slide['url'] }}">
                                <img src="{{ asset($slide['model_image']) }}" alt="{{ $slide['model_alt'] }}" width="320" height="427" decoding="async" @if ($idx > 0) loading="lazy" @endif>
                                <span class="bp-hero-model__chip">
                                    <span>{{ $slide['chip_label'] }}</span>
                                    <strong>{{ $slide['chip_meta'] }}</strong>
                                </span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="bp-hero-controls">
                <div class="bp-hero-dots" role="tablist" aria-label="Chuyển slide nổi bật">
                    @foreach ($heroSlides as $idx => $slide)
                        <button type="button"
                                class="bp-hero-dot {{ $idx === 0 ? 'is-active' : '' }}"
                                data-hero-dot="{{ $idx }}"
                                aria-label="Slide {{ $idx + 1 }}"></button>
                    @endforeach
                </div>

                <div class="bp-hero-arrows">
                    <button type="button" class="bp-hero-arrow" id="bp-hero-prev" aria-label="Slide trước">←</button>
                    <button type="button" class="bp-hero-arrow" id="bp-hero-next" aria-label="Slide tiếp theo">→</button>
                </div>
            </div>
        </div>

        <div class="bp-hero-side">
            <article class="bp-hero-side-card bp-hero-side-card--blush">
                <div>
                    <span class="bp-hero-side-card__kicker">Minh bạch INCI</span>
                    <h2>Chăm sóc da chuẩn khoa học</h2>
                    <p>Tra cứu rõ hoạt chất, tên INCI và hạn sử dụng gần nhất của từng lô hàng.</p>
                    <a class="bp-cta-pill" href="{{ $faceCare ? route('catalog.index', ['category_id' => $faceCare->id, 'include_descendants' => 1]) : route('catalog.index') }}">
                        <span>Xem Skincare</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                </div>
                <div class="bp-hero-side-card__thumb" aria-hidden="true">
                    @if ($sideSkincareImg = \App\Support\MediaUrl::product($sideSkincareProduct?->image_path))
                        <img src="{{ $sideSkincareImg }}" alt="" decoding="async">
                    @else
                        <img src="{{ asset('images/home/promo-skincare.webp') }}" alt="" style="object-fit: cover; padding: 0;">
                    @endif
                </div>
            </article>

            <article class="bp-hero-side-card bp-hero-side-card--champagne">
                <div>
                    <span class="bp-hero-side-card__kicker">Đối tác gian hàng</span>
                    <h2>Mở gian hàng cùng BeautyPals</h2>
                    <p>Quản lý sản phẩm, lô tồn kho FEFO và đối soát doanh thu tự động minh bạch.</p>
                    @guest
                        <a class="bp-cta-pill bp-cta-pill--dark" href="{{ route('vendor.register.form') }}">
                            <span>Đăng ký mở gian hàng</span>
                            <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                        </a>
                    @else
                        <a class="bp-cta-pill bp-cta-pill--dark" href="{{ auth()->user()->homePath() }}">
                            <span>Vào khu vực quản lý</span>
                            <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                        </a>
                    @endguest
                </div>
                <div class="bp-hero-side-card__thumb" aria-hidden="true">
                    @if ($sideMakeupImg = \App\Support\MediaUrl::product($sideMakeupProduct?->image_path))
                        <img src="{{ $sideMakeupImg }}" alt="" decoding="async">
                    @else
                        <img src="{{ asset('images/home/promo-makeup.webp') }}" alt="" style="object-fit: cover; padding: 0;">
                    @endif
                </div>
            </article>
        </div>
    </section>

    {{-- =====================================================================
         SECTION 2: Shop By Category (Large Frameless Circles + Slider Arrows)
         ===================================================================== --}}
    @if ($leafCategories->isNotEmpty())
        <section aria-labelledby="home-cat-heading">
            <div class="bp-home-sec-head">
                <div>
                    <span class="eyebrow">Danh mục nổi bật</span>
                    <h2 id="home-cat-heading">Khám phá theo danh mục</h2>
                    <p>Chọn nhanh dòng sản phẩm phù hợp với chu trình chăm sóc da và trang điểm của bạn.</p>
                </div>
                <div class="bp-carousel-nav">
                    <button type="button" class="bp-circle-nav" data-scroll-target="bp-cat-track" data-scroll-dir="-1" aria-label="Cuộn danh mục sang trái">←</button>
                    <button type="button" class="bp-circle-nav" data-scroll-target="bp-cat-track" data-scroll-dir="1" aria-label="Cuộn danh mục sang phải">→</button>
                </div>
            </div>

            <div class="bp-hscroll" id="bp-cat-track">
                @foreach ($leafCategories as $cat)
                    @php
                        $catImgUrl = \App\Support\MediaUrl::product($categoryImages[$cat->id] ?? null);
                    @endphp
                    <a class="bp-cat-circle" href="{{ route('catalog.index', ['category_id' => $cat->id]) }}">
                        <span class="bp-cat-circle__ring">
                            @if ($catImgUrl)
                                <img src="{{ $catImgUrl }}" alt="{{ $cat->name }}" width="136" height="136" loading="lazy" decoding="async">
                            @else
                                <span class="bp-cat-circle__initial">{{ mb_strtoupper(mb_substr($cat->name, 0, 1)) }}</span>
                            @endif
                        </span>
                        <span class="bp-cat-circle__name">{{ $cat->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- =====================================================================
         SECTION 3: Notched Pastel Carousel #1 — Tuyển chọn nổi bật hôm nay
         ===================================================================== --}}
    @if ($topOfferProducts->isNotEmpty())
        <section class="bp-notched bp-notched--blush" aria-labelledby="home-offer-heading">
            <div class="bp-notched__top">
                <div class="bp-notched__tab">
                    <h2 id="home-offer-heading">Tuyển chọn nổi bật hôm nay</h2>
                    <p>Sản phẩm sẵn kho chuẩn FEFO, giao nhanh và kiểm duyệt đầy đủ thành phần.</p>
                </div>

                <div class="bp-notched__right">
                    <div class="bp-countdown" style="color: var(--accent-dark); font-weight: 700;">✓ Sẵn kho chuẩn FEFO · Giao nhanh</div>
                    <div class="bp-carousel-nav">
                        <button type="button" class="bp-circle-nav bp-circle-nav--soft" data-scroll-target="bp-offer-track" data-scroll-dir="-1" aria-label="Sản phẩm trước">←</button>
                        <button type="button" class="bp-circle-nav bp-circle-nav--soft" data-scroll-target="bp-offer-track" data-scroll-dir="1" aria-label="Sản phẩm tiếp theo">→</button>
                    </div>
                </div>
            </div>

            <div class="bp-notched__body">
                <div class="bp-hscroll bp-hscroll--cards" id="bp-offer-track">
                    @foreach ($topOfferProducts as $item)
                        @include('partials.home-product-card', [
                            'item' => $item,
                            'elevated' => true,
                            'showStockMeter' => true,
                        ])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- =====================================================================
         SECTION 4: Most Loved Products (Horizontal Slider + Arrows)
         ===================================================================== --}}
    @if ($featuredProducts->isNotEmpty())
        <section aria-labelledby="home-featured-heading">
            <div class="bp-home-sec-head">
                <div>
                    <span class="eyebrow">Khách hàng tin chọn</span>
                    <h2 id="home-featured-heading">Sản phẩm được yêu thích</h2>
                </div>
                <div class="bp-carousel-nav">
                    <a class="btn btn-ghost" href="{{ route('catalog.index') }}" style="margin-right: 0.35rem;">Xem tất cả ({{ $totalVisibleProducts }})</a>
                    <button type="button" class="bp-circle-nav" data-scroll-target="bp-loved-track" data-scroll-dir="-1" aria-label="Cuộn sang trái">←</button>
                    <button type="button" class="bp-circle-nav" data-scroll-target="bp-loved-track" data-scroll-dir="1" aria-label="Cuộn sang phải">→</button>
                </div>
            </div>

            <div class="bp-hscroll bp-hscroll--cards" id="bp-loved-track">
                @foreach ($featuredProducts as $item)
                    @include('partials.home-product-card', ['item' => $item])
                @endforeach
            </div>
        </section>
    @endif

    {{-- =====================================================================
         SECTION 5: Tall 3-Column Editorial Promo Cards (Floating Bottom Box)
         ===================================================================== --}}
    <section aria-label="Bộ sưu tập chăm sóc sắc đẹp">
        <div class="bp-editorial-3">
            <article class="bp-tall-promo" style="background-image: url('{{ asset('images/home/promo-skincare.webp') }}');">
                <div class="bp-promo-float bp-promo-float--blush">
                    <span class="bp-promo-float__tag">Daily Skincare</span>
                    <h3>Chăm sóc da mặt chuyên sâu</h3>
                    <p>Sữa rửa mặt, tẩy trang, toner, serum hoạt chất và kem chống nắng chuẩn INCI.</p>
                    <a class="bp-cta-pill" href="{{ $faceCare ? route('catalog.index', ['category_id' => $faceCare->id, 'include_descendants' => 1]) : route('catalog.index') }}">
                        <span>Mua sắm ngay</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </article>

            <article class="bp-tall-promo bp-tall-promo--top" style="background-image: url('{{ asset('images/home/promo-makeup.webp') }}');">
                <div class="bp-promo-float bp-promo-float--champagne">
                    <span class="bp-promo-float__tag">Glow &amp; Color</span>
                    <h3>Trang điểm rạng rỡ mỗi ngày</h3>
                    <p>Son lì chuẩn màu, kem nền kiềm dầu và phấn phủ mịn nhẹ lâu trôi tự nhiên.</p>
                    <a class="bp-cta-pill" href="{{ $makeup ? route('catalog.index', ['category_id' => $makeup->id, 'include_descendants' => 1]) : route('catalog.index') }}">
                        <span>Khám phá ngay</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </article>

            <article class="bp-tall-promo bp-tall-promo--studio">
                @if ($bodycareImg = \App\Support\MediaUrl::product($bodycarePromoProduct?->image_path))
                    <div class="bp-tall-promo__stage" aria-hidden="true">
                        <img src="{{ $bodycareImg }}" alt="" width="175" height="175" loading="lazy" decoding="async">
                    </div>
                @endif
                <div class="bp-promo-float bp-promo-float--sand">
                    <span class="bp-promo-float__tag">Gentle Care</span>
                    <h3>Dưỡng thể &amp; Phục hồi dịu nhẹ</h3>
                    <p>Công thức giàu Ceramide &amp; Hyaluronic Acid nuôi dưỡng làn da ẩm mượt dài lâu.</p>
                    <a class="bp-cta-pill" href="{{ $bodyCare ? route('catalog.index', ['category_id' => $bodyCare->id, 'include_descendants' => 1]) : route('catalog.index') }}">
                        <span>Xem sản phẩm</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </article>
        </div>
    </section>

    {{-- =====================================================================
         SECTION 6: Asymmetric 4 / 8 Promo Banner Pair
         ===================================================================== --}}
    <section aria-label="Bộ sưu tập tuyển chọn BeautyPals">
        <div class="bp-asym-grid">
            <article class="bp-tall-promo bp-tall-promo--top" style="background-image: url('{{ asset('images/home/hero-model-sunscreen.webp') }}');">
                <div class="bp-promo-float bp-promo-float--champagne">
                    <span class="bp-promo-float__tag">Natural Radiance</span>
                    <h3>Đánh thức làn da rạng rỡ</h3>
                    <p>Hoạt chất tinh gọn, nguồn gốc rõ ràng và phù hợp nhiều loại da nhạy cảm.</p>
                    <a class="bp-cta-pill" href="{{ route('catalog.index', ['in_stock' => 1]) }}">
                        <span>Xem sản phẩm sẵn kho</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </article>

            <article class="bp-asym-wide">
                <div class="bp-promo-float bp-promo-float--blush">
                    <span class="bp-promo-float__tag">Curated Collection</span>
                    <h3>Chu trình làm đẹp cao cấp &amp; minh bạch INCI</h3>
                    <p>Nâng tầm thói quen chăm sóc sắc đẹp với các dòng sản phẩm chính hãng đã được BeautyPals kiểm duyệt kỹ từng thành phần và lô nhập kho.</p>
                    <a class="bp-cta-pill bp-cta-pill--dark" href="{{ route('catalog.index') }}">
                        <span>Khám phá bộ sưu tập</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                </div>

                @if ($trioShowcase->isNotEmpty())
                    <div class="bp-asym-trio">
                        @foreach ($trioShowcase as $mini)
                            @php
                                $mImgUrl = \App\Support\MediaUrl::product($mini->image_path ?? null);
                            @endphp
                            <a class="bp-asym-mini" href="{{ route('catalog.show', $mini->slug) }}">
                                <div class="bp-asym-mini__img">
                                    @if ($mImgUrl)
                                        <img src="{{ $mImgUrl }}" alt="{{ $mini->name }}" loading="lazy" decoding="async">
                                    @endif
                                </div>
                                <strong>{{ $mini->name }}</strong>
                                <span>{{ number_format((int) $mini->price, 0, ',', '.') }} ₫</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </article>
        </div>
    </section>

    {{-- =====================================================================
         SECTION 7: Notched Pastel Carousel #2 — Sản phẩm mới lên sàn
         ===================================================================== --}}
    @if ($newlyLaunched->isNotEmpty())
        <section class="bp-notched bp-notched--champagne" aria-labelledby="home-new-heading">
            <div class="bp-notched__top">
                <div class="bp-notched__tab">
                    <h2 id="home-new-heading">Sản phẩm mới lên sàn</h2>
                    <p>Những lựa chọn mới nhất vừa vượt qua vòng kiểm duyệt thành phần &amp; hạn sử dụng.</p>
                </div>

                <div class="bp-notched__right">
                    <a class="bp-cta-pill bp-cta-pill--white" href="{{ route('catalog.index', ['sort' => 'newest']) }}">
                        <span>Xem tất cả</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                    <div class="bp-carousel-nav">
                        <button type="button" class="bp-circle-nav bp-circle-nav--soft" data-scroll-target="bp-new-track" data-scroll-dir="-1" aria-label="Sản phẩm mới trước">←</button>
                        <button type="button" class="bp-circle-nav bp-circle-nav--soft" data-scroll-target="bp-new-track" data-scroll-dir="1" aria-label="Sản phẩm mới tiếp theo">→</button>
                    </div>
                </div>
            </div>

            <div class="bp-notched__body">
                <div class="bp-hscroll bp-hscroll--cards" id="bp-new-track">
                    @foreach ($newlyLaunched as $item)
                        @include('partials.home-product-card', [
                            'item' => $item,
                            'elevated' => true,
                            'badgeLabel' => $item->in_stock ? 'MỚI' : 'Hết hàng',
                        ])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- =====================================================================
         SECTION 8: Filterable Category-Tabbed Product Grid ("Sản phẩm của chúng tôi")
         ===================================================================== --}}
    @if ($allProducts->isNotEmpty())
        <section aria-labelledby="home-our-products-heading">
            <div class="bp-home-sec-head">
                <div>
                    <span class="eyebrow">Danh mục tổng hợp</span>
                    <h2 id="home-our-products-heading">Sản phẩm của chúng tôi</h2>
                </div>

                <div class="bp-tab-pills" role="tablist" aria-label="Lọc nhanh sản phẩm theo danh mục">
                    <button type="button" class="bp-tab-pill is-active" data-cat-tab="all" role="tab" aria-selected="true">Tất cả</button>
                    @foreach ($parentCategories as $pCat)
                        <button type="button" class="bp-tab-pill" data-cat-tab="{{ $pCat->id }}" role="tab" aria-selected="false">{{ $pCat->name }}</button>
                    @endforeach
                </div>
            </div>

            <div class="bp-products-grid" id="bp-tabbed-products">
                @foreach ($allProducts->take(12) as $item)
                    @include('partials.home-product-card', [
                        'item' => $item,
                        'withFilterAttrs' => true,
                    ])
                @endforeach
            </div>
        </section>
    @endif

    {{-- =====================================================================
         SECTION 9: Notched Pastel Bento 3-Col — Lựa chọn nổi bật
         ===================================================================== --}}
    @if ($spotlightProduct)
        @php
            $spotImgUrl = \App\Support\MediaUrl::product($spotlightProduct->image_path ?? null);
        @endphp
        <section class="bp-notched bp-notched--rose" aria-labelledby="home-bento-heading">
            <div class="bp-notched__top">
                <div class="bp-notched__tab">
                    <h2 id="home-bento-heading">Lựa chọn hàng đầu</h2>
                    <p>Những sản phẩm được đánh giá cao và quan tâm nhiều nhất trên BeautyPals.</p>
                </div>

                <div class="bp-notched__right">
                    <a class="bp-cta-pill bp-cta-pill--white" href="{{ route('catalog.index') }}">
                        <span>Xem toàn bộ sản phẩm</span>
                        <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </div>

            <div class="bp-notched__body">
                <div class="bp-bento-3">
                    {{-- Col 1: Spotlight Featured Card --}}
                    <article class="bp-bento-spotlight">
                        <div>
                            <span class="eyebrow">Gợi ý nổi bật</span>
                            <h3>{{ $spotlightProduct->name }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($spotlightProduct->description ?: 'Sản phẩm chính hãng đã kiểm duyệt bảng thành phần INCI và quản lý lô hạn sử dụng chuẩn FEFO.', 135) }}</p>
                        </div>

                        <div class="bp-bento-spotlight__img">
                            @if ($spotImgUrl)
                                <img src="{{ $spotImgUrl }}" alt="{{ $spotlightProduct->name }}" loading="lazy" decoding="async">
                            @else
                                <span>BEAUTYPALS</span>
                            @endif
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                            <strong style="font-size: 1.25rem; color: var(--accent-dark); font-variant-numeric: tabular-nums;">
                                {{ number_format((int) $spotlightProduct->price, 0, ',', '.') }} ₫
                            </strong>
                            <a class="bp-cta-pill" href="{{ route('catalog.show', $spotlightProduct->slug) }}">
                                <span>Xem chi tiết</span>
                                <span class="bp-cta-pill__arrow" aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>

                    {{-- Col 2: Top Rated Mini Horizontal Cards --}}
                    <div class="bp-bento-col">
                        <div class="bp-bento-col__head">
                            <h3>Đánh giá cao</h3>
                            <span>★ Nổi bật</span>
                        </div>

                        @foreach ($topRatedProducts as $mini)
                            @php
                                $mImgUrl = \App\Support\MediaUrl::product($mini->image_path ?? null);
                            @endphp
                            <a class="bp-mini-hcard" href="{{ route('catalog.show', $mini->slug) }}">
                                <div class="bp-mini-hcard__img">
                                    @if ($mImgUrl)
                                        <img src="{{ $mImgUrl }}" alt="{{ $mini->name }}" width="78" height="78" loading="lazy" decoding="async">
                                    @endif
                                </div>
                                <div>
                                    <div class="bp-mini-hcard__meta">
                                        {{ $mini->brand_name ?: 'BeautyPals' }}
                                        @if ((int) $mini->review_count > 0)
                                            · ★ {{ number_format((float) $mini->avg_rating, 1) }} ({{ $mini->review_count }})
                                        @endif
                                    </div>
                                    <div class="bp-mini-hcard__name">{{ $mini->name }}</div>
                                    <div class="bp-mini-hcard__bottom">
                                        <span class="bp-mini-hcard__price">{{ number_format((int) $mini->price, 0, ',', '.') }} ₫</span>
                                        <span class="bp-mini-hcard__pill">Xem</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    {{-- Col 3: Popular Mini Horizontal Cards --}}
                    <div class="bp-bento-col">
                        <div class="bp-bento-col__head">
                            <h3>Được quan tâm nhiều</h3>
                            <span>✦ Sẵn hàng</span>
                        </div>

                        @foreach ($popularProducts as $mini)
                            @php
                                $mImgUrl = \App\Support\MediaUrl::product($mini->image_path ?? null);
                            @endphp
                            <a class="bp-mini-hcard" href="{{ route('catalog.show', $mini->slug) }}">
                                <div class="bp-mini-hcard__img">
                                    @if ($mImgUrl)
                                        <img src="{{ $mImgUrl }}" alt="{{ $mini->name }}" width="78" height="78" loading="lazy" decoding="async">
                                    @endif
                                </div>
                                <div>
                                    <div class="bp-mini-hcard__meta">{{ $mini->brand_name ?: 'BeautyPals' }} · {{ $mini->category_name }}</div>
                                    <div class="bp-mini-hcard__name">{{ $mini->name }}</div>
                                    <div class="bp-mini-hcard__bottom">
                                        <span class="bp-mini-hcard__price">{{ number_format((int) $mini->price, 0, ',', '.') }} ₫</span>
                                        <span class="bp-mini-hcard__pill">Xem</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- =====================================================================
         SECTION 10: Shop By Brands (Auto-Scrolling Marquee)
         ===================================================================== --}}
    @if ($brands->isNotEmpty())
        @php
            $shouldAnimateBrands = $brands->count() >= 4;
        @endphp
        <section aria-labelledby="home-brands-heading">
            <div class="bp-home-sec-head">
                <div>
                    <span class="eyebrow">Thương hiệu chính hãng</span>
                    <h2 id="home-brands-heading">Khám phá theo thương hiệu</h2>
                </div>
            </div>

            <div class="bp-home-brands-marquee {{ $shouldAnimateBrands ? '' : 'bp-home-brands-marquee--static' }}">
                <div class="bp-home-brands-track">
                    <div class="bp-home-brands-group">
                        @foreach ($brands as $brand)
                            @php
                                $logoPath = $brandLogos[$brand->id] ?? null;
                                $fallbackUrl = ! $logoPath ? \App\Support\MediaUrl::product($brandImages[$brand->id] ?? null) : null;
                            @endphp
                            <a class="bp-home-brand" href="{{ route('catalog.index', ['brand_id' => $brand->id]) }}">
                                <div class="bp-home-brand__logo">
                                    @if ($logoPath)
                                        <img src="{{ asset($logoPath) }}" alt="Logo {{ $brand->name }}" loading="lazy" decoding="async">
                                    @elseif ($fallbackUrl)
                                        <img src="{{ $fallbackUrl }}" alt="{{ $brand->name }}" loading="lazy" decoding="async">
                                    @else
                                        <span class="bp-home-brand__fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($brand->name, 0, 2)) }}</span>
                                    @endif
                                </div>
                                <strong>{{ $brand->name }}</strong>
                                <span>{{ (int) ($brandCounts[$brand->id] ?? 0) }} sản phẩm</span>
                            </a>
                        @endforeach
                    </div>

                    @if ($shouldAnimateBrands)
                        <div class="bp-home-brands-group bp-home-brands-group--clone" aria-hidden="true">
                            @foreach ($brands as $brand)
                                @php
                                    $logoPath = $brandLogos[$brand->id] ?? null;
                                    $fallbackUrl = ! $logoPath ? \App\Support\MediaUrl::product($brandImages[$brand->id] ?? null) : null;
                                @endphp
                                <a class="bp-home-brand" href="{{ route('catalog.index', ['brand_id' => $brand->id]) }}" tabindex="-1">
                                    <div class="bp-home-brand__logo">
                                        @if ($logoPath)
                                            <img src="{{ asset($logoPath) }}" alt="" loading="lazy" decoding="async">
                                        @elseif ($fallbackUrl)
                                            <img src="{{ $fallbackUrl }}" alt="" loading="lazy" decoding="async">
                                        @else
                                            <span class="bp-home-brand__fallback">{{ mb_strtoupper(mb_substr($brand->name, 0, 2)) }}</span>
                                        @endif
                                    </div>
                                    <strong>{{ $brand->name }}</strong>
                                    <span>{{ (int) ($brandCounts[$brand->id] ?? 0) }} sản phẩm</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- =====================================================================
         SECTION 11: Verified Partner Vendors Spotlight
         ===================================================================== --}}
    @if ($approvedVendors->isNotEmpty())
        <section aria-labelledby="home-vendors-heading">
            <div class="bp-home-sec-head">
                <div>
                    <h2 id="home-vendors-heading">Gian hàng đối tác đã kiểm duyệt</h2>
                </div>
            </div>

            <div class="bp-home-vendors">
                @foreach ($approvedVendors as $vendor)
                    <a class="bp-home-vendor" href="{{ route('stores.show', $vendor) }}" style="text-decoration: none; color: inherit; transition: border-color .2s ease, transform .2s ease, box-shadow .2s ease;">
                        <span class="bp-home-vendor__avatar" aria-hidden="true">
                            {{ mb_strtoupper(mb_substr($vendor->store_name, 0, 1)) }}
                        </span>
                        <div class="bp-home-vendor__meta">
                            <strong>{{ $vendor->store_name }}</strong>
                            <p>{{ $vendor->products_count }} sản phẩm đã kiểm duyệt · Xem gian hàng →</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

<script type="application/json" id="bp-quickbuy-catalog">@json($quickBuyCatalog ?? [])</script>
@include('partials.quick-buy-modal')
<script src="{{ asset('js/quick-buy-modal.js') }}" defer></script>

<script>
    (() => {
        // 1. Hero multi-slide slider with auto-advance + pause on hover
        const slider = document.getElementById('bp-hero-slider');
        if (slider) {
            const slides = Array.from(slider.querySelectorAll('[data-hero-slide]'));
            const dots = Array.from(slider.querySelectorAll('[data-hero-dot]'));
            const prevBtn = document.getElementById('bp-hero-prev');
            const nextBtn = document.getElementById('bp-hero-next');
            let current = 0;
            let timer = null;

            const goTo = (index) => {
                current = (index + slides.length) % slides.length;
                slides.forEach((el, i) => el.classList.toggle('is-active', i === current));
                dots.forEach((el, i) => el.classList.toggle('is-active', i === current));
            };

            const start = () => {
                if (slides.length < 2) return;
                stop();
                timer = window.setInterval(() => goTo(current + 1), 5500);
            };
            const stop = () => {
                if (timer) {
                    window.clearInterval(timer);
                    timer = null;
                }
            };

            if (prevBtn) prevBtn.addEventListener('click', () => { goTo(current - 1); start(); });
            if (nextBtn) nextBtn.addEventListener('click', () => { goTo(current + 1); start(); });
            dots.forEach((dot, i) => dot.addEventListener('click', () => { goTo(i); start(); }));
            slider.addEventListener('mouseenter', stop);
            slider.addEventListener('mouseleave', start);
            start();
        }

        // 2. Horizontal carousel arrow scrolling
        document.querySelectorAll('[data-scroll-target]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.getAttribute('data-scroll-target'));
                if (!target) return;
                const dir = Number(btn.getAttribute('data-scroll-dir') || 1);
                const step = Math.max(280, Math.round(target.clientWidth * 0.75));
                target.scrollBy({ left: dir * step, behavior: 'smooth' });
            });
        });

        // 3. Instant category tab filtering for "Sản phẩm của chúng tôi"
        const tabButtons = Array.from(document.querySelectorAll('[data-cat-tab]'));
        const grid = document.getElementById('bp-tabbed-products');
        if (tabButtons.length && grid) {
            const cards = Array.from(grid.querySelectorAll('.bp-pcard'));
            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const selected = btn.getAttribute('data-cat-tab');
                    tabButtons.forEach((b) => {
                        const active = b === btn;
                        b.classList.toggle('is-active', active);
                        b.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    cards.forEach((card) => {
                        const parentCat = card.getAttribute('data-parent-cat');
                        const show = selected === 'all' || parentCat === selected;
                        card.hidden = !show;
                    });
                });
            });
        }
    })();
</script>
@endsection

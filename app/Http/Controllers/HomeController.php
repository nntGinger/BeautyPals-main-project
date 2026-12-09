<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Vendor;
use App\Services\Catalog\ProductCardEnricher;
use App\Services\Catalog\ProductSearchService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(ProductSearchService $searchService, ProductCardEnricher $cardEnricher): View
    {
        if (! Schema::hasTable('products')) {
            return view('home', [
                'allProducts' => collect(),
                'topOfferProducts' => collect(),
                'featuredProducts' => collect(),
                'newlyLaunched' => collect(),
                'topRatedProducts' => collect(),
                'popularProducts' => collect(),
                'spotlightProduct' => null,
                'totalVisibleProducts' => 0,
                'leafCategories' => collect(),
                'categoryImages' => [],
                'categoryCounts' => [],
                'parentCategories' => collect(),
                'brands' => collect(),
                'brandCounts' => [],
                'brandLogos' => [],
                'brandImages' => [],
                'approvedVendors' => collect(),
                'wishlistedIds' => [],
                'quickBuyCatalog' => [],
            ]);
        }

        $catalog = $searchService->search([
            'per_page' => 24,
            'sort' => 'newest',
        ]);

        $allCategories = Category::query()
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'parent_id']);

        $categoryParentMap = [];
        foreach ($allCategories as $cat) {
            $categoryParentMap[(int) $cat->id] = (int) ($cat->parent_id ?? $cat->id);
        }

        $allVisible = $cardEnricher->enrich($catalog->items(), $categoryParentMap);

        // Map first visible image & count per leaf category and brand
        $categoryImages = [];
        $categoryCounts = [];
        $brandCounts = [];
        $brandImages = [];
        foreach ($allVisible as $item) {
            $catId = (int) ($item->category_id ?? 0);
            if ($catId > 0) {
                $categoryCounts[$catId] = ($categoryCounts[$catId] ?? 0) + 1;
                if (! isset($categoryImages[$catId]) && ! empty($item->image_path)) {
                    $categoryImages[$catId] = $item->image_path;
                }
            }

            $brandId = (int) ($item->brand_id ?? 0);
            if ($brandId > 0) {
                $brandCounts[$brandId] = ($brandCounts[$brandId] ?? 0) + 1;
                if (! isset($brandImages[$brandId]) && ! empty($item->image_path)) {
                    $brandImages[$brandId] = $item->image_path;
                }
            }
        }

        $topOfferProducts = $allVisible
            ->filter(fn ($item) => (bool) $item->in_stock)
            ->take(8)
            ->values();
        if ($topOfferProducts->isEmpty()) {
            $topOfferProducts = $allVisible->take(8)->values();
        }

        $featuredProducts = $allVisible->take(8)->values();

        $newlyLaunched = $allVisible->slice(6, 8)->values();
        if ($newlyLaunched->count() < 4) {
            $newlyLaunched = $allVisible->take(8)->values();
        }

        $topRatedProducts = $allVisible
            ->sortByDesc(fn ($item) => sprintf('%03d-%05d-%d', (int) round($item->avg_rating * 10), $item->review_count, (int) $item->in_stock))
            ->take(4)
            ->values();

        $popularProducts = $allVisible
            ->sortByDesc(fn ($item) => sprintf('%06d-%06d', $item->sold_qty, $item->available_stock))
            ->take(4)
            ->values();

        $spotlightProduct = $topRatedProducts->first() ?? $allVisible->first();

        $leafCategories = $allCategories->whereNotNull('parent_id')->values();
        $parentCategories = $allCategories->whereNull('parent_id')->keyBy('slug');

        $brands = Brand::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $brandLogos = [];
        foreach ($brands as $brand) {
            $slug = Str::slug($brand->name);
            foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
                $relative = "images/brands/{$slug}.{$ext}";
                if (is_file(public_path($relative))) {
                    $brandLogos[$brand->id] = $relative;
                    break;
                }
            }
        }

        $approvedVendors = Vendor::query()
            ->where('status', 'approved')
            ->whereHas('owner', fn ($q) => $q->where('status', 'active'))
            ->withCount(['products' => fn ($q) => $q->where('status', 'approved')])
            ->orderByDesc('products_count')
            ->limit(6)
            ->get(['id', 'store_name', 'address']);

        $wishlistedIds = [];
        if (auth()->check() && auth()->user()->isCustomer() && Schema::hasTable('wishlists')) {
            $wishlistedIds = DB::table('wishlists')
                ->where('user_id', auth()->id())
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return view('home', [
            'allProducts' => $allVisible,
            'topOfferProducts' => $topOfferProducts,
            'featuredProducts' => $featuredProducts,
            'newlyLaunched' => $newlyLaunched,
            'topRatedProducts' => $topRatedProducts,
            'popularProducts' => $popularProducts,
            'spotlightProduct' => $spotlightProduct,
            'totalVisibleProducts' => $catalog->total(),
            'leafCategories' => $leafCategories,
            'categoryImages' => $categoryImages,
            'categoryCounts' => $categoryCounts,
            'parentCategories' => $parentCategories,
            'brands' => $brands,
            'brandCounts' => $brandCounts,
            'brandLogos' => $brandLogos,
            'brandImages' => $brandImages,
            'approvedVendors' => $approvedVendors,
            'wishlistedIds' => $wishlistedIds,
            'quickBuyCatalog' => $cardEnricher->buildQuickBuyCatalog($allVisible),
        ]);
    }
}

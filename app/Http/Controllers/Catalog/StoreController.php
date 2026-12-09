<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\Catalog\ProductCardEnricher;
use App\Services\Catalog\ProductSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class StoreController extends Controller
{
    public function show(Request $request, Vendor $vendor, ProductSearchService $searchService, ProductCardEnricher $cardEnricher): View
    {
        $vendor->load('owner');

        if ($vendor->status !== 'approved' || $vendor->owner?->status !== 'active') {
            abort(404);
        }

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc', 'name_asc', 'name_desc'])],
            'in_stock' => ['nullable', 'boolean'],
        ]);

        $filters = array_filter([
            'vendor_id' => $vendor->id,
            'q' => isset($validated['q']) ? trim((string) $validated['q']) : null,
            'sort' => $validated['sort'] ?? 'newest',
            'in_stock' => ! empty($validated['in_stock']) ? 1 : null,
            'per_page' => 12,
        ], static fn ($value) => $value !== null && $value !== '');

        $products = $searchService->search($filters);
        $enrichedItems = $cardEnricher->enrich($products->getCollection());
        $products->setCollection($enrichedItems);
        $quickBuyCatalog = $cardEnricher->buildQuickBuyCatalog($enrichedItems);

        $ratingStats = Schema::hasTable('reviews')
            ? DB::table('reviews as r')
                ->join('products as p', 'p.id', '=', 'r.product_id')
                ->where('p.vendor_id', $vendor->id)
                ->where('p.status', 'approved')
                ->where('r.status', 'visible')
                ->selectRaw('AVG(r.rating) as avg_rating, COUNT(*) as review_count')
                ->first()
            : null;

        $wishlistedIds = [];
        if (auth()->check() && auth()->user()->isCustomer() && Schema::hasTable('wishlists')) {
            $wishlistedIds = DB::table('wishlists')
                ->where('user_id', auth()->id())
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return view('stores.show', [
            'vendor' => $vendor,
            'products' => $products,
            'filters' => $filters,
            'avgRating' => $ratingStats?->avg_rating ? round((float) $ratingStats->avg_rating, 1) : 0.0,
            'reviewCount' => (int) ($ratingStats?->review_count ?? 0),
            'wishlistedIds' => $wishlistedIds,
            'quickBuyCatalog' => $quickBuyCatalog,
        ]);
    }
}

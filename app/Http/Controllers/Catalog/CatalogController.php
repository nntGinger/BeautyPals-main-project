<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\ProductSearchService;
use App\Support\InventoryDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class CatalogController extends Controller
{
    public function index(Request $request, ProductSearchService $searchService): View|RedirectResponse
    {
        $raw = [];
        foreach (['q', 'category_id', 'brand_id', 'min_price', 'max_price', 'in_stock', 'include_descendants', 'sort', 'per_page', 'page'] as $key) {
            $value = $request->query($key);
            if ($value === null || $value === '') {
                continue;
            }
            $raw[$key] = is_string($value) ? trim($value) : $value;
        }

        if (isset($raw['q']) && $raw['q'] === '') {
            unset($raw['q']);
        }

        $validator = Validator::make($raw, [
            'q' => ['sometimes', 'string', 'max:100'],
            'category_id' => ['sometimes', 'integer', 'min:1'],
            'brand_id' => ['sometimes', 'integer', 'min:1'],
            'min_price' => ['sometimes', 'numeric', 'min:0', 'max:999999999999'],
            'max_price' => array_merge(
                ['sometimes', 'numeric', 'min:0', 'max:999999999999'],
                isset($raw['min_price']) ? ['gte:min_price'] : []
            ),
            'in_stock' => ['sometimes', 'boolean'],
            'include_descendants' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(['newest', 'price_asc', 'price_desc', 'name_asc', 'name_desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:48'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ], [
            'max_price.gte' => 'Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.',
            'min_price.numeric' => 'Giá tối thiểu phải là số hợp lệ.',
            'max_price.numeric' => 'Giá tối đa phải là số hợp lệ.',
            'sort.in' => 'Kiểu sắp xếp không hợp lệ.',
        ]);

        if ($validator->fails()) {
            return to_route('catalog.index')->withErrors($validator);
        }

        $filters = $validator->validated();
        $products = $searchService->search($filters);
        $savedIds = collect();
        if ($request->user()?->isCustomer()) {
            $savedIds = $request->user()->wishlistProducts()
                ->whereIn('products.id', $products->pluck('id'))
                ->pluck('products.id')->flip();
        }

        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'parent_id']);
        $brands = Brand::query()->orderBy('name')->get(['id', 'name']);

        return view('catalog.index', [
            'products' => $products,
            'categories' => $categories,
            'brands' => $brands,
            'filters' => $filters,
            'savedIds' => $savedIds,
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        $minimumExpiry = InventoryDate::tomorrow();

        $product->load([
            'vendor.owner',
            'brand',
            'category',
            'skinTypes',
            'images',
            'ingredients.aliases',
            'skus' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('price')
                ->orderBy('id')
                ->with([
                    'batches' => fn ($batches) => $batches
                        ->where('status', 'active')
                        ->where('exp_date', '>=', $minimumExpiry)
                        ->orderBy('exp_date')
                        ->orderBy('id'),
                ]),
        ]);

        if (
            $product->status !== 'approved'
            || $product->vendor?->status !== 'approved'
            || $product->vendor?->owner?->status !== 'active'
            || $product->skus->isEmpty()
        ) {
            abort(404);
        }

        $skuAvailability = [];
        $nearestExpiry = [];

        foreach ($product->skus as $sku) {
            $available = 0;
            $earliest = null;

            foreach ($sku->batches as $batch) {
                $free = max(0, (int) $batch->qty_on_hand - (int) $batch->qty_reserved);
                if ($free > 0) {
                    $available += $free;
                    if ($earliest === null) {
                        $earliest = $batch->exp_date;
                    }
                }
            }

            $skuAvailability[$sku->id] = $available;
            $nearestExpiry[$sku->id] = $earliest;
        }

        $visibleReviews = $product->reviews()->visible();
        $averageRating = (clone $visibleReviews)->avg('rating');
        $reviews = $visibleReviews->with('customer:id,name')
            ->latest('id')->paginate(8, ['*'], 'reviews_page')->fragment('reviews');

        return view('catalog.show', [
            'product' => $product,
            'skuAvailability' => $skuAvailability,
            'nearestExpiry' => $nearestExpiry,
            'reviews' => $reviews,
            'averageRating' => $averageRating,
            'saved' => $request->user()?->isCustomer()
                && $request->user()->wishlistProducts()->whereKey($product->id)->exists(),
        ]);
    }
}

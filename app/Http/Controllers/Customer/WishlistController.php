<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $products = $request->user()->wishlistProducts()
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('products.id')
            ->paginate(12, ['products.id', 'products.name', 'products.slug']);

        $publishedIds = Product::query()->published()
            ->whereKey($products->getCollection()->modelKeys())
            ->pluck('products.id')->flip();

        return view('customer.wishlist.index', compact('products', 'publishedIds'));
    }

    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless(Product::query()->published()->whereKey($product->id)->exists(), 404);

        DB::table('wishlists')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return $this->respond($request, true);
    }

    public function destroy(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $request->user()->wishlistProducts()->detach($product->id);

        return $this->respond($request, false);
    }

    private function respond(Request $request, bool $saved): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'saved' => $saved,
                'count' => $request->user()->wishlistProducts()->count(),
            ]);
        }

        return back()->with('success', $saved ? 'Đã thêm vào danh sách yêu thích.' : 'Đã bỏ khỏi danh sách yêu thích.');
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\InventoryDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $minimumExpiry = InventoryDate::tomorrow();

        $offers = DB::table('skus as s')
            ->where('s.is_active', true)
            ->select('s.product_id')
            ->selectRaw('MIN(s.price) AS min_price')
            ->selectRaw(<<<'SQL'
                MAX(CASE WHEN EXISTS (
                    SELECT 1
                    FROM batches AS bt
                    WHERE bt.sku_id = s.id
                      AND bt.status = ?
                      AND bt.exp_date >= ?
                      AND bt.qty_on_hand > bt.qty_reserved
                ) THEN 1 ELSE 0 END) AS in_stock
                SQL, ['active', $minimumExpiry])
            ->groupBy('s.product_id');

        $products = DB::table('wishlists as w')
            ->join('products as p', 'p.id', '=', 'w.product_id')
            ->join('vendors as v', 'v.id', '=', 'p.vendor_id')
            ->join('users as vendor_owner', 'vendor_owner.id', '=', 'v.owner_user_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->leftJoinSub($offers, 'offer', 'offer.product_id', '=', 'p.id')
            ->where('w.user_id', $userId)
            ->select([
                'p.id', 'p.name', 'p.slug', 'p.vendor_id',
                'p.status as product_status',
                'v.status as vendor_status',
                'vendor_owner.status as vendor_owner_status',
                'v.store_name as vendor_name',
                'b.name as brand_name',
                'c.name as category_name',
                'offer.min_price as price',
                'offer.in_stock',
                'w.created_at as wishlisted_at',
            ])
            ->selectSub(
                DB::table('product_images as pi')
                    ->select('pi.path')
                    ->whereColumn('pi.product_id', 'p.id')
                    ->orderBy('pi.sort')
                    ->orderBy('pi.id')
                    ->limit(1),
                'image_path'
            )
            ->orderByDesc('w.created_at')
            ->orderByDesc('p.id')
            ->paginate(12);

        $publishedIds = Product::query()->published()
            ->whereKey($products->getCollection()->pluck('id')->all())
            ->pluck('products.id')
            ->flip();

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

    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $exists = DB::table('wishlists')
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->exists();

        if ($exists) {
            DB::table('wishlists')
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->delete();
            $wishlisted = false;
            $message = 'Đã bỏ sản phẩm khỏi danh sách yêu thích.';
        } else {
            abort_unless(Product::query()->published()->whereKey($product->id)->exists(), 404);
            DB::table('wishlists')->insert([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'created_at' => now(),
            ]);
            $wishlisted = true;
            $message = 'Đã thêm sản phẩm vào danh sách yêu thích.';
        }

        $count = (int) DB::table('wishlists')->where('user_id', $user->id)->count();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'wishlisted' => $wishlisted,
                'saved' => $wishlisted,
                'count' => $count,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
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

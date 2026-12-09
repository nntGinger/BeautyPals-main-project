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
            ->joinSub($offers, 'offer', 'offer.product_id', '=', 'p.id')
            ->where('w.user_id', $userId)
            ->where('p.status', 'approved')
            ->where('v.status', 'approved')
            ->where('vendor_owner.status', 'active')
            ->select([
                'p.id', 'p.name', 'p.slug', 'p.vendor_id',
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

        return view('customer.wishlist.index', compact('products'));
    }

    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $userId = (int) $request->user()->id;

        $exists = DB::table('wishlists')
            ->where('user_id', $userId)
            ->where('product_id', $product->id)
            ->exists();

        if ($exists) {
            DB::table('wishlists')
                ->where('user_id', $userId)
                ->where('product_id', $product->id)
                ->delete();
            $wishlisted = false;
            $message = 'Đã xóa sản phẩm khỏi danh sách yêu thích.';
        } else {
            if ($product->status !== 'approved') {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => 'Sản phẩm không khả dụng.'], 404);
                }
                abort(404);
            }

            DB::table('wishlists')->insertOrIgnore([
                'user_id' => $userId,
                'product_id' => $product->id,
                'created_at' => now(),
            ]);
            $wishlisted = true;
            $message = 'Đã thêm sản phẩm vào danh sách yêu thích.';
        }

        $count = DB::table('wishlists')->where('user_id', $userId)->count();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'wishlisted' => $wishlisted,
                'count' => $count,
                'message' => $message,
            ]);
        }

        return redirect()
            ->back()
            ->with('status', $message);
    }
}

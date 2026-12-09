<?php

declare(strict_types=1);

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Ingredient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SearchSuggestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2 || mb_strlen($q) > 100 || ! Schema::hasTable('products')) {
            return response()->json([
                'products' => [],
                'brands' => [],
                'ingredients' => [],
            ]);
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
        $pattern = '%'.$escaped.'%';

        $offers = DB::table('skus as s')
            ->where('s.is_active', true)
            ->groupBy('s.product_id')
            ->select('s.product_id')
            ->selectRaw('MIN(s.price) AS min_price');

        $products = DB::table('products as p')
            ->join('vendors as v', 'v.id', '=', 'p.vendor_id')
            ->join('users as u', 'u.id', '=', 'v.owner_user_id')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->joinSub($offers, 'offer', 'offer.product_id', '=', 'p.id')
            ->where('p.status', 'approved')
            ->where('v.status', 'approved')
            ->where('u.status', 'active')
            ->where(function ($where) use ($pattern): void {
                $where->whereRaw("p.name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("p.description LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("b.name LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->select(['p.name', 'p.slug', 'b.name as brand_name', 'offer.min_price as price'])
            ->orderByDesc('p.created_at')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'brand' => $row->brand_name,
                'price' => (int) $row->price,
                'url' => route('catalog.show', $row->slug),
            ])
            ->values();

        $brands = Schema::hasTable('brands')
            ? Brand::query()
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orderBy('name')
                ->limit(3)
                ->get(['id', 'name'])
                ->map(fn (Brand $b) => [
                    'name' => $b->name,
                    'url' => route('catalog.index', ['brand_id' => $b->id]),
                ])
                ->values()
            : collect();

        $canSearchAliases = Schema::hasTable('ingredient_aliases');
        $ingredients = Schema::hasTable('ingredients')
            ? Ingredient::query()
                ->where(function ($where) use ($pattern, $canSearchAliases): void {
                    $where->whereRaw("display_name LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("inci_name LIKE ? ESCAPE '!'", [$pattern]);

                    if ($canSearchAliases) {
                        $where->orWhereExists(function ($sub) use ($pattern): void {
                            $sub->selectRaw('1')
                                ->from('ingredient_aliases as ia')
                                ->whereColumn('ia.ingredient_id', 'ingredients.id')
                                ->whereRaw("ia.alias LIKE ? ESCAPE '!'", [$pattern]);
                        });
                    }
                })
                ->orderBy('display_name')
                ->limit(3)
                ->get(['display_name', 'inci_name'])
                ->map(fn (Ingredient $i) => [
                    'name' => $i->display_name,
                    'inci' => $i->inci_name,
                    'url' => route('catalog.index', ['q' => $i->display_name]),
                ])
                ->values()
            : collect();

        return response()->json([
            'products' => $products,
            'brands' => $brands,
            'ingredients' => $ingredients,
        ]);
    }
}

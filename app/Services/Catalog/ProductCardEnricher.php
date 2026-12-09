<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Support\InventoryDate;
use App\Support\MediaUrl;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batch-enriches ProductSearchService rows with real review ratings, active SKU variants
 * (with FEFO nearest expiry and available stock), and sold quantities — zero N+1 queries.
 */
final class ProductCardEnricher
{
    /**
     * @param  iterable<int, object>  $items
     * @param  array<int, int>  $categoryParentMap
     * @return Collection<int, object>
     */
    public function enrich(iterable $items, array $categoryParentMap = []): Collection
    {
        $collection = $items instanceof Collection ? $items : collect($items);
        $productIds = $collection
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $reviewStats = [];
        if ($productIds !== [] && Schema::hasTable('reviews')) {
            $rows = DB::table('reviews')
                ->whereIn('product_id', $productIds)
                ->where('status', 'visible')
                ->groupBy('product_id')
                ->selectRaw('product_id, AVG(rating) as avg_rating, COUNT(*) as review_count')
                ->get();

            foreach ($rows as $row) {
                $reviewStats[(int) $row->product_id] = [
                    'avg' => round((float) $row->avg_rating, 1),
                    'count' => (int) $row->review_count,
                ];
            }
        }

        $skuStats = [];
        if ($productIds !== [] && Schema::hasTable('skus') && Schema::hasTable('batches')) {
            $minimumExpiry = InventoryDate::tomorrow();
            $skuRows = DB::table('skus as s')
                ->leftJoin('batches as bt', function ($join) use ($minimumExpiry): void {
                    $join->on('bt.sku_id', '=', 's.id')
                        ->where('bt.status', '=', 'active')
                        ->where('bt.exp_date', '>=', $minimumExpiry)
                        ->whereColumn('bt.qty_on_hand', '>', 'bt.qty_reserved');
                })
                ->whereIn('s.product_id', $productIds)
                ->where('s.is_active', true)
                ->groupBy('s.id', 's.product_id', 's.sku_code', 's.variant_name', 's.size', 's.price')
                ->orderBy('s.price')
                ->orderBy('s.id')
                ->selectRaw('s.id as sku_id, s.product_id, s.sku_code, s.variant_name, s.size, s.price, COALESCE(SUM(bt.qty_on_hand - bt.qty_reserved), 0) as avail, MIN(bt.exp_date) as nearest_exp')
                ->get();

            foreach ($skuRows as $row) {
                $pid = (int) $row->product_id;
                $avail = max(0, (int) $row->avail);
                if (! isset($skuStats[$pid])) {
                    $skuStats[$pid] = [
                        'sku_count' => 0,
                        'default_sku_id' => null,
                        'available_stock' => 0,
                        'skus' => [],
                    ];
                }
                $skuStats[$pid]['sku_count']++;
                $skuStats[$pid]['available_stock'] += $avail;
                if ($skuStats[$pid]['default_sku_id'] === null && $avail > 0) {
                    $skuStats[$pid]['default_sku_id'] = (int) $row->sku_id;
                }
                $skuStats[$pid]['skus'][] = [
                    'id' => (int) $row->sku_id,
                    'code' => (string) $row->sku_code,
                    'label' => $row->variant_name ?: 'Mặc định',
                    'size' => $row->size,
                    'price' => (int) $row->price,
                    'available' => $avail,
                    'expiry' => $row->nearest_exp ? Carbon::parse($row->nearest_exp)->format('d/m/Y') : null,
                ];
            }
        }

        $soldStats = [];
        if ($productIds !== [] && Schema::hasTable('order_items') && Schema::hasTable('skus')) {
            $soldRows = DB::table('order_items as oi')
                ->join('skus as s', 's.id', '=', 'oi.sku_id')
                ->whereIn('s.product_id', $productIds)
                ->groupBy('s.product_id')
                ->selectRaw('s.product_id, COALESCE(SUM(oi.qty), 0) as sold_qty')
                ->get();

            foreach ($soldRows as $row) {
                $soldStats[(int) $row->product_id] = (int) $row->sold_qty;
            }
        }

        return $collection->map(function (object $item) use ($reviewStats, $skuStats, $soldStats, $categoryParentMap): object {
            $pid = (int) $item->id;
            $item->avg_rating = $reviewStats[$pid]['avg'] ?? 0.0;
            $item->review_count = $reviewStats[$pid]['count'] ?? 0;
            $item->sku_count = $skuStats[$pid]['sku_count'] ?? 1;
            $item->default_sku_id = $skuStats[$pid]['default_sku_id'] ?? null;
            $item->available_stock = $skuStats[$pid]['available_stock'] ?? 0;
            $item->skus = $skuStats[$pid]['skus'] ?? [];
            $item->sold_qty = $soldStats[$pid] ?? 0;

            if ($categoryParentMap !== []) {
                $item->parent_category_id = $categoryParentMap[(int) ($item->category_id ?? 0)]
                    ?? (int) ($item->category_id ?? 0);
            }

            return $item;
        })->values();
    }

    /**
     * Build the JSON payload map consumed by public/js/quick-buy-modal.js.
     *
     * @param  iterable<int, object>  $items
     * @return array<string, array<string, mixed>>
     */
    public function buildQuickBuyCatalog(iterable $items): array
    {
        $catalog = [];

        foreach ($items as $item) {
            $catalog[(string) $item->id] = [
                'id' => (int) $item->id,
                'name' => (string) $item->name,
                'brand' => (string) ($item->brand_name ?: 'BeautyPals'),
                'vendor' => (string) ($item->vendor_name ?: 'BeautyPals'),
                'url' => route('catalog.show', $item->slug),
                'image' => MediaUrl::product($item->image_path ?? null),
                'skus' => $item->skus ?? [],
            ];
        }

        return $catalog;
    }
}

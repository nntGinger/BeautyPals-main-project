<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Vendor;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('catalog.index'), 'priority' => '0.9'],
        ];

        if (Schema::hasTable('categories')) {
            $categories = Category::query()->orderBy('id')->get(['id', 'updated_at']);
            foreach ($categories as $category) {
                $urls[] = [
                    'loc' => route('catalog.index', ['category_id' => $category->id]),
                    'lastmod' => $category->updated_at?->toAtomString(),
                    'priority' => '0.7',
                ];
            }
        }

        if (Schema::hasTable('vendors') && Schema::hasTable('users')) {
            $vendors = Vendor::query()
                ->where('status', 'approved')
                ->whereHas('owner', fn ($q) => $q->where('status', 'active'))
                ->orderBy('id')
                ->get(['id', 'updated_at']);
            foreach ($vendors as $vendor) {
                $urls[] = [
                    'loc' => route('stores.show', $vendor),
                    'lastmod' => $vendor->updated_at?->toAtomString(),
                    'priority' => '0.7',
                ];
            }
        }

        if (Schema::hasTable('products') && Schema::hasTable('skus')) {
            $products = DB::table('products as p')
                ->join('vendors as v', 'v.id', '=', 'p.vendor_id')
                ->join('users as u', 'u.id', '=', 'v.owner_user_id')
                ->where('p.status', 'approved')
                ->where('v.status', 'approved')
                ->where('u.status', 'active')
                ->whereExists(function ($q): void {
                    $q->selectRaw('1')
                        ->from('skus as s')
                        ->whereColumn('s.product_id', 'p.id')
                        ->where('s.is_active', true);
                })
                ->orderBy('p.id')
                ->get(['p.slug', 'p.updated_at']);

            foreach ($products as $product) {
                $urls[] = [
                    'loc' => route('catalog.show', $product->slug),
                    'lastmod' => $product->updated_at ? Carbon::parse($product->updated_at)->toAtomString() : null,
                    'priority' => '0.8',
                ];
            }
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $entry) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>'.e($entry['loc'])."</loc>\n";
            if (! empty($entry['lastmod'])) {
                $xml .= '    <lastmod>'.e($entry['lastmod'])."</lastmod>\n";
            }
            $xml .= '    <priority>'.e($entry['priority'])."</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}

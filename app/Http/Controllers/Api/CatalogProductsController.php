<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Catalog\KassalCatalogService;
use Illuminate\Http\Request;

class CatalogProductsController extends Controller
{
    public function __construct(private KassalCatalogService $catalog) {}

    /**
     * GET /api/catalog/products?search=melk&store_id=435&page=1
     * Public — no auth required. API key is server-side only, never exposed.
     */
    public function index(Request $request)
    {
        $search  = trim($request->get('search', ''));
        $page    = max(1, (int) $request->get('page', 1));
        $size    = min(20, max(1, (int) $request->get('size', 12)));

        if (strlen($search) < 2) {
            return response()->json([
                'data'    => [],
                'message' => 'Search term must be at least 2 characters.',
            ], 422);
        }

        try {
            $res      = $this->catalog->searchProducts($search, 'price_asc', $page, $size);
            $products = collect($res['data'] ?? [])
                ->map(fn($p) => [
                    'id'         => $p['id'] ?? null,
                    'ean'        => $p['ean'] ?? null,
                    'title'      => $p['name'] ?? '',
                    'subtitle'   => $p['brand'] ?? ($p['vendor'] ?? ''),
                    'price'      => isset($p['current_price'])
                                   ? number_format((float)$p['current_price'], 2) . ' NOK'
                                   : null,
                    'price_raw'  => $p['current_price'] ?? null,
                    'badge'      => $p['store']['name'] ?? null,
                    'image'      => $p['image'] ?? null,
                    'store_name' => $p['store']['name'] ?? null,
                    'store_code' => $p['store']['code'] ?? null,
                    'source'     => 'kassal',
                ])
                ->filter(fn($p) => filled($p['title']))
                ->values();

            return response()->json([
                'data'  => $products,
                'meta'  => $res['meta'] ?? null,
                'query' => $search,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'data'    => [],
                'message' => 'Catalog temporarily unavailable.',
            ], 503);
        }
    }
}

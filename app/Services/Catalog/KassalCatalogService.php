<?php

namespace App\Services\Catalog;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KassalCatalogService
{
    private string $baseUrl;
    private string $apiKey;
    private int    $cacheTtl;

    /**
     * @param  \App\Services\Providers\ProviderCredentialResolver|null  $resolver
     *   Optional for backward compatibility with `new KassalCatalogService()`.
     *   When null it is resolved from the container. The resolver supplies the
     *   active Admin-managed Kassal credential, falling back to the environment
     *   KASSAL_API_KEY. The plaintext secret is used only here, server-side.
     */
    public function __construct(?\App\Services\Providers\ProviderCredentialResolver $resolver = null)
    {
        try {
            $resolver = $resolver ?? app(\App\Services\Providers\ProviderCredentialResolver::class);
            $secret = $resolver->resolveSecret('kassal', 'services.kassal.api_key');
            $meta = $resolver->resolve('kassal', 'services.kassal.api_key', 'services.kassal.base_url', 'services.kassal.cache_ttl');

            $this->apiKey   = $secret ?? config('services.kassal.api_key', '');
            $this->baseUrl  = $meta->baseUrl ?? config('services.kassal.base_url', 'https://kassal.app/api/v1');
            $this->cacheTtl = $meta->cacheTtl ?? (int) config('services.kassal.cache_ttl', 3600);
        } catch (\Throwable $e) {
            // Resolver / DB unavailable — degrade to env config only.
            Log::warning('KassalCatalogService: credential resolver unavailable, using env config.', [
                'error' => $e->getMessage(),
            ]);
            $this->baseUrl  = config('services.kassal.base_url', 'https://kassal.app/api/v1');
            $this->apiKey   = config('services.kassal.api_key', '');
            $this->cacheTtl = (int) config('services.kassal.cache_ttl', 3600);
        }
    }

    public function isConfigured(): bool
    {
        return filled($this->apiKey);
    }

    // ── Stores ────────────────────────────────────────────────────────────────

    /**
     * Stores near a GPS coordinate within $km radius.
     * Cached per lat/lng/km.
     */
    public function storesNear(float $lat, float $lng, int $km = 15): array
    {
        $key = "kassal:stores:{$lat}:{$lng}:{$km}";

        return Cache::remember($key, $this->cacheTtl, function () use ($lat, $lng, $km) {
            $res = $this->get('/physical-stores', [
                'lat'  => $lat,
                'lng'  => $lng,
                'km'   => $km,
                'size' => 50,
            ]);
            return $res['data'] ?? [];
        });
    }

    /**
     * Single store by ID.
     */
    public function store(int $id): ?array
    {
        return Cache::remember("kassal:store:{$id}", $this->cacheTtl, function () use ($id) {
            $res = $this->get("/physical-stores/{$id}");
            return $res['data'] ?? null;
        });
    }

    // ── Products ──────────────────────────────────────────────────────────────

    /**
     * Search products. Returns paginated Kassal response.
     */
    public function searchProducts(
        string  $query,
        ?string $sort          = null,   // price_asc | price_desc | name_asc
        int     $page          = 1,
        int     $size          = 20,
        bool    $requirePrice  = false   // if true, fetch extra results and filter to priced only
    ): array {
        $fetchSize = $requirePrice ? min(100, $size * 5) : $size;

        $params = array_filter([
            'search' => $query,
            'sort'   => $sort,
            'page'   => $page,
            'size'   => $fetchSize,
        ]);

        // Short TTL for searches — 10 min
        $cacheKey = 'kassal:search:' . md5(json_encode($params) . ($requirePrice ? ':priced' : ''));
        $result = Cache::remember($cacheKey, 600, fn () => $this->get('/products', $params));

        if ($requirePrice && !empty($result['data'])) {
            $priced = array_values(array_filter(
                $result['data'],
                fn($p) => isset($p['current_price']) && $p['current_price'] !== null
            ));
            $result['data'] = array_slice($priced, 0, $size);
        }

        return $result;
    }

    /**
     * Product by Kassal internal ID.
     */
    public function productById(int $id): ?array
    {
        return Cache::remember("kassal:product:id:{$id}", $this->cacheTtl, function () use ($id) {
            $res = $this->get("/products/id/{$id}");
            return $res['data'] ?? null;
        });
    }

    /**
     * Product by EAN barcode — used by courier barcode scanner.
     */
    public function productByEan(string $ean): ?array
    {
        return Cache::remember("kassal:product:ean:{$ean}", $this->cacheTtl, function () use ($ean) {
            $res = $this->get("/products/ean/{$ean}");
            // EAN returns: { data: { ean, products: [...], allergens, nutrition, labels } }
            return $res['data'] ?? null;
        });
    }

    /**
     * Cheapest variant for EAN across all stores.
     * Used by courier barcode scanner to verify item + price.
     */
    public function cheapestByEan(string $ean): ?array
    {
        $data = $this->productByEan($ean);
        if (!$data || empty($data['products'])) {
            return null;
        }
        return collect($data['products'])
            ->filter(fn($p) => isset($p['current_price']))
            ->sortBy('current_price')
            ->first();
    }

    /**
     * All store variants for EAN.
     */
    public function allByEan(string $ean): array
    {
        $data = $this->productByEan($ean);
        return $data['products'] ?? [];
    }

    /**
     * Bulk price lookup for multiple EANs — used to refresh cart prices.
     */
    public function bulkPrices(array $eans): array
    {
        if (empty($eans)) {
            return [];
        }

        $res = $this->post('/products/prices-bulk', ['eans' => $eans]);
        return $res['data'] ?? [];
    }

    // ── Cache helpers ─────────────────────────────────────────────────────────

    public function forgetProduct(string $ean): void
    {
        Cache::forget("kassal:product:ean:{$ean}");
    }

    public function forgetStores(float $lat, float $lng, int $km = 15): void
    {
        Cache::forget("kassal:stores:{$lat}:{$lng}:{$km}");
    }

    // ── HTTP ──────────────────────────────────────────────────────────────────

    private function get(string $endpoint, array $query = []): array
    {
        if (!$this->isConfigured()) {
            Log::warning('KassalCatalogService: API key not configured.');
            return [];
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(8)
                ->get($this->baseUrl . $endpoint, $query);

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            Log::warning('Kassal API error', [
                'endpoint' => $endpoint,
                'status'   => $response->status(),
                'body'     => $response->body(),
            ]);
            return [];

        } catch (\Throwable $e) {
            Log::error('Kassal request failed', [
                'endpoint' => $endpoint,
                'error'    => $e->getMessage(),
            ]);
            return [];
        }
    }

    private function post(string $endpoint, array $data): array
    {
        if (!$this->isConfigured()) {
            return [];
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(10)
                ->post($this->baseUrl . $endpoint, $data);

            return $response->successful() ? ($response->json() ?? []) : [];

        } catch (\Throwable $e) {
            Log::error('Kassal POST failed', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
            return [];
        }
    }
}

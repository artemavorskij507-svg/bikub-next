<?php

namespace App\Console\Commands;

use App\Services\Catalog\KassalCatalogService;
use Illuminate\Console\Command;

class KassalDiagnoseCommand extends Command
{
    protected $signature = 'kassal:diagnose';
    protected $description = 'Read-only Kassal configuration and live provider verification (no secrets printed).';

    public function handle(KassalCatalogService $kassal): int
    {
        $cfg = config('services.kassal', []);
        $this->line('=== Kassal configuration (no secrets) ===');
        $this->line('config mapping exists: ' . (filled($cfg) ? 'yes' : 'no'));
        $this->line('base_url: ' . ($cfg['base_url'] ?? 'null'));
        $this->line('api_key configured: ' . (filled($cfg['api_key'] ?? null) ? 'true' : 'false'));
        $this->line('cache_ttl: ' . ($cfg['cache_ttl'] ?? 'null'));

        $this->line('=== Live provider verification ===');
        $this->line('isConfigured(): ' . var_export($kassal->isConfigured(), true));

        $t0 = microtime(true);
        try {
            $stores = $kassal->storesNear(68.43, 17.43, 25);
            $storeCount = count($stores);
            $storeStatus = 'ok';
        } catch (\Throwable $e) {
            $stores = [];
            $storeCount = 0;
            $storeStatus = 'ERROR: ' . get_class($e) . ': ' . $e->getMessage();
        }
        $tStores = round((microtime(true) - $t0) * 1000, 1);

        $t1 = microtime(true);
        try {
            $prods = $kassal->searchProducts('melk', null, 1, 6, false);
            $prodData = $prods['data'] ?? [];
            $prodCount = count($prodData);
            $prodStatus = 'ok';
        } catch (\Throwable $e) {
            $prodData = [];
            $prodCount = 0;
            $prodStatus = 'ERROR: ' . get_class($e) . ': ' . $e->getMessage();
        }
        $tProds = round((microtime(true) - $t1) * 1000, 1);

        $this->line("storesNear(68.43,17.43,25): status={$storeStatus} response_ms={$tStores} normalized_store_count={$storeCount}");
        $this->line("searchProducts('melk'): status={$prodStatus} response_ms={$tProds} normalized_product_count={$prodCount}");

        if ($prodCount > 0) {
            $sample = $prodData[0];
            $this->line('sample product: title=' . ($sample['title'] ?? '?')
                . ' price=' . ($sample['current_price'] ?? 'n/a')
                . ' store=' . ($sample['store']['name'] ?? ($sample['store_name'] ?? '?')));
        }

        $this->line('=== Graceful provider failure simulation ===');
        $orig = config('services.kassal.api_key');
        config(['services.kassal.api_key' => '']);
        $failSvc = app(KassalCatalogService::class);
        $this->line('simulated unconfigured isConfigured(): ' . var_export($failSvc->isConfigured(), true));
        config(['services.kassal.api_key' => $orig]);

        return self::SUCCESS;
    }
}

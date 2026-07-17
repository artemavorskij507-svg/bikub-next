<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use App\Services\ApiKeyService;
use App\Services\Catalog\KassalCatalogService;
use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Console\Command;

class KassalCredentialHealthCommand extends Command
{
    protected $signature = 'kassal:credential:health';
    protected $description = 'Verify the active Kassal credential (Admin module or env fallback) without exposing the secret.';

    public function handle(ProviderCredentialResolver $resolver, ApiKeyService $apiKeys, KassalCatalogService $kassal): int
    {
        $meta = $resolver->resolve('kassal', 'services.kassal.api_key', 'services.kassal.base_url', 'services.kassal.cache_ttl');

        $this->line('=== Kassal credential readiness (no secret exposed) ===');
        $this->line('available: ' . var_export($meta->available, true));
        $this->line('source: ' . ($meta->source ?? 'none'));
        $this->line('provider: ' . ($meta->provider ?? 'kassal'));
        $this->line('environment: ' . ($meta->environment ?? '-'));
        $this->line('masked value: ' . ($meta->maskedValue ?? '-'));
        $this->line('base_url: ' . ($meta->baseUrl ?? '-'));
        $this->line('cache_ttl: ' . ($meta->cacheTtl ?? '-'));
        $this->line('active: ' . var_export($meta->isActive, true));
        $this->line('last health: ' . ($meta->lastHealthStatus ?? '-') . ' @ ' . ($meta->lastHealthAt ?? '-'));

        if (!$meta->available) {
            $this->warn('Kassal credential is unavailable (no Admin credential and no env fallback).');
            return self::FAILURE;
        }

        // Live provider check — uses the secret server-side, never logs it.
        $ok = false;
        $error = null;
        try {
            $stores = $kassal->storesNear(68.43, 17.43, 5);
            $ok = is_array($stores);
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $this->line("live provider check: " . ($ok ? 'ok' : 'FAILED') . ($error ? " ({$error})" : ''));

        // Persist health against the active Admin credential row, if any.
        $record = ApiKey::query()
            ->where('provider', 'kassal')
            ->where('environment', 'production')
            ->whereNull('revoked_at')
            ->latest('id')
            ->first();
        if ($record) {
            $apiKeys->recordHealth($record, $ok, $error);
            $this->line("health recorded on credential id={$record->id}: " . ($ok ? 'healthy' : 'unhealthy'));
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}

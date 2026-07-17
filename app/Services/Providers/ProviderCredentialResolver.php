<?php

namespace App\Services\Providers;

use App\Models\ApiKey;
use App\Services\ApiKeyService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resolves a provider credential from the most authoritative source available:
 *
 *   1. Active encrypted provider credential stored in the Admin API Keys module.
 *   2. Environment fallback (e.g. KASSAL_API_KEY) when no active admin credential.
 *   3. Unavailable state when neither is present.
 *
 * Safety guarantees:
 *   - Secrets are decrypted only server-side and never leave this class.
 *   - The plaintext secret is NEVER logged and NEVER cached in the public cache.
 *   - Database unavailability degrades gracefully to the env fallback / unavailable.
 *   - Only readiness metadata is ever exposed (via ProviderCredential).
 */
class ProviderCredentialResolver
{
    public function __construct(private ApiKeyService $apiKeys)
    {
    }

    /**
     * Resolve a provider credential without throwing on DB errors.
     *
     * @param  string  $provider    Stable provider identifier, e.g. 'kassal'.
     * @param  string  $envKey      Config key holding the env fallback, e.g. 'services.kassal.api_key'.
     * @param  string|null  $envBaseUrl  Config key for optional base URL fallback.
     * @param  int|null  $envCacheTtl     Config key for optional cache TTL fallback.
     */
    public function resolve(
        string $provider,
        string $envKey,
        ?string $envBaseUrl = null,
        ?string $envCacheTtl = null
    ): ProviderCredential {
        // 1) Active admin-backed credential
        $admin = $this->resolveFromAdmin($provider);
        if ($admin !== null && $admin->available) {
            return $admin;
        }

        // 2) Environment fallback
        $envSecret = config($envKey);
        if (filled($envSecret)) {
            return new ProviderCredential(
                available: true,
                source: 'environment',
                provider: $provider,
                environment: 'production',
                baseUrl: $envBaseUrl ? config($envBaseUrl) : null,
                cacheTtl: $envCacheTtl ? (int) config($envCacheTtl) : null,
                maskedValue: $this->mask($envSecret),
            );
        }

        // 3) Unavailable
        return new ProviderCredential(available: false, provider: $provider);
    }

    /**
     * Returns the decrypted secret ONLY for server-side use. Never call this
     * from a controller/response path. Returns null if not resolvable.
     */
    public function resolveSecret(
        string $provider,
        string $envKey
    ): ?string {
        try {
            $record = ApiKey::query()
                ->where('provider', $provider)
                ->where('environment', 'production')
                ->whereNull('revoked_at')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->latest('id')
                ->first();
        } catch (Throwable $e) {
            // DB unavailable — fall back to env without logging the secret.
            Log::warning('ProviderCredentialResolver: admin store unreachable, using env fallback.', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
            $env = config($envKey);
            return filled($env) ? $env : null;
        }

        if ($record && filled($record->encrypted_secret)) {
            try {
                return Crypt::decryptString($record->encrypted_secret);
            } catch (DecryptException $e) {
                Log::warning('ProviderCredentialResolver: stored secret undecryptable.', [
                    'provider' => $provider,
                    'id' => $record->id,
                ]);
                return null;
            }
        }

        // No active admin credential — fall back to environment (may be empty).
        $env = config($envKey);
        return filled($env) ? $env : null;
    }

    private function resolveFromAdmin(string $provider): ?ProviderCredential
    {
        try {
            $record = ApiKey::query()
                ->where('provider', $provider)
                ->where('environment', 'production')
                ->whereNull('revoked_at')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->latest('id')
                ->first();
        } catch (Throwable $e) {
            Log::warning('ProviderCredentialResolver: admin store unreachable.', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
            return null;
        }

        if (!$record || !filled($record->encrypted_secret)) {
            return null;
        }

        // Validate we can actually decrypt before claiming available.
        try {
            Crypt::decryptString($record->encrypted_secret);
        } catch (DecryptException $e) {
            return new ProviderCredential(
                available: false,
                source: 'admin',
                provider: $provider,
                environment: $record->environment,
                maskedValue: $record->secret_masked,
                isActive: false,
                lastHealthStatus: $record->last_health_status,
                lastHealthAt: $record->last_health_at?->toDateTimeString(),
                rotatedAt: $record->rotated_at?->toDateTimeString(),
            );
        }

        return new ProviderCredential(
            available: true,
            source: 'admin',
            provider: $provider,
            environment: $record->environment,
            baseUrl: $record->base_url,
            cacheTtl: $record->cache_ttl,
            maskedValue: $record->secret_masked,
            isActive: $this->apiKeys->isActive($record),
            lastHealthStatus: $record->last_health_status,
            lastHealthAt: $record->last_health_at?->toDateTimeString(),
            rotatedAt: $record->rotated_at?->toDateTimeString(),
        );
    }

    private function mask(string $value): string
    {
        $len = strlen($value);
        if ($len <= 8) {
            return str_repeat('*', max(4, $len));
        }
        return substr($value, 0, 4) . str_repeat('*', $len - 8) . substr($value, -4);
    }
}

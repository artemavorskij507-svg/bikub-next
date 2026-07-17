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
 *   2. Environment fallback (e.g. KASSAL_API_KEY, STRIPE_SECRET, MAIL_PASSWORD)
 *      when no active admin credential exists for that provider/type.
 *   3. Unavailable state when neither is present.
 *
 * Safety guarantees:
 *   - Secrets are decrypted only server-side and never leave this class.
 *   - The plaintext secret is NEVER logged and NEVER cached in the public cache.
 *   - Database unavailability degrades gracefully to the env fallback / unavailable.
 *   - Only readiness metadata is ever exposed (via ProviderCredential).
 *   - Supports multiple credential types per provider (e.g. Stripe secret bundle
 *     + publishable key). Multi-secret values are stored as an encrypted JSON
 *     bundle inside `encrypted_secret`.
 */
class ProviderCredentialResolver
{
    public function __construct(private ApiKeyService $apiKeys)
    {
    }

    /**
     * @param  string  $provider        Stable provider identifier, e.g. 'kassal'.
     * @param  string  $envSecretKey    Config key for the env secret fallback.
     * @param  string|null  $envBaseUrl     Optional base-URL fallback config key.
     * @param  string|null  $envCacheTtl    Optional cache-TTL fallback config key.
     * @param  string|null  $envPublicKey   Optional public-id fallback config key.
     * @param  string|null  $credentialType Optional type filter (e.g. 'stripe_secret').
     */
    public function resolve(
        string $provider,
        string $envSecretKey,
        ?string $envBaseUrl = null,
        ?string $envCacheTtl = null,
        ?string $envPublicKey = null,
        ?string $credentialType = null,
        ?string $environment = null
    ): ProviderCredential {
        $admin = $this->resolveFromAdmin($provider, $credentialType, $environment);
        if ($admin !== null && $admin->available) {
            return $admin;
        }

        $envSecret = config($envSecretKey);
        if (filled($envSecret)) {
            return new ProviderCredential(
                available: true,
                source: 'environment',
                provider: $provider,
                credentialType: $credentialType,
                environment: 'production',
                baseUrl: $envBaseUrl ? config($envBaseUrl) : null,
                cacheTtl: $envCacheTtl ? (int) config($envCacheTtl) : null,
                maskedValue: $this->mask($envSecret),
                publicId: $envPublicKey ? config($envPublicKey) : null,
            );
        }

        return new ProviderCredential(available: false, provider: $provider, credentialType: $credentialType);
    }

    /**
     * Returns the decrypted secret (string) for server-side use. For multi-secret
     * bundles use resolveSecrets(). Never call from a response path. Null if absent.
     */
    public function resolveSecret(string $provider, string $envSecretKey, ?string $credentialType = null): ?string
    {
        $bundle = $this->resolveSecrets($provider, $envSecretKey, $credentialType);
        if ($bundle === null) {
            return null;
        }
        if (is_string($bundle)) {
            return $bundle;
        }
        // Single-secret bundle: return the 'secret' member if present, else first value.
        return $bundle['secret'] ?? reset($bundle) ?: null;
    }

    /**
     * Returns the resolved secret material: a string for single-secret providers,
     * or an associative array for multi-secret bundles. Never call from a response path.
     */
    public function resolveSecrets(string $provider, string $envSecretKey, ?string $credentialType = null, ?string $environment = null): string|array|null
    {
        try {
            $record = $this->activeRecord($provider, $credentialType, $environment);
        } catch (Throwable $e) {
            Log::warning('ProviderCredentialResolver: admin store unreachable, using env fallback.', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
            return $this->envSecretValue($envSecretKey);
        }

        if ($record && filled($record->encrypted_secret)) {
            try {
                $decrypted = Crypt::decryptString($record->encrypted_secret);
            } catch (DecryptException $e) {
                Log::warning('ProviderCredentialResolver: stored secret undecryptable, falling back to env.', [
                    'provider' => $provider,
                    'id' => $record->id,
                ]);
                return $this->envSecretValue($envSecretKey);
            }
            // A multi-secret bundle is stored as JSON; single secrets are plain strings.
            $decoded = json_decode($decrypted, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
            return $decrypted;
        }

        return $this->envSecretValue($envSecretKey);
    }

    /**
     * Returns the public (non-secret) identifier: publishable key, merchant serial,
     * sender ID, Twilio SID, etc. Falls back to env config key when no admin record.
     */
    public function resolvePublic(string $provider, string $envPublicKey, ?string $credentialType = null, ?string $environment = null): ?string
    {
        try {
            $record = $this->activeRecord($provider, $credentialType, $environment);
        } catch (Throwable $e) {
            return config($envPublicKey);
        }
        if ($record && filled($record->public_id)) {
            return $record->public_id;
        }
        return config($envPublicKey);
    }

    public function resolveMetadata(string $provider, ?string $credentialType = null, ?string $environment = null): ?array
    {
        try {
            $record = $this->activeRecord($provider, $credentialType, $environment);
        } catch (Throwable $e) {
            return null;
        }
        return $record?->metadata;
    }

    private function envSecretValue(string $envSecretKey): ?string
    {
        $env = config($envSecretKey);
        return filled($env) ? $env : null;
    }

    private function activeRecord(string $provider, ?string $credentialType, ?string $environment = null): ?ApiKey
    {
        $q = ApiKey::query()
            ->where('provider', $provider)
            ->whereNull('revoked_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
        if ($credentialType) {
            $q->where('credential_type', $credentialType);
        }
        if ($environment !== null) {
            $q->where('environment', $environment);
        }
        return $q->latest('id')->first();
    }

    private function resolveFromAdmin(string $provider, ?string $credentialType, ?string $environment = null): ?ProviderCredential
    {
        try {
            $record = $this->activeRecord($provider, $credentialType, $environment);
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

        try {
            Crypt::decryptString($record->encrypted_secret);
        } catch (DecryptException $e) {
            return new ProviderCredential(
                available: false,
                source: 'admin',
                provider: $provider,
                credentialType: $record->credential_type,
                environment: $record->environment,
                maskedValue: $record->secret_masked,
                publicId: $record->public_id,
                metadata: $record->metadata,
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
            credentialType: $record->credential_type,
            environment: $record->environment,
            baseUrl: $record->base_url,
            cacheTtl: $record->cache_ttl,
            maskedValue: $record->secret_masked,
            publicId: $record->public_id,
            metadata: $record->metadata,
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

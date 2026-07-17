<?php

namespace App\Services;

use App\Models\ApiKey;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class ApiKeyService
{
    /**
     * Store a managed provider credential (e.g. Kassal) encrypted at rest.
     * The plaintext $secret is returned once (masked on screen) and never stored.
     *
     * @param string|array $secret
     * @return array{id: int, masked: string, credential: ApiKey}
     */
    public function storeProviderCredential(
        string $provider,
        string $environment,
        string|array $secret,
        ?string $name = null,
        ?string $baseUrl = null,
        ?int $cacheTtl = null,
        ?string $credentialType = null,
        ?string $publicId = null,
        ?string $purpose = null,
        ?array $metadata = null,
    ): array {
        $plaintext = is_array($secret) ? json_encode($secret, JSON_UNESCAPED_UNICODE) : $secret;
        $display = is_array($secret) ? ($secret['secret'] ?? reset($secret) ?: '') : $secret;
        $masked = $this->maskSecret((string) $display);

        $credential = ApiKey::create([
            'owner_type' => 'service',
            'owner_id' => null,
            'name' => $name ?: ucfirst($provider).' credential',
            'provider' => $provider,
            'credential_type' => $credentialType ?: 'secret',
            'public_id' => $publicId,
            'purpose' => $purpose,
            'metadata' => $metadata,
            'environment' => $environment,
            'encrypted_secret' => Crypt::encryptString($plaintext),
            'secret_masked' => $masked,
            'base_url' => $baseUrl,
            'cache_ttl' => $cacheTtl,
            'is_live' => $environment === 'production',
            'scopes' => ['provider:' . $provider],
        ]);

        return [
            'id' => $credential->id,
            'masked' => $masked,
            'credential' => $credential,
        ];
    }

    /**
     * Record a provider health-check result. Never stores the secret or any
     * provider body — only status, timestamp and an optional short error.
     */
    public function recordHealth(ApiKey $credential, bool $ok, ?string $error = null): void
    {
        $credential->update([
            'last_health_status' => $ok ? 'healthy' : 'unhealthy',
            'last_health_at' => Carbon::now(),
            'last_health_error' => $ok ? null : Str::limit((string) $error, 500),
        ]);
    }
    /**
     * Generate a new API key. Returns the plaintext key once — it is never
     * stored and cannot be retrieved again after this call returns.
     *
     * @param  array<int, string>  $scopes
     * @return array{api_key: string, id: int, prefix: string}
     */
    public function generate(
        string $ownerType,
        ?int $ownerId,
        string $name,
        array $scopes = [],
        ?int $expiresInDays = null,
        bool $live = false
    ): array {
        $prefix = $live ? 'bk_live_' : 'bk_test_';
        $plain = $prefix.Str::random(40);
        $hash = hash('sha256', $plain);
        $displayPrefix = $prefix.substr($plain, strlen($prefix), 6);

        $apiKey = ApiKey::create([
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'name' => $name,
            'key_hash' => $hash,
            'key_prefix' => $displayPrefix,
            'is_live' => $live,
            'scopes' => $scopes,
            'expires_at' => $expiresInDays ? Carbon::now()->addDays($expiresInDays) : null,
        ]);

        return [
            'api_key' => $plain,
            'id' => $apiKey->id,
            'prefix' => $displayPrefix,
        ];
    }

    public function revoke(ApiKey $key): void
    {
        $key->update(['revoked_at' => Carbon::now()]);
    }

    /**
     * Revoke the given key and issue a brand new one with the same owner.
     * The expiration window (if any) is carried over relative to "now".
     *
     * @param  array<int, string>|null  $newScopes
     * @return array{api_key: string, id: int, prefix: string}
     */
    public function rotate(ApiKey $oldKey, ?array $newScopes = null): array
    {
        $remainingDays = $oldKey->expires_at && $oldKey->expires_at->isFuture()
            ? (int) ceil(Carbon::now()->diffInDays($oldKey->expires_at, false))
            : null;

        // Preserve provider-credential fields so a managed provider key keeps
        // its provider/environment/encrypted secret/base url/cache ttl on rotate.
        $provider = $oldKey->provider;
        $environment = $oldKey->environment;
        $encryptedSecret = $oldKey->encrypted_secret;
        $secretMasked = $oldKey->secret_masked;
        $baseUrl = $oldKey->base_url;
        $cacheTtl = $oldKey->cache_ttl;

        $this->revoke($oldKey);

        if ($provider && $encryptedSecret) {
            // Provider credential: rotate in place with same secret material.
            // (A true re-encryption with a new provider secret is a separate
            //  replace action performed through the admin UI.)
            $new = ApiKey::create([
                'owner_type' => $oldKey->owner_type,
                'owner_id' => $oldKey->owner_id,
                'name' => $oldKey->name.' (rotated)',
                'provider' => $provider,
                'credential_type' => $oldKey->credential_type,
                'public_id' => $oldKey->public_id,
                'purpose' => $oldKey->purpose,
                'metadata' => $oldKey->metadata,
                'environment' => $environment,
                'encrypted_secret' => $encryptedSecret,
                'secret_masked' => $secretMasked,
                'base_url' => $baseUrl,
                'cache_ttl' => $cacheTtl,
                'is_live' => $oldKey->is_live,
                'scopes' => $newScopes ?? $oldKey->scopes ?? [],
                'expires_at' => $remainingDays ? Carbon::now()->addDays($remainingDays) : $oldKey->expires_at,
                'rotated_at' => Carbon::now(),
            ]);

            return [
                'api_key' => $secretMasked, // provider secret is never re-revealed
                'id' => $new->id,
                'prefix' => $secretMasked,
            ];
        }

        return $this->generate(
            $oldKey->owner_type,
            $oldKey->owner_id,
            $oldKey->name.' (rotated)',
            $newScopes ?? $oldKey->scopes ?? [],
            $remainingDays,
            $oldKey->is_live
        );
    }

    public function maskSecret(string $value): string
    {
        $len = strlen($value);
        if ($len <= 8) {
            return str_repeat('*', max(4, $len));
        }
        return substr($value, 0, 4).str_repeat('*', $len - 8).substr($value, -4);
    }

    public function validateKey(string $provided): ?ApiKey
    {
        $hash = hash('sha256', $provided);

        return ApiKey::where('key_hash', $hash)->whereNull('revoked_at')->first();
    }

    public function isActive(ApiKey $key): bool
    {
        if ($key->revoked_at) {
            return false;
        }

        if ($key->expires_at && $key->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function getStatus(ApiKey $key): string
    {
        if ($key->revoked_at) {
            return 'revoked';
        }

        if ($key->expires_at && $key->expires_at->isPast()) {
            return 'expired';
        }

        return 'active';
    }
}

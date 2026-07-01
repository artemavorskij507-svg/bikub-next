<?php

namespace App\Services;

use App\Models\ApiKey;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ApiKeyService
{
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

        $this->revoke($oldKey);

        return $this->generate(
            $oldKey->owner_type,
            $oldKey->owner_id,
            $oldKey->name.' (rotated)',
            $newScopes ?? $oldKey->scopes ?? [],
            $remainingDays,
            $oldKey->is_live
        );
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

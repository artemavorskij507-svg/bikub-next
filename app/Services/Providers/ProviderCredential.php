<?php

namespace App\Services\Providers;

/**
 * Readiness + metadata for a provider credential. The plaintext secret / key
 * is intentionally NOT part of this object — it is only ever used server-side
 * inside ProviderCredentialResolver and never returned to any caller.
 */
final class ProviderCredential
{
    public function __construct(
        public readonly bool $available,
        public readonly ?string $source = null,          // 'admin' | 'environment' | null
        public readonly ?string $provider = null,
        public readonly ?string $environment = null,
        public readonly ?string $baseUrl = null,
        public readonly ?int $cacheTtl = null,
        public readonly ?string $maskedValue = null,     // display only, e.g. bk_***a1b2
        public readonly ?bool $isActive = null,
        public readonly ?string $lastHealthStatus = null,
        public readonly ?string $lastHealthAt = null,
        public readonly ?string $rotatedAt = null,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function secretIsAvailableServerSide(): bool
    {
        // The resolver only sets available=true when it actually holds a usable
        // secret (decrypted or from env). Callers must never receive the value.
        return $this->available;
    }
}

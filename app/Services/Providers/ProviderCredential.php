<?php

namespace App\Services\Providers;

/**
 * Readiness + metadata for a provider credential. The plaintext secret / key
 * is intentionally NOT part of this object — it is only ever used server-side
 * inside ProviderCredentialResolver and never returned to any caller.
 *
 * For providers with multiple secrets (e.g. Stripe: secret + webhook secret)
 * the encrypted bundle is stored in `encrypted_secret`; callers retrieve the
 * individual values via ProviderCredentialResolver::resolveSecret()/resolveSecrets().
 */
final class ProviderCredential
{
    public function __construct(
        public readonly bool $available,
        public readonly ?string $source = null,          // 'admin' | 'environment' | null
        public readonly ?string $provider = null,
        public readonly ?string $credentialType = null,  // e.g. 'stripe_secret' | 'sms_twilio' | 'email_smtp' | 'kassal'
        public readonly ?string $environment = null,
        public readonly ?string $baseUrl = null,
        public readonly ?int $cacheTtl = null,
        public readonly ?string $maskedValue = null,     // display only, e.g. bk_***a1b2
        public readonly ?string $publicId = null,         // publishable / merchant / SID / sender (non-secret)
        public readonly ?array $metadata = null,          // non-secret attrs (host/port/from/encryption)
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
        return $this->available;
    }
}

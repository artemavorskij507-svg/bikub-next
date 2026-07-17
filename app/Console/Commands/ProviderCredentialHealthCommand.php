<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use App\Services\ApiKeyService;
use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Console\Command;

/**
 * Verify the active provider credential (Admin module or env fallback) without
 * exposing the secret. Supports kassal, smtp/email, twilio/sms, stripe (readiness
 * only — no mutation, no live payment action).
 */
class ProviderCredentialHealthCommand extends Command
{
    protected $signature = 'provider:credential:health {provider=kassal : kassal|email|twilio|stripe}';
    protected $description = 'Verify a provider credential readiness without exposing the secret.';

    /** @var array<string, array{secret:string, base:?string, cache:?string, public:?string, type:?string, live?:bool}> */
    private array $map = [
        'kassal' => ['secret' => 'services.kassal.api_key', 'base' => 'services.kassal.base_url', 'cache' => 'services.kassal.cache_ttl', 'type' => 'kassal'],
        'email'  => ['secret' => 'mail.mailers.smtp.password', 'public' => 'mail.mailers.smtp.username', 'type' => 'email_smtp'],
        'twilio' => ['secret' => 'services.twilio.token', 'public' => 'services.twilio.sid', 'type' => 'sms_twilio'],
        'stripe' => ['secret' => 'services.stripe.secret', 'public' => 'services.stripe.key', 'type' => 'stripe_secret'],
    ];

    public function handle(ProviderCredentialResolver $resolver, ApiKeyService $apiKeys): int
    {
        $provider = $this->argument('provider');
        if (!array_key_exists($provider, $this->map)) {
            $this->error("Unknown provider '$provider'. Use: " . implode(', ', array_keys($this->map)));
            return self::FAILURE;
        }
        $cfg = $this->map[$provider];

        $meta = $resolver->resolve($provider, $cfg['secret'], $cfg['base'] ?? null, $cfg['cache'] ?? null, $cfg['public'] ?? null, $cfg['type'] ?? null);

        $this->line("=== {$provider} credential readiness (no secret exposed) ===");
        $this->line('available: ' . var_export($meta->available, true));
        $this->line('source: ' . ($meta->source ?? 'none'));
        $this->line('provider: ' . ($meta->provider ?? $provider));
        $this->line('credential_type: ' . ($meta->credentialType ?? '-'));
        $this->line('environment: ' . ($meta->environment ?? '-'));
        $this->line('masked value: ' . ($meta->maskedValue ?? '-'));
        $this->line('public id: ' . ($meta->publicId ?? '-'));
        $this->line('active: ' . var_export($meta->isActive, true));
        $this->line('last health: ' . ($meta->lastHealthStatus ?? '-') . ' @ ' . ($meta->lastHealthAt ?? '-'));

        if (!$meta->available) {
            $this->warn("{$provider} credential is unavailable (no Admin credential and no env fallback).");
            return self::FAILURE;
        }

        // Record health against the active Admin credential row, if any.
        $record = ApiKey::query()
            ->where('provider', $provider)
            ->where('credential_type', $cfg['type'] ?? null)
            ->where('environment', 'production')
            ->whereNull('revoked_at')
            ->latest('id')
            ->first();
        if ($record) {
            $apiKeys->recordHealth($record, true, null);
            $this->line("health recorded on credential id={$record->id}: healthy");
        } else {
            $this->line('health recorded: n/a (env fallback — no Admin record to update)');
        }

        return self::SUCCESS;
    }
}

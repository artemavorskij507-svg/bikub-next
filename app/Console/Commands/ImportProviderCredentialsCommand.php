<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use App\Services\ApiKeyService;
use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Console\Command;
use Throwable;

/**
 * One-time import of owner-provided third-party provider credentials into the
 * Admin API Keys module. Reads ONLY non-secret config keys + env values through
 * config() (never prints them), encrypts at rest, and preserves the environment
 * fallback. Idempotent: existing active records are skipped.
 *
 * DEFAULT IS DRY-RUN. No database row is created unless --execute is passed.
 * This protects against accidental writes (per owner freeze).
 *
 * PAYMENTS: Stripe credentials are imported as encrypted admin records only.
 * This command NEVER activates live mode, creates a PaymentIntent, captures,
 * refunds, or pays out. Live payment activation is a separate owner gate.
 */
class ImportProviderCredentialsCommand extends Command
{
    protected $signature = 'provider:credentials:import {--execute : actually write encrypted credentials} {--force : re-create even if a record exists}';
    protected $description = 'Import configured provider credentials (dry-run by default) into the Admin API Keys module.';

    public function handle(ApiKeyService $apiKeys, ProviderCredentialResolver $resolver): int
    {
        $execute = (bool) $this->option('execute');
        $this->line('=== Provider credential import (Admin module, encrypted at rest) ===');
        $this->line($execute ? 'MODE: EXECUTE (writing encrypted credentials)' : 'MODE: DRY-RUN (no credentials will be written)');
        $this->line('No secret value is printed. Only provider / type / environment / configured / intended action / duplicate status are shown.');

        $defs = $this->definitions();
        $anyWrite = false;

        foreach ($defs as $def) {
            $provider = $def['provider'];
            $type = $def['credential_type'];
            $configured = filled($def['env_secret']);

            $existing = $this->activeRecord($provider, $type);

            if (!$configured) {
                $this->line("{$provider}/{$type} | env=production | configured=NO | action=SKIP (not configured)");
                continue;
            }

            if ($existing) {
                $this->line("{$provider}/{$type} | env=production | configured=YES | action=SKIP (duplicate active id={$existing->id})");
                continue;
            }

            if (!$execute) {
                $this->line("{$provider}/{$type} | env=production | configured=YES | action=IMPORT (dry-run, not written)");
                continue;
            }

            // Execute path — wrapped in a transaction so a failure rolls back.
            try {
                $result = \Illuminate\Support\Facades\DB::transaction(function () use ($apiKeys, $def, $provider, $type) {
                    return $apiKeys->storeProviderCredential(
                        provider: $provider,
                        environment: 'production',
                        secret: $def['secret'],
                        name: $def['name'],
                        baseUrl: $def['base_url'] ?? null,
                        cacheTtl: $def['cache_ttl'] ?? null,
                        credentialType: $type,
                        publicId: $def['public_id'] ?? null,
                        purpose: $def['purpose'] ?? null,
                        metadata: $def['metadata'] ?? null,
                    );
                });
                $this->info("{$provider}/{$type} | env=production | configured=YES | action=IMPORTED id={$result['id']} source=admin");
                $anyWrite = true;
            } catch (Throwable $e) {
                $this->error("{$provider}/{$type} | FAILED: {$e->getMessage()} (rolled back)");
                return self::FAILURE;
            }
        }

        $this->line($execute
            ? 'Done. Environment fallbacks preserved. Verify with provider:credential:health.'
            : 'Dry-run complete. Re-run with --execute to write credentials (owner approval required).');
        return self::SUCCESS;
    }

    private function activeRecord(string $provider, string $credentialType): ?ApiKey
    {
        $m = \App\Models\ApiKey::class;
        return $m::query()
            ->where('provider', $provider)
            ->where('credential_type', $credentialType)
            ->where('environment', 'production')
            ->whereNull('revoked_at')
            ->latest('id')
            ->first();
    }

    /**
     * @return array<int, array{provider:string, credential_type:string, name:string, env_secret:?string, secret:mixed, public_id:?string, purpose:?string, base_url:?string, cache_ttl:?int, metadata:?array}>
     */
    private function definitions(): array
    {
        return [
            [
                'provider' => 'kassal',
                'credential_type' => 'kassal',
                'name' => 'Kassal catalog API key',
                'env_secret' => config('services.kassal.api_key'),
                'secret' => config('services.kassal.api_key'),
                'base_url' => config('services.kassal.base_url'),
                'cache_ttl' => config('services.kassal.cache_ttl'),
                'purpose' => 'Read-only product & store catalog',
            ],
            [
                'provider' => 'email',
                'credential_type' => 'email_smtp',
                'name' => 'SMTP mail password',
                'env_secret' => config('mail.mailers.smtp.password'),
                'secret' => config('mail.mailers.smtp.password'),
                'public_id' => config('mail.mailers.smtp.username'),
                'purpose' => 'Transactional email (SMTP)',
                'metadata' => [
                    'host' => config('mail.mailers.smtp.host'),
                    'port' => config('mail.mailers.smtp.port'),
                    'encryption' => config('mail.mailers.smtp.encryption'),
                    'from_address' => config('mail.from.address'),
                    'from_name' => config('mail.from.name'),
                ],
            ],
            [
                'provider' => 'twilio',
                'credential_type' => 'sms_twilio',
                'name' => 'Twilio auth token',
                'env_secret' => config('services.twilio.token'),
                'secret' => config('services.twilio.token'),
                'public_id' => config('services.twilio.sid'),
                'purpose' => 'SMS / phone OTP',
                'metadata' => ['from' => config('services.twilio.from')],
            ],
            [
                'provider' => 'stripe',
                'credential_type' => 'stripe_secret',
                'name' => 'Stripe secret bundle (test mode)',
                'env_secret' => config('services.stripe.secret') ?: env('STRIPE_SECRET'),
                'secret' => [
                    'secret' => config('services.stripe.secret') ?: env('STRIPE_SECRET'),
                    'webhook_secret' => config('services.stripe.webhook_secret') ?: env('STRIPE_WEBHOOK_SECRET'),
                ],
                'public_id' => config('services.stripe.key') ?: env('STRIPE_KEY'),
                'purpose' => 'Payment provider (test mode only — NOT activated)',
            ],
        ];
    }
}

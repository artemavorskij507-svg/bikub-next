<?php

namespace App\Console\Commands;

use App\Services\Messaging\MailCredentialBootstrapper;
use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Console\Command;

/**
 * Non-sending readiness check for the SMTP email provider. Verifies credential
 * resolution and configuration WITHOUT dispatching any email. Use this instead
 * of a physical send unless the owner explicitly approves a sandbox test.
 */
class EmailCredentialHealthCommand extends Command
{
    protected $signature = 'email:credential:health';
    protected $description = 'Verify SMTP email credential readiness (no email sent).';

    public function handle(ProviderCredentialResolver $resolver, MailCredentialBootstrapper $mailBootstrap): int
    {
        $meta = $resolver->resolve('email', 'mail.mailers.smtp.password', null, null, 'mail.mailers.smtp.username', 'email_smtp');

        $this->line('=== email (SMTP) credential readiness (no secret exposed) ===');
        $this->line('available: ' . var_export($meta->available, true));
        $this->line('source: ' . ($meta->source ?? 'none'));
        $this->line('masked password: ' . ($meta->maskedValue ?? '-'));
        $this->line('username: ' . ($meta->publicId ?? '-'));
        $this->line('host: ' . config('mail.mailers.smtp.host'));
        $this->line('port: ' . config('mail.mailers.smtp.port'));
        $this->line('from: ' . config('mail.from.address'));
        $this->line('default mailer: ' . config('mail.default'));

        if (!$meta->available) {
            $this->warn('Email credential unavailable — delivery would fail truthfully (fail-closed).');
            return self::FAILURE;
        }

        // Verify the bootstrapper can wire the runtime config without sending.
        $mailBootstrap->bootstrap();
        $this->info('SMTP credential resolved; runtime config wired (env fallback preserved if no Admin record).');

        return self::SUCCESS;
    }
}

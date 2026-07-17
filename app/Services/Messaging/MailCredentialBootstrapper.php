<?php

namespace App\Services\Messaging;

use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Support\Facades\Config;
use Throwable;

/**
 * Connects the SMTP email transport to the Admin API Keys module credential,
 * preserving the environment fallback. Intended to run once at boot.
 *
 * Safety: if no active Admin credential exists, or resolution fails, the
 * existing environment config is left untouched. Never sends email.
 */
class MailCredentialBootstrapper
{
    public function __construct(private readonly ProviderCredentialResolver $resolver)
    {
    }

    public function bootstrap(): void
    {
        try {
            $password = $this->resolver->resolveSecret('email', 'mail.mailers.smtp.password', 'email_smtp');
            if (!filled($password)) {
                return; // env fallback remains in charge
            }
            $username = $this->resolver->resolvePublic('email', 'mail.mailers.smtp.username', 'email_smtp')
                ?? config('mail.mailers.smtp.username');
            Config::set('mail.mailers.smtp.password', $password);
            if (filled($username)) {
                Config::set('mail.mailers.smtp.username', $username);
            }
        } catch (Throwable $e) {
            // Resolution failure — keep environment config.
            report($e);
        }
    }
}

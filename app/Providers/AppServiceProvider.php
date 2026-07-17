<?php

namespace App\Providers;

use App\Contracts\Payments\PaymentProviderInterface;
use App\Http\Responses\CustomerPasskeyLoginResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;
use App\Listeners\AttachReferralOnRegistration;
use App\Listeners\LogNotificationDelivery;
use App\Services\Finance\DisabledPaymentProvider;
use App\Services\Providers\ProviderCredentialResolver;
use App\Services\Messaging\MailCredentialBootstrapper;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use App\Listeners\DispatchCustomerTransactionalMessage;
use App\Models\SupportMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentProviderInterface::class, DisabledPaymentProvider::class);
        $this->app->singleton(PasskeyLoginResponse::class, CustomerPasskeyLoginResponse::class);
        $this->app->singleton(ProviderCredentialResolver::class, ProviderCredentialResolver::class);
        $this->app->singleton(MailCredentialBootstrapper::class, MailCredentialBootstrapper::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(fn (\App\Models\User $user): ?bool => $user->hasRole('super_admin') ? true : null);

        Event::listen(Registered::class, AttachReferralOnRegistration::class);
        Event::listen(\Illuminate\Auth\Events\Verified::class, [DispatchCustomerTransactionalMessage::class, 'verified']);
        Event::listen(\Laravel\Fortify\Events\TwoFactorAuthenticationEnabled::class, [DispatchCustomerTransactionalMessage::class, 'twoFactorEnabled']);
        Event::listen(\Laravel\Fortify\Events\TwoFactorAuthenticationDisabled::class, [DispatchCustomerTransactionalMessage::class, 'twoFactorDisabled']);
        Event::listen(\Laravel\Passkeys\Events\PasskeyRegistered::class, [DispatchCustomerTransactionalMessage::class, 'passkeyAdded']);
        Event::listen(\Laravel\Passkeys\Events\PasskeyDeleted::class, [DispatchCustomerTransactionalMessage::class, 'passkeyRemoved']);
        Event::listen(\App\Events\Orders\OrderStatusChanged::class, [DispatchCustomerTransactionalMessage::class, 'orderStatus']);
        Event::listen(\Illuminate\Notifications\Events\NotificationSending::class, [LogNotificationDelivery::class, 'sending']);
        Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, [LogNotificationDelivery::class, 'sent']);
        SupportMessage::created(
            fn (SupportMessage $message) => app(DispatchCustomerTransactionalMessage::class)->supportReply($message),
        );

        // Wire the SMTP credential from the Admin module (env fallback preserved).
        // Guarded: resolution failure must never break application boot.
        try {
            app(MailCredentialBootstrapper::class)->bootstrap();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

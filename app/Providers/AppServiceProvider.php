<?php

namespace App\Providers;

use App\Contracts\Payments\PaymentProviderInterface;
use App\Listeners\AttachReferralOnRegistration;
use App\Services\Finance\DisabledPaymentProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentProviderInterface::class, DisabledPaymentProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Registered::class, AttachReferralOnRegistration::class);
    }
}

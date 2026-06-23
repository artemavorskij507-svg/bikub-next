<?php
namespace App\Services\Finance;

use App\Contracts\Payments\PaymentProviderInterface;
use App\Services\Finance\Providers\{VippsMobilePayPaymentProvider, StripePaymentProvider};
use App\Settings\OperationsSettings;

class PaymentProviderManager
{
    public function __construct(
        private DisabledPaymentProvider $disabled,
        private VippsMobilePayPaymentProvider $vipps,
        private StripePaymentProvider $stripe,
        private PaymentProviderSecretService $secrets
    ) {}

    public function provider(): PaymentProviderInterface
    {
        return match($this->settings()->payment_provider_key) {
            'vipps_mobilepay_sandbox' => $this->vipps,
            'stripe'                  => $this->stripe,
            default                   => $this->disabled,
        };
    }

    public function status(): array
    {
        $s = $this->settings();
        return [
            'key'         => $s->payment_provider_key,
            'stripe'      => ['configured' => $this->stripe->isConfigured()],
            'vipps'       => ['configured' => $this->vipps->isConfigured()],
        ];
    }

    private function settings(): OperationsSettings
    {
        return app(OperationsSettings::class);
    }
}

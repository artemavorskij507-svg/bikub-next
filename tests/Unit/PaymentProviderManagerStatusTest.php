<?php

namespace Tests\Unit;

use App\Services\Finance\DisabledPaymentProvider;
use App\Services\Finance\PaymentProviderManager;
use App\Services\Finance\PaymentProviderSecretService;
use App\Services\Finance\Providers\StripePaymentProvider;
use App\Services\Finance\Providers\VippsMobilePayPaymentProvider;
use App\Settings\OperationsSettings;
use Mockery;
use Tests\TestCase;

class PaymentProviderManagerStatusTest extends TestCase
{
    public function test_disabled_provider_status_has_the_complete_fail_closed_page_contract(): void
    {
        $settings = (new \ReflectionClass(OperationsSettings::class))->newInstanceWithoutConstructor();
        $settings->payment_provider_key = 'disabled';
        $settings->vipps_mobilepay_environment = 'sandbox';
        app()->instance(OperationsSettings::class, $settings);

        $disabled = Mockery::mock(DisabledPaymentProvider::class);
        $disabled->shouldReceive('isConfigured')->once()->andReturnFalse();
        $vipps = Mockery::mock(VippsMobilePayPaymentProvider::class);
        $vipps->shouldReceive('isConfigured')->once()->andReturnFalse();
        $stripe = Mockery::mock(StripePaymentProvider::class);
        $stripe->shouldReceive('isConfigured')->once()->andReturnFalse();
        $secrets = Mockery::mock(PaymentProviderSecretService::class);

        $status = (new PaymentProviderManager($disabled, $vipps, $stripe, $secrets))->status();

        $this->assertSame('disabled', $status['key']);
        $this->assertSame('sandbox', $status['environment']);
        $this->assertFalse($status['configured']);
        $this->assertSame('Payment provider disabled by configuration.', $status['reason']);
    }
}

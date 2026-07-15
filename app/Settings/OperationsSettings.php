<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class OperationsSettings extends Settings
{
    public bool $dispatch_enabled = true;
    public bool $gps_tracking_enabled = true;
    public bool $payment_provider_enabled = false;
    public bool $customer_tracking_enabled = false;
    public bool $manual_review_required_default = true;
    public string $payment_provider_key = '';
    public string $vipps_mobilepay_environment = 'test';
    public ?string $vipps_mobilepay_merchant_serial_number = null;
    public ?string $vipps_mobilepay_return_url = null;
    public ?string $vipps_mobilepay_callback_url = null;
    public string $vipps_mobilepay_capture_mode = 'manual';
    public bool $vipps_mobilepay_outbound_http_allowed = false;
    public bool $email_notifications_enabled = true;
    public bool $sms_notifications_enabled = true;
    public bool $push_notifications_enabled = true;
    public bool $mcp_gateway_enabled = true;

    public static function group(): string
    {
        return 'operations';
    }

    public static function load(): array
    {
        return [
            'dispatch_enabled' => true,
            'gps_tracking_enabled' => true,
            'payment_provider_enabled' => false,
            'customer_tracking_enabled' => false,
            'manual_review_required_default' => true,
            'payment_provider_key' => '',
            'vipps_mobilepay_environment' => 'test',
            'vipps_mobilepay_merchant_serial_number' => null,
            'vipps_mobilepay_return_url' => null,
            'vipps_mobilepay_callback_url' => null,
            'vipps_mobilepay_capture_mode' => 'manual',
            'vipps_mobilepay_outbound_http_allowed' => false,
            'email_notifications_enabled' => true,
            'sms_notifications_enabled' => true,
            'push_notifications_enabled' => true,
            'mcp_gateway_enabled' => true,
        ];
    }
}

<?php
namespace App\Services\Finance\Stripe;

use App\Models\PaymentRecord;

class StripeRequestBuilder
{
    public function createPaymentIntent(PaymentRecord $payment): array
    {
        return [
            'amount'         => (int) round($payment->amount * 100),
            'currency'       => strtolower($payment->currency ?? 'nok'),
            'capture_method' => 'manual',
            'metadata'       => [
                'order_id'      => $payment->order_id,
                'payment_id'    => $payment->id,
                'payment_number'=> $payment->payment_number,
            ],
        ];
    }

    public function capture(PaymentRecord $payment): array
    {
        return array_filter([
            'amount_to_capture' => isset($payment->final_amount)
                ? (int) round($payment->final_amount * 100)
                : null,
        ]);
    }

    public function refund(PaymentRecord $payment, int|float|string $amount): array
    {
        return [
            'payment_intent' => $payment->provider_reference,
            'amount'         => (int) round((float) $amount * 100),
        ];
    }
}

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
            'metadata'       => $this->metadata($payment),
        ];
    }

    private function metadata(PaymentRecord $payment): array
    {
        $base = [
            'order_id' => (string) $payment->order_id,
            'payment_id' => (string) $payment->id,
            'payment_number' => (string) $payment->payment_number,
        ];
        $safe = [];
        foreach (($payment->metadata['stripe_metadata'] ?? []) as $key => $value) {
            if (in_array($key, ['source', 'environment', 'quote_id', 'quote_number', 'quote_accepted_at', 'order_number', 'customer_id'], true)) {
                $safe[$key] = (string) $value;
            }
        }
        return array_merge($base, $safe);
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

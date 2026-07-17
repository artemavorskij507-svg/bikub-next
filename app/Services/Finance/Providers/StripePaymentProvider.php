<?php
namespace App\Services\Finance\Providers;

use App\Contracts\Payments\PaymentProviderInterface;
use App\Data\Payments\{PaymentProviderResult, PaymentWebhookResult};
use App\Models\PaymentRecord;
use App\Services\Finance\Stripe\{StripeClient, StripeRequestBuilder};
use Illuminate\Support\Facades\Log;

class StripePaymentProvider implements PaymentProviderInterface
{
    public function __construct(
        private StripeClient $client,
        private StripeRequestBuilder $builder
    ) {}

    public function providerKey(): string
    {
        return 'stripe';
    }

    public function isConfigured(): bool
    {
        return $this->client->isReady();
    }

    public function createPaymentIntent(PaymentRecord $payment): PaymentProviderResult
    {
        if (!$this->isConfigured()) {
            return $this->notConfigured();
        }

        $result = $this->client->post(
            '/payment_intents',
            $this->builder->createPaymentIntent($payment)
        );

        if ($result->successful) {
            $payment->update([
                'provider_reference' => $result->providerReference,
                'status'             => 'intent_created',
                'metadata'           => array_merge($payment->metadata ?? [], [
                    'stripe_client_secret' => $result->metadata['client_secret'] ?? null,
                    'stripe_status'        => $result->metadata['status'] ?? null,
                ]),
            ]);
        }

        return $result;
    }

    public function capture(PaymentRecord $payment): PaymentProviderResult
    {
        if (!$this->isConfigured()) {
            return $this->notConfigured();
        }

        if (!$payment->provider_reference) {
            return new PaymentProviderResult(false, 'No provider_reference to capture.');
        }

        $result = $this->client->post(
            "/payment_intents/{$payment->provider_reference}/capture",
            $this->builder->capture($payment)
        );

        if ($result->successful) {
            $payment->update(['status' => 'captured']);
        }

        return $result;
    }

    public function refund(PaymentRecord $payment, int|float|string $amount, string $reason): PaymentProviderResult
    {
        if (!$this->isConfigured()) {
            return $this->notConfigured();
        }

        return $this->client->post('/refunds', $this->builder->refund($payment, $amount));
    }

    public function parseWebhook(array $payload, array $headers = []): PaymentWebhookResult
    {
        // Signature verification: Stripe webhook secret from Admin module, then env fallback.
        $resolver = app(\App\Services\Providers\ProviderCredentialResolver::class);
        $bundle = $resolver->resolveSecrets('stripe', 'services.stripe.secret', 'stripe_secret');
        $secret = (is_array($bundle) ? ($bundle['webhook_secret'] ?? null) : null)
            ?? config('services.stripe.webhook_secret')
            ?? env('STRIPE_WEBHOOK_SECRET');
        $sigHeader = $headers['stripe-signature'] ?? $headers['Stripe-Signature'] ?? null;

        if ($secret && $sigHeader) {
            // Basic timestamp+signature check (no Stripe SDK needed)
            $parts = [];
            foreach (explode(',', $sigHeader) as $part) {
                [$k, $v] = explode('=', $part, 2);
                $parts[$k][] = $v;
            }
            $timestamp = $parts['t'][0] ?? null;
            $rawBody   = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $signed    = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);
            $valid     = in_array($signed, $parts['v1'] ?? [], true);

            if (!$valid) {
                Log::warning('Stripe webhook signature invalid');
                return new PaymentWebhookResult(false, 'rejected', null, ['reason' => 'invalid_signature']);
            }
        }

        $type = $payload['type'] ?? null;
        $id   = $payload['data']['object']['id'] ?? $payload['id'] ?? null;

        $status = match ($type) {
            'payment_intent.succeeded'            => 'captured',
            'payment_intent.amount_capturable_updated' => 'authorized',
            'payment_intent.payment_failed'       => 'failed',
            'charge.refunded'                     => 'refunded',
            default                               => 'unhandled',
        };

        return new PaymentWebhookResult(
            accepted: $status !== 'unhandled',
            status: $status,
            providerEventId: $id,
            metadata: ['stripe_event_type' => $type]
        );
    }

    private function notConfigured(): PaymentProviderResult
    {
        return new PaymentProviderResult(false, 'Stripe secret key is not configured in .env (STRIPE_SECRET).');
    }
}

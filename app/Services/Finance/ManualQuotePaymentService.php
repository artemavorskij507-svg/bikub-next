<?php

namespace App\Services\Finance;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentRecord;
use App\Models\User;
use App\Services\Finance\Providers\StripePaymentProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class ManualQuotePaymentService
{
    public function __construct(private PaymentNumberGenerator $numbers, private StripePaymentProvider $stripe) {}

    public function activeManualQuotePayment(Order $order): ?PaymentRecord
    {
        return $order->paymentRecords()->where('provider', 'stripe')->whereIn('status', ['intent_created', 'pending', 'reserved', 'paid', 'captured'])->latest('id')->first();
    }

    public function getReservationBlockers(Order $order, User $user): array
    {
        $order = $order->fresh(['priceQuotes', 'paymentRecords']);
        $quote = $order->priceQuotes()->latest('id')->first();
        $blockers = [];
        $orderStatus = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;
        $paymentStatus = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : (string) $order->payment_status;
        if ((int) $order->customer_id !== (int) $user->id) $blockers[] = 'This order is not linked to your customer account.';
        if (! $quote) $blockers[] = 'No prepared quote exists for this order.';
        elseif ($quote->status !== 'quote_accepted') $blockers[] = match ($quote->status) {
            'quote_prepared', 'quote_sent' => 'Quote is prepared but not accepted yet.',
            'quote_declined' => 'Quote was declined. Payment reservation is blocked.',
            default => 'Quote is not accepted for payment reservation.',
        };
        if ($quote && ! $quote->accepted_at) $blockers[] = 'Quote acceptance timestamp is missing.';
        if ($quote && (float) $quote->total <= 0) $blockers[] = 'Quote total must be positive before payment reservation.';
        if ($paymentStatus !== PaymentStatus::Pending->value) $blockers[] = 'Order is not waiting for payment reservation.';
        if (in_array($orderStatus, [OrderStatus::Cancelled->value, OrderStatus::Completed->value], true)) $blockers[] = 'Cancelled or completed orders cannot start payment reservation.';
        if (! $this->stripeIsTestMode()) $blockers[] = 'Stripe reservation is blocked because Stripe keys are not test-mode keys.';
        if (! $this->stripe->isConfigured()) $blockers[] = 'Card payment is not configured.';
        $active = $this->activeManualQuotePayment($order);
        if ($active && in_array($active->status, ['reserved', 'paid', 'captured'], true)) $blockers[] = 'A card reservation already exists for this order.';
        if ($active && $active->status === 'pending') $blockers[] = 'A card reservation is already pending verification.';
        return array_values(array_unique($blockers));
    }

    public function createOrReuseReservationIntent(Order $order, User $user): PaymentRecord
    {
        $order = $order->fresh(['priceQuotes', 'paymentRecords']);
        $existing = $this->activeManualQuotePayment($order);
        if ($existing && $existing->status === 'intent_created' && filled(data_get($existing->metadata, 'stripe_client_secret'))) return $existing;
        $blockers = $this->getReservationBlockers($order, $user);
        if ($blockers) throw ValidationException::withMessages(['payment' => implode(' ', $blockers)]);
        $quote = $order->priceQuotes()->latest('id')->firstOrFail();
        return DB::transaction(function () use ($order, $quote, $user) {
            $payment = PaymentRecord::create([
                'payment_number' => $this->numbers->payment(), 'order_id' => $order->id, 'customer_id' => $user->id,
                'provider' => 'stripe', 'status' => 'intent_created', 'currency' => strtolower($quote->currency ?: 'nok'),
                'amount' => $quote->total, 'idempotency_key' => hash('sha256', 'manual_quote_reservation:'.$order->id.':'.$quote->id),
                'requested_by_id' => $user->id,
                'metadata' => [
                    'source' => 'manual_quote_reservation', 'environment' => 'test', 'quote_id' => $quote->id,
                    'quote_number' => $quote->quote_number, 'quote_accepted_at' => optional($quote->accepted_at)->toIso8601String(),
                    'captured' => false, 'dispatched' => false,
                    'stripe_metadata' => [
                        'source' => 'manual_quote_reservation', 'environment' => 'test', 'quote_id' => (string) $quote->id,
                        'quote_number' => (string) $quote->quote_number, 'quote_accepted_at' => optional($quote->accepted_at)->toIso8601String(),
                        'order_number' => (string) $order->order_number, 'customer_id' => (string) $user->id,
                    ],
                ],
            ]);
            $result = $this->stripe->createPaymentIntent($payment);
            if (! $result->successful || ! $result->providerReference) throw ValidationException::withMessages(['payment' => $result->message ?: 'Card reservation could not be started.']);
            $order->events()->create(['actor_type' => User::class, 'actor_id' => $user->id, 'event_type' => 'manual_quote.payment_intent_created', 'payload' => ['payment_id' => $payment->id, 'payment_number' => $payment->payment_number, 'provider' => 'stripe', 'captured' => false, 'dispatched' => false], 'note' => 'Manual quote card reservation intent created. No capture or dispatch.', 'created_at' => now()]);
            return $payment->refresh();
        });
    }

    public function verifyReservation(Order $order, User $user, string $paymentIntentId): array
    {
        $order = $order->fresh(['paymentRecords']);
        if ((int) $order->customer_id !== (int) $user->id) throw ValidationException::withMessages(['payment' => 'This order is not linked to your customer account.']);
        $payment = $order->paymentRecords()->where('provider', 'stripe')->where('provider_reference', $paymentIntentId)->latest('id')->first();
        if (! $payment) throw ValidationException::withMessages(['payment' => 'Card reservation record was not found for this order.']);
        if (! $this->stripeIsTestMode()) throw ValidationException::withMessages(['payment' => 'Stripe verification is blocked because Stripe keys are not test-mode keys.']);
        $stripeSecret = (app(\App\Services\Providers\ProviderCredentialResolver::class)->resolveSecret('stripe', 'services.stripe.secret', 'stripe_secret') ?? config('services.stripe.secret'));
        $response = Http::withBasicAuth((string) $stripeSecret, '')->get('https://api.stripe.com/v1/payment_intents/'.$paymentIntentId);
        $body = $response->json();
        if (! $response->successful()) throw ValidationException::withMessages(['payment' => data_get($body, 'error.message', 'Card reservation verification failed.')]);
        $status = (string) data_get($body, 'status'); $captureMethod = (string) data_get($body, 'capture_method'); $amountCapturable = (int) data_get($body, 'amount_capturable', 0);
        if ($status !== 'requires_capture' || $captureMethod !== 'manual' || $amountCapturable <= 0) {
            $payment->update(['status' => $status === 'requires_payment_method' ? 'intent_created' : 'pending', 'metadata' => array_merge($payment->metadata ?? [], ['stripe_status' => $status, 'stripe_capture_method' => $captureMethod, 'amount_capturable' => $amountCapturable, 'last_verified_at' => now()->toIso8601String()])]);
            throw ValidationException::withMessages(['payment' => 'Card reservation is not confirmed yet. Please complete card confirmation first.']);
        }
        DB::transaction(function () use ($order, $payment, $user, $status, $captureMethod, $amountCapturable) {
            $payment->update(['status' => 'reserved', 'authorized_at' => now(), 'metadata' => array_merge($payment->metadata ?? [], ['stripe_status' => $status, 'stripe_capture_method' => $captureMethod, 'amount_capturable' => $amountCapturable, 'captured' => false, 'dispatched' => false, 'last_verified_at' => now()->toIso8601String()])]);
            $order->update(['payment_status' => PaymentStatus::Reserved]);
            $order->events()->create(['actor_type' => User::class, 'actor_id' => $user->id, 'event_type' => 'manual_quote.payment_reserved', 'from_status' => PaymentStatus::Pending->value, 'to_status' => PaymentStatus::Reserved->value, 'payload' => ['payment_id' => $payment->id, 'payment_number' => $payment->payment_number, 'provider' => 'stripe', 'provider_reference' => $payment->provider_reference, 'captured' => false, 'dispatched' => false], 'note' => 'Manual quote card reservation verified server-side. No capture or dispatch.', 'created_at' => now()]);
        });
        return ['ok' => true, 'payment_status' => 'reserved', 'order_payment_status' => 'reserved', 'captured' => false, 'dispatched' => false, 'message' => 'Card reservation confirmed. No money has been captured yet.'];
    }

    public function stripeIsTestMode(): bool
    {
        $resolver = app(\App\Services\Providers\ProviderCredentialResolver::class);
        $secret = (string) ($resolver->resolveSecret('stripe', 'services.stripe.secret', 'stripe_secret') ?? config('services.stripe.secret')); $key = (string) ($resolver->resolvePublic('stripe', 'services.stripe.key', 'stripe_secret') ?? config('services.stripe.key'));
        return (str_starts_with($secret, 'sk_test_') || str_starts_with($secret, 'rk_test_')) && str_starts_with($key, 'pk_test_');
    }
}

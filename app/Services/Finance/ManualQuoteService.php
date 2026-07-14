<?php

namespace App\Services\Finance;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\User;
use App\Services\Pricing\PriceQuoteNumberGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManualQuoteService
{
    public function __construct(private readonly PriceQuoteNumberGenerator $numbers) {}

    public function prepare(Order $order, User $actor, array $data): OrderPriceQuote
    {
        $order->loadMissing(['priceQuotes', 'paymentRecords']);

        $this->assertCanPrepare($order);

        $subtotal = round((float) ($data['subtotal'] ?? 0), 2);
        $fees = round((float) ($data['fees_total'] ?? 0), 2);
        $tax = round((float) ($data['tax_total'] ?? 0), 2);
        $total = round((float) ($data['total'] ?? ($subtotal + $fees + $tax)), 2);
        $currency = strtoupper((string) ($data['currency'] ?? 'NOK'));
        $customerNote = trim((string) ($data['customer_note'] ?? '')) ?: 'Manual quote prepared by BiKuBe dispatcher. Customer must accept before payment reservation.';
        $internalNote = trim((string) ($data['internal_note'] ?? '')) ?: null;

        if ($currency !== 'NOK') {
            throw ValidationException::withMessages(['currency' => 'Manual quote currency must be NOK.']);
        }

        if ($subtotal < 0 || $fees < 0 || $tax < 0 || $total <= 0) {
            throw ValidationException::withMessages(['total' => 'Manual quote total must be positive.']);
        }

        return DB::transaction(function () use ($order, $actor, $subtotal, $fees, $tax, $total, $currency, $customerNote, $internalNote, $data): OrderPriceQuote {
            $quote = $order->latestPriceQuote();

            if ($quote && in_array($quote->status, ['quote_accepted', 'quote_declined'], true)) {
                throw ValidationException::withMessages(['quote' => 'Accepted or declined quotes cannot be edited in this slice.']);
            }

            $breakdown = [
                ['code' => 'manual_service_price', 'label' => 'Manual service price', 'amount' => $subtotal],
            ];

            if ($fees > 0) {
                $breakdown[] = ['code' => 'manual_fees', 'label' => 'Manual fees', 'amount' => $fees];
            }

            if ($tax > 0) {
                $breakdown[] = ['code' => 'manual_tax', 'label' => 'Manual tax', 'amount' => $tax];
            }

            $payload = [
                'mode' => 'manual_quote_preparation',
                'customer_note' => $customerNote,
                'internal_note' => $internalNote,
                'included' => trim((string) ($data['included'] ?? '')) ?: null,
                'excluded' => trim((string) ($data['excluded'] ?? '')) ?: null,
                'prepared_by_id' => $actor->id,
                'prepared_at' => now()->toIso8601String(),
                'payment_truth' => 'Payment is not reserved. Customer acceptance and payment reservation are separate later steps.',
            ];

            $attributes = [
                'status' => 'quote_prepared',
                'currency' => $currency,
                'subtotal' => $subtotal,
                'fees_total' => $fees,
                'discounts_total' => 0,
                'tax_total' => $tax,
                'total' => $total,
                'breakdown' => $breakdown,
                'calculation_inputs' => array_filter($payload, fn ($value) => $value !== null && $value !== ''),
                'expires_at' => $data['expires_at'] ?? null,
                'accepted_at' => null,
            ];

            if ($quote && in_array($quote->status, ['manual_review_required', 'quote_prepared', 'quote_sent', 'estimated'], true)) {
                $quote->update($attributes);
            } else {
                $quote = $order->priceQuotes()->create([
                    ...$attributes,
                    'quote_number' => $this->numbers->generate(),
                ]);
            }

            app(\App\Services\Rewards\RewardReferralBenefitService::class)->applyToQuote($order, $quote);
            $quote->refresh();

            $fromStatus = $order->payment_status->value;
            $order->update([
                'estimated_total' => $quote->total,
                'payment_status' => PaymentStatus::NotRequired,
            ]);

            $order->events()->create([
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'event_type' => 'manual_quote.prepared',
                'from_status' => $fromStatus,
                'to_status' => PaymentStatus::NotRequired->value,
                'payload' => [
                    'quote_id' => $quote->id,
                    'quote_number' => $quote->quote_number,
                    'total' => $total,
                    'currency' => $currency,
                    'customer_note' => $customerNote,
                    'payment_mutation' => 'none',
                ],
                'note' => $internalNote,
                'created_at' => now(),
            ]);

            DB::afterCommit(function () use ($order, $quote): void {
                $customer = $order->customer;
                if (! $customer) return;
                $customer->notify(new \App\Notifications\Orders\QuoteReady($order));
                app(\App\Services\Messaging\CustomerTransactionalMessaging::class)->dispatch(
                    $customer,
                    'quote_ready',
                    ['order_number' => $order->order_number, 'url' => '/account/orders/'.$order->id],
                    false,
                    false,
                    'quote-ready:'.$quote->id,
                );
            });

            return $quote->refresh();
        });
    }

    public function accept(Order $order, User $actor): OrderPriceQuote
    {
        $order->loadMissing(['priceQuotes', 'paymentRecords']);
        $quote = $this->assertCanCustomerDecide($order, accepting: true);

        return DB::transaction(function () use ($order, $actor, $quote): OrderPriceQuote {
            $quote->update([
                'status' => 'quote_accepted',
                'accepted_at' => now(),
            ]);

            $fromStatus = $order->payment_status->value;
            $order->update(['payment_status' => PaymentStatus::Pending]);

            $order->events()->create([
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'event_type' => 'manual_quote.accepted',
                'from_status' => $fromStatus,
                'to_status' => PaymentStatus::Pending->value,
                'payload' => [
                    'quote_id' => $quote->id,
                    'quote_number' => $quote->quote_number,
                    'total' => (float) $quote->total,
                    'currency' => $quote->currency,
                    'payment_mutation' => 'none',
                    'next_step' => 'awaiting_payment_reservation',
                ],
                'note' => 'Customer accepted manual quote. Payment reservation is a separate next step.',
                'created_at' => now(),
            ]);

            return $quote->refresh();
        });
    }

    public function decline(Order $order, User $actor, ?string $reason = null): OrderPriceQuote
    {
        $order->loadMissing(['priceQuotes', 'paymentRecords']);
        $quote = $this->assertCanCustomerDecide($order, accepting: false);
        $reason = trim((string) $reason) ?: null;

        return DB::transaction(function () use ($order, $actor, $quote, $reason): OrderPriceQuote {
            $inputs = $quote->calculation_inputs ?? [];
            $inputs['declined_by_id'] = $actor->id;
            $inputs['declined_at'] = now()->toIso8601String();
            if ($reason) {
                $inputs['customer_decline_reason'] = $reason;
            }

            $quote->update([
                'status' => 'quote_declined',
                'calculation_inputs' => $inputs,
            ]);

            $order->events()->create([
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'event_type' => 'manual_quote.declined',
                'from_status' => $order->payment_status->value,
                'to_status' => PaymentStatus::NotRequired->value,
                'payload' => [
                    'quote_id' => $quote->id,
                    'quote_number' => $quote->quote_number,
                    'reason' => $reason,
                    'payment_mutation' => 'none',
                ],
                'note' => $reason,
                'created_at' => now(),
            ]);

            return $quote->refresh();
        });
    }

    private function assertCanCustomerDecide(Order $order, bool $accepting): OrderPriceQuote
    {
        $quote = $order->latestPriceQuote();

        if (! $quote || ! in_array($quote->status, ['quote_prepared', 'quote_sent'], true)) {
            throw ValidationException::withMessages(['quote' => 'Only prepared manual quotes can be accepted or declined.']);
        }

        if ($accepting && ((float) $quote->total <= 0 || $quote->accepted_at !== null)) {
            throw ValidationException::withMessages(['quote' => 'Quote cannot be accepted.']);
        }

        if ($quote->accepted_at !== null || $quote->status === 'quote_accepted') {
            throw ValidationException::withMessages(['quote' => 'Quote has already been accepted.']);
        }

        if ($quote->expires_at && $quote->expires_at->isPast()) {
            throw ValidationException::withMessages(['quote' => 'This manual quote has expired.']);
        }

        if (in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Completed], true)) {
            throw ValidationException::withMessages(['order' => 'Cancelled or completed orders cannot change quote decisions.']);
        }

        if ($accepting && $order->payment_status !== PaymentStatus::NotRequired) {
            throw ValidationException::withMessages(['payment' => 'Quote can only be accepted before payment reservation starts.']);
        }

        if ($order->paymentRecords()->whereIn('status', ['reserved', 'paid', 'captured'])->exists()) {
            throw ValidationException::withMessages(['payment' => 'A reserved or paid payment record already exists.']);
        }

        return $quote;
    }

    public function assertCanPrepare(Order $order): void
    {
        $latestQuote = $order->latestPriceQuote();
        $intake = $order->metadata['intake'] ?? [];
        $isManualQuote = $order->source === 'public_manual_quote'
            || (bool) ($intake['quote_type'] ?? false)
            || $latestQuote?->status === 'manual_review_required';

        if (! $isManualQuote) {
            throw ValidationException::withMessages(['order' => 'Manual quote preparation is only available for manual quote orders.']);
        }

        if (in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Completed], true)) {
            throw ValidationException::withMessages(['order' => 'Cancelled or completed orders cannot receive a prepared manual quote.']);
        }

        if ($latestQuote && in_array($latestQuote->status, ['quote_accepted', 'quote_declined'], true)) {
            throw ValidationException::withMessages(['quote' => 'Accepted or declined quotes cannot be edited in this slice.']);
        }

        if ($order->paymentRecords()->whereIn('status', ['reserved', 'paid', 'captured'])->exists()) {
            throw ValidationException::withMessages(['payment' => 'A reserved or paid payment record already exists. Manual quote preparation is blocked.']);
        }
    }
}

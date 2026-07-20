<?php

namespace App\Services\Finance;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\OrderPriceQuoteVersion;
use App\Models\User;
use App\Services\Pricing\PriceQuoteNumberGenerator;
use App\Services\Finance\CanonicalQuoteChargeAllocator;
use App\Services\Finance\DecimalOreConverter;
use App\Services\Finance\QuoteTotalReconciler;
use App\Services\Finance\SnapshotDomainException;
use App\Services\Finance\AcceptedQuoteAllocationSnapshotService;
use App\Services\Rewards\RewardReferralBenefitService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManualQuoteService
{
    public function __construct(
        private readonly PriceQuoteNumberGenerator $numbers,
        private readonly CanonicalQuoteChargeAllocator $allocator,
        private readonly DecimalOreConverter $decimal,
        private readonly QuoteTotalReconciler $reconciler,
        private readonly AcceptedQuoteAllocationSnapshotService $snapshots,
    ) {}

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
        $changeReason = trim((string) ($data['change_reason'] ?? '')) ?: null;

        if ($currency !== 'NOK') {
            throw ValidationException::withMessages(['currency' => 'Manual quote currency must be NOK.']);
        }

        // ---- Explicit trusted canonical allocation (supported V1 path) ----
        // Ownership is NEVER inferred from the free-form subtotal/fees/tax totals
        // or from arbitrary breakdown labels. A supported quote must carry
        // explicit, server-validated canonical charge lines.
        $rawCanonical = $data['canonical_lines'] ?? null;
        $canonicalAllocation = null;
        $canonicalVersion = null;

        if ($rawCanonical !== null) {
            if (! is_array($rawCanonical) || $rawCanonical === []) {
                throw ValidationException::withMessages(['canonical_lines' => 'Explicit canonical charge lines are required for supported quotes.']);
            }
            try {
                $allocation = $this->allocator->resolve($rawCanonical);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['canonical_lines' => 'Invalid canonical allocation: ' . $e->getMessage()]);
            }
            if ($allocation->calculation_version === '') {
                throw ValidationException::withMessages(['canonical_lines' => 'canonical_lines must carry an explicit calculation_version']);
            }

            // Derive and reconcile against optionally supplied display totals.
            $subtotal = round((float) ($data['subtotal'] ?? 0), 2);
            $fees = round((float) ($data['fees_total'] ?? 0), 2);
            $tax = round((float) ($data['tax_total'] ?? 0), 2);
            $total = round((float) ($data['total'] ?? 0), 2);

            $quoteOre = [
                'subtotal' => $this->decimal->toOre((string) $subtotal),
                'fees' => $this->decimal->toOre((string) $fees),
                'discounts' => $this->decimal->toOre('0'),
                'tax' => $this->decimal->toOre((string) $tax),
                'total' => $this->decimal->toOre((string) $total),
            ];
            try {
                $this->reconciler->reconcileCanonicalConsistency($quoteOre, $allocation);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['canonical_lines' => 'Canonical allocation does not reconcile with quote totals: ' . $e->getMessage()]);
            }

            // Net canonical amount must equal the quote total as a positive magnitude.
            if ($allocation->eligible_bikube_owned_amount_ore < 0) {
                throw ValidationException::withMessages(['canonical_lines' => 'canonical allocation net total cannot be negative']);
            }

            $canonicalAllocation = [
                'lines' => $allocation->canonical_lines,
                'gross_bikube_eligible_ore' => $allocation->gross_bikube_eligible_ore,
                'internal_discount_ore' => $allocation->internal_discount_ore,
                'points_redemption_ore' => $allocation->points_redemption_ore,
                'eligible_bikube_owned_amount_ore' => $allocation->eligible_bikube_owned_amount_ore,
                'included_line_codes' => $allocation->included_line_codes,
                'excluded_line_codes' => $allocation->excluded_line_codes,
                'calculation_version' => $allocation->calculation_version,
            ];
            $canonicalVersion = $allocation->calculation_version;

            // Display breakdown is GENERATED from canonical lines (never the reverse).
            $breakdown = $this->buildBreakdownFromCanonical($allocation->canonical_lines);
        } else {
            // Legacy/unsupported path: keep historical behavior, canonical stays null.
            // Existing UI passes only subtotal/fees/tax/total — not typed lines — so it
            // remains untyped and fails closed at acceptance (canonical_allocation_missing).
            $subtotal = round((float) ($data['subtotal'] ?? 0), 2);
            $fees = round((float) ($data['fees_total'] ?? 0), 2);
            $tax = round((float) ($data['tax_total'] ?? 0), 2);
            $total = round((float) ($data['total'] ?? ($subtotal + $fees + $tax)), 2);

            if ($subtotal < 0 || $fees < 0 || $tax < 0 || $total <= 0) {
                throw ValidationException::withMessages(['total' => 'Manual quote total must be positive.']);
            }

            $breakdown = [];
            if ($subtotal > 0) {
                $breakdown[] = ['code' => 'manual_service_price', 'label' => 'Manual service price', 'amount' => $subtotal];
            }
            if ($fees > 0) {
                $breakdown[] = ['code' => 'manual_fees', 'label' => 'Manual fees', 'amount' => $fees];
            }
            if ($tax > 0) {
                $breakdown[] = ['code' => 'manual_tax', 'label' => 'Manual tax', 'amount' => $tax];
            }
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
            'canonical_allocation' => $canonicalAllocation,
            'canonical_allocation_version' => $canonicalVersion,
            'expires_at' => ($data['expires_at'] ?? null) ?: null,
            'accepted_at' => null,
        ];

        return DB::transaction(function () use ($order, $actor, $subtotal, $fees, $tax, $total, $currency, $customerNote, $internalNote, $changeReason, $data, $canonicalAllocation, $canonicalVersion, $breakdown, $attributes): OrderPriceQuote {
            $quote = $order->latestPriceQuote();

            if ($quote && in_array($quote->status, ['quote_accepted', 'quote_declined'], true)) {
                throw ValidationException::withMessages(['quote' => 'Accepted or declined quotes cannot be edited in this slice.']);
            }

            $isRevision = $quote && in_array($quote->status, ['manual_review_required', 'quote_prepared', 'quote_sent', 'estimated'], true);

            if ($isRevision) {
                // Snapshot the quote's current (pre-revision) state before
                // overwriting it, so history is never silently lost. This is
                // additive only - order_price_quotes itself keeps behaving
                // exactly as it did before this stage for every other reader.
                $this->snapshotVersion($quote, $actor, $changeReason);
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
                'event_type' => $isRevision ? 'manual_quote.revised' : 'manual_quote.prepared',
                'from_status' => $fromStatus,
                'to_status' => PaymentStatus::NotRequired->value,
                'payload' => [
                    'quote_id' => $quote->id,
                    'quote_number' => $quote->quote_number,
                    'total' => $total,
                    'currency' => $currency,
                    'customer_note' => $customerNote,
                    'change_reason' => $changeReason,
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

    /**
     * Saves an immutable snapshot of a quote's current attributes before a
     * revision overwrites them - the only way "compare version 1 vs version
     * 2" can work honestly, since prepare() otherwise updates the live row
     * in place.
     */
    private function snapshotVersion(OrderPriceQuote $quote, User $actor, ?string $reason): void
    {
        $nextVersion = (int) (OrderPriceQuoteVersion::where('order_price_quote_id', $quote->id)->max('version_number') ?? 0) + 1;

        OrderPriceQuoteVersion::create([
            'order_price_quote_id' => $quote->id,
            'order_id' => $quote->order_id,
            'version_number' => $nextVersion,
            'snapshot' => $quote->only([
                'status', 'currency', 'subtotal', 'fees_total', 'discounts_total',
                'tax_total', 'total', 'breakdown', 'calculation_inputs', 'expires_at',
            ]),
            'change_reason' => $reason,
            'created_by_id' => $actor->id,
            'created_at' => now(),
        ]);
    }

    /**
     * Admin action: ask the customer for missing information needed to
     * finish pricing their manual quote. Deliberately does not touch quote
     * status or price - this is a communication action, not a pricing
     * decision, and does not accept/decline on the customer's behalf.
     */
    public function requestCustomerInformation(Order $order, User $actor, string $question, ?string $category = null, ?string $internalNote = null): void
    {
        $this->assertCanPrepare($order);

        DB::transaction(function () use ($order, $actor, $question, $category, $internalNote): void {
            $order->events()->create([
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'event_type' => 'manual_quote.information_requested',
                'payload' => [
                    'question' => $question,
                    'category' => $category,
                    'payment_mutation' => 'none',
                ],
                'note' => $internalNote,
                'created_at' => now(),
            ]);

            DB::afterCommit(function () use ($order, $question): void {
                $customer = $order->customer;
                if (! $customer) return;
                $customer->notify(new \App\Notifications\Orders\QuoteInformationRequested($order, $question));
            });
        });
    }

    /**
     * Admin action: resend the existing quote-ready notification without
     * changing the quote's status or price. Guarded by a cooldown and an
     * idempotency key on the underlying notification dispatch so repeated
     * clicks can't spam the customer or duplicate a delivery-log entry.
     */
    public function resendQuoteNotification(Order $order, User $actor): void
    {
        $quote = $order->latestPriceQuote();

        if (! $quote || ! in_array($quote->status, ['quote_prepared', 'quote_sent'], true)) {
            throw ValidationException::withMessages(['quote' => 'Only a prepared, undecided quote can be resent.']);
        }

        $lastSent = $order->events()
            ->whereIn('event_type', ['manual_quote.prepared', 'manual_quote.revised', 'manual_quote.resent'])
            ->latest('created_at')
            ->first();

        if ($lastSent && $lastSent->created_at->gt(now()->subMinutes(5))) {
            throw ValidationException::withMessages(['quote' => 'This quote was already sent in the last 5 minutes. Please wait before resending.']);
        }

        DB::transaction(function () use ($order, $actor, $quote): void {
            $order->events()->create([
                'actor_type' => User::class,
                'actor_id' => $actor->id,
                'event_type' => 'manual_quote.resent',
                'payload' => [
                    'quote_id' => $quote->id,
                    'quote_number' => $quote->quote_number,
                    'payment_mutation' => 'none',
                ],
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
                    'quote-ready-resend:'.$quote->id.':'.now()->format('YmdHi'),
                );
            });
        });
    }

    public function accept(Order $order, User $actor): OrderPriceQuote
    {
        $order->loadMissing(['priceQuotes', 'paymentRecords']);

        return DB::transaction(function () use ($order, $actor): OrderPriceQuote {
            // Lock the order row for the whole acceptance to serialize concurrent calls.
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);

            if (in_array($lockedOrder->status, [OrderStatus::Cancelled, OrderStatus::Completed], true)) {
                throw ValidationException::withMessages(['order' => 'Cancelled or completed orders cannot change quote decisions.']);
            }

            $quote = OrderPriceQuote::lockForUpdate()
                ->where('order_id', $lockedOrder->id)
                ->orderByDesc('created_at')
                ->first();

            if (! $quote) {
                throw ValidationException::withMessages(['quote' => 'No price quote exists for this order.']);
            }
            if ((int) $quote->order_id !== (int) $lockedOrder->id) {
                throw ValidationException::withMessages(['quote' => 'Quote does not belong to this order.']);
            }

            // Fail-closed: a trusted typed canonical allocation is mandatory before acceptance.
            $this->assertCanonicalAllocationRequired($quote);

            $canonicalLines = $quote->canonical_allocation['lines'];

            $alreadyAccepted = $quote->status === 'quote_accepted' && $quote->accepted_at !== null;

            if ($alreadyAccepted) {
                // Idempotent retry: re-validate canonical and ensure exactly one snapshot
                // exists (returns the existing snapshot when identity + checksum match).
                // No mutation of accepted_at / accepted_by, no duplicate event. The order
                // payment gate below is intentionally skipped because the quote is already
                // accepted; re-acceptance only re-confirms the immutable snapshot.
                $this->createAcceptedSnapshot($lockedOrder, $quote, $actor, $canonicalLines);

                return $quote->refresh();
            }

            if ($lockedOrder->payment_status !== PaymentStatus::NotRequired) {
                throw ValidationException::withMessages(['payment' => 'Quote can only be accepted before payment reservation starts.']);
            }
            if ($lockedOrder->paymentRecords()->whereIn('status', ['reserved', 'paid', 'captured'])->exists()) {
                throw ValidationException::withMessages(['payment' => 'A reserved or paid payment record already exists.']);
            }
            if (! in_array($quote->status, ['quote_prepared', 'quote_sent'], true)) {
                throw ValidationException::withMessages(['quote' => 'Only prepared manual quotes can be accepted.']);
            }
            if ((float) $quote->total <= 0) {
                throw ValidationException::withMessages(['quote' => 'Quote cannot be accepted.']);
            }
            if ($quote->accepted_at !== null || $quote->status === 'quote_accepted') {
                throw ValidationException::withMessages(['quote' => 'Quote has already been accepted.']);
            }
            if ($quote->expires_at && $quote->expires_at->isPast()) {
                throw ValidationException::withMessages(['quote' => 'This manual quote has expired.']);
            }

            $fromStatus = $lockedOrder->payment_status->value;

            // Persist acceptance state inside the same transaction as the snapshot.
            $quote->update([
                'status' => 'quote_accepted',
                'accepted_at' => now(),
                'accepted_by_user_id' => $actor->id,
            ]);
            $lockedOrder->update(['payment_status' => PaymentStatus::Pending]);

            // Atomic snapshot creation. If this throws (validation, reconciliation,
            // persistence or duplicate-content conflict), the whole transaction rolls
            // back: quote status / accepted_at / accepted_by all revert, and no snapshot
            // row survives. Side effects below are deferred until after commit.
            $this->createAcceptedSnapshot($lockedOrder, $quote->refresh(), $actor, $canonicalLines);

            DB::afterCommit(function () use ($lockedOrder, $quote, $actor, $fromStatus): void {
                $lockedOrder->events()->create([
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
                        'canonical_snapshot_created' => true,
                    ],
                    'note' => 'Customer accepted manual quote. Payment reservation is a separate next step. Accepted allocation snapshot persisted.',
                    'created_at' => now(),
                ]);
            });

            return $quote->refresh();
        });
    }

    /**
     * Fail-closed canonical requirement: a trusted typed allocation must be present
     * with a version and reconcile through the allocator. Free-form breakdown or
     * arbitrary totals are never used. Throws a stable, user-safe validation error
     * with the reason "canonical_allocation_missing" when unsupported.
     */
    private function assertCanonicalAllocationRequired(OrderPriceQuote $quote): void
    {
        $allocation = $quote->canonical_allocation;

        if (! is_array($allocation) || empty($allocation)) {
            throw ValidationException::withMessages(['quote' => 'This quote cannot be accepted because it is missing the trusted canonical allocation.']);
        }
        if (empty($allocation['lines']) || ! is_array($allocation['lines'])) {
            throw ValidationException::withMessages(['quote' => 'This quote cannot be accepted because its canonical allocation has no typed lines.']);
        }
        if (empty($allocation['canonical_allocation_version'] ?? $allocation['calculation_version'] ?? $quote->canonical_allocation_version)) {
            throw ValidationException::withMessages(['quote' => 'This quote cannot be accepted because its canonical allocation version is missing.']);
        }

        try {
            $this->allocator->resolve($allocation['lines']);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['quote' => 'This quote cannot be accepted: its canonical allocation no longer reconciles with the quote totals.']);
        }
    }

    /**
     * Persists the immutable accepted-allocation snapshot for a quote that is
     * already in the accepted state. Canonical lines are read ONLY from the
     * trusted persisted quote.canonical_allocation.lines; no caller-supplied
     * checksum, eligible total or converted totals are accepted.
     *
     * Known domain failures are mapped to a single user-safe ValidationException
     * with a stable error key. Unexpected exceptions are re-thrown so real
     * defects remain observable.
     */
    private function createAcceptedSnapshot(Order $order, OrderPriceQuote $quote, User $actor, array $canonicalLines): OrderPriceQuoteAllocationSnapshot
    {
        try {
            return $this->snapshots->create($order, $quote, $actor, $canonicalLines, 'manual_quote_acceptance');
        } catch (SnapshotDomainException $e) {
            throw ValidationException::withMessages(['quote' => $this->snapshotFailureMessage($e->reasonCode)]);
        } catch (\InvalidArgumentException $e) {
            // Reconciler / allocator domain failure (e.g. total divergence, malformed line).
            throw ValidationException::withMessages(['quote' => $this->snapshotFailureMessage('reconciliation_failed')]);
        }
    }

    private function snapshotFailureMessage(string $reason): string
    {
        return match ($reason) {
            'canonical_allocation_missing' => 'This quote cannot be accepted because it is missing the trusted canonical allocation.',
            'quote_order_mismatch' => 'This quote does not belong to the referenced order.',
            'quote_not_accepted' => 'This quote is not in an accepted state.',
            'quote_version_mismatch' => 'This quote version does not match the accepted state.',
            'duplicate_content_conflict' => 'This quote has already been accepted with different allocation content and cannot be re-accepted.',
            'snapshot_checksum_invalid' => 'The accepted allocation snapshot failed integrity verification.',
            'reconciliation_failed' => 'This quote cannot be accepted: its allocation no longer reconciles with the quote totals.',
            'accepted_by_invalid' => 'The accepting user could not be verified.',
            'snapshot_persist_failed' => 'The accepted allocation snapshot could not be persisted.',
            default => 'This quote cannot be accepted due to an allocation integrity problem.',
        };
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

    /**
     * Generate the display breakdown from trusted canonical lines.
     *
     * This is a one-way derivation: canonical lines are the source of truth,
     * the free-form breakdown is only for UI compatibility and is NEVER used
     * as the reverse-mapping source for canonical allocation.
     *
     * @param array<int,array<string,mixed>> $canonicalLines
     * @return array<int,array<string,mixed>>
     */
    private function buildBreakdownFromCanonical(array $canonicalLines): array
    {
        $breakdown = [];
        foreach ($canonicalLines as $line) {
            $breakdown[] = [
                'code' => $line['code'],
                'label' => $line['label'],
                'amount' => ($line['amount_ore'] ?? 0) / 100,
                'category' => $line['category'],
            ];
        }
        return $breakdown;
    }
}

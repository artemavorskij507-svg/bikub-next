<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\OrderPriceQuoteVersion;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Creates and resolves immutable accepted-quote allocation snapshots.
 *
 * V1 behavior:
 *  - snapshot rows are created ONLY through create() (explicit, transactional);
 *  - canonical lines are supplied by the caller (trusted pricing engine output),
 *    converted via DecimalOreConverter, allocated via CanonicalQuoteChargeAllocator,
 *    reconciled against accepted quote totals via QuoteTotalReconciler, and checksummed
 *    via QuoteAllocationChecksumBuilder;
 *  - no caller-supplied eligible total, checksum, or converted quote totals are accepted;
 *  - quote version identity is persisted explicitly (DB id, or null when no exact
 *    accepted-state version exists) — pre-revision versions are never fabricated;
 *  - resolver verifies the persisted checksum by rebuilding it from stored contents and
 *    fails closed on any identity/checksum mismatch or missing snapshot.
 */
final class AcceptedQuoteAllocationSnapshotService
{
    private const ACCEPTED_STATUS = 'quote_accepted';

    public function __construct(
        private readonly DecimalOreConverter $decimal,
        private readonly CanonicalQuoteChargeAllocator $allocator,
        private readonly QuoteTotalReconciler $reconciler,
        private readonly QuoteAllocationChecksumBuilder $checksumBuilder,
    ) {}

    /**
     * Idempotent, transactional creation of exactly one immutable snapshot.
     *
     * @param array<int,array<string,mixed>> $canonicalLines
     * @param array<string,mixed> $metadata
     */
    public function create(
        Order $order,
        OrderPriceQuote $quote,
        User $acceptedBy,
        array $canonicalLines,
        string $source,
        array $metadata = [],
        ?OrderPriceQuoteVersion $quoteVersion = null,
    ): OrderPriceQuoteAllocationSnapshot {
        return DB::transaction(function () use ($order, $quote, $acceptedBy, $canonicalLines, $source, $metadata, $quoteVersion) {
            // Lock order row and re-query/lock quote row inside the transaction.
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            $lockedQuote = OrderPriceQuote::lockForUpdate()->findOrFail($quote->id);

            if ((int) $lockedQuote->order_id !== (int) $lockedOrder->id) {
                throw SnapshotDomainException::of('quote_order_mismatch', 'quote does not belong to order');
            }

            if ($lockedQuote->status !== self::ACCEPTED_STATUS) {
                throw SnapshotDomainException::of('quote_not_accepted', 'status=' . (string) $lockedQuote->status);
            }

            if ($lockedQuote->accepted_at === null) {
                throw SnapshotDomainException::of('accepted_at_missing', 'quote.accepted_at is null');
            }

            if ($quoteVersion !== null) {
                if ((int) $quoteVersion->order_price_quote_id !== (int) $lockedQuote->id) {
                    throw SnapshotDomainException::of('quote_version_mismatch', 'version.order_price_quote_id != quote.id');
                }
                if ((int) $quoteVersion->order_id !== (int) $lockedOrder->id) {
                    throw SnapshotDomainException::of('quote_version_mismatch', 'version.order_id != order.id');
                }
            }

            // Accepted-by user must be a valid user record for this flow.
            if (! User::whereKey($acceptedBy->id)->exists()) {
                throw SnapshotDomainException::of('accepted_by_invalid', 'user not found');
            }

            $allocation = $this->allocator->resolve($canonicalLines);

            $quoteOre = [
                'subtotal' => $this->decimal->toOre($lockedQuote->subtotal),
                'fees' => $this->decimal->toOre($lockedQuote->fees_total),
                'discounts' => $this->decimal->toOre($lockedQuote->discounts_total),
                'tax' => $this->decimal->toOre($lockedQuote->tax_total),
                'total' => $this->decimal->toOre($lockedQuote->total),
            ];

            $this->reconciler->reconcileCanonicalConsistency($quoteOre, $allocation);

            $versionIdentity = $quoteVersion?->id; // explicit id or null

            $checksum = $this->checksumBuilder->build([
                'order_id' => $lockedOrder->id,
                'quote_id' => $lockedQuote->id,
                'quote_version_identity' => $versionIdentity,
                'accepted_at' => $lockedQuote->accepted_at,
                'calculation_version' => $allocation->calculation_version,
                'canonical_lines' => $this->canonicalLinesForChecksum($allocation),
                'gross_eligible_ore' => $allocation->gross_bikube_eligible_ore,
                'discount_ore' => $allocation->internal_discount_ore,
                'points_redemption_ore' => $allocation->points_redemption_ore,
                'final_eligible_ore' => $allocation->eligible_bikube_owned_amount_ore,
                'quote_subtotal_ore' => $quoteOre['subtotal'],
                'quote_fees_ore' => $quoteOre['fees'],
                'quote_discounts_ore' => $quoteOre['discounts'],
                'quote_tax_ore' => $quoteOre['tax'],
                'quote_total_ore' => $quoteOre['total'],
                'source' => $source,
                'metadata' => $metadata,
            ]);

            // Idempotency: return existing if identity + checksum match.
            $existing = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $lockedQuote->id)->first();
            if ($existing !== null) {
                $expected = [
                    'order_id' => $lockedOrder->id,
                    'quote_id' => $lockedQuote->id,
                    'quote_version_identity' => $versionIdentity,
                    'accepted_at' => $lockedQuote->accepted_at,
                    'calculation_version' => $allocation->calculation_version,
                    'canonical_lines' => $this->canonicalLinesForChecksum($allocation),
                    'gross_eligible_ore' => $allocation->gross_bikube_eligible_ore,
                    'discount_ore' => $allocation->internal_discount_ore,
                    'points_redemption_ore' => $allocation->points_redemption_ore,
                    'final_eligible_ore' => $allocation->eligible_bikube_owned_amount_ore,
                    'quote_subtotal_ore' => $quoteOre['subtotal'],
                    'quote_fees_ore' => $quoteOre['fees'],
                    'quote_discounts_ore' => $quoteOre['discounts'],
                    'quote_tax_ore' => $quoteOre['tax'],
                    'quote_total_ore' => $quoteOre['total'],
                    'source' => $source,
                    'metadata' => $metadata,
                ];
                if (
                    (int) $existing->order_id === (int) $lockedOrder->id
                    && (int) $existing->order_price_quote_id === (int) $lockedQuote->id
                    && $existing->checksum === $checksum
                    && $existing->accepted_at?->equalTo($lockedQuote->accepted_at) === true
                    && $existing->calculation_version === $allocation->calculation_version
                    && $existing->source === $source
                    && $this->metadataEqual($existing->metadata ?? [], $metadata)
                    && $this->canonicalLinesEqual($existing->canonical_lines ?? [], $expected['canonical_lines'])
                ) {
                    return $existing;
                }
                throw SnapshotDomainException::of(
                    'duplicate_content_conflict',
                    'existing checksum=' . $existing->checksum . ';expected=' . $checksum
                );
            }

            try {
                return OrderPriceQuoteAllocationSnapshot::create([
                    'uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'order_id' => $lockedOrder->id,
                    'order_price_quote_id' => $lockedQuote->id,
                    'order_price_quote_version_id' => $versionIdentity,
                    'accepted_by_user_id' => $acceptedBy->id,
                    'accepted_at' => $lockedQuote->accepted_at,
                    'calculation_version' => $allocation->calculation_version,
                    'canonical_lines' => $allocation->canonical_lines,
                    'gross_bikube_eligible_ore' => $allocation->gross_bikube_eligible_ore,
                    'internal_discount_ore' => $allocation->internal_discount_ore,
                    'points_redemption_ore' => $allocation->points_redemption_ore,
                    'eligible_bikube_owned_amount_ore' => $allocation->eligible_bikube_owned_amount_ore,
                    'quote_subtotal_ore' => $quoteOre['subtotal'],
                    'quote_fees_ore' => $quoteOre['fees'],
                    'quote_discounts_ore' => $quoteOre['discounts'],
                    'quote_tax_ore' => $quoteOre['tax'],
                    'quote_total_ore' => $quoteOre['total'],
                    'checksum' => $checksum,
                    'source' => $source,
                    'metadata' => $metadata,
                ]);
            } catch (QueryException $e) {
                // Unique-violation due to a concurrent identical creation: read back the winner.
                if ($this->isUniqueViolation($e)) {
                    $winner = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $lockedQuote->id)->first();
                    if ($winner !== null) {
                        return $winner;
                    }
                }
                throw SnapshotDomainException::of('snapshot_persist_failed', $e->getMessage());
            }
        });
    }

    /**
     * Trusted resolver: returns the persisted snapshot only after verifying
     * order/quote identity and rebuilding the checksum from stored contents.
     *
     * @return array{ok:true,snapshot:OrderPriceQuoteAllocationSnapshot}|array{ok:false,reason:string}
     */
    public function resolveTrustedForAcceptedQuote(Order $order, OrderPriceQuote $quote): array
    {
        if ((int) $quote->order_id !== (int) $order->id) {
            return ['ok' => false, 'reason' => 'quote_order_mismatch'];
        }
        if ($quote->status !== self::ACCEPTED_STATUS) {
            return ['ok' => false, 'reason' => 'quote_not_accepted'];
        }
        if ($quote->accepted_at === null) {
            return ['ok' => false, 'reason' => 'quote_not_accepted'];
        }

        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)
            ->first();

        if ($snapshot === null) {
            return ['ok' => false, 'reason' => 'trusted_snapshot_missing'];
        }

        // Identity mismatch (defensive; DB constraints already guard these).
        if ((int) $snapshot->order_id !== (int) $order->id || (int) $snapshot->order_price_quote_id !== (int) $quote->id) {
            return ['ok' => false, 'reason' => 'snapshot_identity_mismatch'];
        }

        // Rebuild checksum from persisted contents; reject any divergence.
        $rebuilt = $this->checksumBuilder->build([
            'order_id' => $snapshot->order_id,
            'quote_id' => $snapshot->order_price_quote_id,
            'quote_version_identity' => $snapshot->order_price_quote_version_id,
            'accepted_at' => $snapshot->accepted_at,
            'calculation_version' => $snapshot->calculation_version,
            'canonical_lines' => $snapshot->canonical_lines,
            'gross_eligible_ore' => $snapshot->gross_bikube_eligible_ore,
            'discount_ore' => $snapshot->internal_discount_ore,
            'points_redemption_ore' => $snapshot->points_redemption_ore,
            'final_eligible_ore' => $snapshot->eligible_bikube_owned_amount_ore,
            'quote_subtotal_ore' => $snapshot->quote_subtotal_ore,
            'quote_fees_ore' => $snapshot->quote_fees_ore,
            'quote_discounts_ore' => $snapshot->quote_discounts_ore,
            'quote_tax_ore' => $snapshot->quote_tax_ore,
            'quote_total_ore' => $snapshot->quote_total_ore,
            'source' => $snapshot->source,
            'metadata' => $snapshot->metadata ?? [],
        ]);

        if (! hash_equals($snapshot->checksum, $rebuilt)) {
            return ['ok' => false, 'reason' => 'snapshot_checksum_invalid'];
        }

        // Never reconstruct eligibility from quote.breakdown (legacy free-form). The
        // trusted path uses only the persisted snapshot; breakdown is explicitly ignored.
        return ['ok' => true, 'snapshot' => $snapshot];
    }

    /** @param array<int,array<string,mixed>> $allocation */
    private function canonicalLinesForChecksum(CanonicalQuoteChargeAllocation $allocation): array
    {
        return $allocation->canonical_lines;
    }

    /**
     * @param array<int,mixed> $a
     * @param array<int,mixed> $b
     */
    private function canonicalLinesEqual(array $a, array $b): bool
    {
        return $this->checksumBuilder->canonicalizePayload(['canonical_lines' => $a])['canonical_lines']
            === $this->checksumBuilder->canonicalizePayload(['canonical_lines' => $b])['canonical_lines'];
    }

    /** @param array<string,mixed> $a @param array<string,mixed> $b */
    private function metadataEqual(array $a, array $b): bool
    {
        return $this->checksumBuilder->canonicalizeMetadata($a) === $this->checksumBuilder->canonicalizeMetadata($b);
    }

    private function isUniqueViolation(Throwable $e): bool
    {
        $prev = $e->getPrevious();
        $msg = $prev?->getMessage() ?? $e->getMessage();
        return str_contains($msg, 'order_price_quote_allocation_snapshots_order_price_quote_id_unique')
            || (str_contains($msg, '23000') && str_contains($msg, 'unique'));
    }
}

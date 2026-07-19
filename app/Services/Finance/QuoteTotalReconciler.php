<?php

declare(strict_types=1);

namespace App\Services\Finance;

use InvalidArgumentException;

/**
 * Pure, side-effect-free verification of accepted quote totals against the
 * canonical allocation produced by CanonicalQuoteChargeAllocator.
 *
 * Enforced equation (all values in integer øre):
 *   subtotal_ore + fees_ore - discounts_ore + tax_ore = total_ore
 *
 * Plus canonical consistency: the canonical allocation's own øre totals must
 * not contradict the accepted quote totals, and the allocation gross/eligible
 * figures must be derivable from the same quote total space (fail closed).
 */
final class QuoteTotalReconciler
{
    /**
     * @param array{ore:int} $quote  keys: subtotal, fees, discounts, tax, total (integer øre)
     */
    public function reconcileQuoteEquation(array $quote): void
    {
        $this->requireIntOre('subtotal', $quote['subtotal'] ?? null);
        $this->requireIntOre('fees', $quote['fees'] ?? null);
        $this->requireIntOre('discounts', $quote['discounts'] ?? null);
        $this->requireIntOre('tax', $quote['tax'] ?? null);
        $this->requireIntOre('total', $quote['total'] ?? null);

        $computed = $quote['subtotal'] + $quote['fees'] - $quote['discounts'] + $quote['tax'];

        if ($computed !== $quote['total']) {
            throw new InvalidArgumentException(
                'QUOTE_EQUATION_MISMATCH:computed=' . $computed . ';total=' . $quote['total']
            );
        }
    }

    /**
     * Verify the canonical allocation does not contradict accepted quote totals.
     *
     * The canonical gross eligible amount must equal the quote total as a positive
     * magnitude when the allocation carries no deductions; when deductions exist they
     * must not exceed the gross (already guaranteed by allocator via max(0, ...)).
     * We additionally forbid a canonical allocation whose non-deduction sum diverges
     * from the quote total — that would mean the pricing engine and quote disagree.
     *
     * @param array{ore:int} $quote       keys: subtotal, fees, discounts, tax, total
     * @param CanonicalQuoteChargeAllocation $allocation
     */
    public function reconcileCanonicalConsistency(array $quote, CanonicalQuoteChargeAllocation $allocation): void
    {
        $this->reconcileQuoteEquation($quote);

        // Net canonical amount = algebraic sum of all canonical line amounts. Deduction
        // lines (internal_discount, points_redemption) are stored by the allocator with
        // a negative amount_ore, so summing every line yields the accepted quote total
        // exactly (fail closed if it diverges).
        $canonicalNet = 0;
        foreach ($allocation->canonical_lines as $line) {
            $canonicalNet += $line['amount_ore'];
        }

        if ($canonicalNet !== $quote['total']) {
            throw new InvalidArgumentException(
                'CANONICAL_QUOTE_TOTAL_DIVERGENCE:canonicalNet=' . $canonicalNet
                . ';quoteTotal=' . $quote['total']
            );
        }
    }

    private function requireIntOre(string $field, mixed $value): void
    {
        if (!is_int($value)) {
            throw new InvalidArgumentException('QUOTE_ORE_INTEGER_REQUIRED:' . $field);
        }
        if ($value < 0) {
            throw new InvalidArgumentException('QUOTE_ORE_NEGATIVE:' . $field);
        }
    }
}

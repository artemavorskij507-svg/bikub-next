<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\OrderPriceQuote;

/**
 * R4 hardening: a reward never trusts browser amounts. The hash covers only
 * server-side pricing inputs and excludes reward lines/snapshots written by R4.
 */
class RewardQuoteSnapshotService
{
    public function fingerprint(OrderPriceQuote $quote): string
    {
        $breakdown = collect($quote->breakdown ?? [])
            ->reject(fn (array $line) => str_starts_with((string) ($line['code'] ?? ''), 'reward_'))
            ->values()->all();
        $inputs = $quote->calculation_inputs ?? [];
        unset($inputs['reward_discount_snapshot']);
        $payload = [
            'quote_id'=>(int) $quote->id,
            'order_id'=>(int) $quote->order_id,
            'currency'=>(string) $quote->currency,
            'subtotal_ore'=>(int) round((float) $quote->subtotal * 100),
            'fees_ore'=>(int) round((float) $quote->fees_total * 100),
            'tax_ore'=>(int) round((float) $quote->tax_total * 100),
            'pricing_inputs'=>$inputs,
            'pricing_breakdown'=>$breakdown,
        ];
        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public function assertCurrent(?string $expected, OrderPriceQuote $quote): void
    {
        if (! $expected || ! hash_equals($expected, $this->fingerprint($quote))) {
            throw new \DomainException('stale_quote');
        }
    }
}

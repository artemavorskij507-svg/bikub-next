<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\RewardBenefitEntitlement;
use App\Models\RewardPointRedemption;
use App\Models\RewardReferral;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RewardReferralBenefitService
{
    public function __construct(private readonly RewardLoyaltyService $loyalty) {}

    public function issueForReferral(RewardReferral $referral): RewardBenefitEntitlement
    {
        if (! $referral->referred_user_id || $referral->referrer_user_id === $referral->referred_user_id) {
            throw new \DomainException('A valid non-self referral with a registered customer is required.');
        }
        $policy = config('reward_benefits.referral');
        return RewardBenefitEntitlement::firstOrCreate(
            ['issuance_key' => 'referral-registration:'.$referral->id],
            ['user_id'=>$referral->referred_user_id,'referral_id'=>$referral->id,'benefit_key'=>$policy['key'],'status'=>'available','percentage_bps'=>$policy['percentage_bps'],'cap_ore'=>$policy['cap_ore'],'policy_snapshot'=>$policy,'expires_at'=>$referral->created_at->copy()->addDays($policy['expires_days'])]
        );
    }

    public function calculateDiscountOre(int $eligibleSubtotalOre, int $percentageBps = 300, int $capOre = 3000): int
    {
        if ($eligibleSubtotalOre < 0) throw new \InvalidArgumentException('Eligible subtotal cannot be negative.');
        return min($capOre, intdiv($eligibleSubtotalOre * $percentageBps, 10000));
    }

    public function applyToQuote(Order $order, OrderPriceQuote $quote): ?RewardBenefitEntitlement
    {
        if (! config('reward_benefits.activation_enabled', false) || ! $order->customer_id) return null;
        if (RewardPointRedemption::where('order_id', $order->id)->whereIn('status', ['reserved','applied','spent'])->exists()) return null;

        return DB::transaction(function () use ($order, $quote) {
            // Lock order first: Order → Entitlement → Redemption → Balance → Ledger.
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $quote = OrderPriceQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();
            $entitlement = RewardBenefitEntitlement::where('user_id', $order->customer_id)
                ->whereIn('status', ['available','released','reserved','applied'])
                ->where('expires_at', '>', now())->lockForUpdate()->oldest('id')->first();
            if (! $entitlement) return null;
            if ($entitlement->order_id && $entitlement->order_id !== $order->id) return null;

            $eligibleOre = max(0, (int) round((float) $quote->subtotal * 100));
            $discountOre = $this->calculateDiscountOre($eligibleOre, $entitlement->percentage_bps, $entitlement->cap_ore);
            if ($discountOre <= 0) return null;
            $basisHash = app(RewardQuoteSnapshotService::class)->fingerprint($quote);
            $snapshot = ['quote_basis_hash'=>$basisHash,'order_id'=>$order->id,'quote_id'=>$quote->id,'currency'=>'NOK','eligible_subtotal_ore'=>$eligibleOre,'percentage_bps'=>$entitlement->percentage_bps,'cap_ore'=>$entitlement->cap_ore,'discount_ore'=>$discountOre,'excludes'=>['tips','refundable_deposits','payment_fees','previous_internal_bikube_discounts'],'calculated_at'=>now()->toIso8601String()];
            $history = $entitlement->calculation_snapshot['attempts'] ?? [];
            $history[] = $snapshot;
            $entitlement->update(['order_id'=>$order->id,'quote_id'=>$quote->id,'status'=>'applied','eligible_subtotal_ore'=>$eligibleOre,'discount_ore'=>$discountOre,'calculation_snapshot'=>['attempts'=>$history,'latest'=>$snapshot],'quote_basis_hash'=>$basisHash,'transition_reason'=>'quote_applied','reserved_at'=>$entitlement->reserved_at ?? now(),'applied_at'=>now(),'released_at'=>null]);
            $breakdown = collect($quote->breakdown ?? [])->reject(fn ($line) => ($line['code'] ?? null) === 'reward_referral_first_order')->values()->all();
            $breakdown[] = ['code'=>'reward_referral_first_order','label'=>'Referral first-order benefit','amount'=>-$discountOre / 100,'snapshot'=>$snapshot];
            $inputs = $quote->calculation_inputs ?? [];
            $inputs['reward_discount_snapshot'] = $snapshot;
            $existingDiscountOre = max(0, (int) round((float) $quote->discounts_total * 100));
            $newDiscountsTotal = ($existingDiscountOre + $discountOre) / 100;
            $newTotal = max(0, (int) round((float) $quote->total * 100) - $discountOre) / 100;

            // If the quote carries an explicit trusted canonical allocation, the
            // referral discount must ALSO be represented as a typed internal_discount
            // line and the whole allocation re-validated so canonical/discounts/
            // total/breakdown all reconcile. Legacy (null) quotes keep the old
            // free-form behaviour and fail closed at acceptance.
            $canonicalUpdate = [];
            $canonical = $quote->canonical_allocation;
            if (is_array($canonical)) {
                $lines = $canonical['lines'] ?? [];
                $lines = collect($lines)->reject(fn ($line) => ($line['code'] ?? null) === 'reward_referral_first_order')->values()->all();
                $lines[] = [
                    'code' => 'reward_referral_first_order',
                    'label' => 'Referral first-order benefit',
                    'category' => 'internal_discount',
                    'amount_ore' => -$discountOre,
                    'revenue_owner' => 'bikube',
                    'rewards_eligible' => false,
                    'refundable' => false,
                    'source' => 'reward_referral_first_order',
                    'calculation_version' => $canonical['calculation_version'] ?? 'v1',
                    'metadata' => [
                        'entitlement_id' => $entitlement->id,
                        'percentage_bps' => $entitlement->percentage_bps,
                        'cap_ore' => $entitlement->cap_ore,
                        'quote_basis_hash' => $basisHash,
                    ],
                ];
                $allocator = app(\App\Services\Finance\CanonicalQuoteChargeAllocator::class);
                $allocation = $allocator->resolve($lines);
                $reconciler = app(\App\Services\Finance\QuoteTotalReconciler::class);
                $quoteOre = [
                    'subtotal' => (int) round((float) $quote->subtotal * 100),
                    'fees' => (int) round((float) $quote->fees_total * 100),
                    'discounts' => (int) round($newDiscountsTotal * 100),
                    'tax' => (int) round((float) $quote->tax_total * 100),
                    'total' => (int) round($newTotal * 100),
                ];
                $reconciler->reconcileCanonicalConsistency($quoteOre, $allocation);
                $canonicalUpdate['canonical_allocation'] = [
                    'lines' => $allocation->canonical_lines,
                    'gross_bikube_eligible_ore' => $allocation->gross_bikube_eligible_ore,
                    'internal_discount_ore' => $allocation->internal_discount_ore,
                    'points_redemption_ore' => $allocation->points_redemption_ore,
                    'eligible_bikube_owned_amount_ore' => $allocation->eligible_bikube_owned_amount_ore,
                    'included_line_codes' => $allocation->included_line_codes,
                    'excluded_line_codes' => $allocation->excluded_line_codes,
                    'calculation_version' => $allocation->calculation_version,
                ];
                // Regenerate display breakdown from the updated canonical lines.
                $breakdown = [];
                foreach ($allocation->canonical_lines as $line) {
                    $breakdown[] = [
                        'code' => $line['code'],
                        'label' => $line['label'],
                        'amount' => $line['amount_ore'] / 100,
                        'category' => $line['category'],
                    ];
                }
            }

            $quote->update(array_filter([
                'discounts_total' => $newDiscountsTotal,
                'total' => $newTotal,
                'breakdown' => $breakdown,
                'calculation_inputs' => $inputs,
            ] + $canonicalUpdate, fn ($v) => $v !== null));
            return $entitlement->refresh();
        });
    }

    public function releaseForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $entitlement = RewardBenefitEntitlement::where('order_id', $order->id)->whereIn('status', ['reserved','applied'])->lockForUpdate()->first();
            if (! $entitlement) return;
            $snapshot = $entitlement->calculation_snapshot ?? [];
            $snapshot['release_events'][] = ['order_id'=>$order->id,'released_at'=>now()->toIso8601String()];
            $entitlement->update(['status'=>'released','order_id'=>null,'quote_id'=>null,'eligible_subtotal_ore'=>null,'discount_ore'=>null,'calculation_snapshot'=>$snapshot,'reserved_at'=>null,'applied_at'=>null,'released_at'=>now()]);
        });
    }

    public function completeOrder(Order $order): array
    {
        if (! config('reward_benefits.activation_enabled', false)) return ['status'=>'skipped','reason'=>'not_activated'];
        if ($order->status === OrderStatus::Cancelled || $order->cancelled_at || ($order->metadata['is_test'] ?? false) || ($order->metadata['validation_only'] ?? false)) return ['status'=>'skipped','reason'=>'ineligible_order'];
        if (! $order->completionProofs()->where('status', 'accepted')->whereNotNull('reviewed_by_customer_id')->exists()) return ['status'=>'skipped','reason'=>'not_customer_confirmed'];

        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $entitlement = RewardBenefitEntitlement::where('order_id', $order->id)->whereIn('status', ['applied','consumed'])->lockForUpdate()->first();
            if (! $entitlement) return ['status'=>'skipped','reason'=>'no_applied_entitlement'];
            $quote = $entitlement->quote_id ? OrderPriceQuote::whereKey($entitlement->quote_id)->lockForUpdate()->first() : null;
            if (! $quote || ! $entitlement->quote_basis_hash || ! hash_equals($entitlement->quote_basis_hash, app(RewardQuoteSnapshotService::class)->fingerprint($quote))) return ['status'=>'stale_quote'];
            $referral = RewardReferral::whereKey($entitlement->referral_id)->lockForUpdate()->first();
            if (! $referral || $referral->referred_user_id !== $order->customer_id || $referral->referrer_user_id === $referral->referred_user_id) return ['status'=>'skipped','reason'=>'invalid_referral'];
            if ($referral->status === 'qualified') return ['status'=>'already_granted','referral_id'=>$referral->id];

            $entitlement->update(['status'=>'consumed','consumed_at'=>now()]);
            $referral->update(['status'=>'qualified','qualifying_order_id'=>$order->id,'qualified_at'=>now()]);
            $ledger = $this->loyalty->creditPoints($referral->referrer, 500, ['source_type'=>'referral','source_id'=>$referral->id,'reason'=>'First eligible referred-customer order completed and customer-confirmed.','idempotency_key'=>'r4-referral-qualified:'.$referral->id.':referrer','metadata'=>['order_id'=>$order->id,'entitlement_id'=>$entitlement->id]]);
            return ['status'=>'granted','referral_id'=>$referral->id,'points_granted'=>500,'ledger_id'=>$ledger->id];
        });
    }
}

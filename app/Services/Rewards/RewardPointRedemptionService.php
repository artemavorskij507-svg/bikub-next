<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemption;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class RewardPointRedemptionService
{
    public function catalog(): array { return config('reward_benefits.catalog', []); }

    public function calculateBenefitOre(string $key, int $eligibleSubtotalOre): int
    {
        $policy = $this->catalog()[$key] ?? throw new \DomainException('Unknown benefit.');
        return $policy['kind'] === 'percentage'
            ? min($policy['cap_ore'], intdiv($eligibleSubtotalOre * $policy['percentage_bps'], 10000))
            : min($policy['cap_ore'], $policy['amount_ore'], $eligibleSubtotalOre);
    }

    public function reserve(User $user, Order $order, string $benefitKey, bool $allowInactive = false): RewardPointRedemption
    {
        if (! $allowInactive && ! config('reward_benefits.activation_enabled', false)) throw new \DomainException('Benefits are not activated.');
        if ($order->customer_id !== $user->id) throw new \DomainException('Benefit balance belongs to another user.');
        $policy = $this->catalog()[$benefitKey] ?? throw new \DomainException('Unknown benefit.');
        $key = "point-benefit:{$order->id}:{$benefitKey}:{$user->id}";
        if ($existing = RewardPointRedemption::where('reservation_key', $key)->first()) return $existing;
        try {
            return DB::transaction(function () use ($user, $order, $benefitKey, $policy, $key) {
                // Canonical lock order: Order → Entitlement → Redemption → Balance → Ledger.
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($order->customer_id !== $user->id) throw new \DomainException('Benefit balance belongs to another user.');
                if ($existing = RewardPointRedemption::where('reservation_key', $key)->lockForUpdate()->first()) return $existing;
                if (RewardPointRedemption::where('order_id', $order->id)->lockForUpdate()->exists()) throw new \DomainException('Only one internal BiKuBe Boost is allowed per order.');
                $balance = RewardLoyaltyBalance::where('user_id', $user->id)->lockForUpdate()->first();
                if (! $balance || $balance->points_balance < $policy['points_cost']) throw new \DomainException('Insufficient loyalty points.');
                $balance->points_balance -= $policy['points_cost']; $balance->points_pending += $policy['points_cost']; $balance->saveQuietly();
                return RewardPointRedemption::create(['user_id'=>$user->id,'order_id'=>$order->id,'benefit_key'=>$benefitKey,'status'=>'reserved','points_cost'=>$policy['points_cost'],'policy_snapshot'=>$policy,'reservation_key'=>$key,'transition_reason'=>'reserved','reserved_at'=>now()]);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '23505') throw $e;
            $existing = RewardPointRedemption::where('reservation_key', $key)->first();
            if ($existing && $existing->user_id === $user->id && $existing->order_id === $order->id && $existing->benefit_key === $benefitKey) return $existing;
            throw new \DomainException('reservation_conflict');
        }
    }

    public function apply(RewardPointRedemption $redemption, User $user, OrderPriceQuote $quote, ?int $eligibleSubtotalOre = null): RewardPointRedemption
    {
        if ($redemption->user_id !== $user->id || $quote->order_id !== $redemption->order_id) throw new \DomainException('Redemption ownership mismatch.');
        return DB::transaction(function () use ($redemption, $quote, $eligibleSubtotalOre) {
            $order = Order::whereKey($redemption->order_id)->lockForUpdate()->firstOrFail();
            $quote = OrderPriceQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();
            $redemption = RewardPointRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();
            if (in_array($redemption->status, ['applied','spent'], true)) return $redemption;
            if ($redemption->status !== 'reserved') throw new \DomainException('Only a reserved benefit can be applied.');
            $eligibleOre = $eligibleSubtotalOre ?? max(0, (int) round((float) $quote->subtotal * 100));
            $benefitOre = $this->calculateBenefitOre($redemption->benefit_key, $eligibleOre);
            $basisHash = app(RewardQuoteSnapshotService::class)->fingerprint($quote);
            $snapshot = ['quote_basis_hash'=>$basisHash,'currency'=>'NOK','eligible_subtotal_ore'=>$eligibleOre,'benefit_ore'=>$benefitOre,'policy'=>$redemption->policy_snapshot,'calculated_at'=>now()->toIso8601String()];
            $redemption->update(['quote_id'=>$quote->id,'status'=>'applied','eligible_subtotal_ore'=>$eligibleOre,'benefit_ore'=>$benefitOre,'calculation_snapshot'=>$snapshot,'quote_basis_hash'=>$basisHash,'transition_reason'=>'applied','applied_at'=>now()]);
            $breakdown = $quote->breakdown ?? [];
            $breakdown[] = ['code'=>'reward_point_benefit','label'=>$redemption->policy_snapshot['name'],'amount'=>-$benefitOre / 100,'snapshot'=>$snapshot];
            $quote->update(['discounts_total'=>(int) round((float) $quote->discounts_total * 100 + $benefitOre) / 100,'total'=>max(0, (int) round((float) $quote->total * 100) - $benefitOre) / 100,'breakdown'=>$breakdown]);
            return $redemption->refresh();
        });
    }

    public function spend(RewardPointRedemption $redemption): RewardPointRedemption
    {
        return DB::transaction(function () use ($redemption) {
            $order = Order::whereKey($redemption->order_id)->lockForUpdate()->firstOrFail();
            $redemption = RewardPointRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();
            if ($redemption->status === 'spent') return $redemption;
            if ($redemption->status !== 'applied') throw new \DomainException('illegal_transition:'.$redemption->status.'→spent');
            $quote = $redemption->quote_id ? OrderPriceQuote::whereKey($redemption->quote_id)->lockForUpdate()->first() : null;
            if (! $quote || ! $redemption->quote_basis_hash || ! hash_equals($redemption->quote_basis_hash, app(RewardQuoteSnapshotService::class)->fingerprint($quote))) throw new \DomainException('stale_quote');
            $balance = RewardLoyaltyBalance::where('user_id', $redemption->user_id)->lockForUpdate()->firstOrFail();
            if ($balance->points_pending < $redemption->points_cost) throw new \DomainException('Reserved point balance is inconsistent.');
            $balance->points_pending -= $redemption->points_cost;
            $balance->points_lifetime_spent += $redemption->points_cost;
            $balance->saveQuietly();
            $spendKey = 'point-benefit-spend:'.$redemption->id;
            $ledger = RewardPointLedger::firstOrCreate(['idempotency_key'=>$spendKey], ['user_id'=>$redemption->user_id,'entry_type'=>'spend','points_delta'=>-$redemption->points_cost,'balance_after'=>$balance->points_balance,'source_type'=>'benefit_redemption','source_id'=>$redemption->id,'reason'=>'BiKuBe catalog benefit consumed.','metadata'=>['policy_snapshot'=>$redemption->policy_snapshot,'calculation_snapshot'=>$redemption->calculation_snapshot]]);
            $redemption->update(['status'=>'spent','spend_key'=>$spendKey,'spend_ledger_id'=>$ledger->id,'spent_at'=>now()]);
            return $redemption->refresh();
        });
    }

    public function release(RewardPointRedemption $redemption): RewardPointRedemption
    {
        return DB::transaction(function () use ($redemption) {
            // Canonical lock order: Order → Entitlement → Redemption → Balance → Ledger.
            $order = Order::whereKey($redemption->order_id)->lockForUpdate()->firstOrFail();
            $redemption = RewardPointRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();
            if ($redemption->status === 'released') return $redemption;
            if (! in_array($redemption->status, ['reserved','applied'], true)) throw new \DomainException('illegal_transition:'.$redemption->status.'→released');
            $balance = RewardLoyaltyBalance::where('user_id', $redemption->user_id)->lockForUpdate()->firstOrFail();
            if ($balance->points_pending < $redemption->points_cost) throw new \DomainException('Reserved point balance is inconsistent.');
            $balance->points_pending -= $redemption->points_cost;
            $balance->points_balance += $redemption->points_cost;
            $balance->saveQuietly();
            $redemption->update(['status'=>'released','released_at'=>now()]);
            return $redemption->refresh();
        });
    }

    public function reverse(RewardPointRedemption $redemption, string $reason): RewardPointRedemption
    {
        return DB::transaction(function () use ($redemption, $reason) {
            // Canonical lock order: Order → Entitlement → Redemption → Balance → Ledger.
            $order = Order::whereKey($redemption->order_id)->lockForUpdate()->firstOrFail();
            $redemption = RewardPointRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();
            if ($redemption->status === 'reversed') return $redemption;
            if ($redemption->status !== 'spent') throw new \DomainException('illegal_transition:'.$redemption->status.'→reversed');
            $balance = RewardLoyaltyBalance::where('user_id', $redemption->user_id)->lockForUpdate()->firstOrFail();
            $balance->points_balance += $redemption->points_cost;
            $balance->points_lifetime_spent -= $redemption->points_cost;
            $balance->saveQuietly();
            $key = 'point-benefit-reversal:'.$redemption->id;
            $ledger = RewardPointLedger::firstOrCreate(['idempotency_key'=>$key], ['user_id'=>$redemption->user_id,'entry_type'=>'reversal','points_delta'=>$redemption->points_cost,'balance_after'=>$balance->points_balance,'source_type'=>'benefit_redemption','source_id'=>$redemption->id,'reason'=>$reason,'metadata'=>['reverses_ledger_id'=>$redemption->spend_ledger_id]]);
            $redemption->update(['status'=>'reversed','reversal_key'=>$key,'reversal_ledger_id'=>$ledger->id,'reversed_at'=>now()]);
            return $redemption->refresh();
        });
    }

    public function releaseOrReverseForOrder(Order $order): void
    {
        $redemption = RewardPointRedemption::where('order_id', $order->id)->first();
        if (! $redemption) return;
        if (in_array($redemption->status, ['reserved','applied'], true)) $this->release($redemption);
        elseif ($redemption->status === 'spent') $this->reverse($redemption, 'Order cancelled after benefit spend; compensating reversal.');
    }
}

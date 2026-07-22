<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardGrantReversal;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemptionAllocation;
use App\Models\RewardProgramPolicyVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RewardGrantReversalService
{
    public function __construct(private readonly RewardSafetyOperationGate $safety)
    {
    }

    public function reverse(RewardCompletedOrderGrant $grant, RewardGrantReversalBasis $basis): array
    {
        return DB::transaction(function () use ($grant,$basis): array {
            $existing=RewardGrantReversal::where('idempotency_key',$basis->idempotencyKey)->first();
            if ($existing) return ['reversed'=>false,'reason'=>'already_reversed','reversal'=>$existing];
            $candidate=RewardCompletedOrderGrant::whereKey($grant->id)->firstOrFail();
            if ($candidate->state===RewardCompletedOrderGrant::STATE_REVERSED) return ['reversed'=>false,'reason'=>'already_reversed'];
            $gate=$this->guard($candidate);
            if (! $gate['ok']) return ['reversed'=>false,'reason'=>$gate['reason']];
            $balance=$this->balance((int)$candidate->user_id);
            $g=RewardCompletedOrderGrant::whereKey($grant->id)->lockForUpdate()->firstOrFail();
            if ($g->state===RewardCompletedOrderGrant::STATE_REVERSED) return ['reversed'=>false,'reason'=>'already_reversed'];
            $rules=$g->policy_snapshot['rules'] ?? $g->policy_snapshot ?? [];
            $mode=$rules['earning_reversal_mode'] ?? null; $max=$rules['max_reward_debt_points'] ?? null;
            if (!in_array($mode,['block','debt'],true) || !is_int($max) || $max<0) throw new \DomainException('invalid_earning_reversal_policy');
            $reserved=(int) RewardPointRedemptionAllocation::query()->where('reward_completed_order_grant_id',$g->id)->whereHas('redemption',fn($q)=>$q->where('status','reserved'))->sum('points_allocated');
            if ($reserved>0) throw new \DomainException('grant_has_reserved_allocations');
            $available=(int)$g->points_remaining; $spent=(int)$g->points_redeemed;
            if ($g->state===RewardCompletedOrderGrant::STATE_AVAILABLE && (int)$balance->points_balance<$available) throw new \DomainException('grant_balance_inconsistent');
            if ($spent>0 && $mode==='block') throw new \DomainException('earning_reversal_blocked_points_spent');
            if ($spent>0 && (int)$balance->points_debt+$spent>$max) throw new \DomainException('max_reward_debt_points_exceeded');
            if ($g->state===RewardCompletedOrderGrant::STATE_AVAILABLE) $balance->points_balance-=$available;
            $balance->points_debt+=$spent; $balance->saveQuietly();
            $total=$available+$spent; $g->points_remaining=0; $g->points_redeemed=0; $g->points_reversed+=$total; $g->state=RewardCompletedOrderGrant::STATE_REVERSED; $g->reversed_at=now(); $g->reversal_reason=$basis->type.':'.$basis->persistedId;
            $ledger=RewardPointLedger::create(['user_id'=>$g->user_id,'entry_type'=>'reverse','points_delta'=>-$available,'balance_after'=>$balance->points_balance,'source_type'=>'completed_order_grant','source_id'=>$g->id,'reason'=>'Trusted full cancellation/refund earning reversal','idempotency_key'=>'reward-grant-reversal:'.$basis->idempotencyKey,'metadata'=>['basis'=>$basis->snapshot(),'debt_created'=>$spent]]);
            $g->terminal_ledger_id=$ledger->id; $g->save();
            $r=RewardGrantReversal::create(['reward_completed_order_grant_id'=>$g->id,'user_id'=>$g->user_id,'basis_type'=>$basis->type,'basis_id'=>$basis->persistedId,'idempotency_key'=>$basis->idempotencyKey,'scope'=>'full','points_reversed'=>$total,'debt_created'=>$spent,'policy_snapshot'=>$g->policy_snapshot,'basis_snapshot'=>$basis->snapshot()]);
            return ['reversed'=>true,'reason'=>'reversed','reversal'=>$r,'grant'=>$g];
        },3);
    }

    /** @return array{ok:bool,reason:string,generation?:int} */
    private function guard(RewardCompletedOrderGrant $grant): array
    {
        $policy=RewardProgramPolicyVersion::query()->find($grant->policy_version_id);
        if (! $policy) return ['ok'=>false,'reason'=>'safety_policy_missing'];
        if (! is_array($grant->policy_snapshot)) return ['ok'=>false,'reason'=>'safety_policy_provenance_missing'];

        return $this->safety->check(
            $policy,
            'reversal_accounting',
            (int)$grant->user_id,
            (int)$grant->id,
            $grant->policy_snapshot,
        );
    }

    private function balance(int $userId): RewardLoyaltyBalance
    {
        RewardLoyaltyBalance::insertOrIgnore(['uuid'=>(string)Str::uuid(),'user_id'=>$userId,'points_balance'=>0,'points_pending'=>0,'points_lifetime_earned'=>0,'points_lifetime_spent'=>0,'points_expired'=>0,'points_debt'=>0,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);
        return RewardLoyaltyBalance::where('user_id',$userId)->lockForUpdate()->firstOrFail();
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only, deterministic accounting diagnostics. It deliberately offers no repair API. */
final class RewardReconciliationService
{
    public function reconcile(?int $userId = null, int $chunkSize = 500): array
    {
        $ids = $userId === null ? $this->userIds() : [$userId];
        $users = [];
        foreach (array_chunk($ids, max(1, $chunkSize)) as $chunk) {
            foreach ($chunk as $id) {
                $users[] = $this->reconcileUser((int) $id);
            }
        }
        usort($users, fn ($a, $b) => $a['user_id'] <=> $b['user_id']);
        $anomalies = array_merge(...array_map(fn ($u) => $u['anomalies'], $users));
        $this->sortAnomalies($anomalies);

        return ['scope' => $userId === null ? 'global' : 'user', 'user_id' => $userId,
            'summary' => ['users' => count($users), 'anomalies' => count($anomalies),
                'points_balance' => array_sum(array_column($users, 'points_balance')),
                'points_pending' => array_sum(array_column($users, 'points_pending')),
                'points_debt' => array_sum(array_column($users, 'points_debt'))],
            'users' => $users, 'anomalies' => $anomalies];
    }

    public function reconcileUser(int $userId): array
    {
        $b = Schema::hasTable('reward_loyalty_balances') ? DB::table('reward_loyalty_balances')->where('user_id', $userId)->first() : null;
        $grants = Schema::hasTable('reward_completed_order_grants') ? DB::table('reward_completed_order_grants')->where('user_id', $userId)->orderBy('id')->get() : collect();
        $redemptions = Schema::hasTable('reward_point_redemptions') ? DB::table('reward_point_redemptions')->where('user_id', $userId)->orderBy('id')->get() : collect();
        $ledger = Schema::hasTable('reward_point_ledger') ? DB::table('reward_point_ledger')->where('user_id', $userId)->orderBy('id')->get() : collect();
        $a = [];
        $availableLots = (int) $grants->where('state', 'available')->sum('points_remaining');
        $reserved = (int) $redemptions->whereIn('status', ['reserved', 'applied'])->sum(fn ($r) => $r->allocated_points ?? $r->points_cost ?? 0);
        $expired = (int) $grants->sum('points_expired');
        $earned = (int) $grants->sum('points_awarded');
        $spent = (int) $grants->sum('points_redeemed');
        $reversed = (int) $grants->sum('points_reversed');
        $debt = max(0, $reversed - max(0, $earned - $spent - $expired));
        $this->compare($a, 'BALANCE_AVAILABLE_MISMATCH', $userId, 'balance', $userId, $availableLots, (int) ($b->points_balance ?? 0));
        $this->compare($a, 'BALANCE_RESERVED_MISMATCH', $userId, 'balance', $userId, $reserved, (int) ($b->points_pending ?? 0));
        $this->compare($a, 'BALANCE_EXPIRED_MISMATCH', $userId, 'balance', $userId, $expired, (int) ($b->points_expired ?? 0));
        $this->compare($a, 'BALANCE_LIFETIME_EARNED_MISMATCH', $userId, 'balance', $userId, $earned, (int) ($b->points_lifetime_earned ?? 0));
        $this->compare($a, 'BALANCE_LIFETIME_SPENT_MISMATCH', $userId, 'balance', $userId, $spent, (int) ($b->points_lifetime_spent ?? 0));
        $this->compare($a, 'BALANCE_DEBT_MISMATCH', $userId, 'balance', $userId, $debt, (int) ($b->points_debt ?? 0));

        foreach ($grants as $g) {
            $sum = (int)$g->points_remaining + (int)$g->points_redeemed + (int)$g->points_expired + (int)$g->points_reversed;
            if ($sum !== (int)$g->points_awarded || min((int)$g->points_remaining, (int)$g->points_redeemed, (int)$g->points_expired, (int)$g->points_reversed) < 0) $this->add($a, 'GRANT_INVARIANT_INVALID', $userId, 'grant', $g->id, $g->points_awarded, $sum);
            if (!in_array($g->state, ['pending','held','available','expired','reversed'], true)) $this->add($a, 'GRANT_STATE_INVALID', $userId, 'grant', $g->id, null, $g->state);
            if ($g->matures_at === null || $g->expires_at === null || $g->matures_at >= $g->expires_at) $this->add($a, 'GRANT_TIMESTAMPS_INVALID', $userId, 'grant', $g->id, 'matures_at < expires_at', [$g->matures_at,$g->expires_at]);
            if ($g->policy_version_id === null || $g->accepted_quote_snapshot_id === null || empty($g->earning_event_key)) $this->add($a, 'GRANT_PROVENANCE_MISSING', $userId, 'grant', $g->id, 'policy,snapshot,event', null);
        }
        foreach ($redemptions as $r) {
            $allocs = Schema::hasTable('reward_point_redemption_allocations') ? DB::table('reward_point_redemption_allocations')->where('reward_point_redemption_id', $r->id)->orderBy('sequence')->get() : collect();
            $sum = (int)$allocs->sum('points_allocated');
            $this->compare($a, 'REDEMPTION_ALLOCATION_SUM_MISMATCH', $userId, 'redemption', $r->id, (int)($r->allocated_points ?? 0), $sum);
            $expectedSequence = $allocs->isEmpty() ? [] : range(1, $allocs->count());
            if ($allocs->pluck('sequence')->all() !== $expectedSequence) $this->add($a, 'REDEMPTION_ALLOCATION_SEQUENCE_INVALID', $userId, 'redemption', $r->id, $expectedSequence, $allocs->pluck('sequence')->all());
            $canonical = $allocs->map(fn($x) => [(int)$x->reward_completed_order_grant_id,(int)$x->points_allocated,(int)$x->sequence,(string)$x->allocation_key])->all();
            if (($r->allocation_checksum ?? null) !== hash('sha256', json_encode($canonical, JSON_UNESCAPED_SLASHES))) $this->add($a, 'REDEMPTION_ALLOCATION_CHECKSUM_INVALID', $userId, 'redemption', $r->id, $r->allocation_checksum ?? null, hash('sha256', json_encode($canonical, JSON_UNESCAPED_SLASHES)));
            if (($r->policy_version_id ?? null) === null || ($r->accepted_quote_snapshot_id ?? null) === null) $this->add($a, 'REDEMPTION_PROVENANCE_MISSING', $userId, 'redemption', $r->id, 'policy,snapshot', null);
        }
        if (Schema::hasTable('reward_grant_reversals')) foreach (DB::table('reward_grant_reversals')->where('user_id',$userId)->orderBy('id')->get() as $r) {
            if (empty($r->policy_snapshot ?? null) || empty($r->basis_snapshot ?? null) || empty($r->basis_type) || empty($r->basis_id)) $this->add($a, 'REVERSAL_PROVENANCE_MISSING', $userId, 'reversal', $r->id, 'policy,basis', null);
            if ((int)($r->debt_created ?? 0) > (int)($r->points_reversed ?? 0)) $this->add($a, 'REVERSAL_TOTAL_MISMATCH', $userId, 'reversal', $r->id, '<= points_reversed', (int)$r->debt_created);
        }
        $seen=[];
        foreach ($ledger as $l) {
            if (empty($l->idempotency_key)) $this->add($a,'LEDGER_IDEMPOTENCY_MISSING',$userId,'ledger',$l->id,'non-empty',null);
            elseif (isset($seen[$l->idempotency_key])) $this->add($a,'LEDGER_IDEMPOTENCY_RECURRENCE',$userId,'ledger',$l->id,'unique',$l->idempotency_key); else $seen[$l->idempotency_key]=true;
            if (empty($l->source_type) || empty($l->source_id)) $this->add($a,'LEDGER_SOURCE_MISSING',$userId,'ledger',$l->id,'source link',null);
        }
        $this->sortAnomalies($a);
        return ['user_id'=>$userId,'points_balance'=>(int)($b->points_balance??0),'points_pending'=>(int)($b->points_pending??0),'points_debt'=>(int)($b->points_debt??0),'derived'=>['available_lots'=>$availableLots,'reserved_redemptions'=>$reserved,'expired'=>$expired,'lifetime_earned'=>$earned,'lifetime_spent'=>$spent,'debt'=>$debt],'anomaly_count'=>count($a),'anomalies'=>$a];
    }

    private function userIds(): array { $ids=[]; foreach (['reward_loyalty_balances','reward_completed_order_grants','reward_point_redemptions','reward_point_ledger'] as $t) if(Schema::hasTable($t)) $ids=array_merge($ids,DB::table($t)->distinct()->pluck('user_id')->map(fn($v)=>(int)$v)->all()); sort($ids); return array_values(array_unique($ids)); }
    private function compare(array &$a,string $c,int $u,string $t,int $id,int $expected,int $actual):void { if($expected!==$actual)$this->add($a,$c,$u,$t,$id,$expected,$actual); }
    private function add(array &$a,string $c,int $u,string $t,int $id,mixed $expected,mixed $actual):void { $a[]=['code'=>$c,'user_id'=>$u,'entity_type'=>$t,'entity_id'=>$id,'expected'=>$expected,'actual'=>$actual]; }
    private function sortAnomalies(array &$a):void { usort($a,fn($x,$y)=>[$x['user_id'],$x['code'],$x['entity_type'],$x['entity_id']]<=>[$y['user_id'],$y['code'],$y['entity_type'],$y['entity_id']]); }
}

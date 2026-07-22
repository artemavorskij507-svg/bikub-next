<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\User;
use App\Services\Rewards\RewardReconciliationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class RewardReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_zero_state_is_deterministic_and_read_only(): void
    {
        $before = $this->counts();
        $result = app(RewardReconciliationService::class)->reconcile();
        $this->assertSame(['users'=>0,'anomalies'=>0,'points_balance'=>0,'points_pending'=>0,'points_debt'=>0], $result['summary']);
        $this->assertSame([], $result['anomalies']);
        $this->assertSame($before, $this->counts());
    }

    public function test_user_scope_never_leaks_another_users_anomalies(): void
    {
        $one=User::factory()->create(); $two=User::factory()->create();
        DB::table('reward_loyalty_balances')->insert(['uuid'=>(string)\Illuminate\Support\Str::uuid(),'user_id'=>$one->id,'points_balance'=>7,'points_pending'=>0,'points_lifetime_earned'=>0,'points_lifetime_spent'=>0,'points_expired'=>0,'points_debt'=>0,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);
        DB::table('reward_loyalty_balances')->insert(['uuid'=>(string)\Illuminate\Support\Str::uuid(),'user_id'=>$two->id,'points_balance'=>9,'points_pending'=>0,'points_lifetime_earned'=>0,'points_lifetime_spent'=>0,'points_expired'=>0,'points_debt'=>0,'status'=>'active','created_at'=>now(),'updated_at'=>now()]);
        $result=app(RewardReconciliationService::class)->reconcile($one->id);
        $this->assertNotEmpty($result['anomalies']);
        $this->assertSame([$one->id], array_values(array_unique(array_column($result['anomalies'],'user_id'))));
    }

    public function test_raw_ledger_update_and_delete_are_rejected_and_row_is_unchanged(): void
    {
        $u=User::factory()->create();
        $id=DB::table('reward_point_ledger')->insertGetId(['uuid'=>(string)\Illuminate\Support\Str::uuid(),'user_id'=>$u->id,'entry_type'=>'earn','points_delta'=>1,'balance_after'=>1,'source_type'=>'test','source_id'=>1,'idempotency_key'=>'immutable-test','created_at'=>now(),'updated_at'=>now()]);
        foreach (['update','delete'] as $operation) {
            DB::statement('SAVEPOINT ledger_tamper');
            try {
                $operation==='update' ? DB::table('reward_point_ledger')->where('id',$id)->update(['points_delta'=>2]) : DB::table('reward_point_ledger')->where('id',$id)->delete();
                $this->fail("ledger $operation was accepted");
            } catch (QueryException $e) {
                DB::statement('ROLLBACK TO SAVEPOINT ledger_tamper');
                $this->assertStringContainsString('append-only',$e->getMessage());
            }
        }
        $this->assertSame(1,(int)DB::table('reward_point_ledger')->where('id',$id)->value('points_delta'));
    }

    private function counts(): array
    {
        return collect(['reward_loyalty_balances','reward_completed_order_grants','reward_point_redemptions','reward_point_redemption_allocations','reward_grant_reversals','reward_point_ledger'])->mapWithKeys(fn($t)=>[$t=>DB::table($t)->count()])->all();
    }
}

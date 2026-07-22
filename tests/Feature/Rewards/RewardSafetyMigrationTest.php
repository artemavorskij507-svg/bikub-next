<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardSafetyEvent;
use App\Models\User;
use Tests\TestCase;

final class RewardSafetyMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_versioned_safety_accounting_schema_exists(): void
    {
        $this->assertTrue(Schema::hasColumns('reward_program_safety_states', [
            'id', 'policy_version_id', 'contract_checksum', 'kill_switch_engaged',
            'generation', 'reason_code', 'changed_by', 'changed_at',
        ]));
        $this->assertTrue(Schema::hasColumns('reward_program_monthly_budgets', [
            'id', 'policy_version_id', 'period_start', 'budget_limit_ore',
            'liability_ore_used', 'points_issued', 'grants_issued',
        ]));
        $this->assertTrue(Schema::hasColumns('reward_user_monthly_earning_counters', [
            'id', 'policy_version_id', 'user_id', 'period_start',
            'points_limit', 'points_issued', 'liability_ore_used', 'grants_issued',
        ]));
        $this->assertTrue(Schema::hasColumns('reward_pilot_participants', [
            'id', 'policy_version_id', 'user_id', 'state', 'approved_by',
            'approved_at', 'revoked_by', 'revoked_at',
        ]));
        $this->assertTrue(Schema::hasColumns('reward_safety_events', [
            'id', 'policy_version_id', 'user_id', 'order_id', 'grant_id',
            'actor_id', 'event_type', 'operation', 'reason_code', 'idempotency_key',
            'points', 'liability_ore', 'context', 'created_at',
        ]));
    }

    public function test_safety_counters_reject_negative_values_and_events_are_append_only(): void
    {
        $actor = User::factory()->create();
        $policy = RewardProgramPolicyVersion::create([
            'version' => 1, 'rules' => [], 'created_by' => $actor->id,
            'creation_reason' => 'migration integrity',
        ]);

        $this->assertQueryException(function () use ($policy): void {
            DB::table('reward_program_monthly_budgets')->insert([
                'policy_version_id' => $policy->id,
                'period_start' => '2026-07-01',
                'budget_limit_ore' => 100,
                'liability_ore_used' => -1,
                'points_issued' => 0,
                'grants_issued' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 'Negative budget usage must be rejected.');

        $event = RewardSafetyEvent::create([
            'policy_version_id' => $policy->id, 'actor_id' => $actor->id,
            'event_type' => 'test', 'operation' => 'test', 'reason_code' => 'test',
            'points' => 0, 'liability_ore' => 0, 'created_at' => now(),
        ]);
        foreach (['update', 'delete'] as $operation) {
            $this->assertQueryException(function () use ($event, $operation): void {
                $query = DB::table('reward_safety_events')->where('id', $event->id);
                $operation === 'update' ? $query->update(['reason_code' => 'tampered']) : $query->delete();
            }, 'Safety event '.$operation.' must be rejected.');
        }
    }

    public function test_down_removes_and_up_restores_safety_schema(): void
    {
        $migration = require database_path('migrations/2026_07_22_210000_create_reward_safety_gates.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('reward_safety_events'));
        $this->assertFalse(Schema::hasTable('reward_program_safety_states'));
        if (DB::getDriverName() === 'pgsql') {
            $this->assertSame(0, (int) DB::table('pg_proc')->where('proname', 'prevent_reward_safety_event_mutation')->count());
        }

        $migration->up();
        $this->assertTrue(Schema::hasTable('reward_safety_events'));
        $this->assertTrue(Schema::hasColumn('reward_safety_events', 'idempotency_key'));
        $this->assertTrue(Schema::hasTable('reward_program_safety_states'));
    }

    private function assertQueryException(\Closure $operation, string $failureMessage): void
    {
        try {
            DB::transaction($operation);
            $this->fail($failureMessage);
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }
}

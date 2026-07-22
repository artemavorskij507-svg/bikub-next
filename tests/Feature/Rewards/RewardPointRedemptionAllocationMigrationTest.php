<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class RewardPointRedemptionAllocationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_driver_schema_contract_and_exact_rollback_dependency_safety(): void
    {
        foreach (['policy_version_id', 'accepted_quote_snapshot_id', 'requested_points', 'allocated_points', 'redemption_value_ore', 'points_per_nok_redemption', 'allocation_checksum', 'frozen_policy_snapshot'] as $column) {
            $this->assertTrue(Schema::hasColumn('reward_point_redemptions', $column), $column);
        }
        foreach (['reward_point_redemption_id', 'reward_completed_order_grant_id', 'points_allocated', 'sequence', 'allocation_key'] as $column) {
            $this->assertTrue(Schema::hasColumn('reward_point_redemption_allocations', $column), $column);
        }
        $indexes = DB::getSchemaBuilder()->getIndexes('reward_point_redemption_allocations');
        $names = array_column($indexes, 'name');
        $this->assertContains('reward_redemption_grant_unique', $names);
        $this->assertContains('reward_redemption_sequence_unique', $names);
        $foreignColumns = array_merge(...array_map(fn (array $fk): array => $fk['columns'], DB::getSchemaBuilder()->getForeignKeys('reward_point_redemption_allocations')));
        $this->assertContains('reward_point_redemption_id', $foreignColumns);
        $this->assertContains('reward_completed_order_grant_id', $foreignColumns);
        $redemptionForeignColumns = array_merge(...array_map(fn (array $fk): array => $fk['columns'], DB::getSchemaBuilder()->getForeignKeys('reward_point_redemptions')));
        $this->assertContains('policy_version_id', $redemptionForeignColumns);
        $this->assertContains('accepted_quote_snapshot_id', $redemptionForeignColumns);
        $redemptionIndexNames = array_column(DB::getSchemaBuilder()->getIndexes('reward_point_redemptions'), 'name');
        $this->assertContains('reward_point_redemptions_allocation_checksum_unique', $redemptionIndexNames);

        if (DB::getDriverName() === 'pgsql') {
            $constraints = DB::table('pg_constraint')->whereIn('conname', ['reward_grant_redemption_points_check', 'reward_grant_redemption_value_check', 'reward_grant_redemption_rate_check', 'reward_allocation_points_check', 'reward_allocation_sequence_check'])->count();
            $this->assertSame(5, $constraints);
            $this->assertSame(2, DB::table('pg_trigger')->whereIn('tgname', ['trg_reject_reward_allocation_update', 'trg_reject_reward_allocation_delete'])->where('tgenabled', '!=', 'D')->count());
        }

        $migration = require database_path('migrations/2026_07_21_120000_create_reward_point_redemption_allocations.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('reward_point_redemption_allocations'));
        $this->assertTrue(Schema::hasTable('reward_point_redemptions'));
        $this->assertTrue(Schema::hasTable('reward_completed_order_grants'));
        $this->assertTrue(Schema::hasTable('order_price_quote_allocation_snapshots'));
        $this->assertFalse(Schema::hasColumn('reward_point_redemptions', 'policy_version_id'));
        if (DB::getDriverName() === 'pgsql') {
            $this->assertSame(0, DB::table('pg_proc')->where('proname', 'reject_reward_point_redemption_allocation_changes')->count());
        }
        $migration->up();
        $this->assertTrue(Schema::hasTable('reward_point_redemption_allocations'));
        $this->assertTrue(Schema::hasColumn('reward_point_redemptions', 'policy_version_id'));
    }
}

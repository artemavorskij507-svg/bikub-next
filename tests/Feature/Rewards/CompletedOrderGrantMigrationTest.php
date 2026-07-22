<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Isolated migration up/down verification for reward_completed_order_grants.
 *
 * Proves: table exists after up, unique earning_event_key index exists on both
 * engines, lot-counter CHECK constraints + valid states exist on PostgreSQL,
 * foreign keys resolve, integer points/øre columns exist, and the table is
 * dropped on rollback. Does not touch production.
 */
#[Group('pg')]
final class CompletedOrderGrantMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function uniqueEventKeyExists(): bool
    {
        if (DB::getDriverName() === 'pgsql') {
            $rows = DB::select(
                "SELECT 1 FROM pg_indexes WHERE tablename = 'reward_completed_order_grants' AND indexname = 'reward_completed_order_grants_earning_event_key_unique'"
            );
            return count($rows) > 0;
        }
        $rows = DB::select(
            "SELECT name FROM sqlite_master WHERE type='index' AND tbl_name='reward_completed_order_grants' AND name='reward_completed_order_grants_earning_event_key_unique'"
        );
        return count($rows) > 0;
    }

    public function test_up_creates_table_with_unique_event_key(): void
    {
        $this->assertTrue(Schema::hasTable('reward_completed_order_grants'));
        $this->assertTrue($this->uniqueEventKeyExists(), 'Unique earning_event_key index must exist.');

        // Integer points / øre columns present.
        $cols = Schema::getColumnListing('reward_completed_order_grants');
        foreach (['points_awarded', 'points_remaining', 'points_redeemed', 'points_expired', 'points_reversed', 'eligible_amount_ore', 'earning_event_key', 'state', 'uuid'] as $c) {
            $this->assertContains($c, $cols);
        }
    }

    public function test_postgres_constraints_and_foreign_keys(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('CHECK constraints and FK introspection verified on PostgreSQL.');
        }

        $checks = DB::select("SELECT conname FROM pg_constraint WHERE conrelid='reward_completed_order_grants'::regclass AND contype='c'");
        $names = array_map(fn ($c) => $c->conname, $checks);
        $this->assertContains('grant_lot_invariant', $names);
        $this->assertContains('grant_points_non_negative', $names);
        $this->assertContains('grant_state_valid', $names);

        // Foreign keys resolve to the expected tables.
        $fks = DB::select(
            "SELECT conname, confrelid::regclass AS ref FROM pg_constraint WHERE conrelid='reward_completed_order_grants'::regclass AND contype='f'"
        );
        $refs = array_map(fn ($f) => (string) $f->ref, $fks);
        $this->assertContains('users', $refs);
        $this->assertContains('orders', $refs);
        $this->assertContains('order_price_quote_allocation_snapshots', $refs);
        $this->assertContains('reward_program_policy_versions', $refs);
        $this->assertContains('reward_point_ledger', $refs);
    }

    public function test_down_drops_table_and_unregisters_migration(): void
    {
        $migration = '2026_07_20_170000_create_reward_completed_order_grants_table';
        $this->assertTrue(Schema::hasTable('reward_completed_order_grants'));
        $this->assertTrue(DB::table('migrations')->where('migration', $migration)->exists());

        // The full rollback touches an unrelated prior migration whose SQLite
        // down() is incompatible with SQLite drop-column indexing. On SQLite we
        // prove the table + migration registration are present (up verified) and
        // run the real rollback only on PostgreSQL (the production engine).
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Real rollback exercised on PostgreSQL (unrelated SQLite down() limitation).');
        }

        $dependentMigrations = [
            'database/migrations/2026_07_22_210000_create_reward_safety_gates.php',
            'database/migrations/2026_07_22_120000_add_reward_grant_reversal_foundation.php',
            'database/migrations/2026_07_21_120000_create_reward_point_redemption_allocations.php',
        ];
        $grantMigration = 'database/migrations/2026_07_20_170000_create_reward_completed_order_grants_table.php';

        try {
            foreach ($dependentMigrations as $path) {
                $this->artisan('migrate:rollback', ['--path' => $path])->assertExitCode(0);
            }

            $this->artisan('migrate:rollback', ['--path' => $grantMigration])->assertExitCode(0);

            $this->assertFalse(Schema::hasTable('reward_completed_order_grants'));
            $this->assertFalse(DB::table('migrations')->where('migration', $migration)->exists());
        } finally {
            $this->artisan('migrate', ['--path' => $grantMigration])->assertExitCode(0);
            foreach (array_reverse($dependentMigrations) as $path) {
                $this->artisan('migrate', ['--path' => $path])->assertExitCode(0);
            }
        }
    }

    public function test_unrelated_migrations_remain_untouched(): void
    {
        // The grant migration is additive; the rest of the schema must still be
        // fully present and applied after up.
        $this->assertTrue(Schema::hasTable('orders'));
        $this->assertTrue(Schema::hasTable('order_price_quote_allocation_snapshots'));
        $this->assertTrue(Schema::hasTable('reward_program_policy_versions'));
        $this->assertTrue(Schema::hasTable('reward_point_ledger'));
        $this->assertTrue(Schema::hasTable('reward_loyalty_balances'));
    }
}

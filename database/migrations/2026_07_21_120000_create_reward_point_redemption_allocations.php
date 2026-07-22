<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reward_point_redemptions', function (Blueprint $t): void {
            $t->foreignId('policy_version_id')->nullable()->constrained('reward_program_policy_versions')->restrictOnDelete();
            $t->foreignId('accepted_quote_snapshot_id')->nullable()->constrained('order_price_quote_allocation_snapshots')->restrictOnDelete();
            $t->unsignedInteger('requested_points')->nullable();
            $t->unsignedInteger('allocated_points')->nullable();
            $t->unsignedBigInteger('redemption_value_ore')->nullable();
            $t->unsignedInteger('points_per_nok_redemption')->nullable();
            $t->string('allocation_checksum', 64)->nullable()->unique();
            $t->json('frozen_policy_snapshot')->nullable();
        });
        Schema::create('reward_point_redemption_allocations', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('reward_point_redemption_id')->constrained('reward_point_redemptions')->restrictOnDelete();
            $t->foreignId('reward_completed_order_grant_id')->constrained('reward_completed_order_grants')->restrictOnDelete();
            $t->unsignedInteger('points_allocated');
            $t->unsignedInteger('sequence');
            $t->string('allocation_key')->unique();
            $t->timestamps();
            $t->unique(['reward_point_redemption_id', 'reward_completed_order_grant_id'], 'reward_redemption_grant_unique');
            $t->unique(['reward_point_redemption_id', 'sequence'], 'reward_redemption_sequence_unique');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE reward_point_redemptions ADD CONSTRAINT reward_grant_redemption_points_check CHECK ((requested_points IS NULL AND allocated_points IS NULL) OR (requested_points > 0 AND allocated_points > 0 AND allocated_points <= requested_points))');
            DB::statement('ALTER TABLE reward_point_redemptions ADD CONSTRAINT reward_grant_redemption_value_check CHECK (redemption_value_ore IS NULL OR redemption_value_ore > 0)');
            DB::statement('ALTER TABLE reward_point_redemptions ADD CONSTRAINT reward_grant_redemption_rate_check CHECK (points_per_nok_redemption IS NULL OR points_per_nok_redemption > 0)');
            DB::statement('ALTER TABLE reward_point_redemption_allocations ADD CONSTRAINT reward_allocation_points_check CHECK (points_allocated > 0)');
            DB::statement('ALTER TABLE reward_point_redemption_allocations ADD CONSTRAINT reward_allocation_sequence_check CHECK (sequence > 0)');
            DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION reject_reward_point_redemption_allocation_changes() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'reward_point_redemption_allocations are append-only';
END;
$$;
CREATE TRIGGER trg_reject_reward_allocation_update
BEFORE UPDATE ON reward_point_redemption_allocations
FOR EACH ROW EXECUTE FUNCTION reject_reward_point_redemption_allocation_changes();
CREATE TRIGGER trg_reject_reward_allocation_delete
BEFORE DELETE ON reward_point_redemption_allocations
FOR EACH ROW EXECUTE FUNCTION reject_reward_point_redemption_allocation_changes();
SQL);
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_reject_reward_allocation_invalid_insert
BEFORE INSERT ON reward_point_redemption_allocations
FOR EACH ROW WHEN NEW.points_allocated <= 0 OR NEW.sequence <= 0
BEGIN SELECT RAISE(ABORT, 'reward redemption allocation values must be positive'); END;
CREATE TRIGGER trg_reject_reward_allocation_update
BEFORE UPDATE ON reward_point_redemption_allocations
FOR EACH ROW BEGIN SELECT RAISE(ABORT, 'reward_point_redemption_allocations are append-only'); END;
CREATE TRIGGER trg_reject_reward_allocation_delete
BEFORE DELETE ON reward_point_redemption_allocations
FOR EACH ROW BEGIN SELECT RAISE(ABORT, 'reward_point_redemption_allocations are append-only'); END;
SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_reject_reward_allocation_update ON reward_point_redemption_allocations');
            DB::statement('DROP TRIGGER IF EXISTS trg_reject_reward_allocation_delete ON reward_point_redemption_allocations');
            DB::statement('DROP FUNCTION IF EXISTS reject_reward_point_redemption_allocation_changes()');
        }
        Schema::dropIfExists('reward_point_redemption_allocations');
        Schema::table('reward_point_redemptions', function (Blueprint $t): void {
            $t->dropForeign(['policy_version_id']);
            $t->dropForeign(['accepted_quote_snapshot_id']);
            $t->dropUnique(['allocation_checksum']);
            $t->dropColumn(['policy_version_id', 'accepted_quote_snapshot_id', 'requested_points', 'allocated_points', 'redemption_value_ore', 'points_per_nok_redemption', 'allocation_checksum', 'frozen_policy_snapshot']);
        });
    }
};

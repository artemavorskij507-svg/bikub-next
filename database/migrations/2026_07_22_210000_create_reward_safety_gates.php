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
        Schema::create('reward_program_safety_states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_version_id')->unique()->constrained('reward_program_policy_versions')->restrictOnDelete();
            $table->char('contract_checksum', 64);
            $table->boolean('kill_switch_engaged')->default(true);
            $table->unsignedBigInteger('generation')->default(1);
            $table->string('reason_code', 100);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('changed_at');
            $table->timestampsTz();
        });

        Schema::create('reward_program_monthly_budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_version_id')->constrained('reward_program_policy_versions')->restrictOnDelete();
            $table->date('period_start');
            $table->unsignedBigInteger('budget_limit_ore');
            $table->unsignedBigInteger('liability_ore_used')->default(0);
            $table->unsignedBigInteger('points_issued')->default(0);
            $table->unsignedBigInteger('grants_issued')->default(0);
            $table->timestampsTz();
            $table->unique(['policy_version_id', 'period_start'], 'reward_budget_policy_period_unique');
        });

        Schema::create('reward_user_monthly_earning_counters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_version_id')->constrained('reward_program_policy_versions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('period_start');
            $table->unsignedBigInteger('points_limit');
            $table->unsignedBigInteger('points_issued')->default(0);
            $table->unsignedBigInteger('liability_ore_used')->default(0);
            $table->unsignedBigInteger('grants_issued')->default(0);
            $table->timestampsTz();
            $table->unique(['policy_version_id', 'user_id', 'period_start'], 'reward_user_cap_policy_user_period_unique');
        });

        Schema::create('reward_pilot_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_version_id')->constrained('reward_program_policy_versions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('state', 20)->default('approved');
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('approved_at');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();
            $table->unique(['policy_version_id', 'user_id'], 'reward_pilot_policy_user_unique');
            $table->index(['policy_version_id', 'state'], 'reward_pilot_policy_state_index');
        });

        Schema::create('reward_safety_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_version_id')->constrained('reward_program_policy_versions')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();
            $table->foreignId('grant_id')->nullable()->constrained('reward_completed_order_grants')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('event_type', 60);
            $table->string('operation', 60);
            $table->string('reason_code', 100);
            $table->string('idempotency_key', 191)->nullable();
            $table->unsignedBigInteger('points')->default(0);
            $table->unsignedBigInteger('liability_ore')->default(0);
            $table->json('context')->nullable();
            $table->timestampTz('created_at');
            $table->index(['policy_version_id', 'event_type', 'created_at'], 'reward_safety_policy_event_time_index');
            $table->index(['user_id', 'created_at'], 'reward_safety_user_time_index');
        });

        $this->addChecksAndAppendOnlyTrigger();
    }

    public function down(): void
    {
        $this->dropAppendOnlyTrigger();
        Schema::dropIfExists('reward_safety_events');
        Schema::dropIfExists('reward_pilot_participants');
        Schema::dropIfExists('reward_user_monthly_earning_counters');
        Schema::dropIfExists('reward_program_monthly_budgets');
        Schema::dropIfExists('reward_program_safety_states');
    }

    private function addChecksAndAppendOnlyTrigger(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement("CREATE UNIQUE INDEX reward_safety_earning_order_unique ON reward_safety_events (policy_version_id, idempotency_key) WHERE event_type = 'earning_safety_reserved' AND idempotency_key IS NOT NULL");
            DB::statement("ALTER TABLE reward_program_safety_states ADD CONSTRAINT reward_safety_generation_positive CHECK (generation > 0), ADD CONSTRAINT reward_safety_checksum_valid CHECK (contract_checksum ~ '^[0-9a-f]{64}$')");
            DB::statement("ALTER TABLE reward_program_monthly_budgets ADD CONSTRAINT reward_budget_values_valid CHECK (budget_limit_ore >= 0 AND liability_ore_used >= 0 AND liability_ore_used <= budget_limit_ore AND points_issued >= 0 AND grants_issued >= 0)");
            DB::statement("ALTER TABLE reward_user_monthly_earning_counters ADD CONSTRAINT reward_user_counter_values_valid CHECK (points_limit > 0 AND points_issued >= 0 AND points_issued <= points_limit AND liability_ore_used >= 0 AND grants_issued >= 0)");
            DB::statement("ALTER TABLE reward_pilot_participants ADD CONSTRAINT reward_pilot_state_valid CHECK (state IN ('approved','revoked'))");
            DB::statement("ALTER TABLE reward_safety_events ADD CONSTRAINT reward_safety_event_values_valid CHECK (points >= 0 AND liability_ore >= 0)");
            DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION prevent_reward_safety_event_mutation() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'reward_safety_events are append-only';
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER reward_safety_events_append_only
BEFORE UPDATE OR DELETE ON reward_safety_events
FOR EACH ROW EXECUTE FUNCTION prevent_reward_safety_event_mutation();
SQL);
        } elseif ($driver === 'sqlite') {
            DB::statement("CREATE UNIQUE INDEX reward_safety_earning_order_unique ON reward_safety_events (policy_version_id, idempotency_key) WHERE event_type = 'earning_safety_reserved' AND idempotency_key IS NOT NULL");
            DB::unprepared(<<<'SQL'
CREATE TRIGGER reward_safety_state_validate_insert
BEFORE INSERT ON reward_program_safety_states
WHEN NEW.generation <= 0 OR length(NEW.contract_checksum) <> 64 OR NEW.contract_checksum GLOB '*[^0-9a-f]*'
BEGIN SELECT RAISE(ABORT, 'invalid reward safety state'); END;
CREATE TRIGGER reward_safety_state_validate_update
BEFORE UPDATE ON reward_program_safety_states
WHEN NEW.generation <= 0 OR length(NEW.contract_checksum) <> 64 OR NEW.contract_checksum GLOB '*[^0-9a-f]*'
BEGIN SELECT RAISE(ABORT, 'invalid reward safety state'); END;
CREATE TRIGGER reward_budget_validate_insert
BEFORE INSERT ON reward_program_monthly_budgets
WHEN NEW.budget_limit_ore < 0 OR NEW.liability_ore_used < 0 OR NEW.liability_ore_used > NEW.budget_limit_ore OR NEW.points_issued < 0 OR NEW.grants_issued < 0
BEGIN SELECT RAISE(ABORT, 'invalid reward budget counter'); END;
CREATE TRIGGER reward_budget_validate_update
BEFORE UPDATE ON reward_program_monthly_budgets
WHEN NEW.budget_limit_ore < 0 OR NEW.liability_ore_used < 0 OR NEW.liability_ore_used > NEW.budget_limit_ore OR NEW.points_issued < 0 OR NEW.grants_issued < 0
BEGIN SELECT RAISE(ABORT, 'invalid reward budget counter'); END;
CREATE TRIGGER reward_user_cap_validate_insert
BEFORE INSERT ON reward_user_monthly_earning_counters
WHEN NEW.points_limit <= 0 OR NEW.points_issued < 0 OR NEW.points_issued > NEW.points_limit OR NEW.liability_ore_used < 0 OR NEW.grants_issued < 0
BEGIN SELECT RAISE(ABORT, 'invalid reward user earning counter'); END;
CREATE TRIGGER reward_user_cap_validate_update
BEFORE UPDATE ON reward_user_monthly_earning_counters
WHEN NEW.points_limit <= 0 OR NEW.points_issued < 0 OR NEW.points_issued > NEW.points_limit OR NEW.liability_ore_used < 0 OR NEW.grants_issued < 0
BEGIN SELECT RAISE(ABORT, 'invalid reward user earning counter'); END;
CREATE TRIGGER reward_pilot_validate_insert
BEFORE INSERT ON reward_pilot_participants
WHEN NEW.state NOT IN ('approved','revoked')
BEGIN SELECT RAISE(ABORT, 'invalid reward pilot state'); END;
CREATE TRIGGER reward_pilot_validate_update
BEFORE UPDATE ON reward_pilot_participants
WHEN NEW.state NOT IN ('approved','revoked')
BEGIN SELECT RAISE(ABORT, 'invalid reward pilot state'); END;
CREATE TRIGGER reward_safety_event_validate_insert
BEFORE INSERT ON reward_safety_events
WHEN NEW.points < 0 OR NEW.liability_ore < 0
BEGIN SELECT RAISE(ABORT, 'invalid reward safety event'); END;
CREATE TRIGGER reward_safety_events_no_update
BEFORE UPDATE ON reward_safety_events
BEGIN SELECT RAISE(ABORT, 'reward_safety_events are append-only'); END;
CREATE TRIGGER reward_safety_events_no_delete
BEFORE DELETE ON reward_safety_events
BEGIN SELECT RAISE(ABORT, 'reward_safety_events are append-only'); END;
SQL);
        }
    }

    private function dropAppendOnlyTrigger(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS reward_safety_events_append_only ON reward_safety_events; DROP FUNCTION IF EXISTS prevent_reward_safety_event_mutation();');
        } elseif ($driver === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS reward_safety_events_no_update; DROP TRIGGER IF EXISTS reward_safety_events_no_delete;');
        }
    }
};

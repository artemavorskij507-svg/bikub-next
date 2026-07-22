<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION reject_reward_point_ledger_changes() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'reward_point_ledger is append-only';
END;
$$ LANGUAGE plpgsql;
CREATE TRIGGER trg_reject_reward_point_ledger_update BEFORE UPDATE ON reward_point_ledger FOR EACH ROW EXECUTE FUNCTION reject_reward_point_ledger_changes();
CREATE TRIGGER trg_reject_reward_point_ledger_delete BEFORE DELETE ON reward_point_ledger FOR EACH ROW EXECUTE FUNCTION reject_reward_point_ledger_changes();
SQL);
            return;
        }
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER trg_reject_reward_point_ledger_update BEFORE UPDATE ON reward_point_ledger BEGIN SELECT RAISE(ABORT, 'reward_point_ledger is append-only'); END");
            DB::unprepared("CREATE TRIGGER trg_reject_reward_point_ledger_delete BEFORE DELETE ON reward_point_ledger BEGIN SELECT RAISE(ABORT, 'reward_point_ledger is append-only'); END");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_reject_reward_point_ledger_update ON reward_point_ledger; DROP TRIGGER IF EXISTS trg_reject_reward_point_ledger_delete ON reward_point_ledger; DROP FUNCTION IF EXISTS reject_reward_point_ledger_changes();');
            return;
        }
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_reject_reward_point_ledger_update; DROP TRIGGER IF EXISTS trg_reject_reward_point_ledger_delete;');
        }
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only enforcement for accepted quote allocation snapshots on PostgreSQL.
 *
 * Application-level immutability is handled in the model (booted() update/delete
 * guards). This migration adds defense-in-depth at the database layer so direct
 * UPDATE/DELETE statements (bypassing Eloquent) are rejected.
 *
 * Exception: the accepted_by_user_id foreign key uses nullOnDelete, so deleting
 * the accepting user issues a system-generated UPDATE that only sets
 * accepted_by_user_id = NULL while leaving every other column identical. That
 * specific nullification is permitted; any other change is rejected.
 *
 * down(): removes the triggers FIRST, then the function, so repeated up/down is
 * safe and a subsequent table drop (during migration rollback) succeeds.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION reject_order_price_quote_allocation_snapshot_changes()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                -- Permit only the FK-driven nullification of accepted_by_user_id.
                IF (TG_OP = 'UPDATE') THEN
                    IF (NEW.accepted_by_user_id IS NULL AND OLD.accepted_by_user_id IS NOT NULL)
                       AND (OLD.order_id IS NOT DISTINCT FROM NEW.order_id)
                       AND (OLD.order_price_quote_id IS NOT DISTINCT FROM NEW.order_price_quote_id)
                       AND (OLD.order_price_quote_version_id IS NOT DISTINCT FROM NEW.order_price_quote_version_id)
                       AND (OLD.accepted_at IS NOT DISTINCT FROM NEW.accepted_at)
                       AND (OLD.calculation_version IS NOT DISTINCT FROM NEW.calculation_version)
                       AND (OLD.canonical_lines::jsonb IS NOT DISTINCT FROM NEW.canonical_lines::jsonb)
                       AND (OLD.gross_bikube_eligible_ore IS NOT DISTINCT FROM NEW.gross_bikube_eligible_ore)
                       AND (OLD.internal_discount_ore IS NOT DISTINCT FROM NEW.internal_discount_ore)
                       AND (OLD.points_redemption_ore IS NOT DISTINCT FROM NEW.points_redemption_ore)
                       AND (OLD.eligible_bikube_owned_amount_ore IS NOT DISTINCT FROM NEW.eligible_bikube_owned_amount_ore)
                       AND (OLD.quote_subtotal_ore IS NOT DISTINCT FROM NEW.quote_subtotal_ore)
                       AND (OLD.quote_fees_ore IS NOT DISTINCT FROM NEW.quote_fees_ore)
                       AND (OLD.quote_discounts_ore IS NOT DISTINCT FROM NEW.quote_discounts_ore)
                       AND (OLD.quote_tax_ore IS NOT DISTINCT FROM NEW.quote_tax_ore)
                       AND (OLD.quote_total_ore IS NOT DISTINCT FROM NEW.quote_total_ore)
                       AND (OLD.checksum IS NOT DISTINCT FROM NEW.checksum)
                       AND (OLD.source IS NOT DISTINCT FROM NEW.source)
                       AND (OLD.metadata::jsonb IS NOT DISTINCT FROM NEW.metadata::jsonb)
                    THEN
                        RETURN NEW;
                    END IF;
                END IF;

                RAISE EXCEPTION 'order_price_quote_allocation_snapshots is append-only: UPDATE/DELETE is not permitted'
                    USING ERRCODE = '42501',
                          DETAIL = 'Direct UPDATE/DELETE on accepted quote allocation snapshots is forbidden.',
                          HINT = 'Snapshots are immutable; create via the accepted-quote snapshot service only.';
                RETURN NULL;
            END;
            $$;
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS trg_reject_snapshot_update ON order_price_quote_allocation_snapshots');
        DB::statement(<<<'SQL'
            CREATE TRIGGER trg_reject_snapshot_update
                BEFORE UPDATE ON order_price_quote_allocation_snapshots
                FOR EACH ROW
                EXECUTE FUNCTION reject_order_price_quote_allocation_snapshot_changes();
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS trg_reject_snapshot_delete ON order_price_quote_allocation_snapshots');
        DB::statement(<<<'SQL'
            CREATE TRIGGER trg_reject_snapshot_delete
                BEFORE DELETE ON order_price_quote_allocation_snapshots
                FOR EACH ROW
                EXECUTE FUNCTION reject_order_price_quote_allocation_snapshot_changes();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Drop triggers first, then the function, so the table can still be dropped.
        DB::statement('DROP TRIGGER IF EXISTS trg_reject_snapshot_update ON order_price_quote_allocation_snapshots');
        DB::statement('DROP TRIGGER IF EXISTS trg_reject_snapshot_delete ON order_price_quote_allocation_snapshots');
        DB::statement('DROP FUNCTION IF EXISTS reject_order_price_quote_allocation_snapshot_changes()');
    }
};

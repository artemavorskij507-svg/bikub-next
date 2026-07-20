<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use Illuminate\Support\Facades\DB;

/**
 * Controls the PostgreSQL append-only trigger on order_price_quote_allocation_snapshots
 * so tests can perform intrinsic setup/teardown (tampering, row deletion) without
 * being blocked by the production immutability guard. On non-pgsql drivers this is a
 * no-op.
 */
trait SnapshotTriggerControl
{
    protected function withSnapshotTriggerDisabled(callable $callback): mixed
    {
        if (DB::getDriverName() !== 'pgsql') {
            return $callback();
        }
        DB::statement('ALTER TABLE order_price_quote_allocation_snapshots DISABLE TRIGGER trg_reject_snapshot_update');
        DB::statement('ALTER TABLE order_price_quote_allocation_snapshots DISABLE TRIGGER trg_reject_snapshot_delete');
        try {
            return $callback();
        } finally {
            DB::statement('ALTER TABLE order_price_quote_allocation_snapshots ENABLE TRIGGER trg_reject_snapshot_update');
            DB::statement('ALTER TABLE order_price_quote_allocation_snapshots ENABLE TRIGGER trg_reject_snapshot_delete');
        }
    }
}

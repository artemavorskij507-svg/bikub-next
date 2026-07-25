<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_events', function (Blueprint $table): void {
            $table->json('canonical_input')->nullable();
            $table->string('canonical_input_hash', 64)->nullable();

        });
        Schema::create('refund_allocation_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('payment_record_id')->constrained()->restrictOnDelete();
            $table->string('provider');
            $table->string('provider_refund_id');
            $table->string('payment_event_idempotency_key');
            $table->string('currency', 3);
            $table->unsignedBigInteger('refund_amount_ore');
            $table->string('scope');
            $table->json('canonical_allocations');
            $table->string('checksum', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['provider','provider_refund_id']);
            $table->unique(['provider','payment_event_idempotency_key'], 'refund_snapshot_event_unique');
        });
        Schema::create('refund_allocation_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refund_allocation_snapshot_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('ordinal');
            $table->string('source_type');
            $table->string('source_id');
            $table->unsignedBigInteger('amount_ore');
            $table->string('currency', 3);
            $table->string('checksum', 64);
            $table->unique(['refund_allocation_snapshot_id','ordinal'], 'refund_line_ordinal_unique');
        });
        DB::statement("CREATE UNIQUE INDEX payment_events_valid_idempotency ON payment_events(provider,idempotency_key) WHERE provider IS NOT NULL AND idempotency_key IS NOT NULL");
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE TRIGGER refund_snapshots_no_update BEFORE UPDATE ON refund_allocation_snapshots BEGIN SELECT RAISE(ABORT, 'refund_allocation_snapshot_immutable'); END");
            DB::statement("CREATE TRIGGER refund_snapshots_no_delete BEFORE DELETE ON refund_allocation_snapshots BEGIN SELECT RAISE(ABORT, 'refund_allocation_snapshot_immutable'); END");
            DB::statement("CREATE TRIGGER refund_lines_no_update BEFORE UPDATE ON refund_allocation_lines BEGIN SELECT RAISE(ABORT, 'refund_allocation_snapshot_immutable'); END");
            DB::statement("CREATE TRIGGER refund_lines_no_delete BEFORE DELETE ON refund_allocation_lines BEGIN SELECT RAISE(ABORT, 'refund_allocation_snapshot_immutable'); END");
            DB::statement("CREATE TRIGGER refund_snapshots_contract_insert BEFORE INSERT ON refund_allocation_snapshots WHEN NEW.refund_amount_ore <= 0 OR NEW.scope NOT IN ('partial','full') OR NEW.currency <> upper(NEW.currency) BEGIN SELECT RAISE(ABORT, 'refund_allocation_contract_invalid'); END");
            DB::statement("CREATE TRIGGER refund_lines_contract_insert BEFORE INSERT ON refund_allocation_lines WHEN NEW.amount_ore <= 0 OR NEW.currency <> upper(NEW.currency) BEGIN SELECT RAISE(ABORT, 'refund_allocation_contract_invalid'); END");
            DB::statement("CREATE TRIGGER payment_events_contract_insert BEFORE INSERT ON payment_events WHEN NEW.idempotency_key IS NOT NULL AND (NEW.provider IS NULL OR NEW.payload_hash IS NULL OR NEW.canonical_input_hash IS NULL OR NEW.canonical_input IS NULL) BEGIN SELECT RAISE(ABORT, 'payment_event_idempotency_contract_invalid'); END");
            DB::statement("CREATE TRIGGER payment_events_no_update BEFORE UPDATE ON payment_events BEGIN SELECT RAISE(ABORT, 'payment_event_immutable'); END");
            DB::statement("CREATE TRIGGER payment_events_no_delete BEFORE DELETE ON payment_events BEGIN SELECT RAISE(ABORT, 'payment_event_immutable'); END");
        } else {
            DB::unprepared("CREATE OR REPLACE FUNCTION reject_append_only_mutation() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'append_only_immutable'; END $$; CREATE TRIGGER refund_snapshots_append_only BEFORE UPDATE OR DELETE ON refund_allocation_snapshots FOR EACH ROW EXECUTE FUNCTION reject_append_only_mutation(); CREATE TRIGGER refund_lines_append_only BEFORE UPDATE OR DELETE ON refund_allocation_lines FOR EACH ROW EXECUTE FUNCTION reject_append_only_mutation(); CREATE TRIGGER payment_events_append_only BEFORE UPDATE OR DELETE ON payment_events FOR EACH ROW EXECUTE FUNCTION reject_append_only_mutation(); ALTER TABLE payment_events ADD CONSTRAINT payment_events_idempotency_contract CHECK (idempotency_key IS NULL OR (provider IS NOT NULL AND payload_hash IS NOT NULL AND canonical_input_hash IS NOT NULL AND canonical_input IS NOT NULL)); ALTER TABLE refund_allocation_snapshots ADD CONSTRAINT refund_snapshot_amount_positive CHECK (refund_amount_ore > 0), ADD CONSTRAINT refund_snapshot_scope_valid CHECK (scope IN ('partial','full')), ADD CONSTRAINT refund_snapshot_currency_upper CHECK (currency = upper(currency)); ALTER TABLE refund_allocation_lines ADD CONSTRAINT refund_line_amount_positive CHECK (amount_ore > 0), ADD CONSTRAINT refund_line_currency_upper CHECK (currency = upper(currency));");
        }
    }
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS payment_events_valid_idempotency');
        if (DB::getDriverName() !== 'sqlite') DB::unprepared('DROP FUNCTION IF EXISTS reject_append_only_mutation() CASCADE');
        Schema::dropIfExists('refund_allocation_lines');
        Schema::dropIfExists('refund_allocation_snapshots');

        Schema::table('payment_events', fn (Blueprint $table) => $table->dropColumn(['canonical_input','canonical_input_hash']));
    }
};

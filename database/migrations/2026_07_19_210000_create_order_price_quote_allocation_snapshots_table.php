<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_price_quote_allocation_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_price_quote_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('order_price_quote_version_id')->nullable()->constrained('order_price_quote_versions')->nullOnDelete();
            $table->foreignId('accepted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at');
            $table->string('calculation_version');
            $table->json('canonical_lines');
            foreach (['gross_bikube_eligible_ore','internal_discount_ore','points_redemption_ore','eligible_bikube_owned_amount_ore','quote_subtotal_ore','quote_fees_ore','quote_discounts_ore','quote_tax_ore','quote_total_ore'] as $column) {
                $table->unsignedBigInteger($column);
            }
            $table->string('checksum', 64);
            $table->string('source');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE order_price_quote_allocation_snapshots ADD CONSTRAINT chk_snapshot_checksum_hex CHECK (checksum ~ '^[0-9a-f]{64}$')");
            DB::statement('ALTER TABLE order_price_quote_allocation_snapshots ADD CONSTRAINT chk_snapshot_ore_nonneg CHECK (gross_bikube_eligible_ore >= 0 AND internal_discount_ore >= 0 AND points_redemption_ore >= 0 AND eligible_bikube_owned_amount_ore >= 0 AND quote_subtotal_ore >= 0 AND quote_fees_ore >= 0 AND quote_discounts_ore >= 0 AND quote_tax_ore >= 0 AND quote_total_ore >= 0)');
            DB::statement('ALTER TABLE order_price_quote_allocation_snapshots ADD CONSTRAINT chk_snapshot_eligible_le_gross CHECK (eligible_bikube_owned_amount_ore <= gross_bikube_eligible_ore)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE order_price_quote_allocation_snapshots DROP CONSTRAINT IF EXISTS chk_snapshot_checksum_hex');
            DB::statement('ALTER TABLE order_price_quote_allocation_snapshots DROP CONSTRAINT IF EXISTS chk_snapshot_ore_nonneg');
            DB::statement('ALTER TABLE order_price_quote_allocation_snapshots DROP CONSTRAINT IF EXISTS chk_snapshot_eligible_le_gross');
        }
        Schema::dropIfExists('order_price_quote_allocation_snapshots');
    }
};

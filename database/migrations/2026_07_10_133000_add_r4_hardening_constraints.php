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
        Schema::table('reward_benefit_entitlements', function (Blueprint $table) {
            $table->string('quote_basis_hash', 64)->nullable()->after('calculation_snapshot');
            $table->string('transition_reason')->nullable()->after('quote_basis_hash');
        });
        Schema::table('reward_point_redemptions', function (Blueprint $table) {
            $table->string('quote_basis_hash', 64)->nullable()->after('calculation_snapshot');
            $table->string('transition_reason')->nullable()->after('quote_basis_hash');
        });
        DB::statement("CREATE UNIQUE INDEX reward_entitlement_live_order_unique ON reward_benefit_entitlements (order_id) WHERE order_id IS NOT NULL AND status IN ('reserved','applied')");
        DB::statement("CREATE UNIQUE INDEX reward_redemption_live_order_unique ON reward_point_redemptions (order_id) WHERE status IN ('reserved','applied')");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS reward_entitlement_live_order_unique');
        DB::statement('DROP INDEX IF EXISTS reward_redemption_live_order_unique');
        Schema::table('reward_point_redemptions', function (Blueprint $table) { $table->dropColumn(['quote_basis_hash','transition_reason']); });
        Schema::table('reward_benefit_entitlements', function (Blueprint $table) { $table->dropColumn(['quote_basis_hash','transition_reason']); });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reward_loyalty_balances', function (Blueprint $table): void {
            $table->unsignedBigInteger('points_debt')->default(0)->after('points_expired');
        });
        Schema::create('reward_grant_reversals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reward_completed_order_grant_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('basis_type'); $table->string('basis_id'); $table->string('idempotency_key')->unique();
            $table->string('scope'); $table->unsignedBigInteger('points_reversed'); $table->unsignedBigInteger('debt_created')->default(0);
            $table->json('policy_snapshot'); $table->json('basis_snapshot'); $table->timestamp('created_at')->useCurrent();
            $table->unique(['basis_type','basis_id','reward_completed_order_grant_id'],'reward_reversal_basis_grant_unique');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('reward_grant_reversals');
        Schema::table('reward_loyalty_balances', fn (Blueprint $table) => $table->dropColumn('points_debt'));
    }
};

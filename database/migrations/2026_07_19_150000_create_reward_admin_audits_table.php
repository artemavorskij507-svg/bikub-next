<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('reward_admin_audits', function (Blueprint $table): void {
            $table->id(); $table->foreignId('actor_id')->constrained('users')->restrictOnDelete(); $table->string('action')->index();
            $table->string('entity_type')->index(); $table->string('entity_id')->index(); $table->json('before_state')->nullable(); $table->json('after_state')->nullable();
            $table->string('reason_code'); $table->text('internal_note')->nullable(); $table->string('correlation_id')->index(); $table->string('idempotency_key')->nullable()->unique();
            $table->json('request_context')->nullable(); $table->timestamp('created_at')->useCurrent(); $table->index(['actor_id', 'created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('reward_admin_audits'); }
};

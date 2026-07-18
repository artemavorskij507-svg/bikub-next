<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('reward_program_policy_versions', function (Blueprint $table): void {
            $table->id(); $table->unsignedInteger('version')->unique(); $table->string('state')->default('draft')->index();
            $table->json('rules')->nullable(); $table->timestamp('effective_from')->nullable()->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete(); $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete(); $table->text('submission_reason')->nullable(); $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete(); $table->timestamp('activated_at')->nullable();
            $table->foreignId('activated_by')->nullable()->constrained('users')->restrictOnDelete(); $table->timestamp('retired_at')->nullable();
            $table->foreignId('retired_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('creation_reason'); $table->text('approval_reason')->nullable(); $table->text('activation_reason')->nullable(); $table->text('retirement_reason')->nullable();
            $table->timestamps();
        });
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE reward_program_policy_versions ADD CONSTRAINT reward_program_policy_versions_state_check CHECK (state IN ('draft','approved','active','retired'))");
            DB::statement("CREATE UNIQUE INDEX reward_program_policy_versions_one_active ON reward_program_policy_versions (state) WHERE state = 'active'");
        }
    }
    public function down(): void { Schema::dropIfExists('reward_program_policy_versions'); }
};

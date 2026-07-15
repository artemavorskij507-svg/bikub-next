<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_completion_proofs', function (Blueprint $table): void {
            $table->string('file_checksum')->nullable();
            $table->string('idempotency_key')->nullable()->unique();
            $table->timestamp('admin_reviewed_at')->nullable();
            $table->timestamp('revision_requested_at')->nullable();
            $table->text('revision_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_completion_proofs', function (Blueprint $table): void {
            $table->dropColumn(['file_checksum', 'idempotency_key', 'admin_reviewed_at', 'revision_requested_at', 'revision_reason']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_delivery_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('notification_uuid');
            $table->string('channel');
            $table->string('notification_class');
            $table->string('event_key')->nullable();
            $table->nullableMorphs('recipient');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action_url')->nullable();
            $table->string('status')->default('queued')->index();
            $table->unsignedInteger('retry_count')->default(0);
            $table->text('provider_error')->nullable();
            $table->string('idempotency_key')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_resent_at')->nullable();
            $table->unsignedInteger('resent_count')->default(0);
            $table->timestamps();

            $table->unique(['notification_uuid', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_delivery_logs');
    }
};

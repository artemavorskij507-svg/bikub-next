<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reward_store_partner_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_store_partner_id')->constrained('reward_store_partners')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role')->default('viewer'); // owner | operator | viewer
            $table->string('status')->default('active'); // active | paused | revoked
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['reward_store_partner_id', 'user_id'], 'rspu_partner_user_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reward_store_partner_user');
    }
};
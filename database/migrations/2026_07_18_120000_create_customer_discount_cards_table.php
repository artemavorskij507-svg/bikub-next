<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_discount_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('store_name');          // e.g. Rema 1000, Coop, KIWI
            $table->string('card_label')->nullable();
            $table->string('card_number')->nullable(); // customer-provided; stored as-is
            $table->string('barcode')->nullable();     // customer-provided reference
            $table->text('note')->nullable();
            $table->boolean('is_test_fixture')->default(false);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'is_test_fixture']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_discount_cards');
    }
};

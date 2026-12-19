<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negotiations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot of base product price at offer creation to detect significant price shifts after deal.
            $table->unsignedBigInteger('initial_product_price');
            $table->unsignedBigInteger('buyer_offer_price');
            $table->unsignedBigInteger('seller_counter_price')->nullable();
            $table->unsignedBigInteger('locked_price')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedTinyInteger('round_count')->default(1);
            $table->unsignedTinyInteger('max_rounds')->default(3);
            $table->string('last_actor', 20)->default('buyer');
            $table->string('status', 20)->default('pending');
            $table->string('buyer_note', 255)->nullable();
            $table->string('seller_note', 255)->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'buyer_id', 'status']);
            $table->index(['seller_profile_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('negotiations');
    }
};

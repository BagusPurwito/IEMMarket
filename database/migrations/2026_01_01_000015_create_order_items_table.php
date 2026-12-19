<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('negotiation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 200);
            $table->string('product_brand', 100)->nullable();
            $table->string('product_image')->nullable();
            $table->json('product_specs_snapshot')->nullable();
            $table->string('pricing_type', 20)->default('normal');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('original_unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('weight_grams');
            $table->unsignedBigInteger('line_total');
            $table->timestamps();

            $table->index(['order_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};

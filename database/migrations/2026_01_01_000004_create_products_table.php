<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 200);
            $table->string('slug', 220)->unique();
            $table->string('brand', 100);
            $table->string('sku', 80)->nullable();
            $table->string('short_description', 255)->nullable();
            $table->longText('description');
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('weight_grams')->default(250);
            $table->string('condition', 20)->default('new');
            $table->string('completeness', 30)->default('fullset');
            $table->json('completeness_checklist')->nullable();
            $table->string('warranty_info', 150)->nullable();
            $table->string('driver_type', 80)->nullable();
            $table->string('driver_configuration', 150)->nullable();
            $table->string('impedance_ohm', 40)->nullable();
            $table->string('sensitivity_db', 40)->nullable();
            $table->string('frequency_response', 60)->nullable();
            $table->string('connector_type', 40)->nullable();
            $table->string('termination_type', 40)->nullable();
            $table->string('sound_signature', 80)->nullable();
            $table->json('specs_extra')->nullable();
            $table->boolean('is_negotiable')->default(true);
            $table->unsignedBigInteger('min_negotiable_price')->nullable();
            $table->unsignedTinyInteger('max_nego_rounds')->default(3);
            $table->unsignedBigInteger('last_nego_deal_price')->nullable();
            $table->timestamp('last_nego_deal_at')->nullable();
            $table->unsignedInteger('nego_deals_count')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0.00);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedInteger('sold_count')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->string('dominant_color_hex', 7)->nullable();
            $table->json('visual_signature')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['is_active', 'category_id']);
            $table->index(['seller_profile_id', 'is_active']);
            $table->index('brand');
            $table->index('driver_type');
            $table->index('connector_type');
            $table->index('termination_type');
            $table->index('condition');
            $table->index('price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

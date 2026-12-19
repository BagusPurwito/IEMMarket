<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('store_name', 120);
            $table->string('store_slug', 140)->unique();
            $table->string('store_logo')->nullable();
            $table->string('store_banner')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('origin_province_id')->nullable();
            $table->string('origin_province_name', 100)->nullable();
            $table->unsignedInteger('origin_city_id')->nullable();
            $table->string('origin_city_name', 120);
            $table->string('origin_postal_code', 15)->nullable();
            $table->string('bank_name', 60);
            $table->string('bank_account_number', 60);
            $table->string('bank_account_holder', 120);
            // Separate escrow-held pending_balance from withdrawable receivable_balance.
            $table->unsignedBigInteger('pending_balance')->default(0);
            $table->unsignedBigInteger('receivable_balance')->default(0);
            $table->unsignedBigInteger('total_withdrawn')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0.00);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedInteger('total_sales')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'origin_city_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_profiles');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 50)->default('Rumah');
            $table->string('recipient_name', 120);
            $table->string('recipient_phone', 30);
            $table->unsignedInteger('province_id')->nullable();
            $table->string('province_name', 100);
            $table->unsignedInteger('city_id')->nullable();
            $table->string('city_name', 120);
            $table->string('district', 120)->nullable();
            $table->string('postal_code', 15);
            $table->text('full_address');
            $table->string('notes', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};

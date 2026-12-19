<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->string('checkout_group_code', 50)->nullable()->index();
            $table->string('idempotency_key', 100)->nullable()->index();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained()->nullOnDelete();
            $table->string('voucher_code', 40)->nullable();
            $table->string('payment_method_code', 40)->nullable();
            $table->string('payment_method_name', 100)->nullable();
            $table->string('payment_virtual_account', 80)->nullable();

            // Immutable shipping address snapshot at checkout time.
            $table->string('shipping_recipient_name', 120);
            $table->string('shipping_recipient_phone', 30);
            $table->string('shipping_province_name', 100);
            $table->unsignedInteger('shipping_city_id')->nullable();
            $table->string('shipping_city_name', 120);
            $table->string('shipping_district', 120)->nullable();
            $table->string('shipping_postal_code', 15);
            $table->text('shipping_full_address');

            $table->string('courier_code', 30);
            $table->string('courier_name', 80);
            $table->string('courier_service', 80);
            $table->string('shipping_etd', 40)->nullable();
            $table->unsignedInteger('total_weight_grams');
            $table->string('tracking_number', 100)->nullable();

            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('voucher_discount')->default(0);
            $table->unsignedBigInteger('service_fee')->default(0);
            $table->unsignedBigInteger('grand_total');
            $table->unsignedBigInteger('seller_payout_amount')->default(0);

            $table->string('status', 30)->default('pending_payment');
            $table->timestamp('payment_due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->string('dispute_evidence_path')->nullable();
            $table->text('buyer_notes')->nullable();
            $table->timestamps();

            $table->unique(['buyer_id', 'seller_profile_id', 'idempotency_key'], 'orders_buyer_seller_idempotency_unique');
            $table->index(['buyer_id', 'status']);
            $table->index(['seller_profile_id', 'status']);
            $table->index(['status', 'payment_due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

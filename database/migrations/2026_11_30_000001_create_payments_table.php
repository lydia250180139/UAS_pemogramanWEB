<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 80)->unique();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('transaction_id', 100)->nullable()->index();
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('IDR');
            $table->decimal('original_shipping_cost', 15, 2)->nullable();
            $table->char('original_shipping_currency', 3)->nullable();
            $table->string('payment_method', 30)->default('qris');
            $table->string('status', 20)->default('pending')->index();
            $table->text('qris_url')->nullable();
            $table->text('qr_string')->nullable();
            $table->dateTime('expiry_time')->nullable();
            $table->dateTime('transaction_time')->nullable();
            $table->dateTime('settled_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->json('last_webhook_payload')->nullable();
            $table->timestamps();

            $table->index(['shipment_id', 'status']);
            $table->index(['customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

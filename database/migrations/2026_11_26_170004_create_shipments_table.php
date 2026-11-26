<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 40)->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->restrictOnDelete();
            $table->foreignId('origin_location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_location_id')->constrained('locations')->restrictOnDelete();

            $table->string('cargo_type', 100);
            $table->text('cargo_description');
            $table->decimal('weight', 12, 2);
            $table->decimal('volume', 12, 2);

            $table->decimal('cargo_value', 15, 2);
            $table->char('cargo_currency', 3);
            $table->decimal('shipping_cost', 15, 2);
            $table->char('shipping_currency', 3);

            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival')->index();
            $table->dateTime('estimated_arrival')->nullable();
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('actual_arrival')->nullable();

            $table->string('current_status', 30)->default('CREATED')->index();
            $table->boolean('is_delayed')->default(false)->index();
            $table->decimal('delay_hours', 8, 2)->default(0);
            $table->string('delay_severity', 20)->nullable();
            $table->text('delay_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'current_status']);
            $table->index(['carrier_id', 'current_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};

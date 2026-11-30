<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'payment_status')) {
                $table->dropIndex(['payment_status']);
                $table->dropColumn('payment_status');
            }
            if (Schema::hasColumn('shipments', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });
    }

    public function down(): void
    {
        // Intentionally left empty; payment gateway artifacts are permanently retired.
    }
};

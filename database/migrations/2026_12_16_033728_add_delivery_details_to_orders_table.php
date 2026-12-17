<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('delivery_address')->nullable();
            $table->decimal('delivery_distance_km', 5, 2)->nullable();
            $table->unsignedInteger('delivery_rate_per_km')->nullable();
            $table->unsignedInteger('delivery_fee')->nullable();

            $table->enum('delivery_fee_status', [
                'pending',
                'awaiting_approval',
                'approved',
                'rejected',
            ])->nullable()->after('delivery_fee');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_address',
                'delivery_distance_km',
                'delivery_rate_per_km',
                'delivery_fee',
                'delivery_fee_status',
            ]);
        });
    }
};

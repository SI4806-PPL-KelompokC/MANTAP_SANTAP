<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('vendor_name_snapshot')->nullable()->after('vendor_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('food_name_snapshot')->nullable()->after('food_listing_id');
            $table->text('pickup_location_snapshot')->nullable()->after('food_name_snapshot');
            $table->time('pickup_time_start_snapshot')->nullable()->after('pickup_location_snapshot');
            $table->time('pickup_time_end_snapshot')->nullable()->after('pickup_time_start_snapshot');
        });

        Schema::table('donation_claims', function (Blueprint $table) {
            $table->string('vendor_name_snapshot')->nullable()->after('user_id');
            $table->string('food_name_snapshot')->nullable()->after('vendor_name_snapshot');
            $table->text('pickup_location_snapshot')->nullable()->after('food_name_snapshot');
            $table->time('pickup_time_start_snapshot')->nullable()->after('pickup_location_snapshot');
            $table->time('pickup_time_end_snapshot')->nullable()->after('pickup_time_start_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('donation_claims', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_name_snapshot',
                'food_name_snapshot',
                'pickup_location_snapshot',
                'pickup_time_start_snapshot',
                'pickup_time_end_snapshot',
            ]);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'food_name_snapshot',
                'pickup_location_snapshot',
                'pickup_time_start_snapshot',
                'pickup_time_end_snapshot',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('vendor_name_snapshot');
        });
    }
};

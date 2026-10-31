<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('food_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description');
            $table->string('category', 100);
            $table->unsignedInteger('initial_quantity');
            $table->unsignedInteger('available_quantity');
            $table->text('pickup_location');
            $table->time('pickup_time_start');
            $table->time('pickup_time_end');
            $table->date('expiry_date');
            $table->decimal('price', 10, 2)->nullable();
            $table->unsignedTinyInteger('discount_percentage')->nullable();
            $table->string('photo')->nullable();
            $table->string('mechanism', 20); // 'donation' or 'special_discount'
            $table->string('approval_status', 20)->default('pending'); // 'pending', 'approved', 'rejected'
            $table->string('status', 20)->default('pending'); // 'pending', 'active', 'completed', 'cancelled'
            $table->timestamps();

            $table->index('mechanism');
            $table->index('approval_status');
            $table->index('status');
            $table->index('expiry_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_listings');
    }
};

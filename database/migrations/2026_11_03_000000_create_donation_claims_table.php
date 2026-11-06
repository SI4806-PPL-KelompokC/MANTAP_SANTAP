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
        Schema::create('donation_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // relawan
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('claimed'); // 'claimed', 'picked_up', 'distributed', 'completed', 'cancelled'
            $table->text('pickup_notes')->nullable();
            $table->string('proof_photo')->nullable();
            $table->timestamp('claimed_at')->useCurrent();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('distributed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('food_listing_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donation_claims');
    }
};


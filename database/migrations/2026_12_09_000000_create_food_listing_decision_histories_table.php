<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_listing_decision_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')
                ->constrained('food_listings')
                ->restrictOnDelete();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('action', 30);
            $table->string('approval_status_from', 20)->nullable();
            $table->string('approval_status_to', 20);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['food_listing_id', 'created_at', 'id'], 'fl_decision_history_listing_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_listing_decision_histories');
    }
};

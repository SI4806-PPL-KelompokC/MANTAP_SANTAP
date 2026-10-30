<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Do not silently assign a role to existing accounts.
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Shared user migration requires an empty users table. Existing accounts need a reviewed role backfill plan; do not delete data to bypass this check.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20);
            $table->string('phone_number', 30)->nullable();
            $table->text('address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone_number', 'address']);
        });
    }
};

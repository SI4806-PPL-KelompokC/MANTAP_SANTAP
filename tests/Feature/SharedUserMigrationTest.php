<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SharedUserMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_accounts_are_preserved_and_not_assigned_an_arbitrary_role(): void
    {
        $user = User::factory()->create();
        $migration = require database_path('migrations/2026_10_29_000000_add_shared_fields_to_users_table.php');
        // Recreate the legacy table state only in the isolated test database.
        $migration->down();

        try {
            $migration->up();
            $this->fail('Migration must refuse to guess roles for existing accounts.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('reviewed role backfill plan', $exception->getMessage());
        }

        $this->assertTrue(DB::table('users')->where('id', $user->id)->exists());
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasColumn('users', 'phone_number'));
        $this->assertFalse(Schema::hasColumn('users', 'address'));
    }
}

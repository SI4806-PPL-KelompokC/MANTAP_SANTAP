<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_created_through_interactive_internal_seeder(): void
    {
        $this->artisan('db:seed', ['--class' => AdminSeeder::class])
            ->expectsQuestion('Nama admin', 'Admin Internal')
            ->expectsQuestion('Email admin', 'ADMIN@example.com')
            ->expectsQuestion('Kata sandi admin (minimal 8 karakter)', 'strong-password-123')
            ->expectsOutput('Akun admin berhasil dibuat.')
            ->assertExitCode(0);

        $user = User::sole();
        $this->assertSame('admin', $user->role);
        $this->assertSame('admin@example.com', $user->email);
        $this->assertTrue(Hash::check('strong-password-123', $user->password));
    }
}

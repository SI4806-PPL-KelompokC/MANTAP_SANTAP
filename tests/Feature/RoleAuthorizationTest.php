<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Test-only routes: no feature-module endpoints are introduced.
        Route::middleware(['web', 'auth', 'role:vendor,admin'])
            ->get('/_test/vendor-access', fn () => 'allowed');
        Route::middleware(['web', 'auth', 'role:admin'])
            ->get('/_test/admin-access', fn () => 'allowed');
    }

    public static function accessCases(): array
    {
        return [['vendor', 200], ['admin', 200], ['customer', 403], ['relawan', 403]];
    }

    #[DataProvider('accessCases')]
    public function test_role_middleware_checks_allowed_roles(string $role, int $status): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get('/_test/vendor-access')->assertStatus($status);
    }

    public function test_guest_is_redirected_before_role_check(): void
    {
        $this->get('/_test/vendor-access')->assertRedirect('/login');
    }

    public function test_vendor_cannot_access_admin_route(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'vendor']))
            ->get('/_test/admin-access')->assertForbidden();
    }

    public function test_unknown_role_is_denied(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'unknown']))
            ->get('/_test/vendor-access')->assertForbidden();
    }
}

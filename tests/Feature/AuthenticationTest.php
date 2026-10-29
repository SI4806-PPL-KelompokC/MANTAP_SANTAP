<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public static function publicRoles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('publicRoles')]
    public function test_public_registration_creates_and_authenticates_each_allowed_role(string $role): void
    {
        $this->get('/register')->assertOk()->assertSee('name="_token"', false)->assertDontSee('value="admin"', false);
        $this->withSession(['before_login' => true]);
        $oldId = session()->getId();

        $this->post('/register', $this->registration(['role' => $role]))
            ->assertRedirect('/dashboard')->assertSessionHasNoErrors();

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($role, $user->role);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNull($user->phone_number);
        $this->assertNull($user->address);
        $this->assertNotSame($oldId, session()->getId());
    }

    public static function invalidRegistrations(): array
    {
        return [
            'admin' => [['role' => 'admin'], 'role'],
            'unknown role' => [['role' => 'owner'], 'role'],
            'missing role' => [['role' => ''], 'role'],
            'invalid email' => [['email' => 'invalid'], 'email'],
            'empty name' => [['name' => ''], 'name'],
            'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'mismatched password' => [['password_confirmation' => 'different'], 'password'],
        ];
    }

    #[DataProvider('invalidRegistrations')]
    public function test_invalid_registration_is_rejected(array $changes, string $field): void
    {
        $this->post('/register', $this->registration($changes))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_registration_normalizes_email_and_rejects_duplicates(): void
    {
        User::factory()->create(['email' => 'user@example.com']);
        $this->post('/register', $this->registration(['email' => ' USER@EXAMPLE.COM ']))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_regenerates_session_and_honors_intended_destination(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->withSession(['url.intended' => url('/dashboard')]);
        $oldId = session()->getId();

        $this->post('/login', ['email' => ' USER@EXAMPLE.COM ', 'password' => 'password'])
            ->assertRedirect('/dashboard')->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldId, session()->getId());
        $this->get('/dashboard')->assertOk();
    }

    public function test_login_rejects_wrong_credentials(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_validates_required_credentials(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_throttled_even_with_correct_password(): void
    {
        $user = User::factory()->create();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_regenerates_csrf_token(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['private_marker' => 'secret']);
        $oldId = session()->getId();
        $oldToken = session()->token();

        $this->post('/logout')->assertRedirect('/login')->assertSessionMissing('private_marker');

        $this->assertGuest();
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_guest_cannot_access_protected_page(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->getJson('/dashboard')->assertUnauthorized();
    }

    public function test_authenticated_users_cannot_use_guest_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/register')->assertRedirect('/dashboard');
        $this->get('/login')->assertRedirect('/dashboard');
        $this->post('/register', $this->registration())->assertRedirect('/dashboard');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_logout_requires_post(): void
    {
        $this->actingAs(User::factory()->create())->get('/logout')->assertStatus(405);
        $this->assertAuthenticated();
    }

    public static function csrfEndpoints(): array
    {
        return [['/register'], ['/login'], ['/logout']];
    }

    #[DataProvider('csrfEndpoints')]
    public function test_authentication_posts_require_csrf_protection(string $endpoint): void
    {
        // Laravel bypasses CSRF during tests; enable the real check for this assertion.
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $user = User::factory()->create();
        if ($endpoint === '/logout') {
            $this->actingAs($user);
        }
        $this->post($endpoint, $this->registration())->assertStatus(419);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->isFillable('role'));
    }

    private function registration(array $changes = []): array
    {
        return array_replace([
            'name' => 'Pengguna SANTAP',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'customer',
        ], $changes);
    }
}

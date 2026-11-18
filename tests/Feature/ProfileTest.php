<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [['vendor'], ['customer'], ['relawan'], ['admin']];
    }

    #[DataProvider('roles')]
    public function test_each_role_can_view_its_own_profile(string $role): void
    {
        $user = User::factory()->create([
            'name' => 'Pemilik Profil',
            'email' => 'own@example.test',
            'role' => $role,
            'phone_number' => '081234567890',
            'address' => 'Jalan Pangan 12, Bandung',
        ]);
        $other = User::factory()->create(['email' => 'other@example.test']);

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertViewIs('profile.show')
            ->assertViewHas('user', fn (User $profile) => $profile->is($user))
            ->assertSeeText('Pemilik Profil')
            ->assertSeeText('own@example.test')
            ->assertSeeText(ucfirst($role))
            ->assertSeeText('081234567890')
            ->assertSeeText('Jalan Pangan 12, Bandung')
            ->assertDontSeeText($other->email)
            ->assertDontSee($user->password, false);
    }

    public function test_guest_cannot_view_profile(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
        $this->getJson('/profile')->assertUnauthorized();
    }

    public static function emptyFields(): array
    {
        return [[null], [''], ['   ']];
    }

    #[DataProvider('emptyFields')]
    public function test_empty_optional_fields_have_readable_fallback(?string $value): void
    {
        $user = User::factory()->create(['phone_number' => $value, 'address' => $value]);

        $response = $this->actingAs($user)->get('/profile')->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'Belum diisi'));
    }

    public function test_query_parameters_cannot_select_another_users_profile(): void
    {
        $user = User::factory()->create(['email' => 'own@example.test']);
        $other = User::factory()->create([
            'email' => 'private@example.test',
            'phone_number' => '089999999999',
            'address' => 'Alamat privat pengguna lain',
        ]);

        $this->actingAs($user)->get('/profile?'.http_build_query([
            'id' => $other->id, 'user_id' => $other->id, 'user' => $other->id,
        ]))->assertOk()
            ->assertViewHas('user', fn (User $profile) => $profile->is($user))
            ->assertSeeText($user->email)
            ->assertDontSeeText($other->email)
            ->assertDontSeeText($other->phone_number)
            ->assertDontSeeText($other->address);
    }

    public function test_profile_routes_do_not_accept_user_ids(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->get('/users/'.$other->id.'/profile')->assertNotFound();
        $this->get('/profile/'.$other->id)->assertNotFound();
    }

    public function test_profile_rejects_unsupported_write_methods(): void
    {
        $user = User::factory()->create(['name' => 'Nama asli']);
        $this->actingAs($user);

        foreach (['POST', 'PUT', 'DELETE'] as $method) {
            $this->call($method, '/profile', ['name' => 'Nama berubah', 'role' => 'admin'])->assertStatus(405);
        }

        $this->assertSame('Nama asli', $user->fresh()->name);
        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_profile_values_are_escaped(): void
    {
        $user = User::factory()->create([
            'name' => '<script>alert(1)</script>',
            'address' => '<img src=x onerror=alert(1)>',
        ]);

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->address)
            ->assertDontSee($user->name, false)
            ->assertDontSee($user->address, false);
    }
}

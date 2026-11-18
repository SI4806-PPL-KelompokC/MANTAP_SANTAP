<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [['vendor'], ['customer'], ['relawan'], ['admin']];
    }

    #[DataProvider('roles')]
    public function test_each_role_can_open_own_edit_form(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get(route('profile.edit'))->assertOk()
            ->assertViewIs('profile.edit')
            ->assertViewHas('user', fn (User $profile) => $profile->is($user))
            ->assertSee($user->email)
            ->assertSee('readonly', false)
            ->assertSee('name="_token"', false);
    }

    #[DataProvider('roles')]
    public function test_each_role_can_update_profile_and_see_saved_data(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $before = $user->fresh()->getRawOriginal();

        $this->actingAs($user)->patch(route('profile.update'), $this->values())
            ->assertRedirect(route('profile.show'))->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', ['id' => $user->id] + $this->values());
        $saved = $user->fresh()->getRawOriginal();
        foreach (['id', 'email', 'role', 'password', 'remember_token', 'email_verified_at', 'created_at'] as $field) {
            $this->assertSame($before[$field], $saved[$field]);
        }
        $this->get('/profile')->assertOk()->assertSeeText('Nama Terbaru')
            ->assertSeeText('081234567890')->assertSeeText('Jalan Pangan 20');
    }

    public function test_guest_cannot_open_edit_form_or_update(): void
    {
        $this->get('/profile/edit')->assertRedirect(route('login'));
        $this->patch('/profile', $this->values())->assertRedirect(route('login'));
        $this->patchJson('/profile', $this->values())->assertUnauthorized();
        $this->assertDatabaseCount('users', 0);
    }

    public static function emptyValues(): array
    {
        return [[null], [''], ['   ']];
    }

    #[DataProvider('emptyValues')]
    public function test_optional_fields_can_be_cleared(?string $empty): void
    {
        $user = User::factory()->create(['phone_number' => '08111111111', 'address' => 'Alamat lama']);
        $this->actingAs($user)->patch('/profile', $this->values([
            'phone_number' => $empty, 'address' => $empty,
        ]))->assertSessionHasNoErrors()->assertRedirect('/profile');
        $this->assertNull($user->fresh()->phone_number);
        $this->assertNull($user->fresh()->address);
        $this->get('/profile')->assertSeeText('Belum diisi');
    }

    public function test_omitted_optional_fields_preserve_existing_values(): void
    {
        $user = User::factory()->create(['phone_number' => '08111111111', 'address' => 'Alamat lama']);
        $this->actingAs($user)->patch('/profile', ['name' => 'Nama Baru'])->assertSessionHasNoErrors();
        $this->assertSame('08111111111', $user->fresh()->phone_number);
        $this->assertSame('Alamat lama', $user->fresh()->address);
    }

    public static function invalidValues(): array
    {
        return [
            'empty name' => [['name' => '   '], 'name'],
            'name type' => [['name' => ['invalid']], 'name'],
            'long name' => [['name' => str_repeat('a', 256)], 'name'],
            'phone type' => [['phone_number' => ['invalid']], 'phone_number'],
            'long phone' => [['phone_number' => str_repeat('1', 31)], 'phone_number'],
            'address type' => [['address' => ['invalid']], 'address'],
            'long address' => [['address' => str_repeat('a', 2001)], 'address'],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_data_does_not_change_profile(array $changes, string $field): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->getRawOriginal();
        $this->actingAs($user)->from('/profile/edit')->patch('/profile', $this->values($changes))
            ->assertRedirect('/profile/edit')->assertSessionHasErrors($field);
        $this->get('/profile/edit')->assertOk();
        $this->assertSame($before, $user->fresh()->getRawOriginal());
    }

    public function test_identity_and_sensitive_input_cannot_change_account_or_target_another_user(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create();
        $before = $user->fresh()->getRawOriginal();
        $otherBefore = $other->fresh()->getRawOriginal();
        $this->actingAs($user)->patch('/profile?user_id='.$other->id, $this->values([
            'id' => $other->id, 'user_id' => $other->id,
            'role' => 'admin', 'email' => 'changed@example.test',
            'password' => 'changed-password', 'remember_token' => 'changed-token',
            'email_verified_at' => null,
        ]))->assertRedirect('/profile')->assertSessionHasNoErrors();

        $saved = $user->fresh()->getRawOriginal();
        foreach (['id', 'role', 'email', 'password', 'remember_token', 'email_verified_at'] as $field) {
            $this->assertSame($before[$field], $saved[$field]);
        }
        $this->assertSame('Nama Terbaru', $user->fresh()->name);
        $this->assertSame($otherBefore, $other->fresh()->getRawOriginal());
        $this->get('/profile/edit?user_id='.$other->id)
            ->assertViewHas('user', fn (User $profile) => $profile->is($user));
    }

    public function test_id_based_edit_and_update_endpoints_are_unavailable(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->get('/users/'.$other->id.'/profile/edit')->assertNotFound();
        $this->get('/profile/'.$other->id.'/edit')->assertNotFound();
        $this->patch('/users/'.$other->id.'/profile', $this->values())->assertNotFound();
        $this->patch('/profile/'.$other->id, $this->values())->assertNotFound();
        $this->assertNotSame('Nama Terbaru', $other->fresh()->name);
    }

    public function test_update_only_saves_the_allowed_fields_without_touching_linked_business_records(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->approved()->create(['user_id' => $vendor->id]);
        $claim = DonationClaim::factory()->create(['user_id' => $relawan->id, 'food_listing_id' => $listing->id]);
        $order = Order::factory()->create(['user_id' => $customer->id, 'vendor_id' => $vendor->id]);
        $before = [$listing->fresh()->getRawOriginal(), $claim->fresh()->getRawOriginal(), $order->fresh()->getRawOriginal()];

        foreach ([$vendor, $relawan, $customer] as $user) {
            $this->actingAs($user)->patch('/profile', $this->values())->assertRedirect('/profile');
        }

        $this->assertSame($before, [$listing->fresh()->getRawOriginal(), $claim->fresh()->getRawOriginal(), $order->fresh()->getRawOriginal()]);
    }

    public function test_edit_form_and_saved_profile_escape_user_values(): void
    {
        $user = User::factory()->create();
        $values = $this->values(['name' => '<script>alert(1)</script>', 'address' => '<img src=x onerror=alert(1)>']);
        $this->actingAs($user)->patch('/profile', $values)->assertRedirect('/profile');
        foreach (['/profile', '/profile/edit'] as $path) {
            $this->get($path)->assertOk()->assertSee($values['name'])->assertSee($values['address'])
                ->assertDontSee($values['name'], false)->assertDontSee($values['address'], false);
        }
    }

    public function test_failed_save_returns_to_edit_with_an_error_and_allowed_input(): void
    {
        $user = User::factory()->create(['name' => 'Nama asli']);
        User::saving(fn () => false);

        $this->actingAs($user)->patch('/profile', $this->values(['password' => 'ignored-password']))
            ->assertRedirect('/profile/edit')
            ->assertSessionHas('error', 'Profil belum berhasil disimpan. Silakan coba lagi.')
            ->assertSessionHas('_old_input.name', 'Nama Terbaru')
            ->assertSessionMissing('_old_input.password');
        $this->assertSame('Nama asli', $user->fresh()->name);
    }

    private function values(array $changes = []): array
    {
        return array_replace(['name' => 'Nama Terbaru', 'phone_number' => '081234567890', 'address' => 'Jalan Pangan 20'], $changes);
    }
}

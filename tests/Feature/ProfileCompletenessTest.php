<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public static function completenessCases(): array
    {
        return [
            'legacy vendor' => ['vendor', null, null, ['phone_number', 'vendor_name', 'vendor_address']],
            'vendor business incomplete' => ['vendor', '081234567890', ['vendor_name' => 'Usaha Santap'], ['vendor_address']],
            'vendor complete' => ['vendor', '081234567890', ['vendor_name' => 'Usaha Santap', 'vendor_address' => 'Jalan Usaha 1'], []],
            'customer incomplete' => ['customer', null, null, ['phone_number']],
            'customer complete' => ['customer', '081234567890', null, []],
            'relawan incomplete' => ['relawan', '  ', null, ['phone_number']],
            'relawan complete' => ['relawan', '081234567890', null, []],
            'admin basic complete' => ['admin', null, null, []],
            'invalid role' => ['unknown', '081234567890', null, ['role']],
        ];
    }

    #[DataProvider('completenessCases')]
    public function test_completeness_uses_approved_role_fields(string $role, ?string $phone, ?array $business, array $missing): void
    {
        $user = User::factory()->create(['role' => $role, 'phone_number' => $phone, 'address' => null]);

        if ($business !== null) {
            $user->vendorProfile()->create($business);
        }

        $this->assertSame($missing, array_keys($user->missingProfileFields()));
        $this->assertSame($missing === [], $user->isProfileComplete());

        $response = $this->actingAs($user)->get('/profile')->assertOk();
        $response->assertSeeText($missing === [] ? 'Profil lengkap' : 'Profil belum lengkap');

        foreach ($user->missingProfileFields() as $label) {
            $response->assertSeeText($label);
        }
    }

    public function test_name_and_email_are_required_for_completeness(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'name' => ' ', 'email' => '']);

        $this->assertSame(['name', 'email'], array_keys($user->missingProfileFields()));
        $this->assertFalse($user->isProfileComplete());
    }

    public function test_vendor_can_complete_update_and_clear_one_business_profile(): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $this->assertFalse($user->isProfileComplete());

        $data = [
            'name' => 'Vendor Santap',
            'phone_number' => '081234567890',
            'vendor_name' => 'Usaha Santap',
            'vendor_address' => 'Jalan Usaha 1',
        ];

        $this->actingAs($user)->patch('/profile', $data)
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->isProfileComplete());

        $profileId = $user->fresh()->vendorProfile->id;

        $this->assertDatabaseHas('vendor_profiles', [
            'user_id' => $user->id,
            'vendor_name' => 'Usaha Santap',
        ]);

        $this->get('/profile')
            ->assertSeeText('Usaha Santap')
            ->assertSeeText('Jalan Usaha 1')
            ->assertSeeText('Profil lengkap');

        $this->patch('/profile', [
            'name' => 'Vendor Santap',
            'vendor_name' => 'Usaha Baru',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('vendor_profiles', 1);
        $this->assertSame($profileId, $user->fresh()->vendorProfile->id);
        $this->assertSame('Jalan Usaha 1', $user->fresh()->vendorProfile->vendor_address);

        $this->patch('/profile', [
            'name' => 'Vendor Santap',
            'vendor_address' => ' ',
        ])->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->vendorProfile->vendor_address);
        $this->assertSame(['vendor_address'], array_keys($user->fresh()->missingProfileFields()));
    }

    public function test_missing_vendor_row_is_not_created_by_reading_profile_or_updating_basic_fields(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)->get('/profile')->assertOk();
        $this->get('/profile/edit')->assertOk()->assertSee('name="vendor_name"', false);

        $this->patch('/profile', ['name' => 'Vendor Baru'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public static function nonVendorRoles(): array
    {
        return [['customer'], ['relawan'], ['admin']];
    }

    #[DataProvider('nonVendorRoles')]
    public function test_other_roles_cannot_submit_business_fields(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'name' => 'Nama Asli']);

        $this->actingAs($user)->get('/profile/edit')
            ->assertOk()
            ->assertDontSee('name="vendor_name"', false);

        $this->patch('/profile', [
            'name' => 'Nama Baru',
            'vendor_name' => 'Usaha',
            'vendor_address' => 'Alamat usaha',
        ])->assertSessionHasErrors(['vendor_name', 'vendor_address']);

        $this->assertSame('Nama Asli', $user->fresh()->name);
        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_request_cannot_change_account_role_email_or_business_owner(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $other = User::factory()->create(['role' => 'vendor']);

        $otherProfile = $other->vendorProfile()->create([
            'vendor_name' => 'Usaha Lain',
            'vendor_address' => 'Alamat Lain',
        ]);

        $this->actingAs($vendor)->patch('/profile?user_id='.$other->id, [
            'name' => 'Nama Saya',
            'vendor_name' => 'Usaha Saya',
            'vendor_address' => 'Alamat Saya',
            'id' => $otherProfile->id,
            'user_id' => $other->id,
            'role' => 'admin',
            'email' => 'tampered@example.test',
        ])->assertRedirect('/profile');

        $this->assertSame('vendor', $vendor->fresh()->role);
        $this->assertSame($vendor->email, $vendor->fresh()->email);
        $this->assertSame($vendor->id, $vendor->fresh()->vendorProfile->user_id);
        $this->assertSame('Usaha Lain', $otherProfile->fresh()->vendor_name);
        $this->assertSame('Alamat Lain', $otherProfile->fresh()->vendor_address);
    }

    public static function invalidBusinessValues(): array
    {
        return [
            [['vendor_name' => ['invalid']], 'vendor_name'],
            [['vendor_name' => str_repeat('x', 256)], 'vendor_name'],
            [['vendor_address' => ['invalid']], 'vendor_address'],
            [['vendor_address' => str_repeat('x', 2001)], 'vendor_address'],
        ];
    }

    #[DataProvider('invalidBusinessValues')]
    public function test_business_validation_rejects_invalid_data(array $input, string $field): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Nama Asli']);

        $this->actingAs($vendor)->from('/profile/edit')
            ->patch('/profile', ['name' => 'Nama Baru'] + $input)
            ->assertRedirect('/profile/edit')
            ->assertSessionHasErrors($field);

        $this->get('/profile/edit')->assertOk();

        $this->assertSame('Nama Asli', $vendor->fresh()->name);
        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_business_save_failure_rolls_back_account_changes(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Nama Asli']);

        VendorProfile::saving(fn () => false);

        $this->actingAs($vendor)->patch('/profile', [
            'name' => 'Nama Baru',
            'vendor_name' => 'Usaha Baru',
        ])->assertRedirect('/profile/edit')->assertSessionHas('error');

        $this->assertSame('Nama Asli', $vendor->fresh()->name);
        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_one_business_profile_per_user_is_enforced_by_database(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $vendor->vendorProfile()->create(['vendor_name' => 'Usaha Pertama']);

        $this->expectException(QueryException::class);

        DB::table('vendor_profiles')->insert(['user_id' => $vendor->id]);
    }

    public function test_guest_business_update_is_rejected(): void
    {
        $this->patch('/profile', [
            'name' => 'Guest',
            'vendor_name' => 'Usaha',
        ])->assertRedirect('/login');

        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_blank_required_contact_returns_completeness_to_incomplete(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'phone_number' => '081234567890',
        ]);

        $this->assertTrue($customer->isProfileComplete());

        $this->actingAs($customer)->patch('/profile', [
            'name' => $customer->name,
            'phone_number' => null,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($customer->fresh()->isProfileComplete());

        $this->get('/dashboard')->assertOk();
    }

    public static function validDeliveryRates(): array
    {
        return [
            'minimum rate' => [1000],
            'minimum increment' => [1500],
            'normal rate' => [3000],
            'high valid rate' => [9500],
            'maximum rate' => [10000],
        ];
    }

    #[DataProvider('validDeliveryRates')]
    public function test_vendor_can_save_valid_delivery_rates(int $rate): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)->patch('/profile', [
            'name' => $vendor->name,
            'vendor_name' => 'Vendor Santap',
            'vendor_address' => 'Jalan Usaha 1',
            'offers_delivery' => 1,
            'delivery_rate_per_km' => $rate,
        ])->assertRedirect('/profile')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('vendor_profiles', [
            'user_id' => $vendor->id,
            'offers_delivery' => 1,
            'delivery_rate_per_km' => $rate,
        ]);
    }

    public static function invalidDeliveryRates(): array
    {
        return [
            'below minimum' => [500],
            'above maximum' => [10500],
            'not increment 1' => [1200],
            'not increment 2' => [3250],
        ];
    }

    #[DataProvider('invalidDeliveryRates')]
    public function test_vendor_cannot_save_invalid_delivery_rates(int $rate): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)->from('/profile/edit')->patch('/profile', [
            'name' => $vendor->name,
            'offers_delivery' => 1,
            'delivery_rate_per_km' => $rate,
        ])->assertRedirect('/profile/edit')
            ->assertSessionHasErrors('delivery_rate_per_km');

        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_vendor_must_enter_delivery_rate_when_delivery_is_enabled(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)->from('/profile/edit')->patch('/profile', [
            'name' => $vendor->name,
            'offers_delivery' => 1,
        ])->assertRedirect('/profile/edit')
            ->assertSessionHasErrors('delivery_rate_per_km');

        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_non_vendor_cannot_submit_delivery_rate(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->patch('/profile', [
            'name' => $customer->name,
            'delivery_rate_per_km' => 3000,
        ])->assertSessionHasErrors('delivery_rate_per_km');

        $this->assertDatabaseCount('vendor_profiles', 0);
    }
}

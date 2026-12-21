<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\DuskTestCase;

class ProfileCompletenessTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate')->assertSuccessful();
    }

    #[Group('TC-PBI03-01')]
    public function test_vendor_can_complete_business_profile_and_become_incomplete_again(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $this->beforeApplicationDestroyed(fn () => $vendor->delete());
        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1100)->visit('/login')
                ->type('email', $vendor->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->visit('/profile')->assertSeeIn('@profile-completeness', 'Profil belum lengkap')
                ->assertSeeIn('@profile-missing-fields', 'Nama usaha')
                ->click('@profile-complete')->waitForLocation('/profile/edit')
                ->type('phone_number', '081234567890')->type('vendor_name', 'Dapur Santap')
                ->type('vendor_address', 'Jalan Usaha 12, Bandung')
                ->click('@profile-save')->waitForLocation('/profile')
                ->assertSeeIn('@profile-completeness', 'Profil lengkap')
                ->assertSeeIn('@profile-vendor-name', 'Dapur Santap')
                ->assertSeeIn('@profile-vendor-address', 'Jalan Usaha 12, Bandung')
                ->screenshot('pbi03-vendor-complete')
                ->click('@profile-edit')->waitForLocation('/profile/edit')
                ->clear('vendor_address')->click('@profile-save')->waitForLocation('/profile')
                ->assertSeeIn('@profile-completeness', 'Profil belum lengkap')
                ->assertSeeIn('@profile-missing-fields', 'Alamat usaha');
        });
        $this->assertSame(1, $vendor->vendorProfile()->count());
    }

    public static function publicNonVendorRoles(): array
    {
        return ['customer TC-PBI03-02' => ['customer'], 'relawan TC-PBI03-03' => ['relawan']];
    }

    #[DataProvider('publicNonVendorRoles')]
    #[Group('TC-PBI03-02')]
    #[Group('TC-PBI03-03')]
    public function test_user_can_complete_contact_fields_on_mobile(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user, $role) {
            $browser->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->resize(500, 1000)->visit('/profile')
                ->assertSeeIn('@profile-completeness', 'Profil belum lengkap')
                ->click('@profile-complete')->waitForLocation('/profile/edit')
                ->assertMissing('#vendor_name')->type('phone_number', '081234567890')
                ->click('@profile-save')->waitForLocation('/profile')
                ->assertSeeIn('@profile-completeness', 'Profil lengkap')->screenshot('pbi03-contact-complete-mobile-'.$role);
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
    }

    #[Group('TC-PBI03-04')]
    #[Group('TC-PBI03-05')]
    public function test_admin_basic_profile_is_complete(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->beforeApplicationDestroyed(fn () => $admin->delete());
        $this->browse(function (Browser $browser) use ($admin) {
            $browser->visit('/login')->type('email', $admin->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->visit('/profile')->assertSeeIn('@profile-completeness', 'Profil lengkap')
                ->assertMissing('@profile-missing-fields');
        });
    }

    #[Group('TC-PBI03-01')]
    public function test_basic_vendor_update_without_business_controls_does_not_create_business_row(): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/profile')->assertSeeIn('@profile-completeness', 'Profil belum lengkap');
            $this->assertSame(0, $user->vendorProfile()->count());
            $browser->click('@profile-edit')->waitForLocation('/profile/edit')->type('name', 'Nama Dasar');
            $browser->script('document.querySelectorAll("[name=vendor_name], [name=vendor_address], [name=offers_delivery], [name=delivery_rate_per_km]").forEach(control => control.removeAttribute("name"));');
            $browser->click('@profile-save')->waitForLocation('/profile')->assertSee('Profil berhasil diperbarui.')
                ->assertSeeIn('@profile-name', 'Nama Dasar')->assertSeeIn('@profile-completeness', 'Profil belum lengkap');
        });
        $this->assertSame(0, $user->vendorProfile()->count());
    }

    public function test_vendor_delivery_settings_create_business_profile_when_explicitly_submitted(): void
    {
        $user = User::factory()->create(['role' => 'vendor']);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->assertSame(0, $user->vendorProfile()->count());
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/profile/edit');
            $browser->script('document.querySelectorAll("[name=vendor_name], [name=vendor_address]").forEach(control => control.removeAttribute("name"));');
            $browser->check('#offers_delivery')->clear('#delivery_rate_per_km')->type('#delivery_rate_per_km', '3000')
                ->click('@profile-save')->waitForLocation('/profile')->assertSee('Profil berhasil diperbarui.');
        });
        $this->assertSame(1, $user->vendorProfile()->count());
        $this->assertDatabaseHas('vendor_profiles', [
            'user_id' => $user->id, 'vendor_name' => null, 'vendor_address' => null,
            'offers_delivery' => true, 'delivery_rate_per_km' => 3000,
        ]);
    }

    public static function profileCompletenessMatrix(): array
    {
        return [
            'legacy vendor' => [['role' => 'vendor', 'phone_number' => null], null, ['Nomor telepon', 'Nama usaha', 'Alamat usaha']],
            'partial vendor' => [['role' => 'vendor', 'phone_number' => '081234567890'], ['vendor_name' => 'Usaha', 'vendor_address' => null], ['Alamat usaha']],
            'complete vendor' => [['role' => 'vendor', 'phone_number' => '081234567890'], ['vendor_name' => 'Usaha', 'vendor_address' => 'Alamat'], []],
            'incomplete customer' => [['role' => 'customer', 'phone_number' => null], null, ['Nomor telepon']],
            'complete customer' => [['role' => 'customer', 'phone_number' => '081234567890'], null, []],
            'incomplete relawan' => [['role' => 'relawan', 'phone_number' => null], null, ['Nomor telepon']],
            'complete relawan' => [['role' => 'relawan', 'phone_number' => '081234567890'], null, []],
            'invalid role' => [['role' => 'unknown', 'phone_number' => null], null, ['Role akun valid']],
            'blank name' => [['role' => 'customer', 'name' => '', 'phone_number' => '081234567890'], null, ['Nama']],
            'blank email' => [['role' => 'customer', 'email' => '', 'phone_number' => '081234567890'], null, ['Email']],
        ];
    }

    #[Group('TC-PBI03-05')]
    #[DataProvider('profileCompletenessMatrix')]
    public function test_tc_pbi03_05_browser_displays_exact_missing_fields(array $attributes, ?array $business, array $missing): void
    {
        $user = User::factory()->create($attributes + ['address' => null]);
        if ($business !== null) {
            $user->vendorProfile()->create($business);
        }
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user, $missing) {
            // Legacy/invalid fixtures may not have credentials acceptable to public login.
            $browser->loginAs($user)->visit('/profile')
                ->assertSeeIn('@profile-completeness', $missing === [] ? 'Profil lengkap' : 'Profil belum lengkap')
                ->assertSeeIn('@profile-address', 'Belum diisi');
            $labels = $browser->script('return Array.from(document.querySelectorAll("[dusk=profile-missing-fields] li"), item => item.textContent.trim());')[0];
            $this->assertSame($missing, $labels);
            if ($missing === []) {
                $browser->assertMissing('@profile-missing-fields');
            }
        });
    }

    #[Group('TC-PBI03-05')]
    public function test_tc_pbi03_05_clearing_phone_does_not_gate_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'phone_number' => '081234567890', 'address' => null]);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/profile')->assertSeeIn('@profile-completeness', 'Profil lengkap')
                ->click('@profile-edit')->waitForLocation('/profile/edit')->clear('phone_number')
                ->click('@profile-save')->waitForLocation('/profile')->assertSee('Profil berhasil diperbarui.')
                ->assertSeeIn('@profile-completeness', 'Profil belum lengkap')->assertSeeIn('@profile-missing-fields', 'Nomor telepon')
                ->visit('/dashboard')->assertPathIs('/dashboard')->assertSeeIn('@authenticated-heading', 'Anda berhasil masuk');
        });
        $this->assertNull($user->fresh()->phone_number);
    }

    public static function nonVendorRoles(): array
    {
        return ['customer' => ['customer'], 'relawan' => ['relawan'], 'admin' => ['admin']];
    }

    #[Group('TC-PBI03-06')]
    #[DataProvider('nonVendorRoles')]
    public function test_tc_pbi03_06_non_vendor_business_injection_is_rejected(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $before = $user->fresh()->getRawOriginal();
        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)->visit('/profile/edit')->assertMissing('#vendor_name')->assertMissing('#vendor_address')
                ->type('name', 'Nama Baru');
            // Inject controls absent from the UI, then submit using the real save button.
            $browser->script('const form=document.querySelector("[dusk=profile-edit-form]"); for(const [name,value] of Object.entries({vendor_name:"Usaha",vendor_address:"Alamat usaha"})){const input=document.createElement("input");input.type="hidden";input.name=name;input.value=value;form.appendChild(input);}');
            $browser->click('@profile-save')->waitFor('@validation-errors')->assertPathIs('/profile/edit')
                ->assertSeeIn('@validation-errors', 'Data usaha hanya dapat diisi oleh Vendor.')->assertInputValue('name', 'Nama Baru');
            $this->assertSame(2, $browser->script('return document.querySelectorAll("[dusk=validation-errors] li").length;')[0]);
            $browser->visit('/profile')->assertSeeIn('@profile-name', $user->name);
        });
        $this->assertSame($before, $user->fresh()->getRawOriginal());
        $this->assertDatabaseMissing('vendor_profiles', ['user_id' => $user->id]);
    }

    #[Group('TC-PBI03-07')]
    #[DataProvider('integrityRoles')]
    public function test_tc_pbi03_07_repeated_browser_updates_preserve_linked_records(string $role): void
    {
        $actors = [];
        foreach (['vendor', 'customer', 'relawan'] as $actorRole) {
            $actors[$actorRole] = User::factory()->create(['role' => $actorRole]);
        }
        $this->beforeApplicationDestroyed(function () use ($actors) {
            foreach ($actors as $actor) {
                $actor->delete();
            }
        });
        $donation = FoodListing::factory()->approved()->create(['user_id' => $actors['vendor']->id, 'name' => 'Donasi terkait profil', 'available_quantity' => 8]);
        $discount = FoodListing::factory()->approved()->specialDiscount()->create(['user_id' => $actors['vendor']->id, 'available_quantity' => 7]);
        $claim = DonationClaim::factory()->create(['user_id' => $actors['relawan']->id, 'food_listing_id' => $donation->id, 'quantity' => 2]);
        $order = Order::factory()->create(['user_id' => $actors['customer']->id, 'vendor_id' => $actors['vendor']->id, 'total_price' => 45000]);
        $item = $order->items()->create(['food_listing_id' => $discount->id, 'quantity' => 3, 'price' => 15000, 'subtotal' => 45000]);
        $records = [$donation, $discount, $claim, $order, $item];
        $before = array_map(fn ($record) => $record->fresh()->getRawOriginal(), $records);
        $user = $actors[$role];
        $password = $user->fresh()->getRawOriginal('password');
        $this->browse(function (Browser $browser) use ($user, $role, $order, $claim) {
            $browser->loginAs($user);
            foreach (['Pertama', 'Kedua'] as $version) {
                $browser->visit('/profile/edit')->type('name', 'Nama '.$version)->type('phone_number', '081234567890');
                if ($role === 'vendor') {
                    $browser->type('vendor_name', 'Usaha '.$version)->type('vendor_address', 'Alamat Usaha');
                }
                $browser->click('@profile-save')->waitForLocation('/profile')->assertSee('Profil berhasil diperbarui.')
                    ->assertSeeIn('@profile-name', 'Nama '.$version)->assertSeeIn('@profile-email', $user->email);
            }
            if ($role === 'vendor') {
                $browser->assertSeeIn('@profile-vendor-name', 'Usaha Kedua')->visit('/food-listings')->assertSee('Donasi terkait profil');
            } elseif ($role === 'customer') {
                $browser->visit('/orders/'.$order->id)->assertSee($order->order_code)->assertSee('45.000');
            } else {
                $browser->visit('/donation-claims/'.$claim->id)->assertSee('Donasi terkait profil');
            }
        });
        $this->assertSame($before, array_map(fn ($record) => $record->fresh()->getRawOriginal(), $records));
        $this->assertSame($password, $user->fresh()->getRawOriginal('password'));
        $this->assertSame($role === 'vendor' ? 1 : 0, $user->vendorProfile()->count());
        // Direct duplicate inserts and injected saving=false rollback remain Feature tests.
    }

    public static function integrityRoles(): array
    {
        return ['vendor' => ['vendor'], 'customer' => ['customer'], 'relawan' => ['relawan']];
    }
}

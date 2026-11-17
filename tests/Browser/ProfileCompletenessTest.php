<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;

class ProfileCompletenessTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate')->assertSuccessful();
    }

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
        return [['customer'], ['relawan']];
    }

    #[DataProvider('publicNonVendorRoles')]
    public function test_user_can_complete_contact_fields_on_mobile(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->resize(500, 1000)->visit('/profile')
                ->assertSeeIn('@profile-completeness', 'Profil belum lengkap')
                ->click('@profile-complete')->waitForLocation('/profile/edit')
                ->assertMissing('#vendor_name')->type('phone_number', '081234567890')
                ->click('@profile-save')->waitForLocation('/profile')
                ->assertSeeIn('@profile-completeness', 'Profil lengkap')->screenshot('pbi03-contact-complete-mobile');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
    }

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
}

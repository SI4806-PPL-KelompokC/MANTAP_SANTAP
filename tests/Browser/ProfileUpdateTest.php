<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ProfileUpdateTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_user_can_edit_save_and_clear_optional_profile_fields(): void
    {
        $user = User::factory()->create();
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $this->browse(function (Browser $browser) use ($user) {
            $browser->resize(1440, 1000)->visit('/login')
                ->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->visit('/profile')->click('@profile-edit')->waitForLocation('/profile/edit')
                ->assertPresent('#email[readonly]')->assertPresent('#role[readonly]')
                ->assertInputValue('#email', $user->email)
                ->type('name', 'Alil Profil Terbaru')->type('phone_number', '+62 812-3456-7890')
                ->type('address', 'Jalan Pangan 20, Bandung')->screenshot('pbi02-edit-desktop')
                ->click('@profile-save')->waitForLocation('/profile')
                ->assertSee('Profil berhasil diperbarui.')
                ->assertSeeIn('@profile-name', 'Alil Profil Terbaru')
                ->assertSeeIn('@profile-phone', '+62 812-3456-7890')
                ->assertSeeIn('@profile-address', 'Jalan Pangan 20, Bandung')
                ->click('@profile-edit')->waitForLocation('/profile/edit')
                ->clear('phone_number')->clear('address')->click('@profile-save')->waitForLocation('/profile')
                ->assertSeeIn('@profile-phone', 'Belum diisi')->assertSeeIn('@profile-address', 'Belum diisi');
        });
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Alil Profil Terbaru', 'phone_number' => null, 'address' => null]);
    }

    public function test_server_validation_shows_errors_and_preserves_input_on_mobile(): void
    {
        $user = User::factory()->create(['phone_number' => '08111111111']);
        $this->beforeApplicationDestroyed(fn () => $user->delete());
        $before = $user->fresh()->getRawOriginal();
        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')->resize(500, 1000)
                ->visit('/profile/edit')->clear('name')->type('phone_number', '08222222222');
            // Exercise the server validation instead of the browser's required-field check.
            $browser->script('document.querySelector(\'[dusk="profile-edit-form"]\').noValidate = true;');
            $browser->click('@profile-save')->waitForText('Nama wajib diisi.')
                ->assertPathIs('/profile/edit')->assertPresent('#name.is-invalid')
                ->assertInputValue('phone_number', '08222222222')->screenshot('pbi02-edit-mobile-validation');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
        $this->assertSame($before, $user->fresh()->getRawOriginal());
    }

    public function test_guest_cannot_open_profile_editor(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/profile/edit')->waitForLocation('/login')->assertSee('Masuk ke SANTAP');
        });
    }
}

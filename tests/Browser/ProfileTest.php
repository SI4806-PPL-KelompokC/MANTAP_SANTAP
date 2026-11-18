<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ProfileTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_user_can_open_own_profile_from_navigation(): void
    {
        $user = User::factory()->create([
            'name' => 'Alil Pengguna',
            'email' => 'alil@example.test',
            'role' => 'vendor',
            'phone_number' => '081234567890',
            'address' => 'Jalan Pangan 12, Bandung',
        ]);
        $other = User::factory()->create(['email' => 'private@example.test']);

        $this->browse(function (Browser $browser) use ($user, $other) {
            $browser->resize(1440, 1000)->visit('/login')
                ->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->click('@account-menu-toggle')->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                ->click('@profile-link')->waitForLocation('/profile')
                ->assertSeeIn('@profile-name', $user->name)
                ->assertSeeIn('@profile-email', $user->email)
                ->assertSeeIn('@profile-role', 'Vendor')
                ->assertSeeIn('@profile-phone', $user->phone_number)
                ->assertSeeIn('@profile-address', $user->address)
                ->assertDontSee($other->email)
                ->screenshot('pbi01-profile-desktop')
                ->visit('/profile?user_id='.$other->id)
                ->assertSeeIn('@profile-email', $user->email)
                ->assertDontSee($other->email);
        });
    }

    public function test_optional_fields_are_readable_on_mobile(): void
    {
        $user = User::factory()->create(['phone_number' => null, 'address' => null]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')
                ->resize(500, 900)->visit('/profile')
                ->assertSeeIn('@profile-phone', 'Belum diisi')
                ->assertSeeIn('@profile-address', 'Belum diisi')
                ->screenshot('pbi01-profile-mobile');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/profile')->waitForLocation('/login')->assertSee('Masuk ke SANTAP');
        });
    }
}

<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationEmptyListTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_volunteer_sees_empty_state_when_no_donations_are_available(): void
    {
        $volunteer = User::factory()->create([
            'role' => 'relawan',
        ]);

        $this->browse(function (Browser $browser) use ($volunteer) {
            $browser->visit('/login')
                ->type('#email', $volunteer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations')
                ->assertSee('Belum Ada Donasi Tersedia')
                ->assertDontSee('Klaim Donasi')
                ->screenshot('pbi14-04-volunteer-donation-empty-list');
        });
    }
}

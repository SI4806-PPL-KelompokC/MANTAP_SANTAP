<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationAccessTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_guest_and_vendor_cannot_access_volunteer_donation_page(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
        ]);

        $this->browse(function (Browser $browser) use ($vendor) {
            // Guest diarahkan ke halaman login.
            $browser->visit('/donations')
                ->waitForLocation('/login')
                ->assertPathIs('/login')

                // Setelah login, vendor kembali ke URL tujuan dan mendapat 403.
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/donations')
                ->assertSee('403')
                ->screenshot('pbi14-03-guest-vendor-denied-donations');
        });
    }
}
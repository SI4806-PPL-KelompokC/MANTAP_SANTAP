<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationVisibilityTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_approved_vendor_donation_is_visible_to_volunteer(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
        ]);

        $volunteer = User::factory()->create([
            'role' => 'relawan',
        ]);

        $donation = FoodListing::factory()
            ->for($vendor)
            ->approved()
            ->create([
                'name' => 'Nasi Kotak TC PBI13 02',
            ]);

        $this->browse(function (Browser $browser) use ($volunteer, $donation) {
            $browser->visit('/login')
                ->type('#email', $volunteer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations')
                ->assertSee($donation->name)
                ->assertSee('Donasi Gratis')
                ->assertSee('Klaim Donasi')
                ->screenshot('pbi13-02-donation-visible-to-volunteer');
        });
    }

    public function test_pending_vendor_donation_is_not_visible_to_volunteer(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
        ]);

        $volunteer = User::factory()->create([
            'role' => 'relawan',
        ]);

        // Factory membuat listing dengan approval_status dan status pending.
        $donation = FoodListing::factory()
            ->for($vendor)
            ->create([
                'name' => 'Nasi Kotak TC PBI13 03',
            ]);

        $this->assertDatabaseHas('food_listings', [
            'id' => $donation->id,
            'mechanism' => 'donation',
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);

        $this->browse(function (Browser $browser) use ($volunteer, $donation) {
            $browser->visit('/login')
                ->type('#email', $volunteer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations')
                ->assertSee('Belum Ada Donasi Tersedia')
                ->assertDontSee($donation->name)
                ->screenshot('pbi13-03-pending-donation-hidden');
        });
    }
}
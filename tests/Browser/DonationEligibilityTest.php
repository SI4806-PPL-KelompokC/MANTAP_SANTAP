<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationEligibilityTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_expired_donation_is_not_visible_to_volunteer(): void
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
                'name' => 'Nasi Kotak TC PBI14 02',
                'expiry_date' => now()->subDay()->toDateString(),
            ]);

        $this->assertDatabaseHas('food_listings', [
            'id' => $donation->id,
            'mechanism' => 'donation',
            'approval_status' => 'approved',
            'status' => 'active',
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
                ->screenshot('pbi14-02-expired-donation-hidden');
        });
    }
}
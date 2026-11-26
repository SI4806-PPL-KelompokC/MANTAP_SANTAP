<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationDetailTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_volunteer_can_view_approved_donation_details(): void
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
                'name' => 'Nasi Kotak TC PBI14 01',
                'description' => 'Nasi kotak untuk pengujian detail donasi.',
                'category' => 'Makanan Berat',
                'initial_quantity' => 8,
                'available_quantity' => 8,
                'pickup_location' => 'Kantin Kampus TC PBI14 01',
                'pickup_time_start' => '09:30',
                'pickup_time_end' => '12:45',
            ]);

        $this->browse(function (Browser $browser) use ($volunteer, $donation) {
            $browser->visit('/login')
                ->type('#email', $volunteer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $donation->id)
                ->assertSee($donation->name)
                ->assertSee('Donasi Gratis')
                ->assertSee($donation->description)
                ->assertSee('8 Porsi')
                ->assertSee('09:30 - 12:45')
                ->assertSee($donation->pickup_location)
                ->screenshot('pbi14-01-volunteer-donation-details');
        });
    }
}
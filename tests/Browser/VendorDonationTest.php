<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class VendorDonationTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_vendor_can_create_a_donation_listing(): void
    {
        $vendor = User::factory()->create([
            'name' => 'Vendor PBI 13',
            'email' => 'vendor-pbi13@example.test',
            'role' => 'vendor',
            'password' => bcrypt('password'),
        ]);

        $expiryDate = now()->addDay()->format('Y-m-d');

        $this->browse(function (Browser $browser) use ($vendor, $expiryDate) {
            $browser->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@add-food-link')
                ->assertSee('Tambah Makanan Surplus')
                ->type('name', 'Nasi Kotak PBI 13')
                ->type('description', 'Nasi kotak untuk pengujian donasi PBI 13.')
                ->select('category', 'Makanan Berat')
                ->type('initial_quantity', '12')
                ->type('pickup_location', 'Kantin Kampus, Bandung');
            $browser->script('for (const [name, value] of Object.entries({pickup_time_start: "10:00", pickup_time_end: "16:00"})) { const input = document.getElementById(name); input.value = value; input.dispatchEvent(new Event("input", {bubbles: true})); input.dispatchEvent(new Event("change", {bubbles: true})); }');
            $browser->script("const dateInput = document.getElementById('expiry_date'); dateInput.value = '{$expiryDate}'; dateInput.dispatchEvent(new Event('input', { bubbles: true })); dateInput.dispatchEvent(new Event('change', { bubbles: true }));");
            $browser->assertValue('#pickup_time_start', '10:00')->assertValue('#pickup_time_end', '16:00')
                ->assertValue('#expiry_date', $expiryDate)
                ->radio('mechanism', 'donation')
                ->click('#submit-button')
                ->waitForLocation('/dashboard')
                ->assertSee('Informasi makanan surplus berhasil ditambahkan')
                ->screenshot('pbi13-vendor-donation-pass');
        });

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Nasi Kotak PBI 13',
            'mechanism' => 'donation',
            'initial_quantity' => 12,
            'available_quantity' => 12,
            'price' => null,
            'discount_percentage' => null,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);
    }
}
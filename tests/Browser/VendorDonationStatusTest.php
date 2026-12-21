<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class VendorDonationStatusTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_vendor_can_view_current_status_of_own_donation(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
        ]);

        $donation = FoodListing::factory()
            ->for($vendor)
            ->approved()
            ->create([
                'name' => 'Nasi Kotak TC PBI15 01',
                'initial_quantity' => 10,
                'available_quantity' => 7,
            ]);

        $this->browse(function (Browser $browser) use ($vendor, $donation) {
            $browser->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/donations')
                ->assertSee('Status Donasi Saya')
                ->assertSee($donation->name)
                ->assertSee('Disetujui')
                ->assertSee('Tersedia')
                ->assertSee('7')
                ->assertSee('10')
                ->screenshot('pbi15-01-vendor-donation-status');
        });
    }

    public function test_vendor_cannot_see_another_vendors_donation(): void
    {
        $vendorA = User::factory()->create([
            'name' => 'Vendor A TC PBI15 02',
            'role' => 'vendor',
        ]);

        $vendorB = User::factory()->create([
            'name' => 'Vendor B TC PBI15 02',
            'role' => 'vendor',
        ]);

        $ownDonation = FoodListing::factory()
            ->for($vendorA)
            ->create([
                'name' => 'Donasi Milik Vendor A TC PBI15 02',
            ]);

        $otherDonation = FoodListing::factory()
            ->for($vendorB)
            ->create([
                'name' => 'Donasi Milik Vendor B TC PBI15 02',
            ]);

        $this->assertDatabaseHas('food_listings', [
            'id' => $ownDonation->id,
            'user_id' => $vendorA->id,
        ]);

        $this->assertDatabaseHas('food_listings', [
            'id' => $otherDonation->id,
            'user_id' => $vendorB->id,
        ]);

        $this->browse(function (Browser $browser) use ($vendorA, $ownDonation, $otherDonation) {
            $browser->visit('/login')
                ->type('#email', $vendorA->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/donations')
                ->assertSee($ownDonation->name)
                ->assertDontSee($otherDonation->name)
                ->screenshot('pbi15-02-vendor-cannot-see-other-donations');
        });
    }

    public function test_vendor_sees_remaining_stock_after_partial_donation_claim(): void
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
                'name' => 'Nasi Kotak TC PBI15 03',
                'initial_quantity' => 10,
                'available_quantity' => 10,
            ]);

        // Relawan mengklaim sebagian stok.
        $this->browse(function (Browser $browser) use ($volunteer, $donation) {
            $browser->visit('/login')
                ->type('#email', $volunteer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $donation->id)
                ->assertSee($donation->name)
                ->type('@input-quantity', '3')
                ->click('@submit-claim')
                ->waitFor('@claim-reference')
                ->assertSee('Donasi berhasil diklaim')
                ->screenshot('pbi15-03-volunteer-claims-partial-stock');
        });

        // Tutup sesi relawan sebelum membuka sesi vendor.
        static::closeAll();

        $this->browse(function (Browser $browser) use ($vendor, $donation) {
            $browser->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/donations')
                ->assertSee($donation->name)
                ->assertSee('Disetujui')
                ->assertSee('Tersedia')
                ->assertSee('7')
                ->assertSee('10')
                ->screenshot('pbi15-03-vendor-sees-partial-claim-stock');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $donation->id,
            'user_id' => $vendor->id,
            'initial_quantity' => 10,
            'available_quantity' => 7,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('donation_claims', [
            'food_listing_id' => $donation->id,
            'user_id' => $volunteer->id,
            'quantity' => 3,
            'status' => 'claimed',
        ]);
    }

    public function test_vendor_sees_out_of_stock_status_after_entire_donation_is_claimed(): void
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
                'name' => 'Nasi Kotak TC PBI15 04',
                'initial_quantity' => 10,
                'available_quantity' => 10,
            ]);

        $this->browse(function (Browser $browser) use ($vendor, $volunteer, $donation) {
            // Relawan mengklaim seluruh stok.
            $browser->visit('/login')
                ->type('#email', $volunteer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $donation->id)
                ->assertSee($donation->name)
                ->type('@input-quantity', '10')
                ->click('@submit-claim')
                ->waitFor('@claim-reference')
                ->assertSee('Donasi berhasil diklaim')
                ->click('@account-menu-toggle')
                ->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                ->click('@logout')
                ->waitForLocation('/login')

                // Vendor memeriksa status donasinya.
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/donations')
                ->assertSee($donation->name)
                ->assertSee('Disetujui')
                ->assertSee('Stok habis')
                ->assertSee('0')
                ->assertSee('10')
                ->screenshot('pbi15-04-vendor-sees-fully-claimed-donation');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $donation->id,
            'user_id' => $vendor->id,
            'initial_quantity' => 10,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('donation_claims', [
            'food_listing_id' => $donation->id,
            'user_id' => $volunteer->id,
            'quantity' => 10,
            'status' => 'claimed',
        ]);
    }

    public function test_volunteer_cannot_access_vendor_donation_status_page(): void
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
                ->visit('/vendor/donations')
                ->assertSee('403')
                ->assertDontSee('Status Donasi Saya')
                ->screenshot('pbi15-05-volunteer-denied-vendor-donation-status');
        });
    }
}
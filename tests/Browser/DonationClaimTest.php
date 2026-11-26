<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationClaimTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_relawan_can_claim_donation_food_and_view_claim_ticket_details(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Dapur Berkah Nusantara',
            'phone_number' => '081234567890',
        ]);

        $relawan = User::factory()->create([
            'role' => 'relawan',
            'name' => 'Budi Relawan Peduli',
            'email' => 'budi.relawan@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Nasi Kotak Ayam Bakar Komplit',
            'description' => 'Paket makanan bergizi lengkap lalapan dan sambal.',
            'category' => 'Makanan Berat',
            'mechanism' => 'donation',
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'status' => 'active',
            'pickup_location' => 'Jl. Gegerkalong Hilir No. 45, Bandung',
            'pickup_time_start' => '14:00',
            'pickup_time_end' => '17:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $foodListing, $vendor) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations')
                ->assertSee('Daftar Donasi Makanan')
                ->assertVisible('@food-card-' . $foodListing->id)
                ->assertSeeIn('@stock-quantity', '10')
                ->click('@claim-btn-' . $foodListing->id)
                ->waitForLocation('/donations/' . $foodListing->id)
                ->assertSee('Formulir Klaim Donasi')
                ->assertSeeIn('@available-stock', '10 Porsi')
                ->assertSee($foodListing->name)
                ->clear('@input-quantity')
                ->type('@input-quantity', '4')
                ->type('@input-notes', 'Akan diambil pukul 15.00 WIB membawa kontainer sendiri')
                ->click('@submit-claim')
                ->waitForText('Tanda Bukti Klaim Donasi');

            $claim = DonationClaim::firstOrFail();

            $browser->waitForLocation('/donation-claims/' . $claim->id)
                ->assertSee('Tanda Bukti Klaim Donasi')
                ->assertSeeIn('@claim-reference', '#CLAIM-' . str_pad($claim->id, 5, '0', STR_PAD_LEFT))
                ->assertSeeIn('@claim-detail-status', 'Menunggu Pengambilan')
                ->assertSeeIn('@food-name', $foodListing->name)
                ->assertSeeIn('@claim-quantity', '4 Porsi')
                ->assertSeeIn('@vendor-name', $vendor->name)
                ->assertSeeIn('@vendor-phone', '081234567890')
                ->assertSeeIn('@pickup-schedule', '14:00 - 17:00 WIB')
                ->assertSeeIn('@pickup-location', 'Jl. Gegerkalong Hilir No. 45, Bandung')
                ->assertSeeIn('@pickup-notes', 'Akan diambil pukul 15.00 WIB membawa kontainer sendiri')
                ->assertVisible('@pickup-guidelines')
                ->screenshot('pbi16-18-donation-claim-ticket-desktop');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $foodListing->id,
            'available_quantity' => 6,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('donation_claims', [
            'user_id' => $relawan->id,
            'food_listing_id' => $foodListing->id,
            'quantity' => 4,
            'status' => 'claimed',
        ]);
    }

    public function test_multiple_relawan_can_claim_partial_portions_until_stock_is_exhausted(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Bakery Sejahtera']);

        $relawanA = User::factory()->create([
            'role' => 'relawan',
            'name' => 'Relawan Pertama',
            'email' => 'relawan.pertama@example.test',
        ]);

        $relawanB = User::factory()->create([
            'role' => 'relawan',
            'name' => 'Relawan Kedua',
            'email' => 'relawan.kedua@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Roti Manis Berbagi',
            'mechanism' => 'donation',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'status' => 'active',
        ]);

        $this->browse(function (Browser $browser) use ($relawanA, $relawanB, $foodListing) {
            // Relawan A klaim 3 porsi dari 5 porsi tersedia
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawanA->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $foodListing->id)
                ->clear('@input-quantity')
                ->type('@input-quantity', '3')
                ->click('@submit-claim')
                ->waitForText('Tanda Bukti Klaim Donasi');

            $claimA = DonationClaim::where('user_id', $relawanA->id)->firstOrFail();
            $browser->waitForLocation('/donation-claims/' . $claimA->id);

            // Logout Relawan A
            $browser->visit('/dashboard')
                ->click('@account-menu-toggle')
                ->waitFor('[dusk="account-menu-toggle"][aria-expanded="true"]')
                ->click('@logout')
                ->waitForLocation('/login');

            // Relawan B klaim sisa 2 porsi
            $browser->visit('/login')
                ->type('email', $relawanB->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $foodListing->id)
                ->assertSeeIn('@available-stock', '2 Porsi')
                ->clear('@input-quantity')
                ->type('@input-quantity', '2')
                ->click('@submit-claim')
                ->waitForText('Tanda Bukti Klaim Donasi');

            $claimB = DonationClaim::where('user_id', $relawanB->id)->firstOrFail();
            $browser->waitForLocation('/donation-claims/' . $claimB->id);
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $foodListing->id,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);

        $this->assertDatabaseCount('donation_claims', 2);
    }

    public function test_relawan_cannot_claim_quantity_exceeding_available_stock(): void
    {
        $relawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'relawan.overstock@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'name' => 'Sop Ayam Hangat',
            'mechanism' => 'donation',
            'initial_quantity' => 4,
            'available_quantity' => 3,
            'status' => 'active',
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $foodListing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $foodListing->id)
                ->assertSeeIn('@available-stock', '3 Porsi')
                ->clear('@input-quantity')
                ->type('@input-quantity', '5')
                ->click('@submit-claim')
                ->waitForLocation('/donations/' . $foodListing->id)
                ->assertSee('melebihi sisa stok donasi yang tersedia (3).')
                ->screenshot('pbi16-claim-exceeds-stock');
        });

        $this->assertDatabaseCount('donation_claims', 0);
        $this->assertDatabaseHas('food_listings', [
            'id' => $foodListing->id,
            'available_quantity' => 3,
        ]);
    }

    public function test_relawan_with_active_claim_sees_warning_alert_and_cannot_claim_again(): void
    {
        $relawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'relawan.duplicate@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'name' => 'Kue Kotak Berkah',
            'mechanism' => 'donation',
            'available_quantity' => 8,
            'status' => 'active',
        ]);

        $existingClaim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $foodListing->id,
            'quantity' => 3,
            'status' => 'claimed',
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $foodListing, $existingClaim) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $foodListing->id)
                ->assertVisible('@active-claim-alert')
                ->assertSee('Anda Sudah Memiliki Klaim Aktif')
                ->assertVisible('@view-existing-claim-btn')
                ->assertMissing('@submit-claim')
                ->screenshot('pbi17-prevent-duplicate-claim');
        });

        $this->assertDatabaseCount('donation_claims', 1);
        $this->assertDatabaseHas('food_listings', [
            'id' => $foodListing->id,
            'available_quantity' => 8,
        ]);
    }

    public function test_relawan_can_view_own_claims_history_and_navigate_to_ticket(): void
    {
        $relawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'relawan.history@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'name' => 'Nasi Kuning Kotak',
            'mechanism' => 'donation',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $foodListing->id,
            'quantity' => 4,
            'status' => 'claimed',
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $claim, $foodListing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donation-claims')
                ->assertSee('Riwayat Klaim Donasi')
                ->assertVisible('@claim-row-' . $claim->id)
                ->assertSeeIn('@claim-row-' . $claim->id, $foodListing->name)
                ->assertSeeIn('@claim-status-' . $claim->id, 'Menunggu Pengambilan')
                ->click('@view-claim-' . $claim->id)
                ->waitForLocation('/donation-claims/' . $claim->id)
                ->assertSee('Tanda Bukti Klaim Donasi')
                ->screenshot('pbi16-claims-history-desktop');
        });
    }

    public function test_relawan_cannot_view_other_relawans_claim_ticket(): void
    {
        $relawanOwner = User::factory()->create([
            'role' => 'relawan',
            'email' => 'owner.relawan@example.test',
        ]);

        $otherRelawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'other.relawan@example.test',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawanOwner->id,
        ]);

        $this->browse(function (Browser $browser) use ($otherRelawan, $claim) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $otherRelawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donation-claims/' . $claim->id)
                ->assertSee('403')
                ->assertDontSee('#CLAIM-' . str_pad($claim->id, 5, '0', STR_PAD_LEFT));
        });
    }

    public function test_claim_ticket_is_responsive_on_mobile_viewport(): void
    {
        $relawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'relawan.mobile@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'name' => 'Paket Donasi Roti Manis',
            'pickup_location' => 'Jl. Pahlawan No. 10',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $foodListing->id,
            'quantity' => 2,
            'status' => 'claimed',
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $claim) {
            $browser->resize(500, 900)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donation-claims/' . $claim->id)
                ->assertSee('Tanda Bukti Klaim Donasi')
                ->assertSeeIn('@claim-quantity', '2 Porsi')
                ->assertVisible('@pickup-location')
                ->screenshot('pbi18-claim-ticket-mobile');

            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donations')
                ->waitForLocation('/login')
                ->assertSee('Masuk ke SANTAP');

            $browser->visit('/donation-claims')
                ->waitForLocation('/login')
                ->assertSee('Masuk ke SANTAP');
        });
    }
}

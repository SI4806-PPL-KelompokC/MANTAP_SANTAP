<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationPickupConfirmationBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_relawan_can_confirm_donation_pickup_end_to_end(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Warung Berkah PBI28',
            'phone_number' => '081299988877',
        ]);

        $relawan = User::factory()->create([
            'role' => 'relawan',
            'name' => 'Queen Relawan PBI28',
            'email' => 'queen.relawan.pbi28@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Nasi Box Donasi PBI28',
            'mechanism' => 'donation',
            'initial_quantity' => 10,
            'available_quantity' => 7,
            'status' => 'active',
            'pickup_location' => 'Jl. Telekomunikasi No. 1, Bandung',
            'pickup_time_start' => '11:00',
            'pickup_time_end' => '15:00',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $foodListing->id,
            'quantity' => 3,
            'status' => 'claimed',
            'picked_up_at' => null,
        ]);

        $this->browse(function (Browser $browser) use ($relawan, $claim, $foodListing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@claims-link')
                ->waitForLocation('/donation-claims')
                ->assertSeeIn('@claim-status-' . $claim->id, 'Menunggu Pengambilan')
                ->click('@view-claim-' . $claim->id)
                ->waitForLocation('/donation-claims/' . $claim->id)
                ->assertSeeIn('@claim-detail-status', 'Menunggu Pengambilan')
                ->assertVisible('@confirm-pickup-btn')
                ->click('@confirm-pickup-btn')
                ->waitForLocation('/donation-claims/' . $claim->id)
                ->waitForText('Pengambilan makanan donasi berhasil dikonfirmasi.')
                ->assertSeeIn('@claim-detail-status', 'Sudah Diambil')
                ->assertVisible('@pickup-confirmed-badge')
                ->assertVisible('@picked-up-timestamp')
                ->assertMissing('@confirm-pickup-btn')
                ->screenshot('pbi28-pickup-confirmed-detail')
                ->click('@back-to-claims-btn')
                ->waitForLocation('/donation-claims')
                ->assertSee($foodListing->name)
                ->assertSeeIn('@claim-status-' . $claim->id, 'Sudah Diambil')
                ->screenshot('pbi28-pickup-confirmed-history');
        });

        $claim->refresh();
        $foodListing->refresh();

        $this->assertSame('picked_up', $claim->status);
        $this->assertNotNull($claim->picked_up_at);
        $this->assertSame(7, $foodListing->available_quantity);
        $this->assertSame('active', $foodListing->status);
    }

    public function test_picked_up_detail_is_responsive_on_mobile_viewport(): void
    {
        $relawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'mobile.pbi28@example.test',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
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
                ->assertVisible('@confirm-pickup-btn');

            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);

            $browser->click('@confirm-pickup-btn')
                ->waitForText('Pengambilan makanan donasi berhasil dikonfirmasi.')
                ->assertSeeIn('@claim-detail-status', 'Sudah Diambil')
                ->screenshot('pbi28-pickup-confirmed-mobile');

            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
    }

    public function test_other_relawan_and_vendor_cannot_confirm_or_view_claim_pickup(): void
    {
        $owner = User::factory()->create([
            'role' => 'relawan',
            'email' => 'owner.pbi28@example.test',
        ]);

        $otherRelawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'intruder.pbi28@example.test',
        ]);

        $vendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'vendor.pbi28@example.test',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $owner->id,
            'status' => 'claimed',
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
                ->assertMissing('@confirm-pickup-btn');
        });

        static::closeAll();

        $this->browse(function (Browser $browser) use ($vendor, $claim) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $vendor->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donation-claims/' . $claim->id)
                ->assertSee('403')
                ->assertMissing('@confirm-pickup-btn');
        });

        $this->assertSame('claimed', $claim->fresh()->status);
    }
}

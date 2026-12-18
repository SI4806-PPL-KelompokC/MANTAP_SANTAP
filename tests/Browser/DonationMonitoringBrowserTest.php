<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationMonitoringBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function storeSampleProofPhoto(): string
    {
        $path = 'donation-proofs/dusk-pbi30-' . uniqid('', true) . '.png';
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        Storage::disk('public')->put($path, $pngBytes);

        return $path;
    }

    public function test_vendor_can_view_distribution_status_and_proof_photo_even_when_stock_is_zero(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Vendor Monitoring PBI30',
            'email' => 'vendor.pbi30@example.test',
        ]);

        $relawan = User::factory()->create([
            'role' => 'relawan',
            'name' => 'Budi Penyalur PBI30',
        ]);

        $donation = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Donasi Stok Habis PBI30',
            'mechanism' => 'donation',
            'initial_quantity' => 8,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);

        $proofPath = $this->storeSampleProofPhoto();
        $notes = 'Semua 8 porsi sudah diserahkan ke Panti Asuhan Harapan.';

        $claim = DonationClaim::factory()->distributed()->create([
            'food_listing_id' => $donation->id,
            'user_id' => $relawan->id,
            'quantity' => 8,
            'distribution_notes' => $notes,
            'proof_photo' => $proofPath,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($vendor, $donation, $claim, $relawan, $notes) {
                $browser->resize(1440, 1000)
                    ->visit('/login')
                    ->type('email', $vendor->email)
                    ->type('password', 'password')
                    ->click('@login-submit')
                    ->waitForLocation('/dashboard')
                    ->click('@vendor-donations-link')
                    ->waitForLocation('/vendor/donations')
                    ->assertSee($donation->name)
                    ->assertSee('Stok habis')
                    ->assertSee('1 klaim')
                    ->click('@view-donation-claims-' . $donation->id)
                    ->waitForLocation('/vendor/donations/' . $donation->id)
                    ->assertSee('Detail Penyaluran Donasi')
                    ->assertSee('1 dari 1 klaim')
                    ->assertSeeIn('@claim-relawan-' . $claim->id, $relawan->name)
                    ->assertSeeIn('@monitoring-claim-status-' . $claim->id, 'Didistribusikan')
                    ->assertSeeIn('@monitoring-distribution-notes-' . $claim->id, $notes)
                    ->assertVisible('@monitoring-proof-photo-' . $claim->id)
                    ->screenshot('pbi30-vendor-distribution-monitoring');
            });
        } finally {
            Storage::disk('public')->delete($proofPath);
        }
    }

    public function test_admin_can_monitor_filter_and_view_distribution_proof_end_to_end(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin.pbi30@example.test',
        ]);

        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Resto Peduli PBI30',
        ]);

        $relawan = User::factory()->create([
            'role' => 'relawan',
            'name' => 'Sari Relawan PBI30',
        ]);

        $foodDistributed = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Nasi Kotak Terdistribusi PBI30',
            'mechanism' => 'donation',
        ]);

        $foodClaimed = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Roti Menunggu Ambil PBI30',
            'mechanism' => 'donation',
        ]);

        $proofPath = $this->storeSampleProofPhoto();
        $notes = 'Dokumentasi resmi penyaluran oleh Sari di Posyandu.';

        $distributedClaim = DonationClaim::factory()->distributed()->create([
            'food_listing_id' => $foodDistributed->id,
            'user_id' => $relawan->id,
            'vendor_name_snapshot' => $vendor->name,
            'food_name_snapshot' => $foodDistributed->name,
            'quantity' => 5,
            'distribution_notes' => $notes,
            'proof_photo' => $proofPath,
        ]);

        DonationClaim::factory()->create([
            'food_listing_id' => $foodClaimed->id,
            'vendor_name_snapshot' => $vendor->name,
            'food_name_snapshot' => $foodClaimed->name,
            'status' => 'claimed',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($admin, $distributedClaim, $foodDistributed, $foodClaimed, $vendor, $relawan, $notes) {
                $browser->resize(1440, 1000)
                    ->visit('/login')
                    ->type('email', $admin->email)
                    ->type('password', 'password')
                    ->click('@login-submit')
                    ->waitForLocation('/dashboard')
                    ->click('@admin-donations-link')
                    ->waitForLocation('/admin/donations')
                    ->assertSee('Monitoring Penyaluran Donasi')
                    ->assertSeeIn('@admin-donation-count-total', '2')
                    ->assertSeeIn('@admin-donation-count-distributed', '1')
                    ->assertSee($foodDistributed->name)
                    ->assertSee($foodClaimed->name)
                    ->select('@admin-donation-status-filter', 'distributed')
                    ->click('@admin-donation-filter-btn')
                    ->waitForText($foodDistributed->name)
                    ->assertDontSee($foodClaimed->name)
                    ->click('@admin-view-claim-' . $distributedClaim->id)
                    ->waitForLocation('/admin/donations/' . $distributedClaim->id)
                    ->assertSee($distributedClaim->referenceCode())
                    ->assertSee($vendor->name)
                    ->assertSeeIn('@claim-relawan-' . $distributedClaim->id, $relawan->name)
                    ->assertSeeIn('@monitoring-distribution-notes-' . $distributedClaim->id, $notes)
                    ->assertVisible('@monitoring-proof-photo-' . $distributedClaim->id)
                    ->screenshot('pbi30-admin-monitoring-detail-desktop')
                    ->resize(500, 900)
                    ->screenshot('pbi30-admin-monitoring-detail-mobile');

                $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
            });
        } finally {
            Storage::disk('public')->delete($proofPath);
        }
    }

    public function test_unauthorized_users_cannot_access_vendor_or_admin_monitoring(): void
    {
        $vendorA = User::factory()->create(['role' => 'vendor', 'email' => 'vendora.pbi30@example.test']);
        $vendorB = User::factory()->create(['role' => 'vendor', 'email' => 'vendorb.pbi30@example.test']);
        $relawan = User::factory()->create(['role' => 'relawan', 'email' => 'relawan.pbi30@example.test']);

        $donationA = FoodListing::factory()->approved()->create([
            'user_id' => $vendorA->id,
            'mechanism' => 'donation',
        ]);

        $this->browse(function (Browser $browser) use ($vendorB, $donationA) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $vendorB->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/donations/' . $donationA->id)
                ->assertSee('403');
        });

        static::closeAll();

        $this->browse(function (Browser $browser) use ($relawan) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/admin/donations')
                ->assertSee('403');
        });
    }
}

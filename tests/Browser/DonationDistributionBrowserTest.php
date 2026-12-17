<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DonationDistributionBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function createTempPngProof(): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dusk_pbi29_proof_' . uniqid('', true) . '.png';
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        file_put_contents($path, $pngBytes);

        return $path;
    }

    public function test_relawan_can_submit_distribution_notes_and_proof_photo_end_to_end(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Dapur Berkah PBI29',
        ]);

        $relawan = User::factory()->create([
            'role' => 'relawan',
            'name' => 'Queen Relawan PBI29',
            'email' => 'queen.relawan.pbi29@example.test',
        ]);

        $foodListing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Makan Siang PBI29',
            'mechanism' => 'donation',
            'initial_quantity' => 12,
            'available_quantity' => 8,
            'status' => 'active',
        ]);

        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $foodListing->id,
            'quantity' => 4,
            'distribution_notes' => null,
            'proof_photo' => null,
            'distributed_at' => null,
        ]);

        $tempProofPath = $this->createTempPngProof();
        $notes = 'Seluruh 4 porsi sudah dibagikan kepada lansia di Posyandu Mawar dalam keadaan layak.';

        try {
            $this->browse(function (Browser $browser) use ($relawan, $claim, $foodListing, $tempProofPath, $notes) {
                $browser->resize(1440, 1000)
                    ->visit('/login')
                    ->type('email', $relawan->email)
                    ->type('password', 'password')
                    ->click('@login-submit')
                    ->waitForLocation('/dashboard')
                    ->click('@claims-link')
                    ->waitForLocation('/donation-claims')
                    ->assertSeeIn('@claim-status-' . $claim->id, 'Sudah Diambil')
                    ->click('@view-claim-' . $claim->id)
                    ->waitForLocation('/donation-claims/' . $claim->id)
                    ->assertVisible('@distribution-form-section')
                    ->type('@input-distribution-notes', $notes)
                    ->attach('@input-proof-photo', $tempProofPath)
                    ->click('@submit-distribution-btn')
                    ->waitForLocation('/donation-claims/' . $claim->id)
                    ->waitForText('Catatan dan bukti penyaluran donasi berhasil disimpan.')
                    ->assertSeeIn('@claim-detail-status', 'Didistribusikan')
                    ->assertVisible('@distribution-result-section')
                    ->assertVisible('@distribution-recorded-badge')
                    ->assertSeeIn('@distribution-notes', $notes)
                    ->assertVisible('@distributed-timestamp')
                    ->assertVisible('@distribution-proof-photo')
                    ->assertMissing('@distribution-form-section')
                    ->screenshot('pbi29-distribution-documented-detail')
                    ->click('@back-to-claims-btn')
                    ->waitForLocation('/donation-claims')
                    ->assertSee($foodListing->name)
                    ->assertSeeIn('@claim-status-' . $claim->id, 'Didistribusikan')
                    ->assertSee('Disalurkan:')
                    ->screenshot('pbi29-distribution-documented-history');
            });

            $claim->refresh();
            $foodListing->refresh();

            $this->assertSame('distributed', $claim->status);
            $this->assertSame($notes, $claim->distribution_notes);
            $this->assertNotNull($claim->distributed_at);
            $this->assertNotNull($claim->proof_photo);
            $this->assertSame(8, $foodListing->available_quantity);
            $this->assertSame('active', $foodListing->status);
        } finally {
            @unlink($tempProofPath);
            if ($claim->fresh()?->proof_photo) {
                Storage::disk('public')->delete($claim->fresh()->proof_photo);
            }
        }
    }

    public function test_validation_error_and_mobile_viewport_on_distribution_form(): void
    {
        $relawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'mobile.pbi29@example.test',
        ]);

        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
        ]);

        $tempProofPath = $this->createTempPngProof();

        try {
            $this->browse(function (Browser $browser) use ($relawan, $claim, $tempProofPath) {
                $browser->resize(500, 900)
                    ->visit('/login')
                    ->type('email', $relawan->email)
                    ->type('password', 'password')
                    ->click('@login-submit')
                    ->waitForLocation('/dashboard')
                    ->visit('/donation-claims/' . $claim->id)
                    ->assertVisible('@distribution-form-section');

                $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);

                // Submit kosong harus menampilkan error validasi di halaman yang sama
                $browser->click('@submit-distribution-btn')
                    ->waitForLocation('/donation-claims/' . $claim->id)
                    ->assertSee('Catatan penyaluran donasi wajib diisi.')
                    ->assertSee('Foto bukti penyaluran wajib diunggah.');

                // Isi form valid pada viewport mobile
                $browser->type('@input-distribution-notes', 'Penyaluran mobile berjalan lancar.')
                    ->attach('@input-proof-photo', $tempProofPath)
                    ->click('@submit-distribution-btn')
                    ->waitForText('Catatan dan bukti penyaluran donasi berhasil disimpan.')
                    ->assertSeeIn('@claim-detail-status', 'Didistribusikan')
                    ->screenshot('pbi29-distribution-mobile');

                $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
            });
        } finally {
            @unlink($tempProofPath);
            if ($claim->fresh()?->proof_photo) {
                Storage::disk('public')->delete($claim->fresh()->proof_photo);
            }
        }
    }

    public function test_other_relawan_and_vendor_cannot_access_distribution_form(): void
    {
        $owner = User::factory()->create([
            'role' => 'relawan',
            'email' => 'owner.pbi29@example.test',
        ]);

        $otherRelawan = User::factory()->create([
            'role' => 'relawan',
            'email' => 'intruder.pbi29@example.test',
        ]);

        $vendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'vendor.pbi29@example.test',
        ]);

        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $owner->id,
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
                ->assertMissing('@distribution-form-section');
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
                ->assertMissing('@distribution-form-section');
        });

        $this->assertSame('picked_up', $claim->fresh()->status);
    }
}

<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-06 — E2E Browser Testing (Laravel Dusk)
 * Fitur: Membatalkan Makanan Surplus yang Tidak Tersedia
 * Actor: Vendor
 */
class FoodListingCancelBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * TC-PBI-06-01 (Positive)
     * Vendor berhasil membatalkan listing berstatus pending melalui UI modal konfirmasi.
     */
    public function test_vendor_can_cancel_pending_listing_via_browser(): void
    {
        $vendor = User::factory()->create([
            'email' => 'vendor-cancel-pending@santap.test',
            'role' => 'vendor',
        ]);

        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Donat Coklat Pending',
            'status' => 'pending',
            'approval_status' => 'pending',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $listing) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings')
                ->assertSee('Makanan Surplus Saya')
                ->assertSee('Donat Coklat Pending')
                ->waitFor("@cancel-food-{$listing->id}")
                ->click("@cancel-food-{$listing->id}")
                ->whenAvailable("#cancel-modal-{$listing->id}", function ($modal) use ($listing) {
                    $modal->click("@confirm-cancel-{$listing->id}");
                })
                ->waitForText('Makanan surplus berhasil dibatalkan dan tidak dapat diproses lebih lanjut.')
                ->assertPathIs('/food-listings')
                ->assertSee('Dibatalkan');
        });

        $this->assertSame('cancelled', $listing->fresh()->status);
    }

    /**
     * TC-PBI-06-02 (Positive)
     * Vendor berhasil membatalkan listing aktif, dan listing hilang dari katalog customer.
     */
    public function test_vendor_can_cancel_active_listing_and_it_disappears_from_public_catalog(): void
    {
        $vendor = User::factory()->create([
            'email' => 'vendor-cancel-active@santap.test',
            'role' => 'vendor',
        ]);

        $customer = User::factory()->create([
            'email' => 'customer-view@santap.test',
            'role' => 'customer',
        ]);

        $discountListing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Croissant Coklat Diskon',
            'status' => 'active',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $customer, $discountListing) {
            // 1. Vendor batalkan listing aktif di browser
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings')
                ->waitFor("@cancel-food-{$discountListing->id}")
                ->click("@cancel-food-{$discountListing->id}")
                ->whenAvailable("#cancel-modal-{$discountListing->id}", function ($modal) use ($discountListing) {
                    $modal->click("@confirm-cancel-{$discountListing->id}");
                })
                ->waitForText('Makanan surplus berhasil dibatalkan dan tidak dapat diproses lebih lanjut.');

            // 2. Customer login dan cek katalog order
            $browser->loginAs($customer)
                ->visit('/orders/catalog')
                ->assertDontSee('Croissant Coklat Diskon');
        });

        $this->assertSame('cancelled', $discountListing->fresh()->status);
    }

    /**
     * TC-PBI-06-03 (Positive)
     * Pembatalan hanya mengubah status jadi cancelled tanpa mengubah kuantitas porsi dan klaim berjalan.
     */
    public function test_cancel_preserves_quantity_and_existing_claim_records(): void
    {
        $vendor = User::factory()->create([
            'email' => 'vendor-integrity@santap.test',
            'role' => 'vendor',
        ]);

        $listing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Nasi Padang Berkah',
            'initial_quantity' => 20,
            'available_quantity' => 5,
            'status' => 'active',
        ]);

        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $listing->id,
            'quantity' => 15,
            'status' => 'claimed',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $listing) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings')
                ->waitFor("@cancel-food-{$listing->id}")
                ->click("@cancel-food-{$listing->id}")
                ->whenAvailable("#cancel-modal-{$listing->id}", function ($modal) use ($listing) {
                    $modal->click("@confirm-cancel-{$listing->id}");
                })
                ->waitForText('Makanan surplus berhasil dibatalkan dan tidak dapat diproses lebih lanjut.');
        });

        $refreshed = $listing->fresh();
        $this->assertSame('cancelled', $refreshed->status);
        $this->assertSame(20, $refreshed->initial_quantity);
        $this->assertSame(5, $refreshed->available_quantity);
        $this->assertSame('claimed', $claim->fresh()->status);
    }

    /**
     * TC-PBI-06-04 (Negative)
     * Pengguna tanpa autentikasi (Guest) diarahkan ke halaman login.
     */
    public function test_guest_cannot_access_cancel_route(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/food-listings')
                ->assertPathIs('/login');
        });
    }

    /**
     * TC-PBI-06-05 (Negative)
     * Pengguna dengan role non-vendor (misal: customer) ditolak saat mengakses halaman kelola makanan vendor.
     */
    public function test_non_vendor_role_is_forbidden_from_food_listings_management(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer-attempt@santap.test',
            'role' => 'customer',
        ]);

        $this->browse(function (Browser $browser) use ($customer) {
            $browser->loginAs($customer)
                ->visit('/food-listings')
                ->assertSee('Forbidden')
                ->assertDontSee('Makanan Surplus Saya');
        });
    }

    /**
     * TC-PBI-06-06 (Negative)
     * Tombol batalkan tidak tampil untuk listing yang statusnya sudah completed atau cancelled.
     */
    public function test_cancel_button_is_not_displayed_for_completed_or_cancelled_listings(): void
    {
        $vendor = User::factory()->create([
            'email' => 'vendor-check-buttons@santap.test',
            'role' => 'vendor',
        ]);

        $completedListing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Ayam Bakar Selesai',
            'status' => 'completed',
        ]);

        $cancelledListing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Sop Daging Batal',
            'status' => 'cancelled',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $completedListing, $cancelledListing) {
            $browser->loginAs($vendor)
                ->visit('/food-listings')
                ->assertSee('Ayam Bakar Selesai')
                ->assertSee('Sop Daging Batal')
                ->assertMissing("@cancel-food-{$completedListing->id}")
                ->assertMissing("@cancel-food-{$cancelledListing->id}");
        });
    }
}
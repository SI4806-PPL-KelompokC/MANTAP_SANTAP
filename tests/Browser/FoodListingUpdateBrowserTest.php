<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-05 — E2E Browser Testing (Laravel Dusk)
 * Fitur: Mengubah Informasi Makanan Surplus
 * Actor: Vendor
 */
class FoodListingUpdateBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Helper membuat vendor untuk Dusk.
     */
    private function createVendor(string $email = 'vendor@santap.test'): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => 'vendor',
        ]);
    }

    /**
     * Helper membuat listing pending special discount (agar memiliki field price & quantity).
     */
    private function createPendingSpecialDiscount(User $vendor, string $name = 'Nasi Kotak Original'): FoodListing
    {
        return FoodListing::factory()->specialDiscount()->create([
            'user_id' => $vendor->id,
            'name' => $name,
            'description' => 'Deskripsi lama sebelum diubah',
            'category' => 'Makanan Berat',
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'price' => 15000.00,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);
    }

    /**
     * TC-PBI-05-01 (Positive)
     * Menguji keberhasilan vendor mengubah informasi makanan surplus miliknya.
     * Alur: Login -> Buka daftar -> Klik Ubah -> Masukkan informasi terbaru -> Klik Simpan.
     */
    public function test_tc_pbi_05_01_vendor_can_update_own_pending_food_listing_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-01@santap.test');
        $listing = $this->createPendingSpecialDiscount($vendor, 'Nasi Kotak Ayam Asli');

        $this->browse(function (Browser $browser) use ($vendor, $listing) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings')
                ->assertSee('Makanan Surplus Saya')
                ->assertSee('Nasi Kotak Ayam Asli')
                // Klik tombol Ubah untuk listing milik sendiri
                ->click("@edit-food-{$listing->id}")
                // Halaman edit berhasil dimuat
                ->assertPathIs("/food-listings/{$listing->id}/edit")
                ->assertSee('Ubah Makanan Surplus')
                // Mengubah nama, deskripsi, jumlah, dan harga
                ->clear('name')
                ->type('name', 'Nasi Kotak Ayam Geprek Updated')
                ->clear('description')
                ->type('description', 'Makanan surplus yang masih layak konsumsi')
                ->clear('initial_quantity')
                ->type('initial_quantity', '20')
                ->clear('price')
                ->type('price', '10000')
                // Klik Simpan Perubahan
                ->click('#submit-button')
                // Berhasil disimpan dan diarahkan kembali ke index dengan pesan sukses
                ->waitForLocation('/food-listings')
                ->assertSee('Informasi makanan surplus berhasil diperbarui.')
                ->assertSee('Nasi Kotak Ayam Geprek Updated');
        });

        // Verifikasi langsung ke database
        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'user_id' => $vendor->id,
            'name' => 'Nasi Kotak Ayam Geprek Updated',
            'initial_quantity' => 20,
            'available_quantity' => 20,
            'price' => 10000.00,
        ]);
    }

        /**
     * TC-PBI-05-02 (Negative)
     * Menguji penolakan perubahan informasi makanan dengan data tidak valid.
     * Mengosongkan nama, menginput kuantitas negatif (-1), dan harga negatif (-1000).
     */
    public function test_tc_pbi_05_02_vendor_cannot_update_with_invalid_data_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-02@santap.test');
        $listing = $this->createPendingSpecialDiscount($vendor, 'Kue Brownies Tetap');

        $this->browse(function (Browser $browser) use ($vendor, $listing) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit("/food-listings/{$listing->id}/edit")
                // Mengosongkan field wajib dan memasukkan angka negatif
                ->clear('name')
                ->clear('description')
                ->clear('initial_quantity')
                ->type('initial_quantity', '-1')
                ->clear('price')
                ->type('price', '-1000')
                ->click('#submit-button')
                // Menunggu halaman reload dan elemen validasi selesai dirender
                ->waitFor('.invalid-feedback')
                // Sistem tetap di halaman edit dan menampilkan pesan validasi
                ->assertPathIs("/food-listings/{$listing->id}/edit")
                ->assertPresent('.invalid-feedback')
                ->assertSee('Nama makanan wajib diisi.');
        });

        // Verifikasi data tidak berubah di database
        $this->assertDatabaseMissing('food_listings', [
            'id' => $listing->id,
            'name' => '',
        ]);
        $this->assertSame('Kue Brownies Tetap', $listing->fresh()->name);
    }

    /**
     * TC-PBI-05-03 (Negative)
     * Menguji pembatasan vendor agar tidak dapat mengubah makanan milik vendor lain.
     */
    public function test_tc_pbi_05_03_vendor_cannot_update_another_vendors_food_listing_via_browser(): void
    {
        $vendorA = $this->createVendor('vendorA@santap.test');
        $vendorB = $this->createVendor('vendorB@santap.test');

        $listingA = $this->createPendingSpecialDiscount($vendorA, 'Makanan Eksklusif Vendor A');

        $this->browse(function (Browser $browser) use ($vendorB, $listingA) {
            $browser->resize(1440, 1000)
                // Vendor B login dan mencoba akses langsung halaman edit Vendor A
                ->loginAs($vendorB)
                ->visit("/food-listings/{$listingA->id}/edit")
                // Sistem menolak akses dengan HTTP 403 Forbidden
                ->assertSee('Forbidden')
                ->assertDontSee('Ubah Makanan Surplus');
        });

        // Verifikasi nama tidak berubah di database
        $this->assertSame('Makanan Eksklusif Vendor A', $listingA->fresh()->name);
    }

    /**
     * TC-PBI-05-04 (Negative)
     * Menguji penolakan perubahan makanan yang sudah tidak memenuhi status dapat diubah (sudah approved).
     */
    public function test_tc_pbi_05_04_vendor_cannot_update_approved_food_listing_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-04@santap.test');

        $approvedListing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Sudah Disetujui Admin',
            'status' => 'active',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $approvedListing) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                // Mencoba langsung mengakses halaman edit listing yang sudah approved
                ->visit("/food-listings/{$approvedListing->id}/edit")
                // Diarahkan kembali ke index dengan pesan error
                ->assertPathIs('/food-listings')
                ->assertSee('Makanan surplus ini sudah diproses sehingga tidak dapat diubah.');
        });
    }

    /**
     * TC-PBI-05-05 (Negative)
     * Menguji guest agar tidak dapat mengubah informasi makanan surplus.
     */
    public function test_tc_pbi_05_05_guest_cannot_access_update_page_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-05@santap.test');
        $listing = $this->createPendingSpecialDiscount($vendor);

        $this->browse(function (Browser $browser) use ($listing) {
            // Guest tanpa login mencoba mengakses form edit
            $browser->visit("/food-listings/{$listing->id}/edit")
                // Sistem menolak dan me-redirect ke login
                ->assertPathIs('/login')
                ->assertSee('Masuk');
        });
    }
}
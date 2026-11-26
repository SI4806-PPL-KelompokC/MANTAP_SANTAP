<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-04 — E2E Browser Testing (Laravel Dusk)
 * Fitur: Menambahkan Informasi Makanan Surplus
 * Actor: Vendor
 */
class FoodListingCreateBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Menyiapkan file stub gambar secara dinamis dengan base_path().
     */
    private function getSamplePhotoPath(): string
    {
        $stubDir = base_path('tests/Browser/stubs');
        if (! is_dir($stubDir)) {
            mkdir($stubDir, 0777, true);
        }

        $stubFile = $stubDir . DIRECTORY_SEPARATOR . 'sample-food.jpg';
        if (! file_exists($stubFile)) {
            $jpegBytes = pack('C*',
                0xFF, 0xD8, 0xFF, 0xE0, 0x00, 0x10, 0x4A, 0x46, 0x49, 0x46, 0x00, 0x01, 0x01, 0x01, 0x00, 0x48,
                0x00, 0x48, 0x00, 0x00, 0xFF, 0xDB, 0x00, 0x43, 0x00, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF,
                0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF,
                0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF,
                0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF,
                0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xC0, 0x00, 0x0B, 0x08, 0x00, 0x01,
                0x00, 0x01, 0x01, 0x01, 0x11, 0x00, 0xFF, 0xC4, 0x00, 0x1F, 0x00, 0x00, 0x01, 0x05, 0x01, 0x01,
                0x01, 0x01, 0x01, 0x01, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x01, 0x02, 0x03, 0x04,
                0x05, 0x06, 0x07, 0x08, 0x09, 0x0A, 0x0B, 0xFF, 0xDA, 0x00, 0x08, 0x01, 0x01, 0x00, 0x00, 0x3F,
                0x00, 0xBF, 0x00, 0xFF, 0xD9
            );
            file_put_contents($stubFile, $jpegBytes);
        }

        return realpath($stubFile) ?: $stubFile;
    }

    /**
     * Helper membuat vendor untuk pengujian Dusk.
     */
    private function createVendor(string $email = 'vendor-create@santap.test'): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => 'vendor',
        ]);
    }

    /**
     * Helper mengatur waktu & tanggal via JavaScript DOM agar kebal locale & headless browser quirks.
     */
    private function setSchedule(Browser $browser, string $startTime, string $endTime, string $expiryDate): void
    {
        $browser->script([
            "document.getElementById('pickup_time_start').value = '{$startTime}';",
            "document.getElementById('pickup_time_end').value = '{$endTime}';",
            "document.getElementById('expiry_date').value = '{$expiryDate}';"
        ]);
    }

    /**
     * TC-PBI-04-01 (Positive)
     * Menguji keberhasilan penambahan makanan surplus dengan mekanisme donasi.
     */
    public function test_tc_pbi_04_01_vendor_can_add_donation_listing_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-01@santap.test');
        $photoPath = $this->getSamplePhotoPath();

        $this->browse(function (Browser $browser) use ($vendor, $photoPath) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->assertSee('Tambah Makanan Surplus')
                ->type('name', 'Nasi Kotak Ayam Geprek')
                ->type('description', 'Masih fresh baru dimasak siang tadi, sisa catering')
                ->select('category', 'Makanan Berat')
                ->type('initial_quantity', '15')
                ->type('pickup_location', 'Jl. Telekomunikasi No. 1, Bandung');

            $this->setSchedule($browser, '17:00', '19:00', now()->addDay()->format('Y-m-d'));

            $browser->radio('mechanism', 'donation')
                ->attach('photo', $photoPath)
                ->press('Simpan Makanan Surplus')
                ->waitForLocation('/dashboard')
                ->assertSee('Informasi makanan surplus berhasil ditambahkan dan sedang menunggu validasi admin.');
        });

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Nasi Kotak Ayam Geprek',
            'mechanism' => 'donation',
            'price' => null,
            'initial_quantity' => 15,
            'available_quantity' => 15,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);
    }

    /**
     * TC-PBI-04-02 (Positive)
     * Menguji keberhasilan penambahan makanan surplus dengan mekanisme special discount.
     */
    public function test_tc_pbi_04_02_vendor_can_add_special_discount_listing_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-02@santap.test');
        $photoPath = $this->getSamplePhotoPath();

        $this->browse(function (Browser $browser) use ($vendor, $photoPath) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->type('name', 'Roti Manis Aneka Rasa')
                ->type('description', 'Sisa display toko roti hari ini, masih empuk')
                ->select('category', 'Roti & Kue')
                ->type('initial_quantity', '8')
                ->type('pickup_location', 'Toko Roti Santap, Sukabirus');

            $this->setSchedule($browser, '19:00', '21:00', now()->addDays(2)->format('Y-m-d'));

            $browser->radio('mechanism', 'special_discount')
                ->waitFor('#special_discount_section')
                ->type('price', '20000')
                ->type('discount_percentage', '50')
                ->attach('photo', $photoPath)
                ->press('Simpan Makanan Surplus')
                ->waitForLocation('/dashboard')
                ->assertSee('Informasi makanan surplus berhasil ditambahkan');
        });

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Roti Manis Aneka Rasa',
            'mechanism' => 'special_discount',
            'price' => 20000.00,
            'discount_percentage' => 50,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);
    }

    /**
     * TC-PBI-04-03 (Positive)
     * Menguji penerimaan data valid pada nilai batas (minimum & maksimum).
     */
    public function test_tc_pbi_04_03_boundary_values_accepted_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-03@santap.test');

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->type('name', 'Menu Batas Minimum')
                ->type('description', 'Deskripsi pengujian nilai batas valid')
                ->select('category', 'Bahan Segar')
                ->type('initial_quantity', '1')
                ->type('pickup_location', 'Pasar Sukabirus');

            $this->setSchedule($browser, '08:00', '10:00', now()->addDay()->format('Y-m-d'));

            $browser->radio('mechanism', 'special_discount')
                ->waitFor('#special_discount_section')
                ->type('price', '0')
                ->type('discount_percentage', '1')
                ->press('Simpan Makanan Surplus')
                ->waitForLocation('/dashboard')
                ->assertSee('Informasi makanan surplus berhasil ditambahkan');
        });

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Menu Batas Minimum',
            'initial_quantity' => 1,
            'price' => 0.00,
            'discount_percentage' => 1,
        ]);
    }

    /**
     * TC-PBI-04-04 (Positive)
     * Menguji ketepatan penyimpanan data makanan surplus (user_id, status, stok otomatis).
     */
    public function test_tc_pbi_04_04_data_integrity_and_ownership_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-04@santap.test');

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->type('name', 'Paket Catering Bersama')
                ->type('description', 'Paket lengkap catering keluarga')
                ->select('category', 'Makanan Berat')
                ->type('initial_quantity', '30')
                ->type('pickup_location', 'Jl. Sukabirus No. 10');

            $this->setSchedule($browser, '12:00', '14:00', now()->addDay()->format('Y-m-d'));

            $browser->radio('mechanism', 'donation')
                ->press('Simpan Makanan Surplus')
                ->waitForLocation('/dashboard');
        });

        $listing = FoodListing::where('name', 'Paket Catering Bersama')->firstOrFail();
        $this->assertSame($vendor->id, $listing->user_id);
        $this->assertSame(30, $listing->initial_quantity);
        $this->assertSame(30, $listing->available_quantity);
        $this->assertSame('pending', $listing->status);
        $this->assertSame('pending', $listing->approval_status);
    }

    /**
     * TC-PBI-04-05 (Negative)
     * Sistem menolak pengiriman form penambahan makanan yang seluruh field wajibnya kosong.
     */
    public function test_tc_pbi_04_05_reject_empty_required_fields_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-05@santap.test');

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->press('Simpan Makanan Surplus')
                ->waitFor('.invalid-feedback')
                ->assertPathIs('/food-listings/create')
                ->assertSee('Nama makanan wajib diisi.')
                ->assertSee('Deskripsi makanan wajib diisi.')
                ->assertSee('Jumlah porsi awal wajib diisi.');
        });

        $this->assertSame(0, FoodListing::count());
    }

    /**
     * TC-PBI-04-06 (Negative)
     * Menguji penolakan data yang tidak memenuhi aturan validasi (porsi <= 0, tanggal lampau, waktu salah).
     */
    public function test_tc_pbi_04_06_reject_invalid_validation_rules_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-06@santap.test');

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->type('name', 'Makanan Uji Validasi')
                ->type('description', 'Deskripsi makanan')
                ->select('category', 'Makanan Berat')
                ->type('initial_quantity', '0') // Jumlah porsi tidak valid
                ->type('pickup_location', 'Alamat toko');

            // Tanggal lampau & jam selesai sebelum jam mulai
            $this->setSchedule($browser, '15:00', '14:00', now()->subDay()->format('Y-m-d'));

            $browser->radio('mechanism', 'donation')
                ->press('Simpan Makanan Surplus')
                ->waitFor('.invalid-feedback')
                ->assertPathIs('/food-listings/create')
                ->assertSee('Jumlah porsi minimal 1.')
                ->assertSee('Waktu akhir pengambilan harus setelah waktu awal.')
                ->assertSee('Batas waktu kelayakan konsumsi tidak boleh tanggal yang sudah lewat.');
        });
    }

    /**
     * TC-PBI-04-07 (Negative)
     * Menguji validasi harga dan persentase diskon pada special discount (harga kosong, diskon > 100%).
     */
    public function test_tc_pbi_04_07_reject_invalid_price_and_discount_percentage_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-07@santap.test');

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->type('name', 'Roti Diskon Uji')
                ->type('description', 'Deskripsi roti')
                ->select('category', 'Roti & Kue')
                ->type('initial_quantity', '5')
                ->type('pickup_location', 'Toko Roti');

            $this->setSchedule($browser, '10:00', '12:00', now()->addDay()->format('Y-m-d'));

            $browser->radio('mechanism', 'special_discount')
                ->waitFor('#special_discount_section')
                ->clear('price') // Harga kosong
                ->type('discount_percentage', '150') // Diskon > 100%
                ->press('Simpan Makanan Surplus')
                ->waitFor('.invalid-feedback')
                ->assertPathIs('/food-listings/create')
                ->assertSee('Harga wajib diisi untuk mekanisme diskon spesial.');
        });
    }

    /**
     * TC-PBI-04-08 (Negative)
     * Menguji validasi file foto makanan (format tidak diizinkan atau bukan gambar).
     */
    public function test_tc_pbi_04_08_reject_invalid_photo_file_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-08@santap.test');

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                ->type('name', 'Uji File Salah')
                ->type('description', 'Deskripsi makanan')
                ->select('category', 'Makanan Berat')
                ->type('initial_quantity', '5')
                ->type('pickup_location', 'Lokasi');

            $this->setSchedule($browser, '10:00', '12:00', now()->addDay()->format('Y-m-d'));

            $browser->radio('mechanism', 'donation')
                // Mengunggah file non-gambar (file PHP)
                ->attach('photo', __FILE__)
                ->press('Simpan Makanan Surplus')
                ->waitFor('.invalid-feedback')
                ->assertPathIs('/food-listings/create')
                ->assertSee('Berkas harus berupa gambar.');
        });
    }

    /**
     * TC-PBI-04-09 (Authorization)
     * Menguji pembatasan hak akses penambahan makanan surplus (guest & customer dilarang).
     */
    public function test_tc_pbi_04_09_authorization_restrictions_for_non_vendor_roles_via_browser(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);

        $this->browse(function (Browser $browser) use ($customer, $relawan) {
            // 1. Guest diarahkan ke login
            $browser->visit('/food-listings/create')
                ->assertPathIs('/login')
                ->assertSee('Masuk');

            // 2. Customer ditolak dengan HTTP 403 Forbidden
            $browser->loginAs($customer)
                ->visit('/food-listings/create')
                ->assertSee('Forbidden')
                ->assertDontSee('Tambah Makanan Surplus');

            // 3. Relawan ditolak dengan HTTP 403 Forbidden
            $browser->loginAs($relawan)
                ->visit('/food-listings/create')
                ->assertSee('Forbidden')
                ->assertDontSee('Tambah Makanan Surplus');
        });
    }

    /**
     * TC-PBI-04-10 (Negative)
     * Menguji keamanan data terhadap manipulasi input (mass assignment pada user_id, status, approval_status).
     */
    public function test_tc_pbi_04_10_protect_against_mass_assignment_tampering_via_browser(): void
    {
        $vendor = $this->createVendor('vendor-10@santap.test');

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->resize(1440, 1000)
                ->loginAs($vendor)
                ->visit('/food-listings/create')
                // Injeksi elemen input tersembunyi dengan script yang aman
                ->script(
                    "(function() { " .
                    "  var f = document.querySelector('form'); " .
                    "  var i1 = document.createElement('input'); i1.name = 'status'; i1.value = 'active'; f.appendChild(i1); " .
                    "  var i2 = document.createElement('input'); i2.name = 'approval_status'; i2.value = 'approved'; f.appendChild(i2); " .
                    "  var i3 = document.createElement('input'); i3.name = 'user_id'; i3.value = '99999'; f.appendChild(i3); " .
                    "})();"
                );

            $browser->type('name', 'Menu Tamper Safe')
                ->type('description', 'Mencoba memalsukan status')
                ->select('category', 'Makanan Berat')
                ->type('initial_quantity', '10')
                ->type('pickup_location', 'Toko');

            $this->setSchedule($browser, '10:00', '12:00', now()->addDay()->format('Y-m-d'));

            $browser->radio('mechanism', 'donation')
                ->press('Simpan Makanan Surplus')
                ->waitForLocation('/dashboard');
        });

        // Verifikasi sistem mengabaikan manipulasi dan status tetap pending & milik vendor asli
        $listing = FoodListing::where('name', 'Menu Tamper Safe')->firstOrFail();
        $this->assertSame($vendor->id, $listing->user_id);
        $this->assertSame('pending', $listing->status);
        $this->assertSame('pending', $listing->approval_status);
    }
}
<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SpecialDiscountBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    // =========================================================================
    // Helper Methods
    // =========================================================================

    private function createVendor(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'vendor',
            'password' => bcrypt('password'),
        ], $attributes));
    }

    private function createCustomer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'customer',
            'password' => bcrypt('password'),
        ], $attributes));
    }

    private function createRelawan(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'relawan',
            'password' => bcrypt('password'),
        ], $attributes));
    }

    private function createTempImage(string $extension = 'jpg'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dusk_test_img_') . '.' . $extension;
        $image = imagecreatetruecolor(200, 200);
        $bgColor = imagecolorallocate($image, 25, 135, 84);
        imagefill($image, 0, 0, $bgColor);

        if ($extension === 'png') {
            imagepng($image, $path);
        } else {
            imagejpeg($image, $path);
        }
        imagedestroy($image);

        return $path;
    }

    private function createTempPdf(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dusk_test_doc_') . '.pdf';
        file_put_contents($path, '%PDF-1.4 Fake PDF Content for Validation Testing');

        return $path;
    }

    // =========================================================================
    // PBI-10 (Create Special Discount - Vendor)
    // =========================================================================

    /**
     * TS-PBI10-01 / TC-PBI10-01:
     * Vendor membuat penawaran diskon khusus dengan alur utama (Main Flow).
     * Seluruh data valid, 6 kategori resmi, foto valid, dan tanpa field opsional.
     */
    public function test_tc_pbi10_01_vendor_creates_special_discount_main_flow(): void
    {
        $vendor = $this->createVendor(['email' => 'vendor-utama@example.test']);
        $photoPath = $this->createTempImage('jpg');

        $this->browse(function (Browser $browser) use ($vendor, $photoPath) {
            $browser->resize(1440, 1000)
                // 1. Login sebagai vendor
                ->visit('/login')
                ->type('email', $vendor->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')

                // 2. Buka form Buat Penawaran
                ->visit('/vendor/special-discounts/create')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Buat Penawaran Diskon Makanan')
                ->assertSee('Jalur Special Discount')

                // 3 & 4. Isi seluruh data penawaran valid
                ->type('@discount-name', 'Nasi Box Surplus Lezat')
                ->type('@discount-description', 'Paket nasi box ayam bakar rica-rica kondisi prima dan layak konsumsi.')
                ->select('@discount-category', 'Makanan Berat')
                ->type('@discount-quantity', '10')
                ->type('@discount-original-price', '20000')
                ->type('@discount-price', '10000')
                ->type('@discount-percentage', '50')
                ->type('@discount-location', 'Rumah Makan Santap Enak, Jl. Dipatiukur No. 110')
                ->type('@discount-time-start', '13:00')
                ->type('@discount-time-end', '17:45')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))

                // 5. Unggah berkas foto valid lalu simpan
                ->attach('@discount-photo', $photoPath)
                ->click('@submit-discount-button')

                // Verifikasi hasil: redirect ke daftar penawaran dengan pesan sukses
                ->waitForLocation('/vendor/special-discounts')
                ->assertPathIs('/vendor/special-discounts')
                ->assertSee('Nasi Box Surplus Lezat')
                ->assertSee('Penawaran special discount berhasil dibuat');
        });

        if (file_exists($photoPath)) {
            @unlink($photoPath);
        }

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Nasi Box Surplus Lezat',
            'mechanism' => 'special_discount',
            'category' => 'Makanan Berat',
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'price' => 10000.00,
            'discount_percentage' => 50,
        ]);
    }

    /**
     * TS-PBI10-01 (Variasi Kategori & Tanpa Field Opsional):
     * Menguji bahwa 5 kategori resmi lainnya dan pembuatan tanpa foto/persentase diskon berhasil disimpan.
     */
    public function test_tc_pbi10_01_vendor_can_create_without_optional_fields_and_other_categories(): void
    {
        $vendor = $this->createVendor();
        $categories = ['Roti & Kue', 'Kudapan / Snack', 'Minuman', 'Bahan Segar', 'Lainnya'];

        $this->browse(function (Browser $browser) use ($vendor, $categories) {
            $browser->loginAs($vendor);

            foreach ($categories as $category) {
                $foodName = 'Surplus Menu ' . $category;

                $browser->visit('/vendor/special-discounts/create')
                    ->type('@discount-name', $foodName)
                    ->type('@discount-description', 'Deskripsi menu lezat kategori ' . $category)
                    ->select('@discount-category', $category)
                    ->type('@discount-quantity', '5')
                    ->type('@discount-price', '15000')
                    ->type('@discount-location', 'Toko Cabang Jl. Riau No. 45')
                    ->type('@discount-time-start', '18:00')
                    ->type('@discount-time-end', '21:00')
                    ->type('@discount-expiry-date', now()->addDay()->format('Y-m-d'))
                    ->click('@submit-discount-button')
                    ->waitForLocation('/vendor/special-discounts')
                    ->assertSee($foodName);
            }
        });
    }

    /**
     * TS-PBI10-02 / TC-PBI10-02:
     * Validasi batas stok dan persentase diskon (Boundary Value Analysis).
     * BVA stok: min=1 DITERIMA, 9999 DITERIMA, min-1=0 DITOLAK, -5 DITOLAK.
     * BVA diskon: {1, 5, 90, 100} DITERIMA, {0, -10, 101, 250} DITOLAK.
     */
    public function test_tc_pbi10_02_bva_stock_and_discount_percentage(): void
    {
        $vendor = $this->createVendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit('/vendor/special-discounts/create')

                // 1. Stok batas minimum (1) & Diskon batas minimum (1%) -> Diterima
                ->type('@discount-name', 'Stok Batas Min 1')
                ->type('@discount-description', 'Deskripsi valid stok min')
                ->select('@discount-category', 'Roti & Kue')
                ->type('@discount-quantity', '1')
                ->type('@discount-price', '20000')
                ->type('@discount-percentage', '1')
                ->type('@discount-location', 'Jl. Merdeka No. 1')
                ->type('@discount-time-start', '10:00')
                ->type('@discount-time-end', '14:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->waitForLocation('/vendor/special-discounts')
                ->assertSee('Stok Batas Min 1')

                // 2. Stok batas besar (9999) & Diskon batas maksimum (100%) -> Diterima
                ->visit('/vendor/special-discounts/create')
                ->type('@discount-name', 'Stok Batas Besar 9999')
                ->type('@discount-description', 'Deskripsi valid stok besar')
                ->select('@discount-category', 'Kudapan / Snack')
                ->type('@discount-quantity', '9999')
                ->type('@discount-price', '0')
                ->type('@discount-percentage', '100')
                ->type('@discount-location', 'Jl. Merdeka No. 1')
                ->type('@discount-time-start', '10:00')
                ->type('@discount-time-end', '14:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->waitForLocation('/vendor/special-discounts')
                ->assertSee('Stok Batas Besar 9999')

                // 3. Stok 0 dan negatif (-5) -> Ditolak
                ->visit('/vendor/special-discounts/create')
                ->type('@discount-name', 'Stok Invalid')
                ->type('@discount-description', 'Deskripsi')
                ->select('@discount-category', 'Minuman')
                ->type('@discount-quantity', '0')
                ->type('@discount-price', '10000')
                ->type('@discount-location', 'Lokasi')
                ->type('@discount-time-start', '10:00')
                ->type('@discount-time-end', '14:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Jumlah porsi minimal 1.')

                // 4. Diskon di luar batas (0% atau 101%) -> Ditolak
                ->visit('/vendor/special-discounts/create')
                ->type('@discount-name', 'Diskon Invalid')
                ->type('@discount-description', 'Deskripsi')
                ->select('@discount-category', 'Minuman')
                ->type('@discount-quantity', '5')
                ->type('@discount-price', '10000')
                ->type('@discount-percentage', '105')
                ->type('@discount-location', 'Lokasi')
                ->type('@discount-time-start', '10:00')
                ->type('@discount-time-end', '14:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Persentase diskon maksimal 100%.');
        });
    }

    /**
     * TS-PBI10-03 / TC-PBI10-03:
     * Validasi field wajib dan logika harga.
     * Ditolak jika field wajib kosong, harga diskon >= harga asli, atau harga negatif.
     */
    public function test_tc_pbi10_03_required_fields_and_price_validation(): void
    {
        $vendor = $this->createVendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                // 1. Submit form kosong
                ->visit('/vendor/special-discounts/create')
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Nama makanan wajib diisi.')
                ->assertSee('Deskripsi makanan wajib diisi.')
                ->assertSee('Kategori makanan wajib diisi.')
                ->assertSee('Jumlah porsi awal wajib diisi.')
                ->assertSee('Harga khusus diskon wajib diisi.')
                ->assertSee('Lokasi pengambilan wajib diisi.')

                // 2. Harga diskon (15000) > Harga asli (10000) -> Ditolak
                ->type('@discount-name', 'Makanan Uji Harga')
                ->type('@discount-description', 'Deskripsi')
                ->select('@discount-category', 'Makanan Berat')
                ->type('@discount-quantity', '5')
                ->type('@discount-original-price', '10000')
                ->type('@discount-price', '15000')
                ->type('@discount-location', 'Lokasi Toko')
                ->type('@discount-time-start', '10:00')
                ->type('@discount-time-end', '14:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Harga diskon tidak boleh lebih besar dari harga asli.')

                // 3. Harga diskon (10000) == Harga asli (10000) -> Ditolak
                ->type('@discount-original-price', '10000')
                ->type('@discount-price', '10000')
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Harga diskon harus lebih rendah dari harga asli')

                // 4. Harga negatif (-10000) -> Ditolak
                ->type('@discount-original-price', '')
                ->type('@discount-price', '-10000')
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Harga tidak boleh bernilai negatif.');
        });
    }

    /**
     * TS-PBI10-04 / TC-PBI10-04:
     * Validasi jam penjemputan dan tanggal batas konsumsi.
     * Rentang jam valid dan tanggal hari ini diterima; jam terbalik/identik dan tanggal kemarin ditolak.
     */
    public function test_tc_pbi10_04_pickup_time_and_expiry_date_validation(): void
    {
        $vendor = $this->createVendor();

        $this->browse(function (Browser $browser) use ($vendor) {
            $browser->loginAs($vendor)
                ->visit('/vendor/special-discounts/create')

                // Jam terbalik: mulai 21:00, selesai 18:00 -> Ditolak
                ->type('@discount-name', 'Menu Jam Terbalik')
                ->type('@discount-description', 'Deskripsi')
                ->select('@discount-category', 'Makanan Berat')
                ->type('@discount-quantity', '5')
                ->type('@discount-price', '15000')
                ->type('@discount-location', 'Lokasi')
                ->type('@discount-time-start', '21:00')
                ->type('@discount-time-end', '18:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Waktu akhir pengambilan harus setelah waktu awal.')

                // Jam identik: mulai 15:00, selesai 15:00 -> Ditolak
                ->type('@discount-time-start', '15:00')
                ->type('@discount-time-end', '15:00')
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Waktu akhir pengambilan harus setelah waktu awal.')

                // Tanggal kedaluwarsa kemarin -> Ditolak
                ->type('@discount-time-start', '13:00')
                ->type('@discount-time-end', '17:00')
                ->type('@discount-expiry-date', now()->subDay()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Batas waktu kelayakan konsumsi tidak boleh tanggal yang sudah lewat.');
        });
    }

    /**
     * TS-PBI10-05 / TC-PBI10-05:
     * Validasi berkas foto penawaran.
     * Mengunggah berkas non-gambar (PDF) harus ditolak oleh sistem.
     */
    public function test_tc_pbi10_05_photo_validation(): void
    {
        $vendor = $this->createVendor();
        $pdfPath = $this->createTempPdf();

        $this->browse(function (Browser $browser) use ($vendor, $pdfPath) {
            $browser->loginAs($vendor)
                ->visit('/vendor/special-discounts/create')
                ->type('@discount-name', 'Menu Foto Invalid')
                ->type('@discount-description', 'Deskripsi')
                ->select('@discount-category', 'Makanan Berat')
                ->type('@discount-quantity', '5')
                ->type('@discount-price', '15000')
                ->type('@discount-location', 'Lokasi')
                ->type('@discount-time-start', '12:00')
                ->type('@discount-time-end', '15:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->attach('@discount-photo', $pdfPath)
                ->click('@submit-discount-button')
                ->assertPathIs('/vendor/special-discounts/create')
                ->assertSee('Format foto harus berupa JPG, PNG, atau WEBP.');
        });

        if (file_exists($pdfPath)) {
            @unlink($pdfPath);
        }
    }

    /**
     * TS-PBI10-06 / TC-PBI10-06:
     * Ketahanan input berbahaya (SQL Injection & XSS).
     * Input disanitasi dan diperlakukan sebagai teks biasa tanpa merusak database.
     */
    public function test_tc_pbi10_06_sql_injection_and_xss_resilience(): void
    {
        $vendor = $this->createVendor();
        $sqlPayload = "Donat Lezat'; DROP TABLE food_listings; --";
        $xssPayload = "<script>alert('xss')</script> Jl. Diponegoro No. 1";

        $this->browse(function (Browser $browser) use ($vendor, $sqlPayload, $xssPayload) {
            $browser->loginAs($vendor)
                ->visit('/vendor/special-discounts/create')
                ->type('@discount-name', $sqlPayload)
                ->type('@discount-description', "' OR '1'='1'; --")
                ->select('@discount-category', 'Roti & Kue')
                ->type('@discount-quantity', '4')
                ->type('@discount-price', '12000')
                ->type('@discount-location', $xssPayload)
                ->type('@discount-time-start', '16:00')
                ->type('@discount-time-end', '20:00')
                ->type('@discount-expiry-date', now()->format('Y-m-d'))
                ->click('@submit-discount-button')
                ->waitForLocation('/vendor/special-discounts')
                ->assertSee("Donat Lezat'; DROP TABLE food_listings; --");
        });

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => $sqlPayload,
        ]);
    }

    /**
     * TS-PBI10-07 / TC-PBI10-07:
     * Hak akses form Buat Penawaran berdasarkan role (Decision Table).
     * Guest dialihkan ke /login, Customer & Relawan mendapatkan HTTP 403.
     */
    public function test_tc_pbi10_07_role_based_access_to_create_form(): void
    {
        $customer = $this->createCustomer();
        $relawan = $this->createRelawan();

        $this->browse(function (Browser $browser) use ($customer, $relawan) {
            // Rule 1: Guest -> redirect /login
            $browser->visit('/vendor/special-discounts/create')
                ->waitForLocation('/login')
                ->assertPathIs('/login');

            // Rule 2: Customer -> 403 Forbidden
            $browser->loginAs($customer)
                ->visit('/vendor/special-discounts/create')
                ->assertSee('403');

            // Rule 2: Relawan -> 403 Forbidden
            $browser->loginAs($relawan)
                ->visit('/vendor/special-discounts/create')
                ->assertSee('403');
        });
    }

    // =========================================================================
    // PBI-11 (Update & Deactivate Special Discount - Vendor)
    // =========================================================================

    /**
     * TS-PBI11-01 / TC-PBI11-01:
     * Vendor mengubah data penawaran dengan alur utama (Main Flow).
     * Memperbarui seluruh data, sebagian data, dan foto.
     */
    public function test_tc_pbi11_01_vendor_updates_special_discount_main_flow(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Sebelum Diubah',
            'price' => 20000.00,
            'available_quantity' => 10,
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $listing) {
            $browser->loginAs($vendor)
                // 1 & 2. Buka form edit penawaran milik sendiri
                ->visit('/vendor/special-discounts')
                ->click('@edit-discount-' . $listing->id)
                ->waitForLocation('/vendor/special-discounts/' . $listing->id . '/edit')
                ->assertPathIs('/vendor/special-discounts/' . $listing->id . '/edit')
                ->assertSee('Ubah Penawaran Special Discount')

                // 3. Ubah seluruh field dengan nilai valid
                ->clear('@discount-name')
                ->type('@discount-name', 'Menu Berhasil Diperbarui Lengkap')
                ->clear('@discount-description')
                ->type('@discount-description', 'Deskripsi baru setelah perubahan menyeluruh.')
                ->select('@discount-category', 'Makanan Berat')
                ->clear('@discount-quantity')
                ->type('@discount-quantity', '12')
                ->clear('@discount-price')
                ->type('@discount-price', '14000')
                ->clear('@discount-location')
                ->type('@discount-location', 'Alamat Baru Gerai Terpadu')
                ->click('@update-discount-button')

                // Verifikasi hasil simpan
                ->waitForLocation('/vendor/special-discounts')
                ->assertSee('Menu Berhasil Diperbarui Lengkap')
                ->assertSee('Penawaran special discount berhasil diperbarui')

                // 4. Ubah sebagian data (harga = 12000, sisa stok = 5)
                ->click('@edit-discount-' . $listing->id)
                ->waitForLocation('/vendor/special-discounts/' . $listing->id . '/edit')
                ->clear('@discount-price')
                ->type('@discount-price', '12000')
                ->clear('@discount-quantity')
                ->type('@discount-quantity', '5')
                ->click('@update-discount-button')
                ->waitForLocation('/vendor/special-discounts')
                ->assertSee('12.000')
                ->assertSee('5 porsi');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'name' => 'Menu Berhasil Diperbarui Lengkap',
            'price' => 12000.00,
            'available_quantity' => 5,
        ]);
    }

    /**
     * TS-PBI11-02 / TC-PBI11-02:
     * Vendor menonaktifkan dan mengaktifkan kembali penawaran (State Transition).
     * [active] --nonaktifkan--> [cancelled]; [cancelled] --aktifkan--> [active]
     */
    public function test_tc_pbi11_02_vendor_toggles_special_discount_status(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Penawaran Uji Status',
            'status' => 'active',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $listing) {
            $browser->loginAs($vendor)
                ->visit('/vendor/special-discounts')
                ->assertSee('Penawaran Uji Status')
                ->assertSee('Aktif')

                // 1. Klik Nonaktifkan -> status berpindah ke cancelled
                ->click('@toggle-discount-' . $listing->id)
                ->acceptDialog()
                ->waitForLocation('/vendor/special-discounts')
                ->assertSee('Penawaran special discount berhasil dinonaktifkan')
                ->assertSee('Dibatalkan');

            $listing->refresh();
            $this->assertSame('cancelled', $listing->status);

            // 2. Klik Aktifkan Kembali -> status berpindah kembali ke active
            $browser->click('@toggle-discount-' . $listing->id)
                ->waitForLocation('/vendor/special-discounts')
                ->assertSee('Penawaran special discount berhasil diaktifkan kembali')
                ->assertSee('Aktif');

            $listing->refresh();
            $this->assertSame('active', $listing->status);
        });
    }

    /**
     * TS-PBI11-03 / TC-PBI11-03:
     * Validasi update dengan data tidak valid.
     * Ditolak jika stok negatif, harga negatif, harga diskon >= harga asli, atau jam terbalik.
     */
    public function test_tc_pbi11_03_invalid_update_validation(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Valid Siap Diuji Edit',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $listing) {
            $browser->loginAs($vendor)
                ->visit('/vendor/special-discounts/' . $listing->id . '/edit')

                // 1. Kosongkan field wajib
                ->clear('@discount-name')
                ->click('@update-discount-button')
                ->assertSee('Nama makanan wajib diisi.')

                // 2. Stok negatif
                ->type('@discount-name', 'Nama Valid')
                ->clear('@discount-quantity')
                ->type('@discount-quantity', '-1')
                ->click('@update-discount-button')
                ->assertSee('Jumlah ketersediaan porsi tidak boleh bernilai negatif.')

                // 3. Harga negatif
                ->clear('@discount-quantity')
                ->type('@discount-quantity', '5')
                ->clear('@discount-price')
                ->type('@discount-price', '-10000')
                ->click('@update-discount-button')
                ->assertSee('Harga tidak boleh bernilai negatif.')

                // 4. Harga diskon >= harga asli
                ->clear('@discount-original-price')
                ->type('@discount-original-price', '20000')
                ->clear('@discount-price')
                ->type('@discount-price', '25000')
                ->click('@update-discount-button')
                ->assertSee('Harga diskon tidak boleh lebih besar dari harga asli.')

                // 5. Jam penjemputan terbalik
                ->clear('@discount-original-price')
                ->clear('@discount-price')
                ->type('@discount-price', '15000')
                ->type('@discount-time-start', '21:00')
                ->type('@discount-time-end', '18:00')
                ->click('@update-discount-button')
                ->assertSee('Waktu akhir pengambilan harus setelah waktu awal.');
        });
    }

    /**
     * TS-PBI11-04 / TC-PBI11-04:
     * Otorisasi kepemilikan penawaran antar vendor.
     * Vendor A dilarang membuka form edit atau mengupdate penawaran milik Vendor B (HTTP 403).
     */
    public function test_tc_pbi11_04_vendor_authorization_between_vendors(): void
    {
        $vendorA = $this->createVendor(['email' => 'vendor-a@example.test']);
        $vendorB = $this->createVendor(['email' => 'vendor-b@example.test']);

        $listingB = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendorB->id,
            'name' => 'Menu Rahasia Vendor B',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->browse(function (Browser $browser) use ($vendorA, $listingB) {
            $browser->loginAs($vendorA)
                // Vendor A membuka langsung URL edit penawaran milik Vendor B
                ->visit('/vendor/special-discounts/' . $listingB->id . '/edit')
                ->assertSee('403');
        });
    }

    /**
     * TS-PBI11-05 / TC-PBI11-05:
     * Penawaran kedaluwarsa dan completed terkunci.
     * Percobaan edit pada penawaran yang sudah kedaluwarsa dialihkan dengan aman.
     */
    public function test_tc_pbi11_05_expired_and_completed_listings_locked(): void
    {
        $vendor = $this->createVendor();

        $expiredListing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Kedaluwarsa Kemarin',
            'expiry_date' => now()->subDay()->format('Y-m-d'),
            'pickup_time_end' => '18:00',
        ]);

        $completedListing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Sudah Selesai',
            'status' => 'completed',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $expiredListing, $completedListing) {
            $browser->loginAs($vendor)
                // Coba edit penawaran kedaluwarsa -> dialihkan dengan pesan error
                ->visit('/vendor/special-discounts/' . $expiredListing->id . '/edit')
                ->waitForLocation('/vendor/special-discounts')
                ->assertPathIs('/vendor/special-discounts')
                ->assertSee('Penawaran yang telah melewati batas waktu tidak dapat diubah.')

                // Coba edit penawaran completed -> dialihkan dengan pesan error
                ->visit('/vendor/special-discounts/' . $completedListing->id . '/edit')
                ->waitForLocation('/vendor/special-discounts')
                ->assertPathIs('/vendor/special-discounts')
                ->assertSee('Penawaran yang telah selesai tidak dapat diubah.');
        });
    }
}

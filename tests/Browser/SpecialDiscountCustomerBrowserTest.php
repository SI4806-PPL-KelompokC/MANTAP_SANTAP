<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SpecialDiscountCustomerBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    // =========================================================================
    // Helper Methods
    // =========================================================================

    private function createCustomer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'customer',
            'password' => bcrypt('password'),
        ], $attributes));
    }

    private function createVendor(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'vendor',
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

    private function createValidActiveListing(array $overrides = []): FoodListing
    {
        $vendor = isset($overrides['user_id']) ? User::find($overrides['user_id']) : $this->createVendor();

        return FoodListing::factory()->create(array_merge([
            'user_id' => $vendor->id,
            'name' => 'Nasi Ayam Penyet Sambal Korek',
            'description' => 'Paket ayam penyet lezat, nasi hangat, dan sambal khas.',
            'category' => 'Makanan Berat',
            'mechanism' => 'special_discount',
            'price' => 15000,
            'discount_percentage' => 50,
            'initial_quantity' => 10,
            'available_quantity' => 5,
            'approval_status' => 'approved',
            'status' => 'active',
            'pickup_location' => 'Warung Santap Sejahtera, Jl. Melati No. 8',
            'pickup_time_start' => '10:00:00',
            'pickup_time_end' => '23:59:59',
            'expiry_date' => now()->addDays(2)->toDateString(),
        ], $overrides));
    }

    // =========================================================================
    // PBI-12 (Customer List & Detail View + Filters)
    // =========================================================================

    /**
     * TS-PBI12-01 / TC-PBI12-01:
     * Customer melihat katalog dan detail penawaran (Main Flow).
     * Memverifikasi tampilan nama, harga diskon, keakuratan harga normal dicoret
     * (20%, 50%, 75%), jam penjemputan, lokasi, dan halaman detail beserta tombol pemesanan.
     */
    public function test_tc_pbi12_01_customer_catalog_and_detail_main_flow(): void
    {
        $customer = $this->createCustomer(['email' => 'customer-utama@example.test']);

        // 1. Diskon 20%: Harga diskon 8.000 => Harga normal 10.000
        $listing20 = $this->createValidActiveListing([
            'name' => 'Menu Hemat Diskon 20%',
            'price' => 8000,
            'discount_percentage' => 20,
            'available_quantity' => 6,
            'pickup_location' => 'Gerai Santap Senopati No. 42',
            'pickup_time_start' => '17:00:00',
            'pickup_time_end' => '20:00:00',
        ]);

        // 2. Diskon 50%: Harga diskon 5.000 => Harga normal 10.000
        $listing50 = $this->createValidActiveListing([
            'name' => 'Menu Mantap Diskon 50%',
            'price' => 5000,
            'discount_percentage' => 50,
        ]);

        // 3. Diskon 75%: Harga diskon 2.500 => Harga normal 10.000
        $listing75 = $this->createValidActiveListing([
            'name' => 'Menu Super Diskon 75%',
            'price' => 2500,
            'discount_percentage' => 75,
        ]);

        $this->browse(function (Browser $browser) use ($customer, $listing20) {
            $browser->resize(1440, 1000)
                // 1. Login sebagai customer
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')

                // 2. Buka katalog Special Discount
                ->visit('/special-discounts')
                ->assertPathIs('/special-discounts')
                ->assertSee('Makanan Berkualitas, Diskon Spesial')

                // 3. Periksa harga normal dicoret untuk diskon 20%, 50%, dan 75%
                ->assertSee('Menu Hemat Diskon 20%')
                ->assertSee('Rp 8.000')
                ->assertSee('Rp 10.000') // Harga normal dicoret
                ->assertSee('20% OFF')
                ->assertSee('Sisa 6 porsi')

                ->assertSee('Menu Mantap Diskon 50%')
                ->assertSee('Rp 5.000')
                ->assertSee('50% OFF')

                ->assertSee('Menu Super Diskon 75%')
                ->assertSee('Rp 2.500')
                ->assertSee('75% OFF')

                // 4. Periksa rentang jam penjemputan dan alamat toko
                ->assertSee('17:00')
                ->assertSee('20:00')
                ->assertSee('Gerai Santap Senopati No. 42')

                // 5. Klik salah satu penawaran untuk membuka detail
                ->click('@detail-button-' . $listing20->id)
                ->waitForLocation('/special-discounts/' . $listing20->id)
                ->assertPathIs('/special-discounts/' . $listing20->id)
                ->assertSeeIn('@listing-detail-name', 'Menu Hemat Diskon 20%')
                ->assertSeeIn('@listing-detail-price', '8.000')
                ->assertSeeIn('@listing-detail-quantity', '6 porsi tersedia')
                ->assertSeeIn('@listing-detail-location', 'Gerai Santap Senopati No. 42')
                ->assertVisible('@order-now-button');
        });
    }

    /**
     * TS-PBI12-02 / TC-PBI12-02:
     * Filter kategori, pencarian kata kunci, dan empty state katalog.
     */
    public function test_tc_pbi12_02_filters_search_and_empty_state(): void
    {
        $customer = $this->createCustomer();

        $minumanListing = $this->createValidActiveListing([
            'name' => 'Es Cendol Durian Segar',
            'description' => 'Minuman manis penutup dahaga.',
            'category' => 'Minuman',
            'pickup_location' => 'Kedai Minuman Segar Braga',
        ]);

        $beratListing = $this->createValidActiveListing([
            'name' => 'Nasi Liwet Komplit Solo',
            'description' => 'Nasi gurih lauk suwir ayam dan telur pindang.',
            'category' => 'Makanan Berat',
            'pickup_location' => 'Dapur Liwet Bu Marto',
        ]);

        $this->browse(function (Browser $browser) use ($customer) {
            $browser->loginAs($customer)
                ->visit('/special-discounts')

                // 1. Filter kategori 'Minuman'
                ->select('@category-filter', 'Minuman')
                ->waitForLocation('/special-discounts')
                ->assertSee('Es Cendol Durian Segar')
                ->assertDontSee('Nasi Liwet Komplit Solo')

                // 2. Filter kategori 'Semua'
                ->select('@category-filter', 'all')
                ->waitForLocation('/special-discounts')
                ->assertSee('Es Cendol Durian Segar')
                ->assertSee('Nasi Liwet Komplit Solo')

                // 3. Cari berdasarkan nama makanan
                ->type('@search-input', 'Cendol')
                ->click('@search-submit')
                ->waitForLocation('/special-discounts')
                ->assertSee('Es Cendol Durian Segar')
                ->assertDontSee('Nasi Liwet Komplit Solo')

                // Cari berdasarkan deskripsi makanan
                ->clear('@search-input')
                ->type('@search-input', 'suwir ayam')
                ->click('@search-submit')
                ->waitForLocation('/special-discounts')
                ->assertSee('Nasi Liwet Komplit Solo')
                ->assertDontSee('Es Cendol Durian Segar')

                // Cari berdasarkan lokasi gerai
                ->clear('@search-input')
                ->type('@search-input', 'Braga')
                ->click('@search-submit')
                ->waitForLocation('/special-discounts')
                ->assertSee('Es Cendol Durian Segar')
                ->assertDontSee('Nasi Liwet Komplit Solo')

                // 4. Cari kata kunci yang tidak ada ('zzzxxx') -> Tampil Empty State
                ->clear('@search-input')
                ->type('@search-input', 'zzzxxx')
                ->click('@search-submit')
                ->waitForLocation('/special-discounts')
                ->assertSee('Belum Ada Promo Special Discount yang Aktif')
                ->assertSee('Lihat Semua Makanan');
        });
    }

    /**
     * TS-PBI12-02 (Empty State saat tidak ada promo aktif):
     */
    public function test_tc_pbi12_02_empty_state_when_no_active_promotions(): void
    {
        $customer = $this->createCustomer();

        $this->browse(function (Browser $browser) use ($customer) {
            $browser->loginAs($customer)
                ->visit('/special-discounts')
                ->assertSee('Belum Ada Promo Special Discount yang Aktif')
                ->assertSee('Lihat Semua Makanan');
        });
    }

    /**
     * TS-PBI12-03 / TC-PBI12-03:
     * Visibilitas listing pada katalog berdasarkan kondisi (Decision Table).
     * Katalog hanya menampilkan listing yang layak; listing tidak layak disembunyikan.
     */
    public function test_tc_pbi12_03_ineligible_listings_are_hidden_from_catalog(): void
    {
        $customer = $this->createCustomer();

        // 1. Listing layak (Harus Tampil)
        $this->createValidActiveListing(['name' => 'Menu Layak dan Aktif']);

        // 2. Listing status cancelled (Harus Sembunyi)
        $this->createValidActiveListing([
            'name' => 'Menu Status Dibatalkan',
            'status' => 'cancelled',
        ]);

        // 3. Listing status pending & completed (Harus Sembunyi)
        $this->createValidActiveListing([
            'name' => 'Menu Status Menunggu Admin',
            'status' => 'pending',
        ]);
        $this->createValidActiveListing([
            'name' => 'Menu Status Selesai',
            'status' => 'completed',
        ]);

        // 4. Listing belum disetujui / ditolak admin (Harus Sembunyi)
        $this->createValidActiveListing([
            'name' => 'Menu Ditolak Admin',
            'approval_status' => 'rejected',
        ]);

        // 5. Listing stok 0 (Harus Sembunyi)
        $this->createValidActiveListing([
            'name' => 'Menu Stok Kosong 0',
            'available_quantity' => 0,
        ]);

        // 6. Listing kedaluwarsa: tanggal kemarin (Harus Sembunyi)
        $this->createValidActiveListing([
            'name' => 'Menu Kedaluwarsa Kemarin',
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        // Listing kedaluwarsa: hari ini, jam penjemputan sudah lewat (Harus Sembunyi)
        $this->createValidActiveListing([
            'name' => 'Menu Jam Hari Ini Sudah Lewat',
            'expiry_date' => now()->toDateString(),
            'pickup_time_start' => now()->subHours(3)->format('H:i:s'),
            'pickup_time_end' => now()->subHour()->format('H:i:s'),
        ]);

        // 7. Listing mechanism donation (Harus Sembunyi)
        $this->createValidActiveListing([
            'name' => 'Menu Jalur Donasi Gratis',
            'mechanism' => 'donation',
        ]);

        $this->browse(function (Browser $browser) use ($customer) {
            $browser->loginAs($customer)
                ->visit('/special-discounts')
                ->assertSee('Menu Layak dan Aktif')
                ->assertDontSee('Menu Status Dibatalkan')
                ->assertDontSee('Menu Status Menunggu Admin')
                ->assertDontSee('Menu Status Selesai')
                ->assertDontSee('Menu Ditolak Admin')
                ->assertDontSee('Menu Stok Kosong 0')
                ->assertDontSee('Menu Kedaluwarsa Kemarin')
                ->assertDontSee('Menu Jam Hari Ini Sudah Lewat')
                ->assertDontSee('Menu Jalur Donasi Gratis');
        });
    }

    /**
     * TS-PBI12-04 / TC-PBI12-04:
     * Akses langsung URL detail listing tidak layak (State Transition).
     * Dialihkan secara aman ke halaman katalog dengan pesan error tanpa error sistem.
     */
    public function test_tc_pbi12_04_direct_url_access_to_ineligible_listings_redirects_safely(): void
    {
        $customer = $this->createCustomer();

        // 1. Listing cancelled
        $cancelled = $this->createValidActiveListing([
            'name' => 'Listing Nonaktif',
            'status' => 'cancelled',
        ]);

        // 2. Listing stok 0
        $outOfStock = $this->createValidActiveListing([
            'name' => 'Listing Habis',
            'available_quantity' => 0,
        ]);

        // 3. Listing kedaluwarsa
        $expired = $this->createValidActiveListing([
            'name' => 'Listing Expired',
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        // 4. Listing unapproved
        $pending = $this->createValidActiveListing([
            'name' => 'Listing Pending',
            'approval_status' => 'pending',
        ]);

        // 5. Listing donasi
        $donation = $this->createValidActiveListing([
            'name' => 'Listing Donasi',
            'mechanism' => 'donation',
        ]);

        $this->browse(function (Browser $browser) use ($customer, $cancelled, $outOfStock, $expired, $pending, $donation) {
            $browser->loginAs($customer);

            // Akses cancelled listing URL
            $browser->visit('/special-discounts/' . $cancelled->id)
                ->waitForLocation('/special-discounts')
                ->assertPathIs('/special-discounts')
                ->assertSee('Penawaran makanan ini sudah tidak aktif');

            // Akses out of stock listing URL
            $browser->visit('/special-discounts/' . $outOfStock->id)
                ->waitForLocation('/special-discounts')
                ->assertPathIs('/special-discounts')
                ->assertSee('Penawaran makanan ini sudah tidak aktif');

            // Akses expired listing URL
            $browser->visit('/special-discounts/' . $expired->id)
                ->waitForLocation('/special-discounts')
                ->assertPathIs('/special-discounts')
                ->assertSee('Penawaran makanan ini sudah tidak aktif');

            // Akses unapproved listing URL
            $browser->visit('/special-discounts/' . $pending->id)
                ->waitForLocation('/special-discounts')
                ->assertPathIs('/special-discounts')
                ->assertSee('Penawaran makanan ini sudah tidak aktif');

            // Akses donation mechanism URL
            $browser->visit('/special-discounts/' . $donation->id)
                ->waitForLocation('/special-discounts')
                ->assertPathIs('/special-discounts')
                ->assertSee('Penawaran makanan ini sudah tidak aktif');
        });
    }

    /**
     * TS-PBI12-05 / TC-PBI12-05:
     * Hak akses katalog berdasarkan role (Decision Table).
     * Guest dialihkan ke /login, Vendor & Relawan mendapatkan HTTP 403 Forbidden.
     */
    public function test_tc_pbi12_05_role_based_access_to_customer_catalog(): void
    {
        $vendor = $this->createVendor();
        $relawan = $this->createRelawan();
        $listing = $this->createValidActiveListing();

        $this->browse(function (Browser $browser) use ($vendor, $relawan, $listing) {
            // Rule 1: Guest -> redirect /login
            $browser->visit('/special-discounts')
                ->waitForLocation('/login')
                ->assertPathIs('/login');

            $browser->visit('/special-discounts/' . $listing->id)
                ->waitForLocation('/login')
                ->assertPathIs('/login');

            // Rule 2: Vendor -> 403 Forbidden
            $browser->loginAs($vendor)
                ->visit('/special-discounts')
                ->assertSee('403');

            $browser->visit('/special-discounts/' . $listing->id)
                ->assertSee('403');

            // Rule 2: Relawan -> 403 Forbidden
            $browser->loginAs($relawan)
                ->visit('/special-discounts')
                ->assertSee('403');

            $browser->visit('/special-discounts/' . $listing->id)
                ->assertSee('403');
        });
    }
}

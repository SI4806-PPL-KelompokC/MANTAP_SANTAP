<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialDiscountCustomerTest extends TestCase
{
    use RefreshDatabase;

    // =========================================================================
    // Helper Methods
    // =========================================================================

    private function createCustomer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'customer',
        ], $attributes));
    }

    private function createVendor(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'vendor',
        ], $attributes));
    }

    private function createRelawan(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'relawan',
        ], $attributes));
    }

    private function createValidActiveListing(array $overrides = []): FoodListing
    {
        $vendor = isset($overrides['user_id']) ? User::find($overrides['user_id']) : $this->createVendor();

        return FoodListing::factory()->create(array_merge([
            'user_id' => $vendor->id,
            'name' => 'Nasi Ayam Penyet Gurih',
            'description' => 'Paket ayam penyet lezat dan sambal khas.',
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
    // PBI-12 (Customer List & Detail View) — Positive Tests
    // =========================================================================

    public function test_customer_can_view_special_discounts_catalog_with_discount_and_normal_price(): void
    {
        $customer = $this->createCustomer();
        // Price: 15.000, Discount: 50% => Original price: 30.000
        $listing = $this->createValidActiveListing([
            'name' => 'Paket Donat Cokelat Lumer',
            'price' => 15000,
            'discount_percentage' => 50,
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Makanan Berkualitas, Diskon Spesial');
        $response->assertSee('Paket Donat Cokelat Lumer');
        $response->assertSee('Rp 15.000');
        $response->assertSee('Rp 30.000'); // Harga normal dicoret
        $response->assertSee('50% OFF');
        $response->assertSee('Sisa 5 porsi');
    }

    public function test_customer_can_view_special_discount_detail_page(): void
    {
        $customer = $this->createCustomer();
        // Price: 20.000, Discount: 50% => Original price: 40.000
        $listing = $this->createValidActiveListing([
            'name' => 'Bento Teriyaki Spesial',
            'price' => 20000,
            'discount_percentage' => 50,
            'available_quantity' => 7,
            'pickup_location' => 'Jl. Braga No. 15, Bandung',
            'pickup_time_start' => '18:00:00',
            'pickup_time_end' => '21:00:00',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $listing));

        $response->assertOk();
        $response->assertSee('Bento Teriyaki Spesial');
        $response->assertSee('Rp 20.000');
        $response->assertSee('Rp 40.000'); // Harga normal dicoret
        $response->assertSee('50% OFF');
        $response->assertSee('7 porsi tersedia');
        $response->assertSee('Jl. Braga No. 15, Bandung');
        $response->assertSee('Pesan Makanan Ini Sekarang');
    }

    public function test_customer_sees_accurate_original_struck_through_price_calculation_for_various_percentages(): void
    {
        $customer = $this->createCustomer();

        // 1. 20% Discount: Harga 16.000 => Harga Asli 20.000 (16000 / 0.8)
        $listing20 = $this->createValidActiveListing([
            'name' => 'Sop Buntut Gurih 20%',
            'price' => 16000,
            'discount_percentage' => 20,
        ]);

        // 2. 75% Discount: Harga 25.000 => Harga Asli 100.000 (25000 / 0.25)
        $listing75 = $this->createValidActiveListing([
            'name' => 'Steak Daging 75%',
            'price' => 25000,
            'discount_percentage' => 75,
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Sop Buntut Gurih 20%');
        $response->assertSee('Rp 16.000');
        $response->assertSee('Rp 20.000');
        $response->assertSee('20% OFF');

        $response->assertSee('Steak Daging 75%');
        $response->assertSee('Rp 25.000');
        $response->assertSee('Rp 100.000');
        $response->assertSee('75% OFF');
    }

    public function test_customer_can_filter_catalog_by_category(): void
    {
        $customer = $this->createCustomer();

        $rotiListing = $this->createValidActiveListing([
            'name' => 'Roti Croissant Keju',
            'category' => 'Roti & Kue',
        ]);

        $beratListing = $this->createValidActiveListing([
            'name' => 'Nasi Padang Komplit',
            'category' => 'Makanan Berat',
        ]);

        $minumanListing = $this->createValidActiveListing([
            'name' => 'Jus Alpukat Dingin',
            'category' => 'Minuman',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index', ['category' => 'Roti & Kue']));

        $response->assertOk();
        $response->assertSee('Roti Croissant Keju');
        $response->assertDontSee('Nasi Padang Komplit');
        $response->assertDontSee('Jus Alpukat Dingin');
    }

    public function test_customer_can_filter_catalog_with_all_category_option(): void
    {
        $customer = $this->createCustomer();

        $rotiListing = $this->createValidActiveListing([
            'name' => 'Roti Manis',
            'category' => 'Roti & Kue',
        ]);

        $beratListing = $this->createValidActiveListing([
            'name' => 'Nasi Goreng',
            'category' => 'Makanan Berat',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index', ['category' => 'all']));

        $response->assertOk();
        $response->assertSee('Roti Manis');
        $response->assertSee('Nasi Goreng');
    }

    public function test_customer_can_search_catalog_by_food_name(): void
    {
        $customer = $this->createCustomer();

        $pizzaListing = $this->createValidActiveListing([
            'name' => 'Pizza Margherita Personal',
        ]);

        $sotoListing = $this->createValidActiveListing([
            'name' => 'Soto Ayam Lamongan',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index', ['search' => 'Pizza']));

        $response->assertOk();
        $response->assertSee('Pizza Margherita Personal');
        $response->assertDontSee('Soto Ayam Lamongan');
    }

    public function test_customer_can_search_catalog_by_description(): void
    {
        $customer = $this->createCustomer();

        $listing = $this->createValidActiveListing([
            'name' => 'Paket Hemat',
            'description' => 'Paket berisi pasta carbonara yang lezat dan gurih.',
        ]);

        $otherListing = $this->createValidActiveListing([
            'name' => 'Paket Lain',
            'description' => 'Aneka salad sayur organik.',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index', ['search' => 'carbonara']));

        $response->assertOk();
        $response->assertSee('Paket Hemat');
        $response->assertDontSee('Paket Lain');
    }

    public function test_customer_can_search_catalog_by_pickup_location(): void
    {
        $customer = $this->createCustomer();

        $listingBraga = $this->createValidActiveListing([
            'name' => 'Kopi Braga',
            'pickup_location' => 'Kawasan Kuliner Braga No. 12',
        ]);

        $listingDago = $this->createValidActiveListing([
            'name' => 'Kopi Dago',
            'pickup_location' => 'Jalan Ir. H. Juanda No. 90 Dago',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index', ['search' => 'Braga']));

        $response->assertOk();
        $response->assertSee('Kopi Braga');
        $response->assertDontSee('Kopi Dago');
    }

    public function test_customer_sees_empty_state_when_no_active_promotions_exist(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Belum Ada Promo Special Discount yang Aktif');
        $response->assertSee('Lihat Semua Makanan');
    }

    public function test_customer_sees_empty_state_when_search_query_matches_no_listings(): void
    {
        $customer = $this->createCustomer();
        $this->createValidActiveListing(['name' => 'Roti Tawar']);

        $response = $this->actingAs($customer)->get(route('special-discounts.index', ['search' => 'KataKunciYangPastiTidakAda123']));

        $response->assertOk();
        $response->assertSee('Belum Ada Promo Special Discount yang Aktif');
        $response->assertDontSee('Roti Tawar');
    }

    public function test_catalog_displays_accurate_pickup_window_and_location(): void
    {
        $customer = $this->createCustomer();
        $listing = $this->createValidActiveListing([
            'name' => 'Kue Pukis Keju',
            'pickup_time_start' => '17:00:00',
            'pickup_time_end' => '20:30:00',
            'pickup_location' => 'Ruko Dago Plaza Blok C',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('17:00');
        $response->assertSee('20:30');
        $response->assertSee('Ruko Dago Plaza Blok C');
    }

    // =========================================================================
    // PBI-12 (Customer List & Detail View) — Negative Tests
    // =========================================================================

    public function test_guest_cannot_access_special_discounts_catalog_or_detail(): void
    {
        $listing = $this->createValidActiveListing();

        $this->get(route('special-discounts.index'))
            ->assertRedirect(route('login'));

        $this->get(route('special-discounts.show', $listing))
            ->assertRedirect(route('login'));
    }

    public function test_non_customer_roles_are_forbidden_from_special_discounts_catalog_or_detail(): void
    {
        $vendor = $this->createVendor();
        $relawan = $this->createRelawan();
        $listing = $this->createValidActiveListing();

        // Vendor role
        $this->actingAs($vendor)
            ->get(route('special-discounts.index'))
            ->assertForbidden();

        $this->actingAs($vendor)
            ->get(route('special-discounts.show', $listing))
            ->assertForbidden();

        // Relawan role
        $this->actingAs($relawan)
            ->get(route('special-discounts.index'))
            ->assertForbidden();

        $this->actingAs($relawan)
            ->get(route('special-discounts.show', $listing))
            ->assertForbidden();
    }

    public function test_catalog_strictly_hides_inactive_cancelled_listings(): void
    {
        $customer = $this->createCustomer();

        $activeListing = $this->createValidActiveListing([
            'name' => 'Listing Aktif Tampil',
            'status' => 'active',
        ]);

        $cancelledListing = $this->createValidActiveListing([
            'name' => 'Listing Nonaktif Dibatalkan',
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Listing Aktif Tampil');
        $response->assertDontSee('Listing Nonaktif Dibatalkan');
    }

    public function test_catalog_strictly_hides_pending_and_completed_listings(): void
    {
        $customer = $this->createCustomer();

        $pendingListing = $this->createValidActiveListing([
            'name' => 'Listing Pending Menunggu Admin',
            'status' => 'pending',
        ]);

        $completedListing = $this->createValidActiveListing([
            'name' => 'Listing Selesai Diambil',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertDontSee('Listing Pending Menunggu Admin');
        $response->assertDontSee('Listing Selesai Diambil');
    }

    public function test_catalog_strictly_hides_unapproved_or_rejected_listings(): void
    {
        $customer = $this->createCustomer();

        $pendingApproval = $this->createValidActiveListing([
            'name' => 'Listing Belum Disetujui',
            'approval_status' => 'pending',
        ]);

        $rejectedApproval = $this->createValidActiveListing([
            'name' => 'Listing Ditolak Admin',
            'approval_status' => 'rejected',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertDontSee('Listing Belum Disetujui');
        $response->assertDontSee('Listing Ditolak Admin');
    }

    public function test_catalog_strictly_hides_zero_stock_listings(): void
    {
        $customer = $this->createCustomer();

        $inStock = $this->createValidActiveListing([
            'name' => 'Stok Masih Ada',
            'available_quantity' => 3,
        ]);

        $outOfStock = $this->createValidActiveListing([
            'name' => 'Stok Sudah Habis 0',
            'available_quantity' => 0,
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Stok Masih Ada');
        $response->assertDontSee('Stok Sudah Habis 0');
    }

    public function test_catalog_strictly_hides_expired_listings_with_past_date(): void
    {
        $customer = $this->createCustomer();

        $futureListing = $this->createValidActiveListing([
            'name' => 'Listing Masih Valid',
            'expiry_date' => now()->addDays(2)->toDateString(),
        ]);

        $pastListing = $this->createValidActiveListing([
            'name' => 'Listing Tanggal Lampau Expired',
            'expiry_date' => now()->subDay()->toDateString(),
            'pickup_time_end' => '23:59:59',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Listing Masih Valid');
        $response->assertDontSee('Listing Tanggal Lampau Expired');
    }

    public function test_catalog_strictly_hides_expired_listings_with_passed_pickup_time_today(): void
    {
        $customer = $this->createCustomer();

        // Expired karena hari ini dan jam selesai penjemputan telah lewat
        $passedTodayListing = $this->createValidActiveListing([
            'name' => 'Listing Hari Ini Jam Lewat',
            'expiry_date' => now()->toDateString(),
            'pickup_time_start' => now()->subHours(4)->format('H:i:s'),
            'pickup_time_end' => now()->subHour()->format('H:i:s'),
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertDontSee('Listing Hari Ini Jam Lewat');
    }

    public function test_catalog_strictly_hides_donation_mechanism_listings(): void
    {
        $customer = $this->createCustomer();

        $donationListing = $this->createValidActiveListing([
            'name' => 'Makanan Donasi Gratis Khusus Relawan',
            'mechanism' => 'donation',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertDontSee('Makanan Donasi Gratis Khusus Relawan');
    }

    public function test_detail_page_gracefully_redirects_if_listing_is_cancelled(): void
    {
        $customer = $this->createCustomer();
        $cancelledListing = $this->createValidActiveListing([
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $cancelledListing));

        $response->assertRedirect(route('special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_detail_page_gracefully_redirects_if_listing_is_out_of_stock(): void
    {
        $customer = $this->createCustomer();
        $outOfStockListing = $this->createValidActiveListing([
            'available_quantity' => 0,
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $outOfStockListing));

        $response->assertRedirect(route('special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_detail_page_gracefully_redirects_if_listing_expiry_date_has_passed(): void
    {
        $customer = $this->createCustomer();
        $pastDateListing = $this->createValidActiveListing([
            'expiry_date' => now()->subDay()->toDateString(),
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $pastDateListing));

        $response->assertRedirect(route('special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_detail_page_gracefully_redirects_if_listing_pickup_time_has_passed_today(): void
    {
        $customer = $this->createCustomer();
        $passedTodayListing = $this->createValidActiveListing([
            'expiry_date' => now()->toDateString(),
            'pickup_time_start' => now()->subHours(3)->format('H:i:s'),
            'pickup_time_end' => now()->subHour()->format('H:i:s'),
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $passedTodayListing));

        $response->assertRedirect(route('special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_detail_page_gracefully_redirects_if_listing_is_pending_approval(): void
    {
        $customer = $this->createCustomer();
        $pendingListing = $this->createValidActiveListing([
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $pendingListing));

        $response->assertRedirect(route('special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_detail_page_gracefully_redirects_if_listing_is_rejected(): void
    {
        $customer = $this->createCustomer();
        $rejectedListing = $this->createValidActiveListing([
            'approval_status' => 'rejected',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $rejectedListing));

        $response->assertRedirect(route('special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_detail_page_gracefully_redirects_if_listing_is_not_special_discount_mechanism(): void
    {
        $customer = $this->createCustomer();
        $donationListing = $this->createValidActiveListing([
            'mechanism' => 'donation',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.show', $donationListing));

        $response->assertRedirect(route('special-discounts.index'));
        $response->assertSessionHas('error');
    }
}

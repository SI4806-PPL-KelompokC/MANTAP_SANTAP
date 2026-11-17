<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialDiscountCustomerTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        return User::factory()->create([
            'role' => 'customer',
        ]);
    }

    private function createVendor(): User
    {
        return User::factory()->create([
            'role' => 'vendor',
        ]);
    }

    private function createRelawan(): User
    {
        return User::factory()->create([
            'role' => 'relawan',
        ]);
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
            'expiry_date' => now()->addDay()->toDateString(),
        ], $overrides));
    }

    public function test_guest_cannot_access_special_discounts_catalog(): void
    {
        $response = $this->get(route('special-discounts.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_special_discounts_detail(): void
    {
        $listing = $this->createValidActiveListing();

        $response = $this->get(route('special-discounts.show', $listing));

        $response->assertRedirect(route('login'));
    }

    public function test_non_customer_roles_are_forbidden_from_special_discounts_catalog(): void
    {
        $relawan = $this->createRelawan();
        $listing = $this->createValidActiveListing();

        $this->actingAs($relawan)
            ->get(route('special-discounts.index'))
            ->assertForbidden();

        $this->actingAs($relawan)
            ->get(route('special-discounts.show', $listing))
            ->assertForbidden();
    }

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

    public function test_catalog_shows_empty_state_when_no_active_promotions_exist(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Belum Ada Promo Special Discount yang Aktif');
        $response->assertSee('Lihat Semua Makanan');
    }

    public function test_catalog_only_shows_active_special_discount_listings(): void
    {
        $customer = $this->createCustomer();

        $activeListing = $this->createValidActiveListing([
            'name' => 'Listing Aktif Tampil',
            'status' => 'active',
        ]);

        $pendingListing = $this->createValidActiveListing([
            'name' => 'Listing Pending Jangan Tampil',
            'status' => 'pending',
        ]);

        $cancelledListing = $this->createValidActiveListing([
            'name' => 'Listing Nonaktif Jangan Tampil',
            'status' => 'cancelled',
        ]);

        $completedListing = $this->createValidActiveListing([
            'name' => 'Listing Selesai Jangan Tampil',
            'status' => 'completed',
        ]);

        $donationListing = $this->createValidActiveListing([
            'name' => 'Listing Donasi Jangan Tampil',
            'mechanism' => 'donation',
        ]);

        $unapprovedListing = $this->createValidActiveListing([
            'name' => 'Listing Belum Disetujui Jangan Tampil',
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Listing Aktif Tampil');
        $response->assertDontSee('Listing Pending Jangan Tampil');
        $response->assertDontSee('Listing Nonaktif Jangan Tampil');
        $response->assertDontSee('Listing Selesai Jangan Tampil');
        $response->assertDontSee('Listing Donasi Jangan Tampil');
        $response->assertDontSee('Listing Belum Disetujui Jangan Tampil');
    }

    public function test_catalog_only_shows_listings_with_available_quantity_greater_than_zero(): void
    {
        $customer = $this->createCustomer();

        $inStockListing = $this->createValidActiveListing([
            'name' => 'Roti Tersedia Stok',
            'available_quantity' => 3,
        ]);

        $outOfStockListing = $this->createValidActiveListing([
            'name' => 'Roti Habis Terjual',
            'available_quantity' => 0,
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Roti Tersedia Stok');
        $response->assertDontSee('Roti Habis Terjual');
    }

    public function test_catalog_excludes_listings_where_pickup_time_end_has_passed(): void
    {
        $customer = $this->createCustomer();

        // 1. Valid: Tanggal besok (masih aktif)
        $futureDateListing = $this->createValidActiveListing([
            'name' => 'Listing Masa Depan',
            'expiry_date' => now()->addDays(2)->toDateString(),
            'pickup_time_end' => '12:00:00',
        ]);

        // 2. Valid: Hari ini, jam selesai pengambilan masih di masa depan
        $todayFutureTimeListing = $this->createValidActiveListing([
            'name' => 'Listing Hari Ini Belum Lewat',
            'expiry_date' => now()->toDateString(),
            'pickup_time_start' => now()->subHour()->format('H:i:s'),
            'pickup_time_end' => now()->addHours(3)->format('H:i:s'),
        ]);

        // 3. Expired: Hari ini, jam selesai pengambilan sudah terlewat
        $todayPastTimeListing = $this->createValidActiveListing([
            'name' => 'Listing Hari Ini Sudah Terlewat',
            'expiry_date' => now()->toDateString(),
            'pickup_time_start' => now()->subHours(4)->format('H:i:s'),
            'pickup_time_end' => now()->subHour()->format('H:i:s'),
        ]);

        // 4. Expired: Tanggal kemarin
        $pastDateListing = $this->createValidActiveListing([
            'name' => 'Listing Kemarin Sudah Expired',
            'expiry_date' => now()->subDay()->toDateString(),
            'pickup_time_end' => '23:59:59',
        ]);

        $response = $this->actingAs($customer)->get(route('special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Listing Masa Depan');
        $response->assertSee('Listing Hari Ini Belum Lewat');
        $response->assertDontSee('Listing Hari Ini Sudah Terlewat');
        $response->assertDontSee('Listing Kemarin Sudah Expired');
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

        $response = $this->actingAs($customer)->get(route('special-discounts.index', ['category' => 'Roti & Kue']));

        $response->assertOk();
        $response->assertSee('Roti Croissant Keju');
        $response->assertDontSee('Nasi Padang Komplit');
    }

    public function test_customer_can_search_catalog_by_keyword(): void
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

    public function test_detail_page_gracefully_redirects_with_error_if_listing_is_inactive_or_out_of_stock_or_expired(): void
    {
        $customer = $this->createCustomer();

        // 1. Inactive status (cancelled)
        $cancelledListing = $this->createValidActiveListing([
            'status' => 'cancelled',
        ]);
        $response1 = $this->actingAs($customer)->get(route('special-discounts.show', $cancelledListing));
        $response1->assertRedirect(route('special-discounts.index'));
        $response1->assertSessionHas('error');

        // 2. Out of stock (quantity = 0)
        $outOfStockListing = $this->createValidActiveListing([
            'available_quantity' => 0,
        ]);
        $response2 = $this->actingAs($customer)->get(route('special-discounts.show', $outOfStockListing));
        $response2->assertRedirect(route('special-discounts.index'));
        $response2->assertSessionHas('error');

        // 3. Time passed
        $pastTimeListing = $this->createValidActiveListing([
            'expiry_date' => now()->toDateString(),
            'pickup_time_start' => now()->subHours(3)->format('H:i:s'),
            'pickup_time_end' => now()->subHour()->format('H:i:s'),
        ]);
        $response3 = $this->actingAs($customer)->get(route('special-discounts.show', $pastTimeListing));
        $response3->assertRedirect(route('special-discounts.index'));
        $response3->assertSessionHas('error');
    }
}

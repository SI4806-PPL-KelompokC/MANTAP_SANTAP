<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_donations_or_claims(): void
    {
        $this->get(route('donations.index'))->assertRedirect(route('login'));
        $this->get(route('donation-claims.index'))->assertRedirect(route('login'));
    }

    public function test_non_relawan_roles_cannot_access_donations_or_claims(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($vendor)->get(route('donations.index'))->assertForbidden();
        $this->actingAs($vendor)->get(route('donation-claims.index'))->assertForbidden();

        $this->actingAs($customer)->get(route('donations.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('donation-claims.index'))->assertForbidden();
    }

    public function test_relawan_can_view_available_donations(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $availableDonation = FoodListing::factory()->approved()->create([
            'name' => 'Nasi Bungkus Berkah',
            'mechanism' => 'donation',
            'available_quantity' => 10,
        ]);

        $response = $this->actingAs($relawan)->get(route('donations.index'));

        $response->assertOk();
        $response->assertSee('Daftar Donasi Makanan');
        $response->assertSee('Nasi Bungkus Berkah');
        $response->assertSee('10');
    }

    public function test_unapproved_or_special_discount_or_empty_stock_listings_are_not_displayed(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        // Listing special discount (bukan donasi)
        $discountFood = FoodListing::factory()->approved()->specialDiscount()->create([
            'name' => 'Roti Diskon Khusus',
        ]);

        // Listing donasi tapi masih pending approval
        $pendingDonation = FoodListing::factory()->create([
            'name' => 'Donasi Menunggu Validasi',
            'mechanism' => 'donation',
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);

        // Listing donasi yang stoknya 0 / sudah completed
        $emptyDonation = FoodListing::factory()->approved()->create([
            'name' => 'Donasi Sudah Habis',
            'mechanism' => 'donation',
            'available_quantity' => 0,
            'status' => 'completed',
        ]);

        // Listing donasi yang tanggalnya lampau
        $expiredDonation = FoodListing::factory()->approved()->create([
            'name' => 'Donasi Kadaluarsa',
            'mechanism' => 'donation',
            'expiry_date' => now()->subDay()->format('Y-m-d'),
        ]);

        $response = $this->actingAs($relawan)->get(route('donations.index'));

        $response->assertOk();
        $response->assertDontSee('Roti Diskon Khusus');
        $response->assertDontSee('Donasi Menunggu Validasi');
        $response->assertDontSee('Donasi Sudah Habis');
        $response->assertDontSee('Donasi Kadaluarsa');
    }

    public function test_relawan_can_view_donation_detail_page(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'name' => 'Sayur Sop Segar',
            'mechanism' => 'donation',
            'available_quantity' => 8,
            'pickup_location' => 'Depot Barokah, Jl. Surya No. 12',
        ]);

        $response = $this->actingAs($relawan)->get(route('donations.show', $food));

        $response->assertOk();
        $response->assertSee('Sayur Sop Segar');
        $response->assertSee('Depot Barokah, Jl. Surya No. 12');
        $response->assertSee('Formulir Klaim Donasi');
    }

    public function test_relawan_can_successfully_claim_partial_quantity(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'initial_quantity' => 15,
            'available_quantity' => 15,
            'status' => 'active',
        ]);

        $payload = [
            'quantity' => 5,
            'pickup_notes' => 'Akan diambil pukul 14:00 menggunakan motor box.',
        ];

        $response = $this->actingAs($relawan)->post(route('donation-claims.store', $food), $payload);

        $claim = DonationClaim::first();
        $this->assertNotNull($claim);
        $this->assertEquals($food->id, $claim->food_listing_id);
        $this->assertEquals($relawan->id, $claim->user_id);
        $this->assertEquals(5, $claim->quantity);
        $this->assertEquals('claimed', $claim->status);
        $this->assertEquals('Akan diambil pukul 14:00 menggunakan motor box.', $claim->pickup_notes);

        $food->refresh();
        $this->assertEquals(10, $food->available_quantity);
        $this->assertEquals('active', $food->status);

        $response->assertRedirect(route('donation-claims.show', $claim));
        $response->assertSessionHas('success');
    }

    public function test_claiming_entire_available_quantity_updates_food_status_to_completed(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'available_quantity' => 4,
            'status' => 'active',
        ]);

        $payload = [
            'quantity' => 4,
        ];

        $response = $this->actingAs($relawan)->post(route('donation-claims.store', $food), $payload);

        $claim = DonationClaim::first();
        $this->assertNotNull($claim);

        $food->refresh();
        $this->assertEquals(0, $food->available_quantity);
        $this->assertEquals('completed', $food->status);

        $response->assertRedirect(route('donation-claims.show', $claim));
    }

    public function test_relawan_cannot_claim_more_than_available_quantity(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'available_quantity' => 3,
            'status' => 'active',
        ]);

        $payload = [
            'quantity' => 4,
        ];

        $response = $this->actingAs($relawan)->post(route('donation-claims.store', $food), $payload);

        $response->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('donation_claims', 0);

        $food->refresh();
        $this->assertEquals(3, $food->available_quantity);
    }

    public function test_relawan_cannot_claim_zero_or_negative_quantity(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'available_quantity' => 10,
        ]);

        $responseZero = $this->actingAs($relawan)->post(route('donation-claims.store', $food), ['quantity' => 0]);
        $responseZero->assertSessionHasErrors('quantity');

        $responseNegative = $this->actingAs($relawan)->post(route('donation-claims.store', $food), ['quantity' => -2]);
        $responseNegative->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('donation_claims', 0);
    }

    public function test_relawan_can_view_own_claims_history(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food1 = FoodListing::factory()->approved()->create(['name' => 'Makanan Donasi A']);
        $food2 = FoodListing::factory()->approved()->create(['name' => 'Makanan Donasi B']);

        DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food1->id,
            'quantity' => 2,
        ]);

        DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food2->id,
            'quantity' => 3,
        ]);

        $response = $this->actingAs($relawan)->get(route('donation-claims.index'));

        $response->assertOk();
        $response->assertSee('Makanan Donasi A');
        $response->assertSee('Makanan Donasi B');
        $response->assertSee('2 Porsi');
        $response->assertSee('3 Porsi');
    }

    public function test_relawan_cannot_view_other_relawan_claim_detail(): void
    {
        $relawan1 = User::factory()->create(['role' => 'relawan']);
        $relawan2 = User::factory()->create(['role' => 'relawan']);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan1->id,
        ]);

        $this->actingAs($relawan2)->get(route('donation-claims.show', $claim))->assertForbidden();
    }

    public function test_relawan_can_view_their_own_claim_detail(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'name' => 'Paket Donasi Roti',
            'pickup_location' => 'Toko Roti Sedap, Lt. 1',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'quantity' => 5,
            'status' => 'claimed',
            'pickup_notes' => 'Catatan jemput cepat',
        ]);

        $response = $this->actingAs($relawan)->get(route('donation-claims.show', $claim));

        $response->assertOk();
        $response->assertSee('Tanda Bukti Klaim Donasi');
        $response->assertSee('Paket Donasi Roti');
        $response->assertSee('5 Porsi');
        $response->assertSee('Toko Roti Sedap, Lt. 1');
        $response->assertSee('Catatan jemput cepat');
    }

    public function test_relawan_cannot_claim_same_donation_multiple_times_while_pending_claimed(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'initial_quantity' => 20,
            'available_quantity' => 20,
            'status' => 'active',
        ]);

        // Klaim pertama berhasil
        $this->actingAs($relawan)->post(route('donation-claims.store', $food), [
            'quantity' => 5,
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('donation_claims', 1);
        $this->assertEquals(15, $food->fresh()->available_quantity);

        // Percobaan klaim kedua oleh relawan yang sama pada makanan yang sama saat klaim pertama masih 'claimed'
        $responseSecond = $this->actingAs($relawan)->post(route('donation-claims.store', $food), [
            'quantity' => 3,
        ]);

        $responseSecond->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('donation_claims', 1);
        $this->assertEquals(15, $food->fresh()->available_quantity);
    }

    public function test_relawan_can_claim_again_if_previous_claim_was_cancelled(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'available_quantity' => 10,
            'status' => 'active',
        ]);

        DonationClaim::factory()->cancelled()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
        ]);

        $response = $this->actingAs($relawan)->post(route('donation-claims.store', $food), [
            'quantity' => 2,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('donation_claims', 2);
    }

    public function test_relawan_can_claim_again_if_previous_claim_was_completed(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'available_quantity' => 10,
            'status' => 'active',
        ]);

        DonationClaim::factory()->completed()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
        ]);

        $response = $this->actingAs($relawan)->post(route('donation-claims.store', $food), [
            'quantity' => 2,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('donation_claims', 2);
    }

    public function test_donation_show_page_displays_active_claim_warning_when_relawan_already_claimed(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'name' => 'Kue Kotak Pagi',
            'available_quantity' => 10,
        ]);

        DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'quantity' => 3,
            'status' => 'claimed',
        ]);

        $response = $this->actingAs($relawan)->get(route('donations.show', $food));

        $response->assertOk();
        $response->assertSee('Anda Sudah Memiliki Klaim Aktif');
        $response->assertSee('Lihat Tanda Bukti Klaim Anda');
        $response->assertDontSee('Konfirmasi Klaim Donasi');
    }

    public function test_two_relawan_cannot_oversell_available_quantity(): void
    {
        $relawan1 = User::factory()->create(['role' => 'relawan']);
        $relawan2 = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'available_quantity' => 5,
            'status' => 'active',
        ]);

        // Relawan 1 klaim 4 porsi (berhasil, sisa 1)
        $this->actingAs($relawan1)->post(route('donation-claims.store', $food), [
            'quantity' => 4,
        ])->assertSessionHas('success');

        $this->assertEquals(1, $food->fresh()->available_quantity);

        // Relawan 2 klaim 2 porsi (gagal karena sisa hanya 1)
        $responseRelawan2 = $this->actingAs($relawan2)->post(route('donation-claims.store', $food), [
            'quantity' => 2,
        ]);

        $responseRelawan2->assertSessionHasErrors('quantity');
        $this->assertEquals(1, $food->fresh()->available_quantity);
        $this->assertDatabaseCount('donation_claims', 1);
    }

    public function test_picked_up_and_distributed_claims_remain_active_for_duplicate_protection(): void
    {
        foreach (['picked_up', 'distributed'] as $status) {
            $relawan = User::factory()->create(['role' => 'relawan']);
            $food = FoodListing::factory()->approved()->create([
                'mechanism' => 'donation',
                'available_quantity' => 10,
                'status' => 'active',
            ]);
            DonationClaim::factory()->create([
                'user_id' => $relawan->id,
                'food_listing_id' => $food->id,
                'quantity' => 2,
                'status' => $status,
            ]);

            $this->actingAs($relawan)
                ->post(route('donation-claims.store', $food), ['quantity' => 1])
                ->assertSessionHasErrors('quantity');

            $this->assertDatabaseCount('donation_claims', $status === 'picked_up' ? 1 : 2);
            $this->assertSame(10, $food->fresh()->available_quantity);
        }
    }

    public function test_relawan_can_view_comprehensive_claim_details_including_location_and_schedule(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Warung Berkah Bu Siti',
            'phone_number' => '081234567890',
        ]);

        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Ayam Geprek Sambal Korek',
            'description' => 'Paket makanan berat komplit lalapan dan tahu tempe',
            'category' => 'Makanan Berat',
            'pickup_location' => 'Jl. Gegerkalong Hilir No. 45, Bandung',
            'pickup_time_start' => '14:00',
            'pickup_time_end' => '16:30',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'quantity' => 6,
            'status' => 'claimed',
            'pickup_notes' => 'Akan membawa wadah kontainer sendiri',
        ]);

        $response = $this->actingAs($relawan)->get(route('donation-claims.show', $claim));

        $response->assertOk();
        $response->assertSee('Tanda Bukti Klaim Donasi');
        $response->assertSee('#CLAIM-' . str_pad($claim->id, 5, '0', STR_PAD_LEFT));
        $response->assertSee('Ayam Geprek Sambal Korek');
        $response->assertSee('Paket makanan berat komplit lalapan dan tahu tempe');
        $response->assertSee('Makanan Berat');
        $response->assertSee('6 Porsi');
        $response->assertSee('Warung Berkah Bu Siti');
        $response->assertSee('081234567890');
        $response->assertSee('14:00 - 16:30 WIB');
        $response->assertSee('Jl. Gegerkalong Hilir No. 45, Bandung');
        $response->assertSee('Akan membawa wadah kontainer sendiri');
        $response->assertSee('Ketentuan Pengambilan Makanan');
    }

    public function test_relawan_sees_fallback_when_vendor_phone_is_empty(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'phone_number' => null,
        ]);

        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
        ]);

        $response = $this->actingAs($relawan)->get(route('donation-claims.show', $claim));

        $response->assertOk();
        $response->assertSee('Belum dicantumkan');
    }

    public function test_non_relawan_roles_cannot_view_claim_detail(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
        ]);

        $this->actingAs($vendor)->get(route('donation-claims.show', $claim))->assertForbidden();
        $this->actingAs($customer)->get(route('donation-claims.show', $claim))->assertForbidden();
    }
}


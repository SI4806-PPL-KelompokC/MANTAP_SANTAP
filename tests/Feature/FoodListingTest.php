<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoodListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_create_food_listing_page(): void
    {
        $response = $this->get(route('food-listings.create'));
        $response->assertRedirect(route('login'));
    }

    public function test_non_vendor_roles_are_forbidden_from_create_food_listing_page(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);

        $this->actingAs($customer)->get(route('food-listings.create'))->assertForbidden();
        $this->actingAs($relawan)->get(route('food-listings.create'))->assertForbidden();
    }

    public function test_vendor_can_view_create_food_listing_page(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $response = $this->actingAs($vendor)->get(route('food-listings.create'));
        $response->assertOk();
        $response->assertSee('Tambah Makanan Surplus');
        $response->assertSee('Donasi Gratis');
        $response->assertSee('Special Discount');
    }

    public function test_vendor_can_submit_donation_food_listing_successfully(): void
    {
        Storage::fake('public');
        $vendor = User::factory()->create(['role' => 'vendor']);

        $payload = [
            'name' => 'Nasi Kotak Ayam Geprek',
            'description' => 'Masih fresh baru dimasak siang tadi, sisa pesanan catering',
            'category' => 'Makanan Berat',
            'initial_quantity' => 15,
            'pickup_location' => 'Jl. Telekomunikasi No. 1, Bandung',
            'pickup_time_start' => '17:00',
            'pickup_time_end' => '19:00',
            'expiry_date' => now()->addDay()->format('Y-m-d'),
            'mechanism' => 'donation',
            'photo' => UploadedFile::fake()->create('food.jpg', 100, 'image/jpeg'),
        ];

        $response = $this->actingAs($vendor)->post(route('food-listings.store'), $payload);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Nasi Kotak Ayam Geprek',
            'category' => 'Makanan Berat',
            'initial_quantity' => 15,
            'available_quantity' => 15,
            'mechanism' => 'donation',
            'price' => null,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);

        $listing = FoodListing::first();
        $this->assertNotNull($listing->photo);
        Storage::disk('public')->assertExists($listing->photo);
    }

    public function test_vendor_can_submit_special_discount_food_listing_successfully(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $payload = [
            'name' => 'Roti Manis Aneka Rasa',
            'description' => 'Sisa display toko roti hari ini, masih empuk dan higienis',
            'category' => 'Roti & Kue',
            'initial_quantity' => 8,
            'pickup_location' => 'Toko Roti Santap, Sukabirus',
            'pickup_time_start' => '19:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'mechanism' => 'special_discount',
            'price' => 20000.00,
            'discount_percentage' => 50,
        ];

        $response = $this->actingAs($vendor)->post(route('food-listings.store'), $payload);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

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

    public function test_special_discount_requires_price(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $payload = [
            'name' => 'Donat Coklat',
            'description' => 'Deskripsi donat',
            'category' => 'Roti & Kue',
            'initial_quantity' => 5,
            'pickup_location' => 'Toko Donat',
            'pickup_time_start' => '10:00',
            'pickup_time_end' => '12:00',
            'expiry_date' => now()->addDay()->format('Y-m-d'),
            'mechanism' => 'special_discount',
            'price' => null, // Harus error
        ];

        $response = $this->actingAs($vendor)->post(route('food-listings.store'), $payload);
        $response->assertSessionHasErrors(['price']);
    }

    public function test_expiry_date_cannot_be_in_the_past(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $payload = [
            'name' => 'Donat Coklat',
            'description' => 'Deskripsi donat',
            'category' => 'Roti & Kue',
            'initial_quantity' => 5,
            'pickup_location' => 'Toko Donat',
            'pickup_time_start' => '10:00',
            'pickup_time_end' => '12:00',
            'expiry_date' => now()->subDay()->format('Y-m-d'), // Tanggal kemarin
            'mechanism' => 'donation',
        ];

        $response = $this->actingAs($vendor)->post(route('food-listings.store'), $payload);
        $response->assertSessionHasErrors(['expiry_date']);
    }

    public function test_pickup_time_end_must_be_after_pickup_time_start(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $payload = [
            'name' => 'Donat Coklat',
            'description' => 'Deskripsi donat',
            'category' => 'Roti & Kue',
            'initial_quantity' => 5,
            'pickup_location' => 'Toko Donat',
            'pickup_time_start' => '15:00',
            'pickup_time_end' => '14:00', // Waktu selesai lebih awal
            'expiry_date' => now()->addDay()->format('Y-m-d'),
            'mechanism' => 'donation',
        ];

        $response = $this->actingAs($vendor)->post(route('food-listings.store'), $payload);
        $response->assertSessionHasErrors(['pickup_time_end']);
    }
}

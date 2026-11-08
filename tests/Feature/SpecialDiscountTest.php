<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpecialDiscountTest extends TestCase
{
    use RefreshDatabase;

    private function createVendor(): User
    {
        return User::factory()->create([
            'role' => 'vendor',
        ]);
    }

    private function createCustomer(): User
    {
        return User::factory()->create([
            'role' => 'customer',
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Paket Donat Spesial',
            'description' => 'Paket donat aneka rasa masih sangat segar dan layak konsumsi.',
            'category' => 'Roti & Kue',
            'initial_quantity' => 10,
            'pickup_location' => 'Rasa Nyaman Bakery, Jl. Senopati No. 42',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDay()->format('Y-m-d'),
            'price' => 25000,
            'discount_percentage' => 50,
        ], $overrides);
    }

    public function test_guest_cannot_access_vendor_special_discounts_index(): void
    {
        $response = $this->get(route('vendor.special-discounts.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_create_special_discount_page(): void
    {
        $response = $this->get(route('vendor.special-discounts.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_vendor_roles_are_forbidden_from_special_discount_management(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->get(route('vendor.special-discounts.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('vendor.special-discounts.create'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('vendor.special-discounts.store'), $this->validPayload())
            ->assertForbidden();
    }

    public function test_vendor_can_view_special_discounts_index_page(): void
    {
        $vendor = $this->createVendor();

        $response = $this->actingAs($vendor)->get(route('vendor.special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Penawaran Special Discount');
        $response->assertSee('+ Buat Penawaran Diskon');
    }

    public function test_vendor_can_view_create_special_discount_page(): void
    {
        $vendor = $this->createVendor();

        $response = $this->actingAs($vendor)->get(route('vendor.special-discounts.create'));

        $response->assertOk();
        $response->assertSee('Buat Penawaran Diskon Makanan');
        $response->assertSee('Harga Diskon (Rp)');
    }

    public function test_vendor_can_create_special_discount_offer_successfully(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'name' => 'Croissant Butter Cokelat',
            'price' => 18000,
            'discount_percentage' => 40,
            'initial_quantity' => 8,
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Croissant Butter Cokelat',
            'category' => 'Roti & Kue',
            'mechanism' => 'special_discount',
            'price' => 18000.00,
            'discount_percentage' => 40,
            'initial_quantity' => 8,
            'available_quantity' => 8,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);
    }

    public function test_vendor_index_only_shows_authenticated_vendors_own_discount_listings(): void
    {
        $vendorA = $this->createVendor();
        $vendorB = $this->createVendor();

        $listingA = FoodListing::factory()->create([
            'user_id' => $vendorA->id,
            'name' => 'Produk Milik Vendor A',
            'mechanism' => 'special_discount',
            'price' => 15000,
        ]);

        $listingB = FoodListing::factory()->create([
            'user_id' => $vendorB->id,
            'name' => 'Produk Milik Vendor B',
            'mechanism' => 'special_discount',
            'price' => 20000,
        ]);

        $response = $this->actingAs($vendorA)->get(route('vendor.special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Produk Milik Vendor A');
        $response->assertDontSee('Produk Milik Vendor B');
    }

    public function test_price_is_required_for_special_discount(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload(['price' => null]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['price']);
    }

    public function test_price_cannot_be_negative(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload(['price' => -5000]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['price']);
    }

    public function test_discount_percentage_validation(): void
    {
        $vendor = $this->createVendor();

        $responseOver = $this->actingAs($vendor)->post(
            route('vendor.special-discounts.store'),
            $this->validPayload(['discount_percentage' => 120])
        );
        $responseOver->assertSessionHasErrors(['discount_percentage']);

        $responseUnder = $this->actingAs($vendor)->post(
            route('vendor.special-discounts.store'),
            $this->validPayload(['discount_percentage' => 0])
        );
        $responseUnder->assertSessionHasErrors(['discount_percentage']);
    }

    public function test_expiry_date_cannot_be_in_the_past(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload(['expiry_date' => now()->subDay()->format('Y-m-d')]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['expiry_date']);
    }

    public function test_pickup_time_end_must_be_after_pickup_time_start(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'pickup_time_start' => '20:00',
            'pickup_time_end' => '19:00',
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['pickup_time_end']);
    }

    public function test_vendor_can_upload_photo_for_special_discount(): void
    {
        Storage::fake('public');
        $vendor = $this->createVendor();

        $photo = UploadedFile::fake()->image('croissant.jpg');
        $payload = $this->validPayload(['photo' => $photo]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));

        $listing = FoodListing::where('user_id', $vendor->id)->first();
        $this->assertNotNull($listing->photo);
        Storage::disk('public')->assertExists($listing->photo);
    }
}

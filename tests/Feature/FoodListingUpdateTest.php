<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;


class FoodListingUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(): User
    {
        return User::factory()->create(['role' => 'vendor']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nasi Kotak Revisi',
            'description' => 'Deskripsi diperbarui',
            'category' => 'Makanan Berat',
            'initial_quantity' => 20,
            'pickup_location' => 'Jl. Baru No. 5, Bandung',
            'pickup_time_start' => '16:00',
            'pickup_time_end' => '18:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $listing = FoodListing::factory()->create();

        $this->get(route('food-listings.index'))->assertRedirect(route('login'));
        $this->get(route('food-listings.edit', $listing))->assertRedirect(route('login'));
        $this->put(route('food-listings.update', $listing), $this->payload())->assertRedirect(route('login'));
    }

    public function test_non_vendor_roles_are_forbidden(): void
    {
        $listing = FoodListing::factory()->create();

        foreach (['customer', 'relawan', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('food-listings.index'))->assertForbidden();
            $this->actingAs($user)->get(route('food-listings.edit', $listing))->assertForbidden();
            $this->actingAs($user)->put(route('food-listings.update', $listing), $this->payload())->assertForbidden();
        }
    }

    public function test_vendor_index_shows_only_own_listings(): void
    {
        $vendor = $this->vendor();
        FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Milik Saya']);
        FoodListing::factory()->create(['name' => 'Milik Vendor Lain']);

        $this->actingAs($vendor)->get(route('food-listings.index'))
            ->assertOk()
            ->assertSee('Milik Saya')
            ->assertDontSee('Milik Vendor Lain');
    }

    public function test_vendor_can_view_edit_form_prefilled(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Roti Sisa']);

        $this->actingAs($vendor)->get(route('food-listings.edit', $listing))
            ->assertOk()
            ->assertSee('Ubah Makanan Surplus')
            ->assertSee('Roti Sisa');
    }

    public function test_vendor_cannot_edit_or_update_another_vendors_listing(): void
    {
        $vendor = $this->vendor();
        $other = FoodListing::factory()->create(['name' => 'Asli']);

        $this->actingAs($vendor)->get(route('food-listings.edit', $other))->assertForbidden();
        $this->actingAs($vendor)->put(route('food-listings.update', $other), $this->payload())->assertForbidden();

        $this->assertSame('Asli', $other->fresh()->name);
    }

    public function test_vendor_can_update_donation_listing(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->actingAs($vendor)
            ->put(route('food-listings.update', $listing), $this->payload())
            ->assertRedirect(route('food-listings.index'))
            ->assertSessionHas('success');

        $listing->refresh();
        $this->assertSame('Nasi Kotak Revisi', $listing->name);
        $this->assertSame(20, $listing->initial_quantity);
        $this->assertSame(20, $listing->available_quantity);
        $this->assertSame('donation', $listing->mechanism);
        $this->assertNull($listing->price);
        $this->assertSame('pending', $listing->approval_status);
        $this->assertSame('pending', $listing->status);
    }

    public function test_vendor_can_update_special_discount_price(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->specialDiscount()->create(['user_id' => $vendor->id]);

        $this->actingAs($vendor)
            ->put(route('food-listings.update', $listing), $this->payload(['price' => 9000, 'discount_percentage' => 60]))
            ->assertRedirect(route('food-listings.index'));

        $listing->refresh();
        $this->assertSame('9000.00', $listing->price);
        $this->assertSame(60, $listing->discount_percentage);
    }

    public function test_special_discount_requires_price(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->specialDiscount()->create(['user_id' => $vendor->id]);

        $this->actingAs($vendor)
            ->put(route('food-listings.update', $listing), $this->payload())
            ->assertSessionHasErrors('price');
    }

    public function test_donation_cannot_receive_price(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->actingAs($vendor)
            ->put(route('food-listings.update', $listing), $this->payload(['price' => 5000]))
            ->assertSessionHasErrors('price');

        $this->assertNull($listing->fresh()->price);
    }

    public function test_mechanism_cannot_be_changed(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->actingAs($vendor)
            ->put(route('food-listings.update', $listing), $this->payload(['mechanism' => 'special_discount']))
            ->assertRedirect(route('food-listings.index'));

        $this->assertSame('donation', $listing->fresh()->mechanism);
    }

    public function test_status_and_approval_cannot_be_mass_assigned(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->actingAs($vendor)->put(route('food-listings.update', $listing), $this->payload([
            'approval_status' => 'approved',
            'status' => 'active',
            'user_id' => 999,
        ]));

        $listing->refresh();
        $this->assertSame('pending', $listing->approval_status);
        $this->assertSame('pending', $listing->status);
        $this->assertSame($vendor->id, $listing->user_id);
    }

    public function test_processed_listings_cannot_be_edited_or_updated(): void
    {
        $vendor = $this->vendor();

        foreach ([
            ['approval_status' => 'approved', 'status' => 'active'],
            ['approval_status' => 'rejected', 'status' => 'pending'],
            ['approval_status' => 'approved', 'status' => 'completed'],
            ['approval_status' => 'pending', 'status' => 'cancelled'],
        ] as $state) {
            $listing = FoodListing::factory()->create(array_merge(['user_id' => $vendor->id, 'name' => 'Asli'], $state));

            $this->actingAs($vendor)->get(route('food-listings.edit', $listing))
                ->assertRedirect(route('food-listings.index'))->assertSessionHas('error');
            $this->actingAs($vendor)->put(route('food-listings.update', $listing), $this->payload())
                ->assertRedirect(route('food-listings.index'))->assertSessionHas('error');

            $this->assertSame('Asli', $listing->fresh()->name);
        }
    }

    public function test_validation_rules_on_update(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->actingAs($vendor)->put(route('food-listings.update', $listing), $this->payload([
            'name' => '',
            'initial_quantity' => 0,
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '17:00',
            'expiry_date' => now()->subDay()->format('Y-m-d'),
        ]))->assertSessionHasErrors(['name', 'initial_quantity', 'pickup_time_end', 'expiry_date']);
    }

    public function test_photo_is_replaced_and_old_file_removed(): void
    {
        Storage::fake('public');
        $vendor = $this->vendor();
        Storage::disk('public')->put('food-listings/old.jpg', 'x');
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'photo' => 'food-listings/old.jpg']);

        $this->actingAs($vendor)->put(route('food-listings.update', $listing), $this->payload([
            'photo' => UploadedFile::fake()->create('new.jpg', 100, 'image/jpeg'),
        ]))->assertRedirect(route('food-listings.index'));

        $listing->refresh();
        $this->assertNotSame('food-listings/old.jpg', $listing->photo);
        Storage::disk('public')->assertExists($listing->photo);
        Storage::disk('public')->assertMissing('food-listings/old.jpg');
    }
}

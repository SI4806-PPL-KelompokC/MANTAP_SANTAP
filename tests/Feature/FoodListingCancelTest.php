<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-06 — Vendor membatalkan makanan surplus yang sudah tidak tersedia.
 */
class FoodListingCancelTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(): User
    {
        return User::factory()->create(['role' => 'vendor']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $listing = FoodListing::factory()->create();

        $this->patch(route('food-listings.cancel', $listing))->assertRedirect(route('login'));

        $this->assertSame('pending', $listing->fresh()->status);
    }

    public function test_non_vendor_roles_are_forbidden(): void
    {
        $listing = FoodListing::factory()->approved()->create();

        foreach (['customer', 'relawan', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->patch(route('food-listings.cancel', $listing))
                ->assertForbidden();
        }

        $this->assertSame('active', $listing->fresh()->status);
    }

    public function test_vendor_cannot_cancel_another_vendors_listing(): void
    {
        $vendor = $this->vendor();
        $other = FoodListing::factory()->approved()->create();

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $other))
            ->assertForbidden();

        $this->assertSame('active', $other->fresh()->status);
    }

    public function test_cancel_route_does_not_accept_get(): void
    {
        $vendor = $this->vendor();

        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
        ]);

        $this->actingAs($vendor)
            ->get(route('food-listings.cancel', $listing))
            ->assertStatus(405);

        $this->assertSame('pending', $listing->fresh()->status);
    }

    public function test_vendor_can_cancel_pending_listing(): void
    {
        $vendor = $this->vendor();

        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
        ]);

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $listing))
            ->assertRedirect(route('food-listings.index'))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $listing->fresh()->status);
    }

    public function test_vendor_can_cancel_active_donation_and_special_discount(): void
    {
        $vendor = $this->vendor();

        $donation = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
        ]);

        $discount = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
        ]);

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $donation))
            ->assertSessionHas('success');

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $discount))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $donation->fresh()->status);
        $this->assertSame('cancelled', $discount->fresh()->status);
    }

    public function test_cancel_only_changes_status(): void
    {
        $vendor = $this->vendor();

        $listing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 10,
            'available_quantity' => 4,
        ]);

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $listing));

        $listing->refresh();

        $this->assertSame('cancelled', $listing->status);
        $this->assertSame('approved', $listing->approval_status);
        $this->assertSame(10, $listing->initial_quantity);
        $this->assertSame(4, $listing->available_quantity);
    }

    public function test_completed_and_cancelled_listings_cannot_be_cancelled(): void
    {
        $vendor = $this->vendor();

        foreach (['completed', 'cancelled'] as $status) {
            $listing = FoodListing::factory()->approved()->create([
                'user_id' => $vendor->id,
                'status' => $status,
            ]);

            $this->actingAs($vendor)
                ->patch(route('food-listings.cancel', $listing))
                ->assertRedirect(route('food-listings.index'))
                ->assertSessionHas('error');

            $this->assertSame($status, $listing->fresh()->status);
        }
    }

    public function test_cancelled_listing_cannot_be_edited(): void
    {
        $vendor = $this->vendor();

        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
        ]);

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $listing));

        $this->actingAs($vendor)
            ->get(route('food-listings.edit', $listing))
            ->assertRedirect(route('food-listings.index'))
            ->assertSessionHas('error');
    }

    public function test_cancelled_donation_disappears_and_cannot_be_claimed(): void
    {
        $vendor = $this->vendor();
        $relawan = User::factory()->create(['role' => 'relawan']);

        $listing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Donasi Batal',
        ]);

        $this->actingAs($relawan)
            ->get(route('donations.index'))
            ->assertSee('Donasi Batal');

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $listing));

        $this->actingAs($relawan)
            ->get(route('donations.index'))
            ->assertDontSee('Donasi Batal');

        $this->actingAs($relawan)
            ->get(route('donations.show', $listing))
            ->assertNotFound();

        $this->actingAs($relawan)
            ->post(route('donation-claims.store', $listing), [
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, DonationClaim::count());
        $this->assertSame(10, $listing->fresh()->available_quantity);
    }

    public function test_cancelled_special_discount_disappears_and_cannot_be_ordered(): void
    {
        $vendor = $this->vendor();
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Diskon Batal',
        ]);

        $this->actingAs($customer)
            ->get(route('orders.catalog'))
            ->assertSee('Diskon Batal');

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $listing));

        $this->actingAs($customer)
            ->get(route('orders.catalog'))
            ->assertDontSee('Diskon Batal');

        $this->actingAs($customer)
            ->post(route('orders.store', $listing), [
                'quantity' => 1,
                'pickup_method' => 'pickup',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, Order::count());
        $this->assertSame(10, $listing->fresh()->available_quantity);
    }

    public function test_existing_claim_is_not_modified_by_cancellation(): void
    {
        $vendor = $this->vendor();

        $listing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
        ]);

        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $listing->id,
            'quantity' => 3,
        ]);

        $this->actingAs($vendor)
            ->patch(route('food-listings.cancel', $listing));

        $this->assertSame('claimed', $claim->fresh()->status);
        $this->assertSame(3, $claim->fresh()->quantity);
    }

    public function test_index_shows_cancel_button_only_for_cancellable_listings(): void
    {
        $vendor = $this->vendor();

        $active = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
        ]);

        $done = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'status' => 'completed',
        ]);

        $cancelled = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($vendor)
            ->get(route('food-listings.index'))
            ->assertOk();

        $response->assertSee('cancel-food-'.$active->id, false);
        $response->assertDontSee('cancel-food-'.$done->id, false);
        $response->assertDontSee('cancel-food-'.$cancelled->id, false);
        $response->assertSee('Dibatalkan');
    }
}

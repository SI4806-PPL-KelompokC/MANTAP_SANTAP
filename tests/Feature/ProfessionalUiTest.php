<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfessionalUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_dashboard_only_links_three_latest_owned_orders(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $orders = collect();
        for ($i = 0; $i < 4; $i++) {
            $orders->push(Order::factory()->create(['user_id' => $owner->id, 'created_at' => now()->addSeconds($i)]));
        }
        $other = Order::factory()->create();
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()
            ->assertViewHas('recentOrders', fn ($rows) => $rows->count() === 3
                && $rows->every(fn ($order) => $order->user_id === $owner->id)
                && ! $rows->contains('id', $orders->first()->id))
            ->assertSee(route('special-discounts.index'), false)
            ->assertSee($orders->last()->order_code)->assertDontSee($other->order_code);
    }

    public function test_volunteer_dashboard_only_links_owned_claims(): void
    {
        $volunteer = User::factory()->create(['role' => 'relawan']);
        $claim = DonationClaim::factory()->create(['user_id' => $volunteer->id, 'quantity' => 2]);
        $other = DonationClaim::factory()->create();
        $this->actingAs($volunteer)->get(route('dashboard'))->assertOk()
            ->assertViewHas('recentClaims', fn ($rows) => $rows->count() === 1 && $rows->first()->id === $claim->id)
            ->assertSee(route('donation-claims.show', $claim), false)
            ->assertDontSee(route('donation-claims.show', $other), false)
            ->assertSeeText('2 porsi diklaim')->assertSee(route('donations.index'), false);
    }

    public function test_vendor_keeps_status_donation_navigation_and_danger_revision_control(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'approval_status' => 'rejected',
            'revision_notes' => 'Perjelas informasi makanan.']);
        $this->actingAs($vendor)->get(route('food-listings.index'))->assertOk()
            ->assertSee('btn-outline-danger revision-toggle', false)
            ->assertSee('revision-chevron', false)
            ->assertSee('aria-controls="revision-notes-'.$listing->id.'"', false)
            ->assertSee(route('vendor.donations.index'), false);
    }
}

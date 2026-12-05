<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PBI-07/08 - Antrean dan persetujuan pengajuan (DEC-013). */
class Pbi08ApproveSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    // F07-HP01
    public function test_admin_approves_pending_donation_listing(): void
    {
        $listing = FoodListing::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.food-submissions.approve', $listing))
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('success');

        $fresh = $listing->fresh();
        $this->assertSame('approved', $fresh->approval_status);
        $this->assertSame('active', $fresh->status);
        $this->assertSame(10, (int) $fresh->initial_quantity);
        $this->assertSame(10, (int) $fresh->available_quantity);
    }

    // F07-HP01 (assert antrean): keluar dari antrean setelah approve
    public function test_approved_listing_leaves_the_queue(): void
    {
        $listing = FoodListing::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.food-submissions.approve', $listing));

        $this->actingAs($admin)->get(route('admin.food-submissions.index'))
            ->assertViewHas('foodListings', fn ($c) => $c->isEmpty());
    }

    // F07-P01
    public function test_admin_approves_pending_special_discount_listing(): void
    {
        $listing = FoodListing::factory()->specialDiscount()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.food-submissions.approve', $listing))
            ->assertSessionHas('success');

        $fresh = $listing->fresh();
        $this->assertSame('approved', $fresh->approval_status);
        $this->assertSame('active', $fresh->status);
        $this->assertSame(10, (int) $fresh->available_quantity);
    }

    // F07-P02
    public function test_empty_queue_has_no_listings(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.food-submissions.index'))
            ->assertOk()
            ->assertViewHas('foodListings', fn ($c) => $c->isEmpty());
    }

    // F07-N01
    public function test_queue_only_contains_pending_listings(): void
    {
        $pending = FoodListing::factory()->create();
        $approved = FoodListing::factory()->approved()->create();
        $rejected = FoodListing::factory()->create(['approval_status' => 'rejected']);

        $this->actingAs($this->admin())
            ->get(route('admin.food-submissions.index'))
            ->assertViewHas('foodListings', function ($c) use ($pending, $approved, $rejected) {
                return $c->pluck('id')->all() === [$pending->id]
                    && ! $c->contains('id', $approved->id)
                    && ! $c->contains('id', $rejected->id);
            });
    }

    // F08-A01
    public function test_guest_cannot_approve(): void
    {
        $listing = FoodListing::factory()->create();

        $this->post(route('admin.food-submissions.approve', $listing))
            ->assertRedirect(route('login'));

        $this->assertSame('pending', $listing->fresh()->approval_status);
    }

    // F08-A01
    public function test_non_admin_roles_cannot_approve(): void
    {
        $listing = FoodListing::factory()->create();

        foreach (['vendor', 'customer', 'relawan'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)
                ->post(route('admin.food-submissions.approve', $listing))
                ->assertForbidden();
        }

        $fresh = $listing->fresh();
        $this->assertSame('pending', $fresh->approval_status);
        $this->assertSame('pending', $fresh->status);
    }

    // F08-N01
    public function test_reapproving_approved_listing_is_rejected(): void
    {
        $listing = FoodListing::factory()->approved()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.food-submissions.approve', $listing))
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('error');

        $fresh = $listing->fresh();
        $this->assertSame('approved', $fresh->approval_status);
        $this->assertSame('active', $fresh->status);
        $this->assertSame(10, (int) $fresh->available_quantity);
    }

    // F08-N02
    public function test_approving_rejected_listing_is_rejected(): void
    {
        $listing = FoodListing::factory()->create([
            'approval_status' => 'rejected',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.food-submissions.approve', $listing))
            ->assertSessionHas('error');

        $fresh = $listing->fresh();
        $this->assertSame('rejected', $fresh->approval_status);
        $this->assertSame('pending', $fresh->status);
    }

    // F08-N03
    public function test_admin_cannot_approve_cancelled_listing(): void
    {
        $listing = FoodListing::factory()->create([
            'status' => 'cancelled',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.food-submissions.approve', $listing))
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('error');

        $fresh = $listing->fresh();

        $this->assertSame('pending', $fresh->approval_status);
        $this->assertSame('cancelled', $fresh->status);
    }

    // F08-N04
    public function test_admin_cannot_approve_listing_with_zero_stock(): void
    {
        $listing = FoodListing::factory()->create([
            'available_quantity' => 0,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.food-submissions.approve', $listing))
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('error');

        $fresh = $listing->fresh();

        $this->assertSame('pending', $fresh->approval_status);
        $this->assertSame('pending', $fresh->status);
        $this->assertSame(0, (int) $fresh->available_quantity);
    }

    // F08-N05
    public function test_admin_cannot_approve_expired_donation_listing(): void
    {
        Carbon::setTestNow('2026-12-05 12:00:00');

        try {
            $listing = FoodListing::factory()->create([
                'expiry_date' => '2026-12-04',
            ]);

            $this->actingAs($this->admin())
                ->post(route('admin.food-submissions.approve', $listing))
                ->assertRedirect(route('admin.food-submissions.index'))
                ->assertSessionHas('error');

            $fresh = $listing->fresh();

            $this->assertSame('pending', $fresh->approval_status);
            $this->assertSame('pending', $fresh->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    // F08-P06
    public function test_admin_can_approve_donation_listing_expiring_today(): void
    {
        Carbon::setTestNow('2026-12-05 12:00:00');

        try {
            $listing = FoodListing::factory()->create([
                'expiry_date' => '2026-12-05',
            ]);

            $this->actingAs($this->admin())
                ->post(route('admin.food-submissions.approve', $listing))
                ->assertRedirect(route('admin.food-submissions.index'))
                ->assertSessionHas('success');

            $fresh = $listing->fresh();

            $this->assertSame('approved', $fresh->approval_status);
            $this->assertSame('active', $fresh->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    // F08-N06
    public function test_admin_cannot_approve_special_discount_after_pickup_time_end(): void
    {
        Carbon::setTestNow('2026-12-05 12:00:00');

        try {
            $listing = FoodListing::factory()
                ->specialDiscount()
                ->create([
                    'expiry_date' => '2026-12-05',
                    'pickup_time_end' => '11:59:00',
                ]);

            $this->actingAs($this->admin())
                ->post(route('admin.food-submissions.approve', $listing))
                ->assertRedirect(route('admin.food-submissions.index'))
                ->assertSessionHas('error');

            $fresh = $listing->fresh();

            $this->assertSame('pending', $fresh->approval_status);
            $this->assertSame('pending', $fresh->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    // F08-P07
    public function test_admin_can_approve_special_discount_before_pickup_time_end(): void
    {
        Carbon::setTestNow('2026-12-05 12:00:00');

        try {
            $listing = FoodListing::factory()
                ->specialDiscount()
                ->create([
                    'expiry_date' => '2026-12-05',
                    'pickup_time_end' => '14:00:00',
                ]);

            $this->actingAs($this->admin())
                ->post(route('admin.food-submissions.approve', $listing))
                ->assertRedirect(route('admin.food-submissions.index'))
                ->assertSessionHas('success');

            $fresh = $listing->fresh();

            $this->assertSame('approved', $fresh->approval_status);
            $this->assertSame('active', $fresh->status);
        } finally {
            Carbon::setTestNow();
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PBI-09 - Menolak pengajuan dengan catatan revisi. */
class Pbi09RejectSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function reject(FoodListing $listing, mixed $notes, ?User $by = null)
    {
        return $this->actingAs($by ?? $this->admin())
            ->post(route('admin.food-submissions.reject', $listing), ['revision_notes' => $notes]);
    }

    // F09-HP01
    public function test_admin_rejects_with_notes_and_owner_sees_them(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->reject($listing, 'Foto kurang jelas, mohon unggah ulang.')
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('success');

        $fresh = $listing->fresh();
        $this->assertSame('rejected', $fresh->approval_status);
        $this->assertSame('Foto kurang jelas, mohon unggah ulang.', $fresh->revision_notes);

        $this->actingAs($vendor)->get(route('food-listings.index'))
            ->assertSee('Foto kurang jelas, mohon unggah ulang.');
    }

    // F09-P01 dan BVA batas atas (2000 lolos)
    public function test_notes_of_1_and_2000_characters_are_accepted(): void
    {
        foreach ([1, 2000] as $len) {
            $listing = FoodListing::factory()->create();
            $this->reject($listing, str_repeat('a', $len))->assertSessionHasNoErrors();
            $this->assertSame('rejected', $listing->fresh()->approval_status);
        }
    }

    // F09-N01 dan F09-N02 (batas 2001, hanya valid jika max 2000 dikonfirmasi PM)
    public function test_invalid_notes_are_not_processed(): void
    {
        foreach (['', '   ', str_repeat('a', 2001), ['x']] as $bad) {
            $listing = FoodListing::factory()->create();
            $this->reject($listing, $bad)->assertSessionHasErrors('revision_notes');

            $fresh = $listing->fresh();
            $this->assertSame('pending', $fresh->approval_status);
            $this->assertNull($fresh->revision_notes);
        }
    }

    // F09-A01
    public function test_guest_and_non_admin_cannot_reject(): void
    {
        $listing = FoodListing::factory()->create();

        $this->post(route('admin.food-submissions.reject', $listing), ['revision_notes' => 'x'])
            ->assertRedirect(route('login'));

        foreach (['vendor', 'customer', 'relawan'] as $role) {
            $this->reject($listing, 'x', User::factory()->create(['role' => $role]))->assertForbidden();
        }

        $this->assertSame('pending', $listing->fresh()->approval_status);
    }

    // F09-N03
    public function test_reject_after_approve_or_reject_is_refused(): void
    {
        $approved = FoodListing::factory()->approved()->create();
        $rejected = FoodListing::factory()->create([
            'approval_status' => 'rejected', 'revision_notes' => 'catatan awal',
        ]);

        $this->reject($approved, 'baru')->assertSessionHas('error');
        $this->reject($rejected, 'baru')->assertSessionHas('error');

        $this->assertSame('approved', $approved->fresh()->approval_status);
        $this->assertSame('catatan awal', $rejected->fresh()->revision_notes);
    }

    // F09-A02
    public function test_other_vendor_cannot_see_revision_notes(): void
    {
        $listing = FoodListing::factory()->create([
            'approval_status' => 'rejected', 'revision_notes' => 'RAHASIA-CATATAN-A',
        ]);
        $other = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($other)->get(route('food-listings.index'))
            ->assertDontSee('RAHASIA-CATATAN-A');
    }
}
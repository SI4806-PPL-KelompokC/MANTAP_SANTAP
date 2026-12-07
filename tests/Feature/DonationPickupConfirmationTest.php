<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationPickupConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_relawan_owner_can_confirm_pickup_of_claimed_donation(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'initial_quantity' => 10,
            'available_quantity' => 6,
            'status' => 'active',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'quantity' => 4,
            'status' => 'claimed',
            'picked_up_at' => null,
        ]);

        $response = $this->actingAs($relawan)
            ->patch(route('donation-claims.confirm-pickup', $claim));

        $response->assertRedirect(route('donation-claims.show', $claim));
        $response->assertSessionHas('success', 'Pengambilan makanan donasi berhasil dikonfirmasi.');

        $claim->refresh();
        $this->assertSame('picked_up', $claim->status);
        $this->assertNotNull($claim->picked_up_at);

        // Integritas stok DEC-022: konfirmasi pengambilan tidak memotong ulang stok listing.
        $food->refresh();
        $this->assertSame(6, $food->available_quantity);
        $this->assertSame('active', $food->status);
    }

    public function test_confirm_pickup_preserves_completed_listing_status_when_stock_was_exhausted(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'initial_quantity' => 5,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'quantity' => 5,
            'status' => 'claimed',
        ]);

        $response = $this->actingAs($relawan)
            ->patch(route('donation-claims.confirm-pickup', $claim));

        $response->assertRedirect(route('donation-claims.show', $claim));
        $response->assertSessionHas('success');

        $this->assertSame('picked_up', $claim->fresh()->status);
        $this->assertSame(0, $food->fresh()->available_quantity);
        $this->assertSame('completed', $food->fresh()->status);
    }

    public function test_claim_detail_displays_confirm_button_only_for_claimed_status(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $claimed = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'status' => 'claimed',
        ]);

        $pickedUp = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
        ]);

        $this->actingAs($relawan)
            ->get(route('donation-claims.show', $claimed))
            ->assertOk()
            ->assertSee('Konfirmasi Pengambilan Makanan')
            ->assertSee('Menunggu Pengambilan');

        $this->actingAs($relawan)
            ->get(route('donation-claims.show', $pickedUp))
            ->assertOk()
            ->assertSee('Sudah Diambil')
            ->assertSee('Pengambilan Tercatat')
            ->assertDontSee('Konfirmasi Pengambilan Makanan');
    }

    public function test_claims_index_shows_picked_up_status_after_confirmation(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);
        $food = FoodListing::factory()->approved()->create(['name' => 'Paket Nasi Donasi PBI28']);

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'status' => 'claimed',
        ]);

        $this->actingAs($relawan)
            ->patch(route('donation-claims.confirm-pickup', $claim))
            ->assertSessionHas('success');

        $this->actingAs($relawan)
            ->get(route('donation-claims.index'))
            ->assertOk()
            ->assertSee('Paket Nasi Donasi PBI28')
            ->assertSee('Sudah Diambil')
            ->assertSee('Diambil:');
    }

    public function test_guest_cannot_confirm_pickup(): void
    {
        $claim = DonationClaim::factory()->create(['status' => 'claimed']);

        $response = $this->patch(route('donation-claims.confirm-pickup', $claim));

        $response->assertRedirect(route('login'));
        $this->assertSame('claimed', $claim->fresh()->status);
        $this->assertNull($claim->fresh()->picked_up_at);
    }

    public function test_non_relawan_roles_cannot_confirm_pickup(): void
    {
        $claim = DonationClaim::factory()->create(['status' => 'claimed']);

        foreach (['vendor', 'customer', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->patch(route('donation-claims.confirm-pickup', $claim))
                ->assertForbidden();
        }

        $this->assertSame('claimed', $claim->fresh()->status);
        $this->assertNull($claim->fresh()->picked_up_at);
    }

    public function test_other_relawan_cannot_confirm_pickup_of_another_relawans_claim(): void
    {
        $owner = User::factory()->create(['role' => 'relawan']);
        $otherRelawan = User::factory()->create(['role' => 'relawan']);

        $claim = DonationClaim::factory()->create([
            'user_id' => $owner->id,
            'status' => 'claimed',
            'picked_up_at' => null,
        ]);

        $this->actingAs($otherRelawan)
            ->patch(route('donation-claims.confirm-pickup', $claim))
            ->assertForbidden();

        $this->assertSame('claimed', $claim->fresh()->status);
        $this->assertNull($claim->fresh()->picked_up_at);
    }

    public function test_cannot_confirm_pickup_twice_on_already_picked_up_claim(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);
        $originalPickedUpAt = now()->subMinutes(30)->startOfSecond();

        $claim = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'status' => 'picked_up',
            'picked_up_at' => $originalPickedUpAt,
        ]);

        $response = $this->actingAs($relawan)
            ->patch(route('donation-claims.confirm-pickup', $claim));

        $response->assertRedirect(route('donation-claims.show', $claim));
        $response->assertSessionHas('error', 'Pengambilan donasi ini sudah pernah dikonfirmasi sebelumnya.');

        $claim->refresh();
        $this->assertSame('picked_up', $claim->status);
        $this->assertTrue($claim->picked_up_at->equalTo($originalPickedUpAt));
    }

    public function test_cannot_confirm_pickup_from_distributed_completed_or_cancelled_status(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $cancelledClaim = DonationClaim::factory()->cancelled()->create([
            'user_id' => $relawan->id,
            'picked_up_at' => null,
        ]);

        $this->actingAs($relawan)
            ->patch(route('donation-claims.confirm-pickup', $cancelledClaim))
            ->assertRedirect(route('donation-claims.show', $cancelledClaim))
            ->assertSessionHas('error', 'Klaim donasi yang telah dibatalkan tidak dapat dikonfirmasi pengambilannya.');

        $this->assertSame('cancelled', $cancelledClaim->fresh()->status);
        $this->assertNull($cancelledClaim->fresh()->picked_up_at);

        foreach (['distributed', 'completed'] as $status) {
            $claim = DonationClaim::factory()->{$status}()->create([
                'user_id' => $relawan->id,
            ]);
            $claim->refresh();
            $originalPickedUpAt = $claim->picked_up_at;

            $this->actingAs($relawan)
                ->patch(route('donation-claims.confirm-pickup', $claim))
                ->assertRedirect(route('donation-claims.show', $claim))
                ->assertSessionHas('error', 'Pengambilan donasi ini sudah pernah dikonfirmasi sebelumnya.');

            $claim->refresh();
            $this->assertSame($status, $claim->status);
            $this->assertTrue($claim->picked_up_at->equalTo($originalPickedUpAt));
        }
    }

    public function test_confirm_pickup_returns_404_for_missing_claim(): void
    {
        $relawan = User::factory()->create(['role' => 'relawan']);

        $this->actingAs($relawan)
            ->patch('/donation-claims/999999/confirm-pickup')
            ->assertNotFound();
    }
}

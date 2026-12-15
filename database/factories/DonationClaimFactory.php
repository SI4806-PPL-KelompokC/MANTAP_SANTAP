<?php

namespace Database\Factories;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationClaim>
 */
class DonationClaimFactory extends Factory
{
    protected $model = DonationClaim::class;

    public function definition(): array
    {
        return [
            'food_listing_id' => FoodListing::factory()->approved()->state(['mechanism' => 'donation']),
            'user_id' => User::factory()->state(['role' => 'relawan']),
            'quantity' => fake()->numberBetween(1, 5),
            'status' => 'claimed',
            'pickup_notes' => null,
            'distribution_notes' => null,
            'proof_photo' => null,
            'claimed_at' => now(),
            'picked_up_at' => null,
            'distributed_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Claim yang sudah di-pickup.
     */
    public function pickedUp(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'picked_up',
            'picked_up_at' => now(),
        ]);
    }

    /**
     * Claim yang sudah didistribusikan.
     */
    public function distributed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'distributed',
            'picked_up_at' => now()->subHour(),
            'distributed_at' => now(),
            'distribution_notes' => 'Makanan telah disalurkan kepada penerima manfaat di sekitar lokasi.',
            'proof_photo' => 'donation-proofs/test-proof.jpg',
        ]);
    }

    /**
     * Claim yang sudah selesai (completed).
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'picked_up_at' => now()->subHours(2),
            'distributed_at' => now()->subHour(),
            'completed_at' => now(),
            'proof_photo' => 'proof/test-proof.jpg',
        ]);
    }

    /**
     * Claim yang dibatalkan.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}


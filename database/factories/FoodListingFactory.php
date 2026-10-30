<?php

namespace Database\Factories;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FoodListing>
 */
class FoodListingFactory extends Factory
{
    protected $model = FoodListing::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'vendor']),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'category' => fake()->randomElement(['Makanan Berat', 'Roti & Kue', 'Minuman']),
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'pickup_location' => fake()->address(),
            'pickup_time_start' => '10:00',
            'pickup_time_end' => '14:00',
            'expiry_date' => now()->addDays(1)->format('Y-m-d'),
            'price' => null,
            'discount_percentage' => null,
            'photo' => null,
            'mechanism' => 'donation',
            'approval_status' => 'pending',
            'status' => 'pending',
        ];
    }

    public function specialDiscount(): static
    {
        return $this->state(fn (array $attributes) => [
            'mechanism' => 'special_discount',
            'price' => 15000.00,
            'discount_percentage' => 50,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'approval_status' => 'approved',
            'status' => 'active',
        ]);
    }
}

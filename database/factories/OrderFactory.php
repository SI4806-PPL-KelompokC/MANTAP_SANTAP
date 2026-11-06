<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_code' => Order::generateOrderCode(),
            'user_id' => User::factory()->state(['role' => 'customer']),
            'vendor_id' => User::factory()->state(['role' => 'vendor']),
            'total_price' => 30000.00,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'pickup',
            'notes' => fake()->optional()->sentence(),
        ];
    }
}


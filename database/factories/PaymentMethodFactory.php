<?php

namespace Database\Factories;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        return [
            'vendor_id' => User::factory()->state(['role' => 'vendor']),
            'type' => PaymentMethod::TYPE_TRANSFER,
            'account_name' => fake()->name(),
            'bank_name' => 'BCA',
            'account_number' => (string) fake()->numerify('##########'),
            'qris_image' => null,
            'instructions' => null,
            'is_active' => true,
        ];
    }

    public function qris(): static
    {
        return $this->state(fn () => [
            'type' => PaymentMethod::TYPE_QRIS,
            'bank_name' => null,
            'account_number' => null,
            'qris_image' => 'payment-methods/sample-qris.png',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

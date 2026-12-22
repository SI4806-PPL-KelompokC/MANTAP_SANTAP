<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Pbi26DeliveryRateTest extends TestCase
{
    use RefreshDatabase;

    public static function validDeliveryRates(): array
    {
        return [
            'minimum rate' => [1000],
            'minimum increment' => [1500],
            'normal rate' => [3000],
            'high valid rate' => [9500],
            'maximum rate' => [10000],
        ];
    }

    #[DataProvider('validDeliveryRates')]
    public function test_vendor_can_save_valid_delivery_rates(int $rate): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)->patch('/profile', [
            'name' => $vendor->name,
            'vendor_name' => 'Vendor Santap',
            'vendor_address' => 'Jalan Usaha 1',
            'offers_delivery' => 1,
            'delivery_rate_per_km' => $rate,
        ])->assertRedirect('/profile')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('vendor_profiles', [
            'user_id' => $vendor->id,
            'offers_delivery' => 1,
            'delivery_rate_per_km' => $rate,
        ]);
    }

    public static function invalidDeliveryRates(): array
    {
        return [
            'below minimum' => [500],
            'above maximum' => [10500],
            'not increment 1' => [1200],
            'not increment 2' => [3250],
        ];
    }

    #[DataProvider('invalidDeliveryRates')]
    public function test_vendor_cannot_save_invalid_delivery_rates(int $rate): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)->from('/profile/edit')->patch('/profile', [
            'name' => $vendor->name,
            'offers_delivery' => 1,
            'delivery_rate_per_km' => $rate,
        ])->assertRedirect('/profile/edit')
            ->assertSessionHasErrors('delivery_rate_per_km');

        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_vendor_must_enter_delivery_rate_when_delivery_is_enabled(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)->from('/profile/edit')->patch('/profile', [
            'name' => $vendor->name,
            'offers_delivery' => 1,
        ])->assertRedirect('/profile/edit')
            ->assertSessionHasErrors('delivery_rate_per_km');

        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_non_vendor_cannot_submit_delivery_rate(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->patch('/profile', [
            'name' => $customer->name,
            'delivery_rate_per_km' => 3000,
        ])->assertSessionHasErrors('delivery_rate_per_km');

        $this->assertDatabaseCount('vendor_profiles', 0);
    }
}

<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi26DeliveryFeeEstimateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{vendor: User, customer: User, listing: FoodListing, order: Order, item: OrderItem}
     */
    private function createOrderFixture(
        array $orderOverrides = [],
        array $listingOverrides = [],
        int $orderedQty = 3
    ): array {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Vendor Rasa',
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Customer Uji',
        ]);

        $listing = FoodListing::factory()
            ->specialDiscount()
            ->approved()
            ->create(array_merge([
                'user_id' => $vendor->id,
                'name' => 'Paket Roti Sore',
                'price' => 15000.00,
                'initial_quantity' => 10,
                'available_quantity' => 10 - $orderedQty,
            ], $listingOverrides));

        $order = Order::factory()->create(array_merge([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'total_price' => 15000.00 * $orderedQty,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'pickup',
        ], $orderOverrides));

        $item = OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => $orderedQty,
            'price' => 15000.00,
            'subtotal' => 15000.00 * $orderedQty,
        ]);

        return compact('vendor', 'customer', 'listing', 'order', 'item');
    }

    /**
     * Membuat pesanan delivery beserta profil dan tarif vendor.
     */
    private function createDeliveryOrderFixture(
        int $rate = 3000,
        int $orderedQty = 3
    ): array {
        $fixture = $this->createOrderFixture([
            'pickup_method' => 'delivery',
            'delivery_fee_status' => 'pending',
            'delivery_address' => 'Jl. Testing No. 10, Bandung',
        ], [], $orderedQty);

        $fixture['vendor']->vendorProfile()->create([
            'vendor_name' => 'Vendor Rasa',
            'vendor_address' => 'Jl. Testing No. 1, Bandung',
            'offers_delivery' => true,
            'delivery_rate_per_km' => $rate,
        ]);

        return $fixture;
    }

    public function test_vendor_cannot_submit_delivery_estimate_above_10_km(): void
    {
        [
            'vendor' => $vendor,
            'order' => $order,
        ] = $this->createDeliveryOrderFixture();

        $response = $this->actingAs($vendor)->patch(
            route('vendor.orders.delivery-estimate', $order),
            ['delivery_distance_km' => 10.01]
        );

        $response->assertSessionHasErrors('delivery_distance_km');

        $freshOrder = $order->fresh();

        $this->assertNull($freshOrder->delivery_distance_km);
        $this->assertNull($freshOrder->delivery_rate_per_km);
        $this->assertNull($freshOrder->delivery_fee);
        $this->assertSame('pending', $freshOrder->delivery_fee_status);
    }

    public function test_vendor_cannot_submit_delivery_estimate_at_zero_or_negative_distance(): void
    {
        [
            'vendor' => $vendor,
            'order' => $order,
        ] = $this->createDeliveryOrderFixture();

        foreach ([0, -1] as $distance) {
            $response = $this->actingAs($vendor)->patch(
                route('vendor.orders.delivery-estimate', $order),
                ['delivery_distance_km' => $distance]
            );

            $response->assertSessionHasErrors('delivery_distance_km');

            $freshOrder = $order->fresh();

            $this->assertNull($freshOrder->delivery_distance_km);
            $this->assertNull($freshOrder->delivery_rate_per_km);
            $this->assertNull($freshOrder->delivery_fee);
            $this->assertSame('pending', $freshOrder->delivery_fee_status);
        }
    }

    public function test_vendor_can_submit_valid_delivery_estimate(): void
    {
        [
            'vendor' => $vendor,
            'order' => $order,
        ] = $this->createDeliveryOrderFixture(3000);

        $response = $this->actingAs($vendor)->patch(
            route('vendor.orders.delivery-estimate', $order),
            ['delivery_distance_km' => 2]
        );

        $response->assertRedirect(route('vendor.orders.show', $order));
        $response->assertSessionHas('success');

        $freshOrder = $order->fresh();

        $this->assertEquals(2, $freshOrder->delivery_distance_km);
        $this->assertEquals(3000, $freshOrder->delivery_rate_per_km);
        $this->assertEquals(6000, $freshOrder->delivery_fee);
        $this->assertSame('awaiting_approval', $freshOrder->delivery_fee_status);
    }

    public function test_system_calculates_delivery_fee_using_distance_times_vendor_rate(): void
    {
        [
            'vendor' => $vendor,
            'order' => $order,
        ] = $this->createDeliveryOrderFixture(3500);

        $response = $this->actingAs($vendor)->patch(
            route('vendor.orders.delivery-estimate', $order),
            ['delivery_distance_km' => 3.25]
        );

        $response->assertRedirect(route('vendor.orders.show', $order));

        $freshOrder = $order->fresh();

        // 3.25 km x Rp3.500 = Rp11.375
        $this->assertEquals(3.25, $freshOrder->delivery_distance_km);
        $this->assertEquals(3500, $freshOrder->delivery_rate_per_km);
        $this->assertEquals(11375, $freshOrder->delivery_fee);
        $this->assertSame('awaiting_approval', $freshOrder->delivery_fee_status);
    }

    public function test_customer_can_approve_delivery_fee_estimate(): void
    {
        [
            'vendor' => $vendor,
            'customer' => $customer,
            'order' => $order,
        ] = $this->createDeliveryOrderFixture(3000);

        // Vendor mengirim estimasi ongkir terlebih dahulu.
        $this->actingAs($vendor)->patch(
            route('vendor.orders.delivery-estimate', $order),
            ['delivery_distance_km' => 5]
        );

        // Customer menyetujui estimasi ongkir.
        $response = $this->actingAs($customer)->patch(
            route('orders.delivery-approve', $order)
        );

        $response->assertRedirect(route('orders.show', $order));
        $response->assertSessionHas('success');

        $freshOrder = $order->fresh();

        $this->assertSame('approved', $freshOrder->delivery_fee_status);
        $this->assertSame('pending', $freshOrder->order_status);
        $this->assertSame('unpaid', $freshOrder->payment_status);
        $this->assertEquals(15000, $freshOrder->delivery_fee);
    }

    public function test_customer_can_reject_delivery_fee_and_order_stock_is_restored(): void
    {
        [
            'vendor' => $vendor,
            'customer' => $customer,
            'listing' => $listing,
            'order' => $order,
        ] = $this->createDeliveryOrderFixture(3000, 3);

        // Stok awal setelah pesanan dibuat adalah 7.
        $this->assertEquals(7, $listing->fresh()->available_quantity);

        // Vendor mengirim estimasi ongkir.
        $this->actingAs($vendor)->patch(
            route('vendor.orders.delivery-estimate', $order),
            ['delivery_distance_km' => 5]
        );

        // Customer menolak estimasi ongkir.
        $response = $this->actingAs($customer)->patch(
            route('orders.delivery-reject', $order)
        );

        $response->assertRedirect(route('orders.show', $order));
        $response->assertSessionHas('success');

        $freshOrder = $order->fresh();

        $this->assertSame('rejected', $freshOrder->delivery_fee_status);
        $this->assertSame('cancelled', $freshOrder->order_status);
        $this->assertSame('unpaid', $freshOrder->payment_status);

        // Stok dikembalikan setelah pesanan dibatalkan.
        $this->assertEquals(10, $listing->fresh()->available_quantity);
    }
}

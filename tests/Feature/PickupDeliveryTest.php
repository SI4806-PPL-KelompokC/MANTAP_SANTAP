<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Pbi25PickupDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public static function pickupInputs(): array
    {
        return [['pickup'], [null], ['omitted']];
    }

    #[DataProvider('pickupInputs')]
    public function test_pickup_order_preserves_stock_price_and_initial_detail(?string $method): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->approved()->specialDiscount()
            ->create([
                'available_quantity' => 5,
                'price' => 12500,
            ]);

        $payload = ['quantity' => 2];

        if ($method !== 'omitted') {
            $payload['pickup_method'] = $method;
        }

        $this->actingAs($customer)
            ->post(route('orders.store', $listing), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $order = Order::sole();

        $this->assertSame('pickup', $order->pickup_method);
        $this->assertSame('25000.00', $order->total_price);
        $this->assertSame(3, $listing->fresh()->available_quantity);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('unpaid', $order->payment_status);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_code);
    }

    public function test_forged_delivery_is_rejected_without_order_or_stock_changes(): void
    {
        $listing = FoodListing::factory()->approved()->specialDiscount()
            ->create(['available_quantity' => 5]);

        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->post(route('orders.store', $listing), [
                'quantity' => 2,
                'pickup_method' => 'delivery',
                'delivery_address' => 'Jl. Contoh No. 10, Bandung',
            ])
            ->assertSessionHasErrors('pickup_method');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(5, $listing->fresh()->available_quantity);
    }

    public function test_customer_can_place_delivery_order_when_vendor_offers_delivery(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->approved()->specialDiscount()
            ->create([
                'available_quantity' => 5,
                'price' => 12500,
            ]);

        $listing->user->vendorProfile()->create([
            'offers_delivery' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.store', $listing), [
                'quantity' => 2,
                'pickup_method' => 'delivery',
                'delivery_address' => 'Jl. Contoh No. 10, Bandung',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $order = Order::sole();

        $this->assertSame('delivery', $order->pickup_method);
        $this->assertSame('25000.00', $order->total_price);
        $this->assertSame(3, $listing->fresh()->available_quantity);
    }

    public function test_create_form_offers_only_pickup_when_vendor_does_not_offer_delivery(): void
    {
        $listing = FoodListing::factory()->approved()->specialDiscount()->create();

        $response = $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->withSession([
                '_old_input' => ['pickup_method' => 'delivery'],
            ])
            ->get(route('orders.create', $listing))
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $this->assertSame(
            1,
            $xpath->query('//select[@name="pickup_method"]/option')->length
        );

        $this->assertSame(
            'pickup',
            $xpath->query('//select[@name="pickup_method"]/option')->item(0)->getAttribute('value')
        );

        $response->assertSeeText('Delivery belum tersedia')
            ->assertDontSee('card-pickup-delivery', false)
            ->assertSee('function updateEstimatedTotal()', false);
    }

    public function test_create_form_offers_delivery_when_vendor_enables_it(): void
    {
        $listing = FoodListing::factory()->approved()->specialDiscount()->create();

        $listing->user->vendorProfile()->create([
            'offers_delivery' => true,
        ]);

        $response = $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get(route('orders.create', $listing))
            ->assertOk();

        $xpath = $this->xpath($response->getContent());

        $this->assertSame(
            2,
            $xpath->query('//select[@name="pickup_method"]/option')->length
        );

        $this->assertSame(
            'pickup',
            $xpath->query('//select[@name="pickup_method"]/option')->item(0)->getAttribute('value')
        );

        $this->assertSame(
            'delivery',
            $xpath->query('//select[@name="pickup_method"]/option')->item(1)->getAttribute('value')
        );
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}

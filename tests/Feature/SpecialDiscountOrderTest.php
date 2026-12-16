<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialDiscountOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_order_creation_page(): void
    {
        $listing = FoodListing::factory()->specialDiscount()->approved()->create();

        $this->get(route('orders.create', $listing))
            ->assertRedirect(route('login'));
    }

    public function test_non_customer_roles_cannot_create_or_store_order(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'available_quantity' => 5,
        ]);

        $this->actingAs($vendor)->get(route('orders.create', $listing))->assertForbidden();
        $this->actingAs($relawan)->get(route('orders.create', $listing))->assertForbidden();

        $this->actingAs($vendor)->post(route('orders.store', $listing), [
            'quantity' => 1,
            'pickup_method' => 'pickup',
        ])->assertForbidden();

        $this->actingAs($relawan)->post(route('orders.store', $listing), [
            'quantity' => 1,
            'pickup_method' => 'pickup',
        ])->assertForbidden();
    }

    public function test_customer_can_view_order_create_page_for_approved_special_discount_listing(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'name' => 'Paket Croissant Sore',
            'price' => 18000.00,
            'available_quantity' => 6,
        ]);

        $response = $this->actingAs($customer)->get(route('orders.create', $listing));

        $response->assertOk();
        $response->assertSee('Pesan Makanan Special Discount');
        $response->assertSee('Paket Croissant Sore');
        $response->assertSee('Stok Tersedia: 6 porsi');
    }

    public function test_customer_can_create_special_discount_order_and_stock_is_decremented_atomically(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Toko Roti Segar']);
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Roti Gandum Surplus',
            'price' => 15000.00,
            'initial_quantity' => 10,
            'available_quantity' => 10,
        ]);

        $response = $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 3,
            'pickup_method' => 'pickup',
            'notes' => 'Ambil pukul 19.30 WIB',
        ]);

        $order = Order::first();
        $this->assertNotNull($order);

        $response->assertRedirect(route('orders.show', $order));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'total_price' => 45000.00,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'pickup',
            'notes' => 'Ambil pukul 19.30 WIB',
        ]);

        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{4}$/', $order->order_code);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => 3,
            'price' => 15000.00,
            'subtotal' => 45000.00,
        ]);

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 7,
        ]);
    }

    public function test_order_fails_when_requested_quantity_exceeds_available_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'initial_quantity' => 5,
            'available_quantity' => 4,
            'price' => 12000.00,
        ]);

        $response = $this->actingAs($customer)
            ->from(route('orders.create', $listing))
            ->post(route('orders.store', $listing), [
                'quantity' => 5,
                'pickup_method' => 'pickup',
            ]);

        $response->assertRedirect(route('orders.create', $listing));
        $response->assertSessionHasErrors(['quantity']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 4,
        ]);
    }

    public function test_order_fails_when_listing_is_not_approved_or_not_special_discount(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $unapprovedListing = FoodListing::factory()->specialDiscount()->create([
            'approval_status' => 'pending',
            'status' => 'pending',
            'available_quantity' => 5,
        ]);

        $donationListing = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'available_quantity' => 5,
        ]);

        $this->actingAs($customer)->get(route('orders.create', $unapprovedListing))->assertNotFound();
        $this->actingAs($customer)->get(route('orders.create', $donationListing))->assertNotFound();

        $this->actingAs($customer)
            ->post(route('orders.store', $unapprovedListing), [
                'quantity' => 1,
                'pickup_method' => 'pickup',
            ])
            ->assertSessionHasErrors(['quantity']);

        $this->actingAs($customer)
            ->post(route('orders.store', $donationListing), [
                'quantity' => 1,
                'pickup_method' => 'pickup',
            ])
            ->assertSessionHasErrors(['quantity']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_can_view_own_order_details_and_initial_status(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Bakery Nusantara']);
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Donat Kentang',
            'price' => 20000.00,
            'available_quantity' => 5,
        ]);

        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 2,
            'pickup_method' => 'pickup',
            'notes' => 'Tolong dipisah sausnya',
        ]);

        $order = Order::firstOrFail();

        $response = $this->actingAs($customer)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertSee($order->order_code);
        $response->assertSee('Menunggu Konfirmasi');
        $response->assertSee('Belum Dibayar');
        $response->assertSee('Paket Donat Kentang');
        $response->assertSee('2 porsi');
        $response->assertSee('Rp 40.000');
        $response->assertSee('Bakery Nusantara');
        $response->assertSee('Tolong dipisah sausnya');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $owner->id,
        ]);

        $this->actingAs($otherCustomer)
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }
}

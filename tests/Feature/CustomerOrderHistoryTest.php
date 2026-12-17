<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_customer_order_history(): void
    {
        $this->get(route('orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_only_customers_can_access_customer_order_history(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($vendor)->get(route('orders.index'))->assertForbidden();
        $this->actingAs($relawan)->get(route('orders.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('orders.index'))->assertForbidden();
    }

    public function test_customer_sees_only_own_orders_in_latest_order_with_status_filter(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $ownPending = $this->createOrder($customer, 'Paket Pending', 'pending');
        $ownCancelled = $this->createOrder($customer, 'Paket Dibatalkan', 'cancelled');
        $otherOrder = $this->createOrder($otherCustomer, 'Pesanan Customer Lain', 'completed');

        $response = $this->actingAs($customer)->get(route('orders.index'));

        $response->assertOk()
            ->assertSee($ownCancelled->order_code)
            ->assertSee('Paket Dibatalkan')
            ->assertSee($ownPending->order_code)
            ->assertDontSee($otherOrder->order_code)
            ->assertDontSee('Pesanan Customer Lain');

        $filtered = $this->actingAs($customer)->get(route('orders.index', ['status' => 'cancelled']));

        $filtered->assertOk()
            ->assertSee($ownCancelled->order_code)
            ->assertSee('Dibatalkan')
            ->assertDontSee($ownPending->order_code)
            ->assertDontSee($otherOrder->order_code);
    }

    public function test_customer_order_history_rejects_unknown_status_filter(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('orders.index', ['status' => 'not-a-status']))
            ->assertSessionHasErrors('status');
    }

    public function test_customer_sees_informative_empty_order_history(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Belum ada riwayat pesanan')
            ->assertSee('Jelajahi Special Discount');
    }

    public function test_history_uses_transaction_snapshots_after_listing_and_vendor_are_updated(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Vendor Lama',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Makanan Lama',
            'pickup_location' => 'Lokasi Lama',
            'pickup_time_start' => '10:00',
            'pickup_time_end' => '12:00',
            'price' => 15000,
            'available_quantity' => 4,
        ]);

        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 1,
            'pickup_method' => 'pickup',
        ])->assertSessionHas('success');

        $listing->update([
            'name' => 'Makanan Baru',
            'pickup_location' => 'Lokasi Baru',
            'pickup_time_start' => '14:00',
            'pickup_time_end' => '16:00',
        ]);
        $vendor->update(['name' => 'Vendor Baru']);

        $order = Order::query()->where('user_id', $customer->id)->sole();
        $this->actingAs($customer)->get(route('orders.index'))
            ->assertSee('Makanan Lama')
            ->assertDontSee('Makanan Baru');
        $this->actingAs($customer)->get(route('orders.show', $order))
            ->assertSee('Makanan Lama')
            ->assertSee('Lokasi Lama')
            ->assertSee('Vendor Lama')
            ->assertDontSee('Makanan Baru')
            ->assertDontSee('Lokasi Baru')
            ->assertDontSee('Vendor Baru');
    }

    private function createOrder(User $customer, string $foodName, string $status): Order
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => $foodName,
            'pickup_location' => 'Lokasi ' . $foodName,
        ]);
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => $status,
            'created_at' => now()->subMinutes($status === 'cancelled' ? 1 : 2),
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => 2,
            'price' => 15000,
            'subtotal' => 30000,
        ]);

        return $order;
    }
}

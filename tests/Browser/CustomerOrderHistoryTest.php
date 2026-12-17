<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CustomerOrderHistoryTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_customer_can_navigate_filter_and_open_order_history(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Vendor Riwayat',
        ]);
        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Customer Riwayat',
            'email' => 'customer-history@example.test',
        ]);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket History Dusk',
            'price' => 20000,
            'pickup_location' => 'Lokasi History Dusk',
        ]);
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'cancelled',
            'vendor_name_snapshot' => $vendor->name,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => $listing->name,
            'pickup_location_snapshot' => $listing->pickup_location,
            'pickup_time_start_snapshot' => $listing->pickup_time_start,
            'pickup_time_end_snapshot' => $listing->pickup_time_end,
            'quantity' => 1,
            'price' => 20000,
            'subtotal' => 20000,
        ]);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@customer-orders-link')
                ->waitForLocation('/orders')
                ->assertSee('Riwayat Pesanan')
                ->assertSee($order->order_code)
                ->assertSee('Dibatalkan')
                ->select('@order-status-filter', 'cancelled')
                ->click('@apply-order-filter')
                ->waitForLocation('/orders')
                ->assertQueryStringHas('status', 'cancelled')
                ->assertSee($order->order_code)
                ->click('@view-order-' . $order->id)
                ->waitForLocation('/orders/' . $order->id)
                ->assertSeeIn('@order-code', $order->order_code)
                ->click('@back-to-order-history')
                ->waitForLocation('/orders');
        });
    }
}

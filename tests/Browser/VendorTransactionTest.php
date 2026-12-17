<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class VendorTransactionTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_vendor_can_filter_and_open_owned_transaction_history(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'email' => 'vendor-transactions@example.test',
            'name' => 'Vendor Transactions',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Makanan Transaksi Dusk',
            'price' => 18000,
            'pickup_location' => 'Lokasi Transaksi Dusk',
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
            'quantity' => 1,
            'price' => 18000,
            'subtotal' => 18000,
        ]);
        $claim = DonationClaim::factory()->create([
            'food_listing_id' => FoodListing::factory()->for($vendor)->approved()->create([
                'name' => 'Donasi Transaksi Dusk',
            ])->id,
            'status' => 'distributed',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order, $claim) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $vendor->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@vendor-transactions-link')
                ->waitForLocation('/vendor/transactions')
                ->assertSee('Riwayat Transaksi')
                ->assertSee($order->order_code)
                ->assertSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT))
                ->select('@transaction-type-filter', 'order')
                ->select('@transaction-status-filter', 'cancelled')
                ->click('@apply-transaction-filter')
                ->waitForLocation('/vendor/transactions')
                ->assertQueryStringHas('type', 'order')
                ->assertQueryStringHas('status', 'cancelled')
                ->assertSee($order->order_code)
                ->assertDontSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT))
                ->click('@view-vendor-transaction-order-' . $order->id)
                ->waitForLocation('/vendor/transactions/order/' . $order->id)
                ->assertSeeIn('@vendor-order-code', $order->order_code)
                ->assertSee('Makanan Transaksi Dusk')
                ->click('@back-to-vendor-transactions')
                ->waitForLocation('/vendor/transactions');
        });
    }
}

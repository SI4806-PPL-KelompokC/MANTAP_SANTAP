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

class TransactionMonitoringTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_can_filter_and_open_transaction_monitoring(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin-monitoring@example.test',
        ]);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Monitoring Dusk']);
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Makanan Monitoring Dusk',
            'price' => 18000,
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
            'quantity' => 1,
            'price' => 18000,
            'subtotal' => 18000,
        ]);
        $claimListing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Donasi Monitoring Dusk',
        ]);
        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $claimListing->id,
            'user_id' => User::factory()->create(['role' => 'relawan'])->id,
            'status' => 'distributed',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $order, $claim) {
            $claimReference = '#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT);
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $admin->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@admin-transactions-link')
                ->waitForLocation('/admin/transactions')
                ->assertSee('Monitoring Transaksi & Donasi')
                ->assertSee($order->order_code)
                ->assertSee($claimReference)
                ->select('@admin-transaction-type-filter', 'order')
                ->select('@admin-transaction-status-filter', 'cancelled')
                ->click('@apply-admin-transaction-filter')
                ->waitForLocation('/admin/transactions')
                ->assertQueryStringHas('type', 'order')
                ->assertQueryStringHas('status', 'cancelled')
                ->assertSee($order->order_code)
                ->assertDontSee($claimReference)
                ->click('@view-admin-transaction-order-' . $order->id)
                ->waitForLocation('/admin/transactions/order/' . $order->id)
                ->assertSeeIn('@admin-order-code', $order->order_code)
                ->assertSee('Makanan Monitoring Dusk')
                ->click('@back-to-admin-transactions')
                ->waitForLocation('/admin/transactions');
        });
    }
}

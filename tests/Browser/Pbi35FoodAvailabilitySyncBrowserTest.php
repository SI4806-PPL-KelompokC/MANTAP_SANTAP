<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi35FoodAvailabilitySyncBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_special_discount_out_of_stock_and_order_completion_syncs_vendor_and_customer_ui(): void
    {
        $vendor = User::factory()->create([
            'name' => 'Vendor Sinkron PBI35',
            'email' => 'pbi35-vendor@example.test',
            'role' => 'vendor',
        ]);

        $customer = User::factory()->create([
            'name' => 'Customer Sinkron PBI35',
            'email' => 'pbi35-customer@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Roti PBI-35',
            'category' => 'Roti & Kue',
            'initial_quantity' => 3,
            'available_quantity' => 3,
            'price' => 20000.00,
            'expiry_date' => now()->addDay()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $customer, $listing) {
            // 1. Customer memesan seluruh stok (3/3) dan memverifikasi UI stok habis.
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/create/' . $listing->id)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 3 porsi')
                ->clear('@quantity-input')
                ->type('@quantity-input', '3')
                ->click('@submit-order-button')
                ->waitFor('@order-code', 10)
                ->visit('/orders/create/' . $listing->id)
                ->assertVisible('@stock-exhausted-alert')
                ->assertSeeIn('@stock-exhausted-alert', 'Stok Habis')
                ->assertDisabled('@quantity-input')
                ->assertDisabled('@submit-order-button')
                ->screenshot('pbi35-customer-stock-exhausted-alert-desktop')
                ->visit('/special-discounts')
                ->assertDontSee('Paket Roti PBI-35')
                ->visit('/orders/catalog')
                ->assertDontSee('Paket Roti PBI-35')
                ->click('@account-menu-toggle')
                ->waitFor('@logout', 5)
                ->click('@logout')
                ->waitForLocation('/login');

            $order = Order::query()
                ->where('user_id', $customer->id)
                ->where('vendor_id', $vendor->id)
                ->sole();

            // 2. Vendor melihat badge 'Stok Habis', lalu mengonfirmasi dan menyelesaikan pesanan.
            $browser->type('email', $vendor->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/food-listings')
                ->assertSeeIn('@status-out-of-stock-' . $listing->id, 'Stok Habis')
                ->visit('/vendor/special-discounts')
                ->assertSeeIn('@discount-out-of-stock-' . $listing->id, 'Stok Habis')
                ->visit('/vendor/orders/' . $order->id)
                ->click('@confirm-order-button')
                ->waitForText('Dikonfirmasi', 10);

            // Simulasikan verifikasi pembayaran Vendor (PBI-24) sebelum menyelesaikan order.
            Order::query()->whereKey($order->id)->update(['payment_status' => 'paid']);

            $browser->visit('/vendor/orders/' . $order->id)
                ->click('@complete-order-button')
                ->waitFor('@order-completed-notice', 10)
                ->visit('/food-listings')
                ->assertSee('Paket Roti PBI-35')
                ->assertSee('Selesai')
                ->assertMissing('@status-out-of-stock-' . $listing->id)
                ->visit('/vendor/special-discounts')
                ->assertSee('Paket Roti PBI-35')
                ->assertSee('Selesai')
                ->assertMissing('@discount-out-of-stock-' . $listing->id)
                ->screenshot('pbi35-vendor-listing-completed-desktop');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);
    }

    public function test_donation_claim_exhausting_stock_updates_relawan_and_vendor_availability_ui(): void
    {
        $vendor = User::factory()->create([
            'name' => 'Vendor Donasi PBI35',
            'email' => 'pbi35-vendor-donasi@example.test',
            'role' => 'vendor',
        ]);

        $relawan = User::factory()->create([
            'name' => 'Relawan PBI35',
            'email' => 'pbi35-relawan@example.test',
            'role' => 'relawan',
        ]);

        $listing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'donation',
            'name' => 'Paket Donasi PBI-35',
            'initial_quantity' => 2,
            'available_quantity' => 2,
            'status' => 'active',
            'expiry_date' => now()->addDay()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $relawan, $listing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $relawan->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/donations/' . $listing->id)
                ->clear('@input-quantity')
                ->type('@input-quantity', '2')
                ->click('@submit-claim')
                ->waitForText('Donasi berhasil diklaim', 10)
                ->visit('/donations')
                ->assertDontSee('Paket Donasi PBI-35')
                ->click('@account-menu-toggle')
                ->waitFor('@logout', 5)
                ->click('@logout')
                ->waitForLocation('/login')
                ->type('email', $vendor->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/donations')
                ->assertSee('Paket Donasi PBI-35')
                ->assertSee('Stok habis')
                ->screenshot('pbi35-donation-exhausted-vendor-desktop');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);
    }
}

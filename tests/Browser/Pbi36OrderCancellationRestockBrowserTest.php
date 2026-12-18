<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi36OrderCancellationRestockBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_vendor_cancelling_exhausted_order_restores_stock_and_allows_another_customer_to_reorder(): void
    {
        $vendor = User::factory()->create([
            'name' => 'Vendor Restock PBI36',
            'email' => 'pbi36-vendor@example.test',
            'role' => 'vendor',
        ]);

        $customerA = User::factory()->create([
            'name' => 'Customer A PBI36',
            'email' => 'pbi36-customer-a@example.test',
            'role' => 'customer',
        ]);

        $customerB = User::factory()->create([
            'name' => 'Customer B PBI36',
            'email' => 'pbi36-customer-b@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Roti Restock PBI-36',
            'category' => 'Roti & Kue',
            'initial_quantity' => 3,
            'available_quantity' => 3,
            'price' => 20000.00,
            'expiry_date' => now()->addDay()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $customerA, $customerB, $listing) {
            // 1. Customer A memesan seluruh stok (3/3) -> katalog menyembunyikan listing dan form menampilkan alert Stok Habis.
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customerA->email)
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
                ->visit('/orders/catalog')
                ->assertDontSee('Paket Roti Restock PBI-36')
                ->click('@account-menu-toggle')
                ->waitFor('@logout', 5)
                ->click('@logout')
                ->waitForLocation('/login');

            $orderA = Order::query()
                ->where('user_id', $customerA->id)
                ->where('vendor_id', $vendor->id)
                ->sole();

            // 2. Vendor melihat badge 'Stok Habis', lalu membatalkan pesanan melalui modal konfirmasi.
            $browser->type('email', $vendor->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/food-listings')
                ->assertSeeIn('@status-out-of-stock-' . $listing->id, 'Stok Habis')
                ->visit('/vendor/special-discounts')
                ->assertSeeIn('@discount-out-of-stock-' . $listing->id, 'Stok Habis')
                ->visit('/vendor/orders/' . $orderA->id)
                ->click('@cancel-order-button')
                ->waitFor('@confirm-cancel-order-button', 5)
                ->click('@confirm-cancel-order-button')
                ->waitFor('@order-cancelled-notice', 10)
                ->assertSeeIn('@vendor-order-status', 'Dibatalkan')
                ->visit('/food-listings')
                ->assertMissing('@status-out-of-stock-' . $listing->id)
                ->visit('/vendor/special-discounts')
                ->assertMissing('@discount-out-of-stock-' . $listing->id)
                ->screenshot('pbi36-vendor-cancelled-restocked-desktop')
                ->click('@account-menu-toggle')
                ->waitFor('@logout', 5)
                ->click('@logout')
                ->waitForLocation('/login');

            // 3. Customer A melihat status pesanannya menjadi Dibatalkan.
            $browser->type('email', $customerA->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/' . $orderA->id)
                ->assertSeeIn('@order-status', 'Dibatalkan')
                ->click('@account-menu-toggle')
                ->waitFor('@logout', 5)
                ->click('@logout')
                ->waitForLocation('/login');

            // 4. Customer B melihat makanan muncul kembali di katalog dan berhasil membuat pesanan baru (2/3).
            $browser->type('email', $customerB->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/catalog')
                ->assertSeeIn('@catalog-card-' . $listing->id, 'Sisa 3 porsi')
                ->visit('/special-discounts')
                ->assertSee('Paket Roti Restock PBI-36')
                ->visit('/orders/create/' . $listing->id)
                ->assertMissing('@stock-exhausted-alert')
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 3 porsi')
                ->clear('@quantity-input')
                ->type('@quantity-input', '2')
                ->click('@submit-order-button')
                ->waitFor('@order-code', 10)
                ->assertSeeIn('@item-quantity', '2 porsi')
                ->screenshot('pbi36-customer-reorder-after-restock-desktop');
        });

        $this->assertDatabaseHas('orders', [
            'user_id' => $customerA->id,
            'order_status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $customerB->id,
            'order_status' => 'pending',
        ]);

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 1,
            'status' => 'active',
        ]);
    }
}

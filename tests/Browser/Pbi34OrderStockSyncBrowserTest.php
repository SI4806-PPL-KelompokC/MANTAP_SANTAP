<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi34OrderStockSyncBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_customer_sees_updated_remaining_stock_across_catalog_and_order_form_after_ordering(): void
    {
        $vendor = User::factory()->create([
            'name' => 'Bakery Sinkron Stok',
            'email' => 'pbi34-vendor-sync@example.test',
            'role' => 'vendor',
        ]);

        $customer = User::factory()->create([
            'name' => 'Customer Sinkron',
            'email' => 'pbi34-customer-sync@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Roti Sinkronisasi',
            'category' => 'Roti & Kue',
            'initial_quantity' => 6,
            'available_quantity' => 6,
            'price' => 20000.00,
            'expiry_date' => now()->addDay()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($customer, $listing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/catalog')
                ->assertSeeIn('@catalog-card-' . $listing->id, 'Sisa 6 porsi')
                ->click('@order-now-' . $listing->id)
                ->waitForLocation('/orders/create/' . $listing->id)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 6 porsi')
                ->clear('@quantity-input')
                ->type('@quantity-input', '2')
                ->click('@submit-order-button')
                ->waitFor('@order-code', 10)
                ->assertSeeIn('@item-quantity', '2 porsi')
                ->visit('/orders/catalog')
                ->assertSeeIn('@catalog-card-' . $listing->id, 'Sisa 4 porsi')
                ->visit('/orders/create/' . $listing->id)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 4 porsi')
                ->screenshot('pbi34-customer-stock-sync-desktop');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 4,
            'status' => 'active',
        ]);
    }

    public function test_ordering_exact_remaining_stock_removes_listing_from_catalog_and_disables_submit(): void
    {
        $customer = User::factory()->create([
            'email' => 'pbi34-customer-exact@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'name' => 'Paket Bento Terakhir',
            'initial_quantity' => 2,
            'available_quantity' => 2,
            'price' => 18000.00,
            'expiry_date' => now()->addDay()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($customer, $listing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/create/' . $listing->id)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 2 porsi')
                ->clear('@quantity-input')
                ->type('@quantity-input', '2')
                ->click('@submit-order-button')
                ->waitFor('@order-code', 10)
                ->assertSeeIn('@item-quantity', '2 porsi')
                ->visit('/orders/catalog')
                ->assertMissing('@catalog-card-' . $listing->id)
                ->assertDontSee('Paket Bento Terakhir')
                ->visit('/orders/create/' . $listing->id)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 0 porsi')
                ->assertDisabled('@submit-order-button')
                ->screenshot('pbi34-customer-stock-exhausted-desktop');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 0,
            'status' => 'active',
        ]);
    }

    public function test_stale_stock_change_before_submit_is_rejected_with_actual_remaining_stock_in_browser(): void
    {
        $customer = User::factory()->create([
            'email' => 'pbi34-customer-stale@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'name' => 'Paket Pastry Cepat Habis',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 22000.00,
            'expiry_date' => now()->addDay()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($customer, $listing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/create/' . $listing->id)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 5 porsi')
                ->clear('@quantity-input')
                ->type('@quantity-input', '4');

            // Simulasikan stok berkurang karena pesanan pihak lain tepat sebelum tombol submit ditekan.
            FoodListing::query()->whereKey($listing->id)->update(['available_quantity' => 2]);

            $browser->click('@submit-order-button')
                ->waitForLocation('/orders/create/' . $listing->id)
                ->assertVisible('@validation-errors')
                ->assertSeeIn('@quantity-error', 'Stok makanan tidak mencukupi. Sisa stok tersedia: 2 porsi.')
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 2 porsi')
                ->screenshot('pbi34-customer-stale-stock-rejected-desktop');
        });

        $this->assertSame(0, Order::count());
        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 2,
        ]);
    }
}

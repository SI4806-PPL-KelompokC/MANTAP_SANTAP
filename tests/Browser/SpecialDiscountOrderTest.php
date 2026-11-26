<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SpecialDiscountOrderTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_customer_can_order_special_discount_food_and_view_initial_order_details(): void
    {
        $vendor = User::factory()->create([
            'name' => 'Rasa Nyaman Bakery',
            'email' => 'vendor-bakery@example.test',
            'role' => 'vendor',
            'phone_number' => '081298765432',
        ]);

        $customer = User::factory()->create([
            'name' => 'Ratna Maharani',
            'email' => 'ratna-customer@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Artisan Sourdough & Croissant Box',
            'description' => 'Paket roti sourdough segar layak konsumsi.',
            'category' => 'Roti & Kue',
            'initial_quantity' => 8,
            'available_quantity' => 8,
            'price' => 25000.00,
            'discount_percentage' => 50,
            'pickup_location' => 'Jl. Senopati No. 42, Jakarta Selatan',
            'pickup_time_start' => '19:30',
            'pickup_time_end' => '21:00',
        ]);

        $this->browse(function (Browser $browser) use ($customer, $listing, $vendor) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/create/' . $listing->id)
                ->assertSeeIn('@order-create-heading', 'Pesan Makanan Special Discount')
                ->assertSeeIn('@food-name', $listing->name)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 8 porsi')
                ->clear('@quantity-input')
                ->type('@quantity-input', '3')
                ->select('@pickup-method-select', 'pickup')
                ->type('@notes-input', 'Saya ambil tepat pukul 20.00 WIB')
                ->click('@submit-order-button')
                // The detail page is rendered only after the order transaction commits.
                ->waitFor('@order-code', 10);

            $order = Order::query()
                ->where('user_id', $customer->id)
                ->where('vendor_id', $vendor->id)
                ->sole();

            $browser->waitForLocation('/orders/' . $order->id)
                ->assertSeeIn('@order-code', $order->order_code)
                ->assertSeeIn('@order-status', 'Menunggu Konfirmasi')
                ->assertSeeIn('@payment-status', 'Belum Dibayar')
                ->assertSeeIn('@item-name', $listing->name)
                ->assertSeeIn('@item-quantity', '3 porsi')
                ->assertSeeIn('@order-total-price', 'Rp 75.000')
                ->assertSeeIn('@vendor-name', $vendor->name)
                ->assertSeeIn('@order-notes', 'Saya ambil tepat pukul 20.00 WIB')
                ->screenshot('pbi19-21-order-detail-desktop');
        });

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 5,
        ]);
    }

    public function test_customer_cannot_order_quantity_exceeding_available_stock(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer-stock@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'name' => 'Nasi Bento Ayam Teriyaki',
            'initial_quantity' => 4,
            'available_quantity' => 3,
            'price' => 18000.00,
        ]);

        $this->browse(function (Browser $browser) use ($customer, $listing) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $customer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/create/' . $listing->id)
                ->assertSeeIn('@available-stock', 'Stok Tersedia: 3 porsi')
                ->clear('@quantity-input')
                ->type('@quantity-input', '5')
                ->click('@submit-order-button')
                ->waitForLocation('/orders/create/' . $listing->id)
                ->assertVisible('@validation-errors')
                ->assertSeeIn('@quantity-error', 'Stok makanan tidak mencukupi. Sisa stok tersedia: 3 porsi.')
                ->screenshot('pbi20-order-exceeds-stock');
        });

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 3,
        ]);
    }

    public function test_customer_cannot_view_another_customers_order_in_browser(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner-customer@example.test',
            'role' => 'customer',
        ]);

        $otherCustomer = User::factory()->create([
            'email' => 'other-customer@example.test',
            'role' => 'customer',
        ]);

        $order = Order::factory()->create([
            'user_id' => $owner->id,
        ]);

        $this->browse(function (Browser $browser) use ($otherCustomer, $order) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('email', $otherCustomer->email)
                ->type('password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/orders/' . $order->id)
                ->assertDontSee($order->order_code)
                ->assertSee('403');
        });
    }
}


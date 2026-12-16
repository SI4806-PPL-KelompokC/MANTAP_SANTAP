<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class VendorOrderTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_vendor_can_view_confirm_and_complete_paid_order_in_browser(): void
    {
        $vendor = User::factory()->create([
            'name' => 'Bakery Harmoni',
            'email' => 'vendor-orders@example.test',
            'role' => 'vendor',
        ]);

        $customer = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'customer-orders@example.test',
            'role' => 'customer',
            'phone_number' => '081234567890',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Pastry Sore',
            'price' => 20000.00,
            'initial_quantity' => 8,
            'available_quantity' => 6,
        ]);

        $order = Order::factory()->create([
            'order_code' => 'ORD-20261208-DUSK',
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'total_price' => 40000.00,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'pickup',
            'notes' => 'Ambil pukul 19.00 WIB',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => 2,
            'price' => 20000.00,
            'subtotal' => 40000.00,
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order, $customer) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@vendor-orders-link')
                ->waitForLocation('/vendor/orders')
                ->assertSeeIn('@vendor-orders-heading', 'Pesanan Masuk')
                ->assertSee($order->order_code)
                ->assertSee($customer->name)
                ->click('@view-order-' . $order->id)
                ->waitForLocation('/vendor/orders/' . $order->id)
                ->assertSeeIn('@vendor-order-code', $order->order_code)
                ->assertSeeIn('@vendor-order-status', 'Menunggu Konfirmasi')
                ->click('@confirm-order-button')
                ->waitForText('Pesanan berhasil dikonfirmasi.')
                ->assertSeeIn('@vendor-order-status', 'Dikonfirmasi')
                ->assertVisible('@awaiting-payment-notice')
                ->assertMissing('@complete-order-button')
                ->assertPresent('@cancel-order-button')
                ->screenshot('pbi31-32-vendor-order-confirmed');

            // Simulasikan pembayaran telah terverifikasi pada fixture (PBI-24 milik Michael).
            $order->update(['payment_status' => 'paid']);

            $browser->refresh()
                ->assertSeeIn('@vendor-payment-status', 'Sudah Dibayar')
                ->assertVisible('@paid-cancellation-notice')
                ->assertMissing('@cancel-order-button')
                ->click('@complete-order-button')
                ->waitForText('Pesanan berhasil ditandai selesai.')
                ->assertSeeIn('@vendor-order-status', 'Selesai')
                ->assertVisible('@order-completed-notice')
                ->screenshot('pbi33-vendor-order-completed');
        });

        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame(6, $listing->fresh()->available_quantity);
    }

    public function test_vendor_can_cancel_unpaid_order_via_modal_and_restore_stock(): void
    {
        $vendor = User::factory()->create([
            'email' => 'vendor-cancel-order@example.test',
            'role' => 'vendor',
        ]);

        $customer = User::factory()->create([
            'email' => 'customer-cancel-order@example.test',
            'role' => 'customer',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Box Kue Kering',
            'price' => 25000.00,
            'initial_quantity' => 5,
            'available_quantity' => 2,
        ]);

        $order = Order::factory()->create([
            'order_code' => 'ORD-20261208-CNCL',
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'total_price' => 75000.00,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'pickup',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => 3,
            'price' => 25000.00,
            'subtotal' => 75000.00,
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/orders/' . $order->id)
                ->click('@cancel-order-button')
                ->waitFor('@confirm-cancel-order-button')
                ->click('@confirm-cancel-order-button')
                ->waitForText('Pesanan berhasil dibatalkan dan stok makanan telah dikembalikan.')
                ->assertSeeIn('@vendor-order-status', 'Dibatalkan')
                ->assertVisible('@order-cancelled-notice')
                ->screenshot('pbi33-vendor-order-cancelled');
        });

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(5, $listing->fresh()->available_quantity);
    }

    public function test_vendor_cannot_access_another_vendors_order_in_browser(): void
    {
        $ownerVendor = User::factory()->create(['role' => 'vendor']);
        $otherVendor = User::factory()->create(['role' => 'vendor']);

        $order = Order::factory()->create([
            'vendor_id' => $ownerVendor->id,
            'order_code' => 'ORD-20261208-PRIV',
        ]);

        $this->browse(function (Browser $browser) use ($otherVendor, $order) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $otherVendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/orders/' . $order->id)
                ->assertDontSee($order->order_code)
                ->assertSee('403');
        });
    }
}

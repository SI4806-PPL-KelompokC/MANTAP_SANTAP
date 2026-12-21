<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi31VendorOrderListBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_vendor_can_view_own_incoming_orders_and_filter_by_status_in_browser(): void
    {
        $vendorA = User::factory()->create([
            'name' => 'Bakery Harmoni',
            'email' => 'pbi31-vendor-a@example.test',
            'role' => 'vendor',
        ]);

        $vendorB = User::factory()->create([
            'name' => 'Warung Lain',
            'email' => 'pbi31-vendor-b@example.test',
            'role' => 'vendor',
        ]);

        $customer = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'pbi31-customer@example.test',
            'role' => 'customer',
            'phone_number' => '081234567890',
        ]);

        $listingA = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendorA->id,
            'name' => 'Paket Croissant Pagi',
            'price' => 15000.00,
        ]);

        $listingB = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendorB->id,
            'name' => 'Menu Vendor Lain',
            'price' => 20000.00,
        ]);

        $pendingOrder = Order::factory()->create([
            'order_code' => 'ORD-20261218-P31A',
            'user_id' => $customer->id,
            'vendor_id' => $vendorA->id,
            'total_price' => 30000.00,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'pickup',
        ]);

        OrderItem::create([
            'order_id' => $pendingOrder->id,
            'food_listing_id' => $listingA->id,
            'food_name_snapshot' => 'Paket Croissant Pagi',
            'pickup_location_snapshot' => 'Jl. Asia Afrika No. 10, Bandung',
            'pickup_time_start_snapshot' => '17:00',
            'pickup_time_end_snapshot' => '19:00',
            'quantity' => 2,
            'price' => 15000.00,
            'subtotal' => 30000.00,
        ]);

        $confirmedOrder = Order::factory()->create([
            'order_code' => 'ORD-20261218-P31B',
            'user_id' => $customer->id,
            'vendor_id' => $vendorA->id,
            'total_price' => 15000.00,
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
            'pickup_method' => 'pickup',
        ]);

        OrderItem::create([
            'order_id' => $confirmedOrder->id,
            'food_listing_id' => $listingA->id,
            'food_name_snapshot' => 'Paket Croissant Pagi',
            'quantity' => 1,
            'price' => 15000.00,
            'subtotal' => 15000.00,
        ]);

        $otherVendorOrder = Order::factory()->create([
            'order_code' => 'ORD-20261218-OTHR',
            'user_id' => $customer->id,
            'vendor_id' => $vendorB->id,
            'total_price' => 20000.00,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        OrderItem::create([
            'order_id' => $otherVendorOrder->id,
            'food_listing_id' => $listingB->id,
            'food_name_snapshot' => 'Menu Vendor Lain',
            'quantity' => 1,
            'price' => 20000.00,
            'subtotal' => 20000.00,
        ]);

        $this->browse(function (Browser $browser) use ($vendorA, $customer, $pendingOrder, $confirmedOrder, $otherVendorOrder) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $vendorA->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->click('@vendor-orders-link')
                ->waitForLocation('/vendor/orders')
                ->assertSeeIn('@vendor-orders-heading', 'Pesanan Masuk')
                ->assertSeeIn('@orders-count-all', '2')
                ->assertSeeIn('@orders-count-pending', '1')
                ->assertSeeIn('@orders-count-confirmed', '1')
                ->assertSee($pendingOrder->order_code)
                ->assertSee($confirmedOrder->order_code)
                ->assertDontSee($otherVendorOrder->order_code)
                ->select('@filter-order-status', 'confirmed')
                ->select('@filter-payment-status', 'paid')
                ->click('@apply-order-filters')
                ->waitUntil('window.location.search.includes("order_status=confirmed")')
                ->waitFor('@vendor-order-row-' . $confirmedOrder->id)
                ->assertSee($confirmedOrder->order_code)
                ->assertDontSee($pendingOrder->order_code)
                ->click('@reset-order-filters')
                ->waitUntil('window.location.search === ""')
                ->waitFor('@view-order-' . $pendingOrder->id)
                ->click('@view-order-' . $pendingOrder->id)
                ->waitForLocation('/vendor/orders/' . $pendingOrder->id)
                ->waitFor('@vendor-order-code')
                ->assertSeeIn('@vendor-order-code', $pendingOrder->order_code)
                ->assertSeeIn('@customer-name', $customer->name)
                ->assertSeeIn('@vendor-item-name', 'Paket Croissant Pagi')
                ->screenshot('pbi31-vendor-order-list-and-detail');
        });
    }

    public function test_vendor_order_detail_preserves_snapshot_and_displays_customer_payment_marking_in_browser(): void
    {
        $vendor = User::factory()->create([
            'email' => 'pbi31-snapshot-vendor@example.test',
            'role' => 'vendor',
        ]);

        $customer = User::factory()->create([
            'email' => 'pbi31-snapshot-customer@example.test',
            'role' => 'customer',
        ]);

        $paymentMethod = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'Bakery Snapshot',
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Nama Listing Baru Setelah Order',
            'pickup_location' => 'Jl. Baru Yang Berubah No. 99',
            'pickup_time_start' => '08:00',
            'pickup_time_end' => '09:00',
        ]);

        $order = Order::factory()->create([
            'order_code' => 'ORD-20261218-SNAP',
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'total_price' => 30000.00,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => $paymentMethod->id,
            'payment_marked_at' => now(),
            'pickup_method' => 'pickup',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => 'Paket Roti Snapshot Asli',
            'pickup_location_snapshot' => 'Jl. Braga No. 1, Bandung',
            'pickup_time_start_snapshot' => '17:00',
            'pickup_time_end_snapshot' => '19:00',
            'quantity' => 2,
            'price' => 15000.00,
            'subtotal' => 30000.00,
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/orders')
                ->assertSee($order->order_code)
                ->assertSee('Paket Roti Snapshot Asli')
                ->assertDontSee('Nama Listing Baru Setelah Order')
                ->assertSee('Menunggu Verifikasi')
                ->assertSee('Transfer Bank')
                ->waitFor('@view-order-' . $order->id)
                ->click('@view-order-' . $order->id)
                ->waitForLocation('/vendor/orders/' . $order->id)
                ->waitFor('@vendor-payment-status')
                ->assertSeeIn('@vendor-payment-status', 'Menunggu Verifikasi')
                ->assertVisible('@vendor-payment-marked-info')
                ->assertSee('BCA — 1234567890 a.n. Bakery Snapshot')
                ->assertSeeIn('@vendor-item-name', 'Paket Roti Snapshot Asli')
                ->assertSeeIn('@vendor-item-pickup', 'Jl. Braga No. 1, Bandung')
                ->assertDontSee('Jl. Baru Yang Berubah No. 99')
                ->screenshot('pbi31-vendor-snapshot-and-payment-mark');
        });
    }

    public function test_non_vendor_and_other_vendor_cannot_access_vendor_orders_in_browser(): void
    {
        $ownerVendor = User::factory()->create(['role' => 'vendor']);
        $otherVendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $order = Order::factory()->create([
            'vendor_id' => $ownerVendor->id,
            'order_code' => 'ORD-20261218-PRIV',
        ]);

        $this->browse(function (Browser $otherVendorBrowser, Browser $customerBrowser) use ($otherVendor, $customer, $order) {
            $otherVendorBrowser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $otherVendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/orders/' . $order->id)
                ->assertDontSee($order->order_code)
                ->assertSee('403');

            $customerBrowser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $customer->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/vendor/orders')
                ->assertDontSee('Pesanan Masuk')
                ->assertSee('403');
        });
    }
}

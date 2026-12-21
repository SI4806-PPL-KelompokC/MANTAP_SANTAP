<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-24 — Dusk Browser Test: Vendor Memverifikasi Pembayaran
 * Owner: Michael William Setiawan Wee
 *
 * Database: santap_dusk (terisolasi, sesuai docs/TESTING_GUIDELINES.md)
 * Jalankan: php artisan dusk --filter VendorPaymentVerificationBrowserTest
 */
class VendorPaymentVerificationBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function createCustomer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function createVendor(): User
    {
        return User::factory()->create(['role' => 'vendor']);
    }

    public function test_vendor_can_verify_marked_payment(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => $method->id,
            'payment_marked_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.orders.show', $order))
                ->assertPresent('[dusk="verify-payment-button"]')
                ->press('[dusk="verify-payment-button"]')
                ->waitForText('Pembayaran berhasil diverifikasi')
                ->assertSee('Pembayaran berhasil diverifikasi')
                ->assertSeeIn('[dusk="vendor-payment-status"]', 'Sudah Dibayar')
                ->assertPresent('[dusk="complete-order-button"]');
        });
    }

    public function test_verify_button_hidden_when_customer_has_not_marked_payment(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.orders.show', $order))
                ->assertMissing('[dusk="verify-payment-button"]')
                ->assertPresent('[dusk="awaiting-payment-notice"]');
        });
    }

    public function test_customer_sees_qris_image_when_choosing_payment_method(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $method = PaymentMethod::factory()->qris()->create([
            'vendor_id' => $vendor->id,
            'qris_image' => 'payment-methods/dummy-qris.png',
        ]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->browse(function (Browser $browser) use ($customer, $order, $method) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('[dusk="qris-image-' . $method->id . '"]');
        });
    }
}

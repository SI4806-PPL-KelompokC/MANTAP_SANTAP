<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-23 — Dusk Browser Test: Customer Memilih Metode Pembayaran
 * Owner: Michael William Setiawan Wee
 *
 * Database: santap_dusk (terisolasi, sesuai TESTING_GUIDELINES.md)
 * Jalankan: php artisan dusk --filter OrderPaymentBrowserTest
 */
class OrderPaymentBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    // =========================================================================
    // Helper
    // =========================================================================

    private function createCustomer(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'customer'], $attrs));
    }

    private function createVendor(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'vendor'], $attrs));
    }

    // =========================================================================
    // AC — Customer bisa pilih metode pada order confirmed
    // =========================================================================

    public function test_customer_can_select_payment_method_on_confirmed_order(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $method = PaymentMethod::factory()->create([
            'vendor_id'      => $vendor->id,
            'type'           => PaymentMethod::TYPE_TRANSFER,
            'account_name'   => 'Budi Santoso',
            'bank_name'      => 'BCA',
            'account_number' => '1234567890',
            'is_active'      => true,
        ]);

        $order = Order::factory()->create([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->browse(function (Browser $browser) use ($customer, $order, $method) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('[dusk="payment-section"]')
                ->assertSee('BCA')
                ->radio('payment_method_id', (string) $method->id)
                ->press('[dusk="mark-paid-button"]')
                ->waitFor('[dusk="payment-marked-info"]')
                ->assertSee('Pembayaran berhasil ditandai')
                ->assertPresent('[dusk="payment-marked-info"]');
        });
    }

    // =========================================================================
    // AC — Section pilih metode tidak tampil saat order masih pending
    // =========================================================================

    public function test_payment_section_hidden_when_order_still_pending(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'is_active' => true,
        ]);

        $order = Order::factory()->create([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('[dusk="payment-waiting-confirmation"]')
                ->assertMissing('[dusk="payment-method-form"]');
        });
    }

    // =========================================================================
    // AC — Vendor tanpa metode aktif menampilkan peringatan
    // =========================================================================

    public function test_warning_shown_when_vendor_has_no_active_payment_methods(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $order = Order::factory()->create([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('[dusk="no-payment-methods"]');
        });
    }

    // =========================================================================
    // AC — Guest tidak bisa akses detail order
    // =========================================================================

    public function test_guest_is_redirected_to_login_from_order_show(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $order = Order::factory()->create([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
        ]);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->visit(route('orders.show', $order))
                ->assertRouteIs('login');
        });
    }
}

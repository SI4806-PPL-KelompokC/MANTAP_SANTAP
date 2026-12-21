<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class OrderPaymentAdditionalBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function createCustomer(): User
    {
        return User::factory()->create([
            'role' => 'customer',
        ]);
    }

    private function createVendor(): User
    {
        return User::factory()->create([
            'role' => 'vendor',
        ]);
    }

    private function createOrder(
        User $customer,
        User $vendor,
        string $status = 'confirmed'
    ): Order {
        return Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => $status,
            'payment_status' => 'unpaid',
            'payment_method_id' => null,
            'payment_marked_at' => null,
        ]);
    }

    /**
     * AT-23-01
     * Customer dapat melihat metode pembayaran
     * ketika pesanan sudah dikonfirmasi Vendor.
     */
    public function test_customer_can_view_payment_methods_on_confirmed_order(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'bank_name' => 'BCA',
            'account_name' => 'Santap Store',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $order = $this->createOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('[dusk="payment-section"]')
                ->assertPresent('[dusk="payment-method-form"]')
                ->assertSee('BCA')
                ->assertSee('Santap Store')
                ->assertSee('Tandai Sudah Bayar');
        });
    }

    /**
     * AT-23-02
     * Customer berhasil memilih metode Transfer.
     * Status pembayaran tetap unpaid sampai Vendor
     * melakukan verifikasi pada PBI-24.
     */
    public function test_customer_can_select_transfer_payment_method(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $method = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'bank_name' => 'BCA',
            'account_name' => 'Santap Store',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $order = $this->createOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use (
            $customer,
            $order,
            $method
        ) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->radio('payment_method_id', (string) $method->id)
                ->press('@mark-paid-button')
                ->waitForText('Pembayaran berhasil ditandai')
                ->assertPresent('[dusk="payment-marked-info"]')
                ->assertSee('Menunggu Verifikasi Vendor');
        });

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_method_id' => $method->id,
            'payment_status' => 'unpaid',
        ]);

        $this->assertNotNull(
            $order->fresh()->payment_marked_at
        );
    }

    /**
     * AT-23-03
     * Metode pembayaran tidak dapat dipilih
     * ketika pesanan masih Pending.
     */
    public function test_payment_method_is_unavailable_for_pending_order(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'is_active' => true,
        ]);

        $order = $this->createOrder(
            $customer,
            $vendor,
            'pending'
        );

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('[dusk="payment-waiting-confirmation"]')
                ->assertMissing('[dusk="payment-method-form"]');
        });
    }

    /**
     * AT-23-04
     * Customer mendapatkan peringatan
     * jika Vendor belum memiliki metode pembayaran aktif.
     */
    public function test_warning_appears_when_vendor_has_no_active_payment_method(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        PaymentMethod::factory()->inactive()->create([
            'vendor_id' => $vendor->id,
        ]);

        $order = $this->createOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('[dusk="no-payment-methods"]')
                ->assertSee('Vendor belum mengatur metode pembayaran')
                ->assertMissing('[dusk="payment-method-form"]');
        });
    }

    /**
     * AT-23-05
     * Guest diarahkan ke halaman login.
     */
    public function test_guest_cannot_access_order_payment_page(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $order = $this->createOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->visit(route('orders.show', $order))
                ->assertRouteIs('login');
        });
    }

    /**
     * AT-23-06
     * Customer tidak dapat memilih metode pembayaran
     * yang bukan milik Vendor pada pesanan tersebut.
     */
    public function test_customer_cannot_select_another_vendors_payment_method(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $anotherVendor = $this->createVendor();

        $method = PaymentMethod::factory()->create([
            'vendor_id' => $anotherVendor->id,
            'is_active' => true,
        ]);

        $order = $this->createOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use (
            $customer,
            $order,
            $method
        ) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertMissing(
                    '[dusk="payment-method-radio-' . $method->id . '"]'
                );

            // Coba mengirim ID metode milik Vendor lain secara langsung.
            $browser->visit(route('orders.show', $order));
            $browser->script(implode("\n", [
                    "const form = document.createElement('form');",
                    "form.method = 'POST';",
                    "form.action = '" . route('orders.payment.store', $order) . "';",
                    "const csrf = document.createElement('input');",
                    "csrf.name = '_token';",
                    "csrf.value = document.querySelector('meta[name=csrf-token]')?.content || '';",
                    "form.appendChild(csrf);",
                    "const field = document.createElement('input');",
                    "field.name = 'payment_method_id';",
                    "field.value = '" . $method->id . "';",
                    "form.appendChild(field);",
                    "document.body.appendChild(form);",
                    "form.submit();",
            ]));
            $browser->waitForText('Metode pembayaran tidak tersedia atau tidak aktif.');
        });

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
            'payment_method_id' => $method->id,
        ]);
    }

    /**
     * AT-23-07
     * Customer tidak dapat memilih metode pembayaran
     * untuk pesanan milik Customer lain.
     */
    public function test_customer_cannot_access_another_customers_order(): void
    {
        $owner = $this->createCustomer();
        $otherCustomer = $this->createCustomer();
        $vendor = $this->createVendor();

        $order = $this->createOrder($owner, $vendor);

        $this->browse(function (Browser $browser) use (
            $otherCustomer,
            $order
        ) {
            $browser->loginAs($otherCustomer)
                ->visit(route('orders.show', $order))
                ->assertSee('403');
        });
    }
}

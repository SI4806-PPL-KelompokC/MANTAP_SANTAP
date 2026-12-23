<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-23 — Customer Memilih Metode Pembayaran
 * Owner: Michael William Setiawan Wee
 *
 * Story: Sebagai Customer, saya ingin memilih metode pembayaran agar
 * dapat membayar pesanan sesuai pilihan yang tersedia.
 *
 * Strategi pengujian (partitioning):
 * - Partisi status order: pending (belum boleh pilih) vs confirmed-belum
 *   ditandai (boleh pilih) vs confirmed-sudah ditandai (tidak boleh pilih
 *   ulang/dobel).
 * - Partisi ketersediaan metode: vendor punya metode aktif vs tidak ada
 *   metode aktif sama sekali.
 * - Partisi otorisasi: guest, Customer lain (bukan pemilik order), dan
 *   percobaan memilih metode milik Vendor lain (manipulasi payload).
 * - Kunci bisnis DEC-018 yang WAJIB diverifikasi di setiap happy path:
 *   payment_status TETAP 'unpaid' setelah ditandai — ini satu-satunya
 *   hal yang membedakan "menandai" dari "memverifikasi" (PBI-24).
 *
 * Jalankan hanya file ini:
 *   php artisan dusk --filter=Pbi23OrderPaymentBrowserTest
 */
class Pbi23OrderPaymentBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function customer(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'customer'], $attrs));
    }

    private function vendor(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'vendor'], $attrs));
    }

    private function confirmedOrder(User $customer, User $vendor): Order
    {
        return Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => null,
            'payment_marked_at' => null,
        ]);
    }

    // =========================================================================
    // Happy path — Transfer
    // =========================================================================

    public function test_customer_can_select_transfer_method_and_payment_status_stays_unpaid(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();

        $method = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'account_name' => 'Santap Store',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $order = $this->confirmedOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use ($customer, $order, $method) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('@payment-section')
                ->assertPresent('@payment-method-form')
                ->assertSee('BCA')
                ->assertSee('Santap Store')
                ->radio('payment_method_id', (string) $method->id)
                ->press('@mark-paid-button')
                ->waitForText('Pembayaran berhasil ditandai')
                ->assertPresent('@payment-marked-info')
                ->assertSee('Menunggu Verifikasi Vendor')
                ->assertSeeIn('@payment-status', 'Belum Dibayar');
        });

        $order->refresh();
        $this->assertSame($method->id, $order->payment_method_id);
        $this->assertNotNull($order->payment_marked_at);

        // Kunci DEC-018: menandai BUKAN memverifikasi.
        $this->assertSame('unpaid', $order->payment_status);
    }

    // =========================================================================
    // Happy path — QRIS (gambar harus benar-benar tampil, bukan hanya teks)
    // =========================================================================

    public function test_customer_sees_qris_image_and_can_select_it(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();

        $method = PaymentMethod::factory()->qris()->create([
            'vendor_id' => $vendor->id,
            'account_name' => 'Santap Store',
            'qris_image' => 'payment-methods/sample-qris.png',
            'is_active' => true,
        ]);

        \Illuminate\Support\Facades\Storage::disk('public')->put(
            'payment-methods/sample-qris.png',
            file_get_contents(__DIR__ . '/fixtures/sample-qris.png')
        );

        $order = $this->confirmedOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use ($customer, $order, $method) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent("@qris-image-{$method->id}")
                ->radio('payment_method_id', (string) $method->id)
                ->press('@mark-paid-button')
                ->waitForText('Pembayaran berhasil ditandai')
                // Gambar harus tetap tampil di kotak "menunggu verifikasi"
                ->assertPresent('@payment-marked-qris-image');
        });

        $this->assertSame($method->id, $order->fresh()->payment_method_id);
    }

    // =========================================================================
    // Kondisi batas — status order
    // =========================================================================

    public function test_payment_section_hidden_when_order_still_pending(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();

        PaymentMethod::factory()->create(['vendor_id' => $vendor->id, 'is_active' => true]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('@payment-waiting-confirmation')
                ->assertMissing('@payment-method-form');
        });
    }

    public function test_cannot_mark_payment_twice(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id, 'is_active' => true]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => $method->id,
            'payment_marked_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('@payment-marked-info')
                ->assertMissing('@payment-method-form');
        });
    }

    // =========================================================================
    // Kondisi batas — tidak ada metode aktif
    // =========================================================================

    public function test_warning_shown_when_vendor_has_no_active_payment_method(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();

        PaymentMethod::factory()->inactive()->create(['vendor_id' => $vendor->id]);

        $order = $this->confirmedOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('orders.show', $order))
                ->assertPresent('@no-payment-methods')
                ->assertSee('Vendor belum mengatur metode pembayaran')
                ->assertMissing('@payment-method-form');
        });
    }

    // =========================================================================
    // Otorisasi
    // =========================================================================

    public function test_guest_is_redirected_to_login(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();
        $order = $this->confirmedOrder($customer, $vendor);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->visit(route('orders.show', $order))
                ->assertRouteIs('login');
        });
    }

    public function test_customer_cannot_access_another_customers_order(): void
    {
        $owner = $this->customer();
        $intruder = $this->customer();
        $vendor = $this->vendor();
        $order = $this->confirmedOrder($owner, $vendor);

        $this->browse(function (Browser $browser) use ($intruder, $order) {
            $browser->loginAs($intruder)
                ->visit(route('orders.show', $order))
                ->assertSee('403');
        });
    }

    
public function test_cannot_select_another_vendors_payment_method_via_manipulated_payload(): void
{
    $customer = $this->customer();
    $vendor = $this->vendor();
    $otherVendor = $this->vendor();

    $method = PaymentMethod::factory()->create([
        'vendor_id' => $otherVendor->id,
        'is_active' => true,
    ]);

    $order = $this->confirmedOrder($customer, $vendor);

    $this->browse(function (Browser $browser) use ($customer, $order, $method) {
        $browser->loginAs($customer)
            ->visit(route('orders.show', $order))
            ->assertMissing("@payment-method-radio-{$method->id}");

        // Simulasikan manipulasi payload untuk memilih metode
        // pembayaran milik vendor lain.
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

        $browser->waitForText(
            'Metode pembayaran tidak tersedia atau tidak aktif.',
            10
        );
    });

    // Pastikan metode pembayaran tidak tersimpan ke order.
    $this->assertNull($order->fresh()->payment_method_id);
}
}
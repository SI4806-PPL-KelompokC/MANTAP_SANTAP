<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-24 — Vendor Memverifikasi Pembayaran Customer
 * Owner: Michael William Setiawan Wee
 *
 * Story: Sebagai Vendor, saya ingin memverifikasi pembayaran Customer
 * agar pesanan dapat diproses.
 *
 * Strategi pengujian (partitioning):
 * - Partisi kesiapan verifikasi: sudah ditandai Customer (boleh
 *   diverifikasi) vs belum ditandai (tombol tidak boleh muncul sama
 *   sekali) vs sudah pernah diverifikasi (tidak boleh dobel).
 * - Partisi status order: confirmed (boleh) vs pending (belum boleh).
 * - Partisi otorisasi: guest, Customer, dan Vendor lain yang bukan
 *   pemilik pesanan.
 * - Efek berantai yang WAJIB diverifikasi: setelah verifikasi berhasil,
 *   tombol "Selesaikan Pesanan" (PBI-33, Farhan) baru muncul — ini
 *   membuktikan payment_status benar-benar berubah jadi 'paid', bukan
 *   hanya notifikasi sukses yang tampil.
 *
 * Jalankan hanya file ini:
 *   php artisan dusk --filter=Pbi24VendorPaymentVerificationBrowserTest
 */
class Pbi24VendorPaymentVerificationBrowserTest extends DuskTestCase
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

    private function markedOrder(User $customer, User $vendor, PaymentMethod $method): Order
    {
        return Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => $method->id,
            'payment_marked_at' => now(),
        ]);
    }

    // =========================================================================
    // Happy path
    // =========================================================================

    
public function test_vendor_can_verify_marked_payment(): void
{
    $customer = $this->customer();
    $vendor = $this->vendor();

    $method = PaymentMethod::factory()->create([
        'vendor_id' => $vendor->id,
    ]);

    $order = $this->markedOrder($customer, $vendor, $method);

    $this->browse(function (Browser $browser) use ($vendor, $order) {
        $browser->loginAs($vendor)
            ->visit(route('vendor.orders.show', $order))

            // Pastikan informasi status pembayaran ditampilkan.
            ->assertPresent('@vendor-payment-status')

            // Pastikan tombol verifikasi tersedia.
            ->assertPresent('@verify-payment-button')

            // Pesanan belum dapat diselesaikan.
            ->assertMissing('@complete-order-button')

            // Vendor melakukan verifikasi pembayaran.
            ->press('@verify-payment-button')

            // Tunggu notifikasi berhasil.
            ->waitForText('Pembayaran berhasil diverifikasi', 10)

            // Pastikan elemen status tetap ditampilkan.
            ->assertPresent('@vendor-payment-status')

            // Tombol penyelesaian pesanan harus muncul.
            ->assertPresent('@complete-order-button')

            // Tombol verifikasi tidak boleh muncul kembali.
            ->assertMissing('@verify-payment-button');
    });

    // Validasi perubahan status langsung pada database.
    $order->refresh();

    $this->assertSame('paid', $order->payment_status);
    $this->assertTrue($order->canBeCompleted());
}

    // =========================================================================
    // Kondisi batas — belum ditandai Customer
    // =========================================================================

    public function test_verify_button_hidden_when_customer_has_not_marked_payment(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => null,
            'payment_marked_at' => null,
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.orders.show', $order))
                ->assertMissing('@verify-payment-button')
                ->assertPresent('@awaiting-payment-notice')
                ->assertSee('Customer belum menandai pembayaran');
        });

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    // =========================================================================
    // Kondisi batas — order belum confirmed
    // =========================================================================

    public function test_verify_button_hidden_when_order_still_pending(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method_id' => $method->id,
            'payment_marked_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.orders.show', $order))
                ->assertMissing('@verify-payment-button');
        });
    }

    // =========================================================================
    // Kondisi batas — tidak bisa diverifikasi dua kali
    // =========================================================================

    public function test_verify_button_hidden_after_already_verified(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method_id' => $method->id,
            'payment_marked_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($vendor, $order) {
            $browser->loginAs($vendor)
                ->visit(route('vendor.orders.show', $order))
                ->assertMissing('@verify-payment-button')
                ->assertPresent('@complete-order-button');
        });
    }

    // =========================================================================
    // Otorisasi
    // =========================================================================

    public function test_guest_is_redirected_to_login(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);
        $order = $this->markedOrder($customer, $vendor, $method);

        $this->browse(function (Browser $browser) use ($order) {
            $browser->visit(route('vendor.orders.show', $order))
                ->assertRouteIs('login');
        });
    }

    public function test_customer_cannot_access_vendor_order_page(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);
        $order = $this->markedOrder($customer, $vendor, $method);

        $this->browse(function (Browser $browser) use ($customer, $order) {
            $browser->loginAs($customer)
                ->visit(route('vendor.orders.show', $order))
                ->assertSee('403');
        });
    }

    public function test_other_vendor_cannot_verify_payment(): void
    {
        $customer = $this->customer();
        $vendor = $this->vendor();
        $otherVendor = $this->vendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);
        $order = $this->markedOrder($customer, $vendor, $method);

        $this->browse(function (Browser $browser) use ($otherVendor, $order) {
            $browser->loginAs($otherVendor)
                ->visit(route('vendor.orders.show', $order))
                ->assertSee('403');
        });

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }
}

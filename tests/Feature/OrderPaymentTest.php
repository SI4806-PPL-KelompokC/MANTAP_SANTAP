<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-23 — Customer Memilih Metode Pembayaran
 * Owner: Michael William Setiawan Wee
 *
 * DEC-018: Customer hanya menandai sudah bayar; payment_status tetap
 * 'unpaid' sampai Vendor memverifikasi (PBI-24). DEC-019: pemilihan
 * metode hanya diizinkan setelah order 'confirmed'.
 */
class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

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

    private function createOrder(array $attrs = []): Order
    {
        return Order::factory()->create($attrs);
    }

    private function createActivePaymentMethod(int $vendorId): PaymentMethod
    {
        return PaymentMethod::factory()->create([
            'vendor_id'  => $vendorId,
            'is_active'  => true,
        ]);
    }

    // =========================================================================
    // AC — Authorization
    // =========================================================================

    public function test_guest_cannot_select_payment_method(): void
    {
        $order = $this->createOrder();

        $this->post(route('orders.payment.store', $order))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_select_payment_method_for_other_customers_order(): void
    {
        $owner = $this->createCustomer();
        $intruder = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = $this->createActivePaymentMethod($vendor->id);

        $order = $this->createOrder([
            'user_id'      => $owner->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($intruder)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $method->id])
            ->assertForbidden();
    }

    public function test_vendor_role_cannot_select_payment_method(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = $this->createActivePaymentMethod($vendor->id);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($vendor)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $method->id])
            ->assertForbidden();
    }

    // =========================================================================
    // AC — Order masih pending ditolak (DEC-019: harus confirmed dulu)
    // =========================================================================

    public function test_cannot_select_payment_method_when_order_still_pending(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = $this->createActivePaymentMethod($vendor->id);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $method->id])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertNull($order->payment_method_id);
        $this->assertNull($order->payment_marked_at);
        $this->assertSame('unpaid', $order->payment_status);
    }

    // =========================================================================
    // AC — Happy path: order confirmed, metode valid
    // =========================================================================

    public function test_customer_can_select_active_payment_method_on_confirmed_order(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = $this->createActivePaymentMethod($vendor->id);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $method->id])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame($method->id, $order->payment_method_id);
        $this->assertNotNull($order->payment_marked_at);

        // Kunci DEC-018: payment_status TIDAK berubah menjadi 'paid' di sini.
        $this->assertSame('unpaid', $order->payment_status);
    }

    // =========================================================================
    // AC — Metode milik vendor lain ditolak
    // =========================================================================

    public function test_cannot_select_payment_method_belonging_to_another_vendor(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $otherVendor = $this->createVendor();
        $otherMethod = $this->createActivePaymentMethod($otherVendor->id);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $otherMethod->id])
            ->assertSessionHasErrors('payment_method_id');

        $order->refresh();
        $this->assertNull($order->payment_method_id);
    }

    // =========================================================================
    // AC — Metode nonaktif ditolak
    // =========================================================================

    public function test_cannot_select_inactive_payment_method(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $inactiveMethod = PaymentMethod::factory()->inactive()->create(['vendor_id' => $vendor->id]);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $inactiveMethod->id])
            ->assertSessionHasErrors('payment_method_id');
    }

    public function test_payment_method_id_is_required(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), [])
            ->assertSessionHasErrors('payment_method_id');
    }

    // =========================================================================
    // AC — Idempotensi: tidak bisa menandai dua kali / ganti metode
    // =========================================================================

    public function test_cannot_select_payment_method_twice(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = $this->createActivePaymentMethod($vendor->id);
        $secondMethod = $this->createActivePaymentMethod($vendor->id);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'confirmed',
            'payment_method_id' => $method->id,
            'payment_marked_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $secondMethod->id])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $order->refresh();
        // Metode awal tidak berubah
        $this->assertSame($method->id, $order->payment_method_id);
    }

    // =========================================================================
    // AC — Order yang sudah cancelled/completed ditolak
    // =========================================================================

    public function test_cannot_select_payment_method_on_cancelled_order(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = $this->createActivePaymentMethod($vendor->id);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'cancelled',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $method->id])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');
    }

    public function test_cannot_select_payment_method_on_completed_order(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = $this->createActivePaymentMethod($vendor->id);

        $order = $this->createOrder([
            'user_id'      => $customer->id,
            'vendor_id'    => $vendor->id,
            'order_status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $method->id])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');
    }

    // =========================================================================
    // Order::canSelectPaymentMethod() helper — unit-level
    // =========================================================================

    public function test_can_select_payment_method_helper_matrix(): void
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();

        $confirmedUnpaidUnmarked = $this->createOrder([
            'user_id' => $customer->id, 'vendor_id' => $vendor->id,
            'order_status' => 'confirmed', 'payment_status' => 'unpaid',
        ]);
        $this->assertTrue($confirmedUnpaidUnmarked->canSelectPaymentMethod());

        $pending = $this->createOrder([
            'user_id' => $customer->id, 'vendor_id' => $vendor->id,
            'order_status' => 'pending', 'payment_status' => 'unpaid',
        ]);
        $this->assertFalse($pending->canSelectPaymentMethod());

        $alreadyMarked = $this->createOrder([
            'user_id' => $customer->id, 'vendor_id' => $vendor->id,
            'order_status' => 'confirmed', 'payment_status' => 'unpaid',
            'payment_marked_at' => now(),
        ]);
        $this->assertFalse($alreadyMarked->canSelectPaymentMethod());

        $alreadyPaid = $this->createOrder([
            'user_id' => $customer->id, 'vendor_id' => $vendor->id,
            'order_status' => 'confirmed', 'payment_status' => 'paid',
        ]);
        $this->assertFalse($alreadyPaid->canSelectPaymentMethod());
    }
}

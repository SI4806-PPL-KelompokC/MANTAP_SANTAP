<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-24 — Vendor Memverifikasi Pembayaran
 * Owner: Michael William Setiawan Wee
 *
 * DEC-018: verifikasi manual Vendor, satu-satunya titik yang mengubah
 * payment_status dari 'unpaid' ke 'paid'. Bergantung pada PBI-23
 * (Customer menandai sudah bayar / payment_marked_at).
 */
class VendorPaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function createVendor(): User
    {
        return User::factory()->create(['role' => 'vendor']);
    }

    private function markedOrder(array $overrides = []): Order
    {
        $customer = $this->createCustomer();
        $vendor = $this->createVendor();
        $method = PaymentMethod::factory()->create(['vendor_id' => $vendor->id]);

        return Order::factory()->create(array_merge([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => $method->id,
            'payment_marked_at' => now(),
        ], $overrides));
    }

    // =========================================================================
    // Authorization
    // =========================================================================

    public function test_guest_cannot_verify_payment(): void
    {
        $order = $this->markedOrder();

        $this->patch(route('vendor.orders.verify-payment', $order))
            ->assertRedirect(route('login'));
    }

    public function test_other_vendor_cannot_verify_payment(): void
    {
        $order = $this->markedOrder();
        $otherVendor = $this->createVendor();

        $this->actingAs($otherVendor)
            ->patch(route('vendor.orders.verify-payment', $order))
            ->assertForbidden();

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
    }

    public function test_customer_cannot_verify_payment(): void
    {
        $order = $this->markedOrder();

        $this->actingAs($order->user)
            ->patch(route('vendor.orders.verify-payment', $order))
            ->assertForbidden();
    }

    // =========================================================================
    // Happy path
    // =========================================================================

    public function test_vendor_can_verify_payment_that_customer_marked(): void
    {
        $order = $this->markedOrder();

        $this->actingAs($order->vendor)
            ->patch(route('vendor.orders.verify-payment', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_order_becomes_completable_after_payment_verified(): void
    {
        $order = $this->markedOrder();

        $this->assertFalse($order->canBeCompleted());

        $this->actingAs($order->vendor)
            ->patch(route('vendor.orders.verify-payment', $order));

        $order->refresh();
        $this->assertTrue($order->canBeCompleted());
    }

    // =========================================================================
    // Guard: belum ditandai Customer
    // =========================================================================

    public function test_cannot_verify_payment_when_customer_has_not_marked_yet(): void
    {
        $order = $this->markedOrder([
            'payment_method_id' => null,
            'payment_marked_at' => null,
        ]);

        $this->actingAs($order->vendor)
            ->patch(route('vendor.orders.verify-payment', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
    }

    // =========================================================================
    // Guard: order belum confirmed
    // =========================================================================

    public function test_cannot_verify_payment_when_order_still_pending(): void
    {
        $order = $this->markedOrder(['order_status' => 'pending']);

        $this->actingAs($order->vendor)
            ->patch(route('vendor.orders.verify-payment', $order))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
    }

    // =========================================================================
    // Guard: tidak bisa diverifikasi dua kali
    // =========================================================================

    public function test_cannot_verify_payment_twice(): void
    {
        $order = $this->markedOrder(['payment_status' => 'paid']);

        $this->actingAs($order->vendor)
            ->patch(route('vendor.orders.verify-payment', $order))
            ->assertSessionHas('error');
    }

    // =========================================================================
    // canVerifyPayment() helper matrix
    // =========================================================================

    public function test_can_verify_payment_helper_matrix(): void
    {
        $readyToVerify = $this->markedOrder();
        $this->assertTrue($readyToVerify->canVerifyPayment());

        $notMarked = $this->markedOrder([
            'payment_method_id' => null,
            'payment_marked_at' => null,
        ]);
        $this->assertFalse($notMarked->canVerifyPayment());

        $alreadyPaid = $this->markedOrder(['payment_status' => 'paid']);
        $this->assertFalse($alreadyPaid->canVerifyPayment());

        $stillPending = $this->markedOrder(['order_status' => 'pending']);
        $this->assertFalse($stillPending->canVerifyPayment());
    }
}

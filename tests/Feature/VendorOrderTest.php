<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorOrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{vendor: User, customer: User, listing: FoodListing, order: Order, item: OrderItem}
     */
    private function createOrderFixture(array $orderOverrides = [], array $listingOverrides = [], int $orderedQty = 3): array
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Rasa']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Customer Uji']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create(array_merge([
            'user_id' => $vendor->id,
            'name' => 'Paket Roti Sore',
            'price' => 15000.00,
            'initial_quantity' => 10,
            'available_quantity' => 10 - $orderedQty,
        ], $listingOverrides));

        $order = Order::factory()->create(array_merge([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'total_price' => 15000.00 * $orderedQty,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'pickup',
        ], $orderOverrides));

        $item = OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => $orderedQty,
            'price' => 15000.00,
            'subtotal' => 15000.00 * $orderedQty,
        ]);

        return compact('vendor', 'customer', 'listing', 'order', 'item');
    }

    public function test_guest_cannot_access_vendor_orders_or_order_actions(): void
    {
        ['order' => $order] = $this->createOrderFixture();

        $this->get(route('vendor.orders.index'))->assertRedirect(route('login'));
        $this->get(route('vendor.orders.show', $order))->assertRedirect(route('login'));
        $this->patch(route('vendor.orders.confirm', $order))->assertRedirect(route('login'));
        $this->patch(route('vendor.orders.complete', $order))->assertRedirect(route('login'));
        $this->patch(route('vendor.orders.cancel', $order))->assertRedirect(route('login'));
    }

    public function test_non_vendor_roles_cannot_access_vendor_orders_or_order_actions(): void
    {
        ['order' => $order] = $this->createOrderFixture();

        foreach (['customer', 'relawan', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('vendor.orders.index'))->assertForbidden();
            $this->actingAs($user)->get(route('vendor.orders.show', $order))->assertForbidden();
            $this->actingAs($user)->patch(route('vendor.orders.confirm', $order))->assertForbidden();
            $this->actingAs($user)->patch(route('vendor.orders.complete', $order))->assertForbidden();
            $this->actingAs($user)->patch(route('vendor.orders.cancel', $order))->assertForbidden();
        }
    }

    public function test_vendor_can_view_own_incoming_orders_and_filter_by_status(): void
    {
        ['vendor' => $vendorA, 'order' => $pendingOrder] = $this->createOrderFixture([
            'order_code' => 'ORD-20261208-PEND',
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $confirmedOrder = Order::factory()->create([
            'vendor_id' => $vendorA->id,
            'order_code' => 'ORD-20261208-CONF',
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        ['order' => $otherVendorOrder] = $this->createOrderFixture([
            'order_code' => 'ORD-20261208-OTHR',
        ]);

        $response = $this->actingAs($vendorA)->get(route('vendor.orders.index'));

        $response->assertOk()
            ->assertSee($pendingOrder->order_code)
            ->assertSee($confirmedOrder->order_code)
            ->assertDontSee($otherVendorOrder->order_code)
            ->assertSee('orders-count-all', false)
            ->assertSee('orders-count-pending', false)
            ->assertSee('orders-count-confirmed', false)
            ->assertSee('orders-count-completed', false)
            ->assertSee('orders-count-cancelled', false);

        $filtered = $this->actingAs($vendorA)->get(route('vendor.orders.index', [
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
        ]));

        $filtered->assertOk()
            ->assertSee($confirmedOrder->order_code)
            ->assertDontSee($pendingOrder->order_code)
            ->assertDontSee($otherVendorOrder->order_code);
    }

    public function test_vendor_cannot_view_or_mutate_another_vendors_order(): void
    {
        ['order' => $order, 'listing' => $listing] = $this->createOrderFixture([
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $otherVendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($otherVendor)->get(route('vendor.orders.show', $order))->assertForbidden();
        $this->actingAs($otherVendor)->patch(route('vendor.orders.confirm', $order))->assertForbidden();
        $this->actingAs($otherVendor)->patch(route('vendor.orders.complete', $order))->assertForbidden();
        $this->actingAs($otherVendor)->patch(route('vendor.orders.cancel', $order))->assertForbidden();

        $this->assertSame('pending', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);
    }

    public function test_vendor_can_view_pickup_information_on_order_detail(): void
    {
        [
            'vendor' => $vendor,
            'order' => $order,
        ] = $this->createOrderFixture(
            [
                'pickup_method' => 'pickup',
            ],
            [
                'pickup_location' => 'Jl. Melati No. 10, Bandung',
                'pickup_time_start' => '09:00:00',
                'pickup_time_end' => '12:00:00',
            ]
        );

        $response = $this->actingAs($vendor)
            ->get(route('vendor.orders.show', $order));

        $response->assertOk()
            ->assertSee('Ambil Langsung di Lokasi (Self-Pickup)')
            ->assertSee('Jl. Melati No. 10, Bandung')
            ->assertSee('09:00 - 12:00 WIB');
    }

    public function test_vendor_can_view_delivery_information_on_order_detail(): void
    {
        [
            'vendor' => $vendor,
            'order' => $order,
        ] = $this->createOrderFixture([
            'pickup_method' => 'delivery',
            'delivery_address' => 'Jl. Sudirman No. 20, Bandung',
            'delivery_distance_km' => 2.50,
            'delivery_rate_per_km' => 3000,
            'delivery_fee' => 7500,
            'delivery_fee_status' => 'approved',
        ]);

        $response = $this->actingAs($vendor)
            ->get(route('vendor.orders.show', $order));

        $response->assertOk()
            ->assertSee('Pengantaran oleh Vendor')
            ->assertSee('Informasi Pengiriman')
            ->assertSee('Jl. Sudirman No. 20, Bandung')
            ->assertSee('Ongkir Disetujui')
            ->assertSee('2,50 km')
            ->assertSee('Rp 3.000')
            ->assertSee('Rp 7.500');
    }

    public function test_vendor_cannot_submit_delivery_estimate_above_10_km(): void
    {
        ['vendor' => $vendor, 'order' => $order] = $this->createOrderFixture([
            'pickup_method' => 'delivery',
            'delivery_fee_status' => 'pending',
        ]);

        $vendor->vendorProfile()->create([
            'vendor_name' => 'Vendor Rasa',
            'vendor_address' => 'Jl. Testing No. 1, Bandung',
            'offers_delivery' => true,
            'delivery_rate_per_km' => 3000,
        ]);

        $response = $this->actingAs($vendor)->patch(
            route('vendor.orders.delivery-estimate', $order),
            ['delivery_distance_km' => 10.01]
        );

        $response->assertSessionHasErrors('delivery_distance_km');

        $freshOrder = $order->fresh();

        $this->assertNull($freshOrder->delivery_distance_km);
        $this->assertNull($freshOrder->delivery_rate_per_km);
        $this->assertNull($freshOrder->delivery_fee);
        $this->assertSame('pending', $freshOrder->delivery_fee_status);
    }

    public function test_vendor_cannot_submit_delivery_estimate_at_zero_or_negative_distance(): void
    {
        ['vendor' => $vendor, 'order' => $order] = $this->createOrderFixture([
            'pickup_method' => 'delivery',
            'delivery_fee_status' => 'pending',
        ]);

        $vendor->vendorProfile()->create([
            'vendor_name' => 'Vendor Rasa',
            'vendor_address' => 'Jl. Testing No. 1, Bandung',
            'offers_delivery' => true,
            'delivery_rate_per_km' => 3000,
        ]);

        foreach ([0, -1] as $distance) {
            $response = $this->actingAs($vendor)->patch(
                route('vendor.orders.delivery-estimate', $order),
                ['delivery_distance_km' => $distance]
            );

            $response->assertSessionHasErrors('delivery_distance_km');

            $freshOrder = $order->fresh();

            $this->assertNull($freshOrder->delivery_distance_km);
            $this->assertNull($freshOrder->delivery_rate_per_km);
            $this->assertNull($freshOrder->delivery_fee);
            $this->assertSame('pending', $freshOrder->delivery_fee_status);
        }
    }

    public function test_vendor_can_confirm_pending_order_without_changing_stock(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture();

        $response = $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $order));

        $response->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);
    }

    public function test_vendor_cannot_confirm_order_that_is_not_pending(): void
    {
        foreach (['confirmed', 'completed', 'cancelled'] as $status) {
            ['vendor' => $vendor, 'order' => $order] = $this->createOrderFixture([
                'order_status' => $status,
            ]);

            $this->actingAs($vendor)
                ->patch(route('vendor.orders.confirm', $order))
                ->assertRedirect(route('vendor.orders.show', $order))
                ->assertSessionHas('error');

            $this->assertSame($status, $order->fresh()->order_status);
        }
    }

    public function test_vendor_cannot_complete_order_before_payment_is_verified(): void
    {
        ['vendor' => $vendor, 'order' => $order] = $this->createOrderFixture([
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.complete', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->order_status);
    }

    public function test_vendor_can_complete_confirmed_and_paid_order_without_changing_stock(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture([
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.complete', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);
    }

    public function test_vendor_cannot_complete_pending_cancelled_or_already_completed_order(): void
    {
        foreach (['pending', 'cancelled', 'completed'] as $status) {
            ['vendor' => $vendor, 'order' => $order] = $this->createOrderFixture([
                'order_status' => $status,
                'payment_status' => 'paid',
            ]);

            $this->actingAs($vendor)
                ->patch(route('vendor.orders.complete', $order))
                ->assertRedirect(route('vendor.orders.show', $order))
                ->assertSessionHas('error');

            $this->assertSame($status, $order->fresh()->order_status);
        }
    }

    public function test_vendor_can_cancel_unpaid_order_and_restocks_exactly_once(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture([
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ], [], 4);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(10, $listing->fresh()->available_quantity);

        // Pemanggilan ulang (retry / klik ganda) tidak boleh mengembalikan stok kedua kali.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(10, $listing->fresh()->available_quantity);
    }

    public function test_vendor_cannot_cancel_paid_order_through_pre_payment_flow(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture([
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
        ], [], 3);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('error');

        $this->actingAs($vendor)
            ->get(route('vendor.orders.show', $order))
            ->assertOk()
            ->assertSeeText('Pembayaran sudah terverifikasi.')
            ->assertDontSee('cancel-order-button', false);

        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);
    }

    public function test_cancelling_order_does_not_reactivate_cancelled_food_listing(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture(
            ['order_status' => 'confirmed', 'payment_status' => 'unpaid'],
            ['status' => 'cancelled'],
            2
        );

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $freshListing = $listing->fresh();
        $this->assertSame('cancelled', $freshListing->status);
        $this->assertSame(10, $freshListing->available_quantity);
    }

    public function test_historical_order_totals_do_not_change_when_listing_price_changes(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture([
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
        ], [], 2);

        $listing->update([
            'price' => 99000.00,
            'name' => 'Nama Baru Setelah Order',
        ]);

        $response = $this->actingAs($vendor)->get(route('vendor.orders.show', $order));

        $response->assertOk()
            ->assertSee('Rp 30.000')
            ->assertSee('Rp 15.000');

        $this->assertSame('30000.00', $order->fresh()->total_price);
    }

    public function test_customer_order_to_vendor_confirm_and_cancel_restores_initial_stock_across_full_flow(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'price' => 12000.00,
        ]);

        // 1. Customer membuat order -> stok berkurang 1x saat order dibuat.
        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 4,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(6, $listing->fresh()->available_quantity);

        // 2. Vendor mengonfirmasi pesanan -> stok tetap 6.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.confirm', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame(6, $listing->fresh()->available_quantity);

        // 3. Selama masih unpaid, Vendor dapat membatalkan -> stok kembali ke 10 tepat 1x.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(10, $listing->fresh()->available_quantity);

        // 4. Customer melihat status terbaru Dibatalkan di halaman detail order-nya.
        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('Dibatalkan');
    }

    public function test_cancelling_confirmed_unpaid_multi_item_order_restocks_all_listings_once(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listingA = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 8,
            'available_quantity' => 5,
            'price' => 10000.00,
        ]);

        $listingB = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 6,
            'available_quantity' => 4,
            'price' => 15000.00,
        ]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'total_price' => 60000.00,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listingA->id,
            'quantity' => 3,
            'price' => 10000.00,
            'subtotal' => 30000.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listingB->id,
            'quantity' => 2,
            'price' => 15000.00,
            'subtotal' => 30000.00,
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(8, $listingA->fresh()->available_quantity);
        $this->assertSame(6, $listingB->fresh()->available_quantity);

        // Panggilan kedua tidak boleh menggandakan restock di salah satu item.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertSessionHas('error');

        $this->assertSame(8, $listingA->fresh()->available_quantity);
        $this->assertSame(6, $listingB->fresh()->available_quantity);
    }

    public function test_vendor_order_list_and_detail_preserve_transaction_snapshots_when_listing_changes(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Roti Snapshot Awal',
            'pickup_location' => 'Jl. Braga No. 1, Bandung',
            'pickup_time_start' => '17:00',
            'pickup_time_end' => '19:00',
            'price' => 15000.00,
            'initial_quantity' => 10,
            'available_quantity' => 10,
        ]);

        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 2,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $order = Order::sole();

        // Ubah data listing setelah transaksi dibuat (DEC-023 / DEC-024).
        $listing->update([
            'name' => 'Nama Listing Baru Yang Berubah',
            'pickup_location' => 'Jl. Baru No. 999, Jakarta',
            'pickup_time_start' => '08:00',
            'pickup_time_end' => '09:00',
            'price' => 50000.00,
        ]);

        $this->actingAs($vendor)->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertSee('Paket Roti Snapshot Awal')
            ->assertDontSee('Nama Listing Baru Yang Berubah');

        $this->actingAs($vendor)->get(route('vendor.orders.show', $order))
            ->assertOk()
            ->assertSee('Paket Roti Snapshot Awal')
            ->assertSee('Jl. Braga No. 1, Bandung')
            ->assertSee('17:00 - 19:00 WIB')
            ->assertDontSee('Nama Listing Baru Yang Berubah')
            ->assertDontSee('Jl. Baru No. 999, Jakarta');
    }

    public function test_vendor_order_list_and_detail_display_customer_payment_marking_from_pbi23(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $paymentMethod = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'bank_name' => 'Mandiri',
            'account_number' => '1300012345678',
            'account_name' => 'Bakery Harmoni',
        ]);

        ['order' => $order] = $this->createOrderFixture([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method_id' => $paymentMethod->id,
            'payment_marked_at' => now(),
        ]);

        $this->actingAs($vendor)->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Transfer Bank');

        $this->actingAs($vendor)->get(route('vendor.orders.show', $order))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Informasi Penandaan Pembayaran Customer')
            ->assertSee('Mandiri — 1300012345678 a.n. Bakery Harmoni');
    }

    public function test_vendor_orders_index_redirects_invalid_filter_to_index_and_paginates(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)
            ->from(route('dashboard'))
            ->get(route('vendor.orders.index', ['order_status' => 'status_ngawur']))
            ->assertRedirect(route('vendor.orders.index'))
            ->assertSessionHasErrors('order_status');

        $createdOrders = collect();
        for ($i = 1; $i <= 11; $i++) {
            $createdOrders->push(Order::factory()->create([
                'vendor_id' => $vendor->id,
                'order_code' => sprintf('ORD-20261215-%04d', $i),
                'created_at' => now()->addSeconds($i),
            ]));
        }

        $this->actingAs($vendor)->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertSee('ORD-20261215-0011')
            ->assertDontSee('ORD-20261215-0001');

        $this->actingAs($vendor)->get(route('vendor.orders.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('ORD-20261215-0001')
            ->assertDontSee('ORD-20261215-0011');
    }

    public function test_vendor_cannot_confirm_delivery_order_until_delivery_fee_is_approved(): void
    {
        foreach (['pending', 'awaiting_approval', 'rejected'] as $feeStatus) {
            ['vendor' => $vendor, 'order' => $order] = $this->createOrderFixture([
                'pickup_method' => 'delivery',
                'delivery_address' => 'Jl. Pengiriman No. 7, Bandung',
                'delivery_fee_status' => $feeStatus,
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            $this->actingAs($vendor)
                ->patch(route('vendor.orders.confirm', $order))
                ->assertRedirect(route('vendor.orders.show', $order))
                ->assertSessionHas('error', 'Pesanan delivery baru dapat dikonfirmasi setelah ongkos kirim disetujui oleh Customer.');

            $this->assertSame('pending', $order->fresh()->order_status);

            $this->actingAs($vendor)
                ->get(route('vendor.orders.show', $order))
                ->assertOk()
                ->assertSee('awaiting-delivery-approval-notice', false)
                ->assertDontSee('confirm-order-button', false);
        }
    }

    public function test_vendor_can_confirm_delivery_order_after_delivery_fee_is_approved(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture([
            'pickup_method' => 'delivery',
            'delivery_address' => 'Jl. Pengiriman No. 7, Bandung',
            'delivery_distance_km' => 2.50,
            'delivery_rate_per_km' => 3000,
            'delivery_fee' => 7500,
            'delivery_fee_status' => 'approved',
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.orders.show', $order))
            ->assertOk()
            ->assertSee('confirm-order-button', false);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.confirm', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);
    }

    public function test_vendor_confirm_enables_customer_payment_marking_but_complete_still_requires_verified_paid(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $paymentMethod = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'is_active' => true,
        ]);

        ['order' => $order] = $this->createOrderFixture([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        // Sebelum dikonfirmasi Vendor (PBI-32), Customer belum bisa menandai pembayaran (PBI-23).
        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $paymentMethod->id])
            ->assertSessionHas('error');

        // Vendor konfirmasi pesanan -> Customer menandai bayar -> payment_status tetap unpaid sampai PBI-24.
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $order))->assertSessionHas('success');

        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $paymentMethod->id])
            ->assertSessionHas('success');

        $marked = $order->fresh();
        $this->assertSame('confirmed', $marked->order_status);
        $this->assertSame('unpaid', $marked->payment_status);
        $this->assertNotNull($marked->payment_marked_at);

        // Pesanan belum terverifikasi (paid) masih ditolak saat hendak diselesaikan.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.complete', $marked))
            ->assertRedirect(route('vendor.orders.show', $marked))
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $marked->fresh()->order_status);
    }

    public function test_vendor_cannot_cancel_delivery_order_when_delivery_fee_is_already_rejected(): void
    {
        ['vendor' => $vendor, 'order' => $order, 'listing' => $listing] = $this->createOrderFixture([
            'pickup_method' => 'delivery',
            'delivery_address' => 'Jl. Merdeka No. 9, Bandung',
            'delivery_fee_status' => 'rejected',
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
        ], [], 3);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('pending', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);
    }

    public function test_vendor_order_list_and_detail_display_consistent_total_with_delivery_fee(): void
    {
        ['vendor' => $vendor, 'order' => $order] = $this->createOrderFixture([
            'pickup_method' => 'delivery',
            'delivery_address' => 'Jl. Dago No. 25, Bandung',
            'delivery_distance_km' => 2.00,
            'delivery_rate_per_km' => 3000,
            'delivery_fee' => 6000,
            'delivery_fee_status' => 'approved',
            'total_price' => 30000.00,
        ], [], 2);

        $this->actingAs($vendor)->get(route('vendor.orders.index'))
            ->assertOk()
            ->assertSee('Rp 36.000')
            ->assertSee('Termasuk ongkir Rp 6.000');

        $this->actingAs($vendor)->get(route('vendor.orders.show', $order))
            ->assertOk()
            ->assertSee('Rp 36.000');
    }

    public function test_full_integrated_order_lifecycle_from_store_to_verify_payment_complete_and_listing_sync(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Terintegrasi']);
        $customer = User::factory()->create(['role' => 'customer']);

        $paymentMethod = PaymentMethod::factory()->create([
            'vendor_id' => $vendor->id,
            'is_active' => true,
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Lengkap Terintegrasi',
            'price' => 20000.00,
            'initial_quantity' => 3,
            'available_quantity' => 3,
        ]);

        // 1. Customer membuat pesanan menghabiskan stok (PBI-19/20/34).
        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 3,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(0, $listing->fresh()->available_quantity);
        $this->assertSame('active', $listing->fresh()->status);

        // 2. Vendor mengonfirmasi pesanan (PBI-32).
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.confirm', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        // 3. Customer memilih metode & menandai sudah bayar (PBI-23).
        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), ['payment_method_id' => $paymentMethod->id])
            ->assertSessionHas('success');

        // 4. Vendor memverifikasi pembayaran secara manual (PBI-24).
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.verify-payment', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('paid', $order->fresh()->payment_status);

        // 5. Vendor menyelesaikan pesanan (PBI-33) -> listing otomatis selesai via PBI-35.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.complete', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame('completed', $listing->fresh()->status);
        $this->assertSame(0, $listing->fresh()->available_quantity);
    }
}

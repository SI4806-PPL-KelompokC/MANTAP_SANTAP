<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi36OrderCancellationRestockTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_pending_order_from_zero_stock_restores_availability_across_catalogs_and_allows_reorder(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Bakery Restock']);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Roti Restock PBI-36',
            'initial_quantity' => 4,
            'available_quantity' => 4,
            'price' => 15000.00,
        ]);

        // 1. Customer A memesan seluruh stok (4/4) -> stok 0, tersembunyi dari katalog, tampil alert Stok Habis.
        $this->actingAs($customerA)->post(route('orders.store', $listing), [
            'quantity' => 4,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $orderA = Order::sole();
        $this->assertSame(0, $listing->fresh()->available_quantity);
        $this->assertSame('active', $listing->fresh()->status);

        $this->actingAs($customerB)->get(route('orders.catalog'))->assertOk()->assertDontSee('Paket Roti Restock PBI-36');
        $this->actingAs($customerB)->get(route('special-discounts.index'))->assertOk()->assertDontSee('Paket Roti Restock PBI-36');
        $this->actingAs($customerB)->get(route('orders.create', $listing))->assertOk()->assertSee('stock-exhausted-alert', false);

        // 2. Vendor membatalkan pesanan pra-bayar -> stok kembali ke 4 tepat 1x, status listing tetap 'active'.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $orderA))
            ->assertRedirect(route('vendor.orders.show', $orderA))
            ->assertSessionHas('success');

        $freshListing = $listing->fresh();
        $this->assertSame('cancelled', $orderA->fresh()->order_status);
        $this->assertSame(4, $freshListing->available_quantity);
        $this->assertSame('active', $freshListing->status);

        // 3. Makanan muncul kembali di kedua katalog, alert Stok Habis hilang, dan Customer B berhasil memesan.
        $this->actingAs($customerB)->get(route('orders.catalog'))->assertOk()->assertSee('Paket Roti Restock PBI-36');
        $this->actingAs($customerB)->get(route('special-discounts.index'))->assertOk()->assertSee('Paket Roti Restock PBI-36');
        $this->actingAs($customerB)->get(route('orders.create', $freshListing))
            ->assertOk()
            ->assertDontSee('stock-exhausted-alert', false)
            ->assertSee('Stok Tersedia: 4 porsi');

        $this->actingAs($customerB)->post(route('orders.store', $freshListing), [
            'quantity' => 2,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $this->assertSame(2, $listing->fresh()->available_quantity);
    }

    public function test_cancelling_confirmed_unpaid_order_with_customer_payment_mark_restocks_exactly_once(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $paymentMethod = PaymentMethod::create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'account_name' => 'Vendor Restock',
            'bank_name' => 'BCA',
            'account_number' => '9876543210',
            'is_active' => true,
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 20000.00,
        ]);

        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 3,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(2, $listing->fresh()->available_quantity);

        // Vendor konfirmasi (PBI-32) lalu Customer menandai sudah bayar (PBI-23), namun belum diverifikasi (unpaid).
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $order))->assertRedirect();
        $this->actingAs($customer)->post(route('orders.payment.store', $order), [
            'payment_method_id' => $paymentMethod->id,
        ])->assertRedirect();

        $order->refresh();
        $this->assertNotNull($order->payment_marked_at);
        $this->assertSame('unpaid', $order->payment_status);

        // Sesuai DEC-018 & DEC-019 poin 2, Vendor tetap boleh membatalkan selama belum diverifikasi (paid).
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(5, $listing->fresh()->available_quantity);

        // Retry pembatalan kedua harus ditolak tanpa menambah stok lagi (anti double-restock).
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame(5, $listing->fresh()->available_quantity);
    }

    public function test_rejecting_delivery_fee_restocks_once_and_blocks_subsequent_vendor_or_customer_cancel(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $vendor->vendorProfile()->create([
            'vendor_name' => 'Warung Antar',
            'vendor_address' => 'Jl. Dago No. 1',
            'offers_delivery' => true,
            'delivery_rate_per_km' => 3000,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 18000.00,
        ]);

        // Customer membuat pesanan delivery -> stok berkurang 5 -> 2.
        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 3,
            'pickup_method' => 'delivery',
            'delivery_address' => 'Jl. Dipatiukur No. 20, Bandung',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(2, $listing->fresh()->available_quantity);

        // Simulasikan Vendor telah mengirim estimasi ongkir sehingga menunggu persetujuan Customer (PBI-26).
        $order->update([
            'delivery_distance_km' => 2.5,
            'delivery_rate_per_km' => 3000,
            'delivery_fee' => 7500,
            'delivery_fee_status' => 'awaiting_approval',
        ]);

        // Customer menolak ongkir -> order dibatalkan dan stok kembali ke 5 tepat 1x.
        $this->actingAs($customer)
            ->patch(route('orders.delivery-reject', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('cancelled', $order->order_status);
        $this->assertSame('rejected', $order->delivery_fee_status);
        $this->assertSame(5, $listing->fresh()->available_quantity);

        // Percobaan ulang reject oleh Customer maupun cancel oleh Vendor tidak boleh melakukan double-restock.
        $this->actingAs($customer)
            ->patch(route('orders.delivery-reject', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame(5, $listing->fresh()->available_quantity);
    }

    public function test_cancelling_order_on_expired_or_cancelled_listing_does_not_make_listing_orderable_again(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        // Kasus A: Listing menjadi kedaluwarsa sebelum order dibatalkan.
        $expiredListing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Sudah Expired Saat Cancel',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 14000.00,
        ]);

        $this->actingAs($customerA)->post(route('orders.store', $expiredListing), [
            'quantity' => 2,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $expiredOrder = Order::query()->whereHas('items', fn ($q) => $q->where('food_listing_id', $expiredListing->id))->sole();

        // Paksa tanggal kedaluwarsa menjadi kemarin.
        $expiredListing->update(['expiry_date' => now()->subDay()->toDateString()]);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $expiredOrder))
            ->assertRedirect(route('vendor.orders.show', $expiredOrder))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $expiredOrder->fresh()->order_status);
        $this->assertSame(5, $expiredListing->fresh()->available_quantity);

        // Meski stok dikembalikan, listing expired TIDAK boleh muncul di katalog atau dapat dipesan lagi (DEC-017/DEC-019).
        $this->actingAs($customerB)->get(route('orders.catalog'))->assertOk()->assertDontSee('Menu Sudah Expired Saat Cancel');
        $this->actingAs($customerB)->get(route('special-discounts.index'))->assertOk()->assertDontSee('Menu Sudah Expired Saat Cancel');
        $this->actingAs($customerB)->get(route('special-discounts.show', $expiredListing))->assertRedirect(route('special-discounts.index'));
        $this->actingAs($customerB)->get(route('orders.create', $expiredListing))->assertNotFound();
        $this->actingAs($customerB)->post(route('orders.store', $expiredListing), ['quantity' => 1, 'pickup_method' => 'pickup'])->assertSessionHasErrors(['quantity']);

        // Kasus B: Listing dibatalkan oleh Vendor sebelum order dibatalkan.
        $cancelledListing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Sudah Cancelled Saat Cancel',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 14000.00,
        ]);

        $this->actingAs($customerA)->post(route('orders.store', $cancelledListing), [
            'quantity' => 2,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $cancelledOrder = Order::query()->whereHas('items', fn ($q) => $q->where('food_listing_id', $cancelledListing->id))->sole();

        $this->actingAs($vendor)->patch(route('food-listings.cancel', $cancelledListing))->assertRedirect();
        $this->assertSame('cancelled', $cancelledListing->fresh()->status);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $cancelledOrder))
            ->assertRedirect(route('vendor.orders.show', $cancelledOrder))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $cancelledListing->fresh()->status);
        $this->assertSame(5, $cancelledListing->fresh()->available_quantity);

        // Listing cancelled tetap tidak aktif kembali dan tidak bisa dipesan.
        $this->actingAs($customerB)->get(route('orders.catalog'))->assertOk()->assertDontSee('Menu Sudah Cancelled Saat Cancel');
        $this->actingAs($customerB)->get(route('special-discounts.index'))->assertOk()->assertDontSee('Menu Sudah Cancelled Saat Cancel');
        $this->actingAs($customerB)->get(route('orders.create', $cancelledListing))->assertNotFound();
        $this->actingAs($customerB)->post(route('orders.store', $cancelledListing), ['quantity' => 1, 'pickup_method' => 'pickup'])->assertSessionHasErrors(['quantity']);
    }

    public function test_paid_or_completed_orders_cannot_be_cancelled_and_do_not_restock(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listingPaid = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 5,
            'available_quantity' => 2,
            'price' => 15000.00,
        ]);
        $paidOrder = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'confirmed',
            'payment_status' => 'paid',
            'total_price' => 45000.00,
        ]);
        OrderItem::create([
            'order_id' => $paidOrder->id,
            'food_listing_id' => $listingPaid->id,
            'quantity' => 3,
            'price' => 15000.00,
            'subtotal' => 45000.00,
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $paidOrder))
            ->assertRedirect(route('vendor.orders.show', $paidOrder))
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $paidOrder->fresh()->order_status);
        $this->assertSame(2, $listingPaid->fresh()->available_quantity);

        $listingCompleted = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 5,
            'available_quantity' => 3,
            'price' => 15000.00,
        ]);
        $completedOrder = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'completed',
            'payment_status' => 'paid',
            'total_price' => 30000.00,
        ]);
        OrderItem::create([
            'order_id' => $completedOrder->id,
            'food_listing_id' => $listingCompleted->id,
            'quantity' => 2,
            'price' => 15000.00,
            'subtotal' => 30000.00,
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.cancel', $completedOrder))
            ->assertRedirect(route('vendor.orders.show', $completedOrder))
            ->assertSessionHas('error');

        $this->assertSame('completed', $completedOrder->fresh()->order_status);
        $this->assertSame(3, $listingCompleted->fresh()->available_quantity);
    }

    public function test_unauthorized_actors_cannot_cancel_order_or_trigger_restock(): void
    {
        $vendorA = User::factory()->create(['role' => 'vendor']);
        $vendorB = User::factory()->create(['role' => 'vendor']);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $admin = User::factory()->create(['role' => 'admin']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendorA->id,
            'initial_quantity' => 6,
            'available_quantity' => 3,
            'price' => 12000.00,
        ]);

        $order = Order::factory()->create([
            'user_id' => $customerA->id,
            'vendor_id' => $vendorA->id,
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'pickup_method' => 'delivery',
            'delivery_address' => 'Jl. Merdeka 1',
            'delivery_fee_status' => 'awaiting_approval',
            'total_price' => 36000.00,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => 3,
            'price' => 12000.00,
            'subtotal' => 36000.00,
        ]);

        // Guest redirect ke login.
        $this->patch(route('vendor.orders.cancel', $order))->assertRedirect(route('login'));
        $this->patch(route('orders.delivery-reject', $order))->assertRedirect(route('login'));

        // Vendor lain, Customer, Relawan, Admin ditolak pada vendor.orders.cancel.
        foreach ([$vendorB, $customerA, $relawan, $admin] as $actor) {
            $this->actingAs($actor)->patch(route('vendor.orders.cancel', $order))->assertForbidden();
        }

        // Customer lain dan non-customer ditolak pada orders.delivery-reject.
        foreach ([$customerB, $vendorA, $relawan, $admin] as $actor) {
            $this->actingAs($actor)->patch(route('orders.delivery-reject', $order))->assertForbidden();
        }

        $this->assertSame('pending', $order->fresh()->order_status);
        $this->assertSame(3, $listing->fresh()->available_quantity);
    }

    public function test_multi_order_partial_cancel_and_complete_conserves_stock_and_keeps_listing_active(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 15000.00,
        ]);

        $this->actingAs($customerA)->post(route('orders.store', $listing), ['quantity' => 2, 'pickup_method' => 'pickup'])->assertRedirect();
        $this->actingAs($customerB)->post(route('orders.store', $listing), ['quantity' => 3, 'pickup_method' => 'pickup'])->assertRedirect();

        $orderA = Order::query()->where('user_id', $customerA->id)->sole();
        $orderB = Order::query()->where('user_id', $customerB->id)->sole();

        $this->assertSame(0, $listing->fresh()->available_quantity);

        // Vendor batalkan Order A (2 porsi) -> stok kembali 2, status tetap 'active'.
        $this->actingAs($vendor)->patch(route('vendor.orders.cancel', $orderA))->assertRedirect();
        $this->assertSame('cancelled', $orderA->fresh()->order_status);
        $this->assertSame(2, $listing->fresh()->available_quantity);
        $this->assertSame('active', $listing->fresh()->status);

        // Vendor konfirmasi & selesaikan Order B (3 porsi, paid) -> FoodAvailabilitySyncService menjaga status 'active' karena sisa stok 2 > 0.
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $orderB))->assertRedirect();
        $orderB->update(['payment_status' => 'paid']);
        $this->actingAs($vendor)->patch(route('vendor.orders.complete', $orderB))->assertRedirect();

        $freshListing = $listing->fresh();
        $this->assertSame('completed', $orderB->fresh()->order_status);
        $this->assertSame('active', $freshListing->status);
        $this->assertSame(2, $freshListing->available_quantity);

        $completedQty = (int) OrderItem::query()
            ->where('food_listing_id', $listing->id)
            ->whereHas('order', fn ($q) => $q->where('order_status', 'completed'))
            ->sum('quantity');

        $this->assertSame($listing->initial_quantity, $completedQty + $freshListing->available_quantity);
    }
}

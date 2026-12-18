<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Pbi34OrderStockIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_quantity_boundary_values_are_rejected_without_changing_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 15000.00,
        ]);

        foreach ([0, -1, '1.5', 'abc'] as $invalidQuantity) {
            $this->actingAs($customer)
                ->from(route('orders.create', $listing))
                ->post(route('orders.store', $listing), [
                    'quantity' => $invalidQuantity,
                    'pickup_method' => 'pickup',
                ])
                ->assertRedirect(route('orders.create', $listing))
                ->assertSessionHasErrors(['quantity']);
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(5, $listing->fresh()->available_quantity);
    }

    public function test_customer_can_order_exact_remaining_stock_leaving_zero_and_keeping_listing_active_for_pbi34(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'name' => 'Paket Roti Tepat Stok',
            'initial_quantity' => 4,
            'available_quantity' => 4,
            'price' => 12500.00,
        ]);

        $response = $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 4,
            'pickup_method' => 'pickup',
        ]);

        $order = Order::sole();
        $response->assertRedirect(route('orders.show', $order));

        $freshListing = $listing->fresh();
        $this->assertSame(0, $freshListing->available_quantity);
        // PBI-34 mempertahankan status listing tetap active saat stok 0 agar sinkronisasi status terisolasi pada PBI-35 & restock PBI-36.
        $this->assertSame('active', $freshListing->status);

        // Pesanan lanjutan saat stok 0 harus ditolak tanpa mengubah data.
        $this->actingAs($customer)
            ->from(route('orders.create', $listing))
            ->post(route('orders.store', $listing), [
                'quantity' => 1,
                'pickup_method' => 'pickup',
            ])
            ->assertRedirect(route('orders.create', $listing))
            ->assertSessionHasErrors(['quantity']);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertSame(0, $listing->fresh()->available_quantity);

        // Listing dengan stok 0 tidak tampil pada katalog orders.catalog.
        $this->actingAs($customer)
            ->get(route('orders.catalog'))
            ->assertOk()
            ->assertDontSee('Paket Roti Tepat Stok');
    }

    public function test_sequential_orders_by_multiple_customers_conserve_stock_and_block_oversell(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        $customerC = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 20000.00,
        ]);

        $this->actingAs($customerA)->post(route('orders.store', $listing), [
            'quantity' => 2,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $this->assertSame(3, $listing->fresh()->available_quantity);

        $this->actingAs($customerB)->post(route('orders.store', $listing), [
            'quantity' => 3,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $this->assertSame(0, $listing->fresh()->available_quantity);

        $this->actingAs($customerC)->post(route('orders.store', $listing), [
            'quantity' => 1,
            'pickup_method' => 'pickup',
        ])->assertSessionHasErrors(['quantity']);

        $totalOrdered = (int) OrderItem::query()
            ->where('food_listing_id', $listing->id)
            ->sum('quantity');
        $finalStock = $listing->fresh()->available_quantity;

        $this->assertSame(2, Order::count());
        $this->assertSame(5, $totalOrdered);
        $this->assertSame(0, $finalStock);
        $this->assertSame($listing->initial_quantity, $totalOrdered + $finalStock);
    }

    public function test_expired_listing_past_date_is_excluded_from_catalog_and_rejected_on_create_and_store(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $expiredListing = FoodListing::factory()->specialDiscount()->approved()->create([
            'name' => 'Menu Kedaluwarsa Kemarin',
            'initial_quantity' => 6,
            'available_quantity' => 6,
            'expiry_date' => now()->subDay()->toDateString(),
            'pickup_time_start' => '10:00',
            'pickup_time_end' => '20:00',
            'price' => 14000.00,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.catalog'))
            ->assertOk()
            ->assertDontSee('Menu Kedaluwarsa Kemarin');

        $this->actingAs($customer)
            ->get(route('orders.create', $expiredListing))
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('orders.store', $expiredListing), [
                'quantity' => 1,
                'pickup_method' => 'pickup',
            ])
            ->assertSessionHasErrors(['quantity']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(6, $expiredListing->fresh()->available_quantity);
    }

    public function test_expired_listing_today_past_pickup_time_end_is_rejected_while_future_pickup_time_end_succeeds(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 15, 0, 0));

        try {
            $customer = User::factory()->create(['role' => 'customer']);

            $expiredToday = FoodListing::factory()->specialDiscount()->approved()->create([
                'name' => 'Menu Lewat Jam Tutup',
                'initial_quantity' => 5,
                'available_quantity' => 5,
                'expiry_date' => '2026-12-16',
                'pickup_time_start' => '10:00',
                'pickup_time_end' => '14:00',
                'price' => 15000.00,
            ]);

            $validToday = FoodListing::factory()->specialDiscount()->approved()->create([
                'name' => 'Menu Masih Buka Hari Ini',
                'initial_quantity' => 5,
                'available_quantity' => 5,
                'expiry_date' => '2026-12-16',
                'pickup_time_start' => '14:00',
                'pickup_time_end' => '18:00',
                'price' => 15000.00,
            ]);

            $this->actingAs($customer)
                ->get(route('orders.catalog'))
                ->assertOk()
                ->assertDontSee('Menu Lewat Jam Tutup')
                ->assertSee('Menu Masih Buka Hari Ini');

            $this->actingAs($customer)
                ->get(route('orders.create', $expiredToday))
                ->assertNotFound();

            $this->actingAs($customer)
                ->post(route('orders.store', $expiredToday), [
                    'quantity' => 1,
                    'pickup_method' => 'pickup',
                ])
                ->assertSessionHasErrors(['quantity']);

            $this->assertSame(5, $expiredToday->fresh()->available_quantity);

            $this->actingAs($customer)
                ->get(route('orders.create', $validToday))
                ->assertOk();

            $this->actingAs($customer)
                ->post(route('orders.store', $validToday), [
                    'quantity' => 2,
                    'pickup_method' => 'pickup',
                ])
                ->assertRedirect();

            $this->assertSame(3, $validToday->fresh()->available_quantity);
            $this->assertDatabaseCount('orders', 1);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_ineligible_listing_statuses_rejected_cancelled_completed_cannot_be_ordered(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $rejected = FoodListing::factory()->specialDiscount()->create([
            'approval_status' => 'rejected',
            'status' => 'pending',
            'available_quantity' => 5,
        ]);
        $cancelled = FoodListing::factory()->specialDiscount()->approved()->create([
            'status' => 'cancelled',
            'available_quantity' => 5,
        ]);
        $completed = FoodListing::factory()->specialDiscount()->approved()->create([
            'status' => 'completed',
            'available_quantity' => 5,
        ]);

        foreach ([$rejected, $cancelled, $completed] as $listing) {
            $this->actingAs($customer)
                ->get(route('orders.create', $listing))
                ->assertNotFound();

            $this->actingAs($customer)
                ->post(route('orders.store', $listing), [
                    'quantity' => 1,
                    'pickup_method' => 'pickup',
                ])
                ->assertSessionHasErrors(['quantity']);

            $this->assertSame(5, $listing->fresh()->available_quantity);
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_failed_delivery_validation_does_not_decrement_stock_or_create_partial_records(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $vendor->vendorProfile()->create([
            'vendor_name' => 'Warung Pickup Saja',
            'vendor_address' => 'Jl. Merdeka 10',
            'offers_delivery' => false,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 18000.00,
        ]);

        $this->actingAs($customer)
            ->from(route('orders.create', $listing))
            ->post(route('orders.store', $listing), [
                'quantity' => 2,
                'pickup_method' => 'delivery',
                'delivery_address' => 'Jl. Pengiriman 12',
            ])
            ->assertRedirect(route('orders.create', $listing))
            ->assertSessionHasErrors(['pickup_method']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(5, $listing->fresh()->available_quantity);
    }

    public function test_stock_is_decremented_only_once_across_order_confirm_payment_mark_and_complete_lifecycle(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Bakery Integrasi']);
        $customer = User::factory()->create(['role' => 'customer']);

        $paymentMethod = PaymentMethod::create([
            'vendor_id' => $vendor->id,
            'type' => PaymentMethod::TYPE_TRANSFER,
            'account_name' => 'Bakery Integrasi',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'is_active' => true,
        ]);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Sourdough Integrasi',
            'pickup_location' => 'Jl. Braga No. 1',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'price' => 25000.00,
        ]);

        // 1. Customer membuat order -> stok berkurang tepat 1x (10 -> 7) + snapshot DEC-024 tersimpan.
        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 3,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(7, $listing->fresh()->available_quantity);
        $this->assertSame('Bakery Integrasi', $order->vendor_name_snapshot);
        $this->assertSame('Sourdough Integrasi', $order->items()->sole()->food_name_snapshot);

        // 2. Vendor konfirmasi pesanan (PBI-32) -> stok tetap 7.
        $this->actingAs($vendor)
            ->patch(route('vendor.orders.confirm', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);

        // 3. Customer memilih metode & menandai bayar (PBI-23) -> payment_status tetap unpaid, stok tetap 7.
        $this->actingAs($customer)
            ->post(route('orders.payment.store', $order), [
                'payment_method_id' => $paymentMethod->id,
            ])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertNotNull($order->payment_marked_at);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);

        // 4. Simulasi hasil verifikasi pembayaran PBI-24 lalu Vendor selesaikan order (PBI-33) -> stok tetap 7.
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.complete', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame(7, $listing->fresh()->available_quantity);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, OrderItem::count());
    }

    public function test_order_history_snapshots_remain_intact_after_listing_update(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Toko Roti Lama']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Croissant Asli',
            'pickup_location' => 'Jl. Asia Afrika No. 9',
            'pickup_time_start' => '17:00',
            'pickup_time_end' => '20:00',
            'initial_quantity' => 6,
            'available_quantity' => 6,
            'price' => 22000.00,
        ]);

        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 2,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $order = Order::sole();

        $listing->update([
            'name' => 'Croissant Berubah',
            'pickup_location' => 'Jl. Baru No. 99',
            'price' => 50000.00,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Croissant Asli')
            ->assertSee('Jl. Asia Afrika No. 9')
            ->assertSee('Toko Roti Lama')
            ->assertSee('Rp 44.000')
            ->assertDontSee('Croissant Berubah');
    }
}

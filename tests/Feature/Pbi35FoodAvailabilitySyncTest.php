<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Pbi35FoodAvailabilitySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_order_depleting_stock_stays_active_until_completed_then_marks_listing_completed(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Bakery Sinkron']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Croissant Terakhir',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 20000.00,
        ]);

        // 1. Customer memesan seluruh stok (5/5) -> stok 0, status listing tetap 'active' sementara order masih pending.
        $this->actingAs($customer)->post(route('orders.store', $listing), [
            'quantity' => 5,
            'pickup_method' => 'pickup',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame(0, $listing->fresh()->available_quantity);
        $this->assertSame('active', $listing->fresh()->status);

        // Makanan yang stoknya habis tidak tampil di katalog maupun detail special discount dan tidak bisa dipesan lagi.
        $this->actingAs($customer)->get(route('orders.catalog'))->assertOk()->assertDontSee('Paket Croissant Terakhir');
        $this->actingAs($customer)->get(route('special-discounts.index'))->assertOk()->assertDontSee('Paket Croissant Terakhir');
        $this->actingAs($customer)->get(route('special-discounts.show', $listing))->assertRedirect(route('special-discounts.index'));
        $this->actingAs($customer)->post(route('orders.store', $listing), ['quantity' => 1, 'pickup_method' => 'pickup'])->assertSessionHasErrors(['quantity']);

        // Form direct URL menampilkan alert Stok Habis, dan halaman Vendor menampilkan badge Stok Habis.
        $this->actingAs($customer)->get(route('orders.create', $listing))
            ->assertOk()
            ->assertSee('Stok Habis:')
            ->assertSee('stock-exhausted-alert', false);

        $this->actingAs($vendor)->get(route('food-listings.index'))
            ->assertOk()
            ->assertSee('Stok Habis');

        $this->actingAs($vendor)->get(route('vendor.special-discounts.index'))
            ->assertOk()
            ->assertSee('Stok Habis');

        // 2. Vendor mengonfirmasi pesanan -> listing tetap 'active'.
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $order))->assertRedirect();
        $this->assertSame('active', $listing->fresh()->status);

        // 3. Pembayaran terverifikasi (simulasi PBI-24) lalu Vendor menyelesaikan pesanan -> listing otomatis menjadi 'completed'.
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($vendor)
            ->patch(route('vendor.orders.complete', $order))
            ->assertRedirect(route('vendor.orders.show', $order))
            ->assertSessionHas('success');

        $freshListing = $listing->fresh();
        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame(0, $freshListing->available_quantity);
        $this->assertSame('completed', $freshListing->status);

        // 4. Listing berstatus 'completed' tidak dapat diproses lagi oleh Customer maupun Vendor.
        $this->actingAs($customer)->get(route('orders.create', $freshListing))->assertNotFound();
        $this->actingAs($customer)->post(route('orders.store', $freshListing), ['quantity' => 1, 'pickup_method' => 'pickup'])->assertSessionHasErrors(['quantity']);
        $this->actingAs($customer)->get(route('special-discounts.show', $freshListing))->assertRedirect(route('special-discounts.index'));

        $this->actingAs($vendor)->patch(route('food-listings.cancel', $freshListing))
            ->assertRedirect(route('food-listings.index'))
            ->assertSessionHas('error');

        $this->actingAs($vendor)->get(route('vendor.special-discounts.edit', $freshListing))
            ->assertRedirect(route('vendor.special-discounts.index'))
            ->assertSessionHas('error');

        $this->actingAs($vendor)->patch(route('vendor.special-discounts.toggle-status', $freshListing))
            ->assertRedirect(route('vendor.special-discounts.index'))
            ->assertSessionHas('error');

        // Dashboard Vendor tidak lagi menghitung listing 'completed' sebagai Status aktif.
        $this->actingAs($vendor)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['active'] === 0);
    }

    public function test_multi_order_listing_stays_active_until_all_open_orders_are_completed(): void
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
        $this->assertSame('active', $listing->fresh()->status);

        // Selesaikan Order A sementara Order B masih pending -> listing HARUS tetap 'active'.
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $orderA))->assertRedirect();
        $orderA->update(['payment_status' => 'paid']);
        $this->actingAs($vendor)->patch(route('vendor.orders.complete', $orderA))->assertRedirect();

        $this->assertSame('completed', $orderA->fresh()->order_status);
        $this->assertSame('active', $listing->fresh()->status);

        // Konfirmasi Order B (masih confirmed) -> listing tetap 'active'.
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $orderB))->assertRedirect();
        $this->assertSame('active', $listing->fresh()->status);

        // Selesaikan Order B -> seluruh order selesai dan stok 0 -> listing menjadi 'completed'.
        $orderB->update(['payment_status' => 'paid']);
        $this->actingAs($vendor)->patch(route('vendor.orders.complete', $orderB))->assertRedirect();

        $this->assertSame('completed', $orderB->fresh()->order_status);
        $this->assertSame('completed', $listing->fresh()->status);
        $this->assertSame(0, $listing->fresh()->available_quantity);
    }

    public function test_multi_order_with_one_completed_and_one_cancelled_restores_stock_and_keeps_listing_active(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);
        $customerC = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'price' => 16000.00,
        ]);

        $this->actingAs($customerA)->post(route('orders.store', $listing), ['quantity' => 2, 'pickup_method' => 'pickup'])->assertRedirect();
        $this->actingAs($customerB)->post(route('orders.store', $listing), ['quantity' => 3, 'pickup_method' => 'pickup'])->assertRedirect();

        $orderA = Order::query()->where('user_id', $customerA->id)->sole();
        $orderB = Order::query()->where('user_id', $customerB->id)->sole();

        // Order A selesai; Order B masih pending.
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $orderA))->assertRedirect();
        $orderA->update(['payment_status' => 'paid']);
        $this->actingAs($vendor)->patch(route('vendor.orders.complete', $orderA))->assertRedirect();
        $this->assertSame('active', $listing->fresh()->status);

        // Vendor membatalkan Order B (pra-bayar) -> stok kembali 3, listing tetap 'active' dan bisa dipesan Customer C.
        $this->actingAs($vendor)->patch(route('vendor.orders.cancel', $orderB))->assertRedirect();

        $this->assertSame('cancelled', $orderB->fresh()->order_status);
        $this->assertSame('active', $listing->fresh()->status);
        $this->assertSame(3, $listing->fresh()->available_quantity);

        $this->actingAs($customerC)->post(route('orders.store', $listing), ['quantity' => 2, 'pickup_method' => 'pickup'])->assertRedirect();
        $this->assertSame(1, $listing->fresh()->available_quantity);
    }

    public function test_completing_order_with_remaining_stock_keeps_listing_active(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Roti Masih Tersisa',
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'price' => 12000.00,
        ]);

        $this->actingAs($customer)->post(route('orders.store', $listing), ['quantity' => 4, 'pickup_method' => 'pickup'])->assertRedirect();
        $order = Order::sole();

        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $order))->assertRedirect();
        $order->update(['payment_status' => 'paid']);
        $this->actingAs($vendor)->patch(route('vendor.orders.complete', $order))->assertRedirect();

        $freshListing = $listing->fresh();
        $this->assertSame('active', $freshListing->status);
        $this->assertSame(6, $freshListing->available_quantity);

        $this->actingAs($customer)->get(route('orders.catalog'))->assertOk()->assertSee('Roti Masih Tersisa');
        $this->actingAs($customer)->get(route('special-discounts.index'))->assertOk()->assertSee('Roti Masih Tersisa');
    }

    public function test_completing_order_for_already_cancelled_listing_preserves_cancelled_status(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);

        $listing = FoodListing::factory()->specialDiscount()->approved()->create([
            'user_id' => $vendor->id,
            'initial_quantity' => 3,
            'available_quantity' => 3,
            'price' => 18000.00,
        ]);

        $this->actingAs($customer)->post(route('orders.store', $listing), ['quantity' => 3, 'pickup_method' => 'pickup'])->assertRedirect();
        $order = Order::sole();

        // Vendor membatalkan listing (PBI-06) sementara order sudah terlanjur dibuat.
        $this->actingAs($vendor)->patch(route('food-listings.cancel', $listing))->assertRedirect();
        $this->assertSame('cancelled', $listing->fresh()->status);

        // Order diselesaikan -> status listing TIDAK boleh berubah dari 'cancelled' menjadi 'completed'.
        $this->actingAs($vendor)->patch(route('vendor.orders.confirm', $order))->assertRedirect();
        $order->update(['payment_status' => 'paid']);
        $this->actingAs($vendor)->patch(route('vendor.orders.complete', $order))->assertRedirect();

        $this->assertSame('completed', $order->fresh()->order_status);
        $this->assertSame('cancelled', $listing->fresh()->status);
        $this->assertSame(0, $listing->fresh()->available_quantity);
    }

    public function test_donation_claim_exhausting_stock_marks_listing_completed_and_blocks_further_processing_across_lifecycle(): void
    {
        Storage::fake('public');

        $vendor = User::factory()->create(['role' => 'vendor']);
        $relawanA = User::factory()->create(['role' => 'relawan']);
        $relawanB = User::factory()->create(['role' => 'relawan']);
        $relawanC = User::factory()->create(['role' => 'relawan']);

        $listing = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'donation',
            'name' => 'Paket Donasi Berkah',
            'initial_quantity' => 4,
            'available_quantity' => 4,
            'status' => 'active',
        ]);

        // Relawan A klaim 2 porsi -> sisa 2, masih active.
        $this->actingAs($relawanA)->post(route('donation-claims.store', $listing), [
            'quantity' => 2,
        ])->assertRedirect();

        $claimA = DonationClaim::query()->where('user_id', $relawanA->id)->sole();
        $this->assertSame(2, $listing->fresh()->available_quantity);
        $this->assertSame('active', $listing->fresh()->status);

        // Relawan B klaim 2 porsi terakhir -> sisa 0, status otomatis 'completed'.
        $this->actingAs($relawanB)->post(route('donation-claims.store', $listing), [
            'quantity' => 2,
        ])->assertRedirect();

        $freshListing = $listing->fresh();
        $this->assertSame(0, $freshListing->available_quantity);
        $this->assertSame('completed', $freshListing->status);

        // Tidak muncul di daftar donasi dan ditolak jika diakses/diklaim ulang.
        $this->actingAs($relawanC)->get(route('donations.index'))->assertOk()->assertDontSee('Paket Donasi Berkah');
        $this->actingAs($relawanC)->get(route('donations.show', $freshListing))->assertNotFound();
        $this->actingAs($relawanC)->post(route('donation-claims.store', $freshListing), ['quantity' => 1])->assertSessionHasErrors(['quantity']);

        // Vendor melihat label 'Stok habis' di halaman status donasi.
        $this->actingAs($vendor)->get(route('vendor.donations.index'))
            ->assertOk()
            ->assertSee('Paket Donasi Berkah')
            ->assertSee('Stok habis');

        // Lanjutan lifecycle klaim (PBI-28 pickup & PBI-29 distribute) tidak mengubah stok maupun status listing (DEC-022).
        $this->actingAs($relawanA)->patch(route('donation-claims.confirm-pickup', $claimA))
            ->assertRedirect(route('donation-claims.show', $claimA));
        $this->actingAs($relawanA)->post(route('donation-claims.distribute', $claimA), [
            'distribution_notes' => 'Disalurkan lengkap ke warga sekitar.',
            'proof_photo' => UploadedFile::fake()->create('proof.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('donation-claims.show', $claimA));

        $this->assertSame('distributed', $claimA->fresh()->status);
        $this->assertSame(0, $listing->fresh()->available_quantity);
        $this->assertSame('completed', $listing->fresh()->status);
    }
}

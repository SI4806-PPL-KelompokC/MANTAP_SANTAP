<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_vendor_transaction_history(): void
    {
        $this->get(route('vendor.transactions.index'))
            ->assertRedirect(route('login'));
    }

    public function test_only_vendors_can_access_vendor_transaction_history(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($customer)->get(route('vendor.transactions.index'))->assertForbidden();
        $this->actingAs($relawan)->get(route('vendor.transactions.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('vendor.transactions.index'))->assertForbidden();
    }

    public function test_vendor_sees_own_orders_and_claims_without_duplicate_multi_item_orders(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $otherVendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);

        $listing = $this->createListing($vendor, 'Donasi Vendor A');
        $otherListing = $this->createListing($otherVendor, 'Donasi Vendor B');
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'completed',
            'vendor_name_snapshot' => $vendor->name,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => 'Order Item Satu',
            'quantity' => 1,
            'price' => 12000,
            'subtotal' => 12000,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => 'Order Item Dua',
            'quantity' => 2,
            'price' => 8000,
            'subtotal' => 16000,
        ]);
        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $listing->id,
            'user_id' => $relawan->id,
            'status' => 'distributed',
            'vendor_name_snapshot' => $vendor->name,
            'food_name_snapshot' => $listing->name,
        ]);
        $otherClaim = DonationClaim::factory()->create([
            'food_listing_id' => $otherListing->id,
            'user_id' => $relawan->id,
            'status' => 'claimed',
        ]);

        $response = $this->actingAs($vendor)->get(route('vendor.transactions.index'));

        $response->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT))
            ->assertSee('Order Item Satu')
            ->assertDontSee('#CLAIM-' . str_pad((string) $otherClaim->id, 5, '0', STR_PAD_LEFT));
        $this->assertSame(1, substr_count($response->getContent(), $order->order_code));
    }

    public function test_vendor_can_filter_transaction_type_and_status(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $listing = $this->createListing($vendor, 'Donasi Filter');
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'cancelled',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'quantity' => 1,
            'price' => 10000,
            'subtotal' => 10000,
        ]);
        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $listing->id,
            'user_id' => $relawan->id,
            'status' => 'picked_up',
        ]);

        $orders = $this->actingAs($vendor)->get(route('vendor.transactions.index', [
            'type' => 'order',
            'status' => 'cancelled',
        ]));
        $orders->assertOk()->assertSee($order->order_code)->assertDontSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT));

        $claims = $this->actingAs($vendor)->get(route('vendor.transactions.index', [
            'type' => 'donation',
            'status' => 'picked_up',
        ]));
        $claims->assertOk()->assertSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT))->assertDontSee($order->order_code);

        $allDonationStatus = $this->actingAs($vendor)->get(route('vendor.transactions.index', [
            'type' => 'all',
            'status' => 'picked_up',
        ]));
        $allDonationStatus->assertSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT))->assertDontSee($order->order_code);

        $allOrderStatus = $this->actingAs($vendor)->get(route('vendor.transactions.index', [
            'type' => 'all',
            'status' => 'cancelled',
        ]));
        $allOrderStatus->assertSee($order->order_code)->assertDontSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT));
    }

    public function test_invalid_vendor_transaction_filters_are_rejected(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)
            ->get(route('vendor.transactions.index', ['type' => 'unknown']))
            ->assertSessionHasErrors('type');

        $this->actingAs($vendor)
            ->get(route('vendor.transactions.index', ['status' => 'unknown']))
            ->assertSessionHasErrors('status');
    }

    public function test_vendor_can_open_only_owned_order_and_claim_details(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $otherVendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $listing = $this->createListing($vendor, 'Detail Donasi Vendor');
        $otherListing = $this->createListing($otherVendor, 'Detail Donasi Lain');
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => 'Vendor Detail Lama',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => 'Makanan Detail Lama',
            'pickup_location_snapshot' => 'Lokasi Detail Lama',
            'quantity' => 1,
            'price' => 10000,
            'subtotal' => 10000,
        ]);
        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $listing->id,
            'user_id' => $relawan->id,
            'food_name_snapshot' => 'Donasi Detail Lama',
            'pickup_location_snapshot' => 'Lokasi Donasi Lama',
        ]);
        $otherOrder = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $otherVendor->id,
        ]);
        OrderItem::create([
            'order_id' => $otherOrder->id,
            'food_listing_id' => $otherListing->id,
            'quantity' => 1,
            'price' => 10000,
            'subtotal' => 10000,
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.transactions.show', ['type' => 'order', 'transaction' => $order->id]))
            ->assertOk()
            ->assertSee('Makanan Detail Lama')
            ->assertSee('Vendor Detail Lama');
        $this->actingAs($vendor)
            ->get(route('vendor.transactions.show', ['type' => 'donation', 'transaction' => $claim->id]))
            ->assertOk()
            ->assertSee('Donasi Detail Lama')
            ->assertSee('Lokasi Donasi Lama');
        $this->actingAs($vendor)
            ->get(route('vendor.transactions.show', ['type' => 'order', 'transaction' => $otherOrder->id]))
            ->assertForbidden();
    }

    private function createListing(User $vendor, string $name): FoodListing
    {
        return FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'donation',
            'name' => $name,
        ]);
    }
}

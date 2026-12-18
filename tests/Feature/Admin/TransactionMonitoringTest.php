<?php

namespace Tests\Feature\Admin;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_transaction_monitoring(): void
    {
        $this->get(route('admin.transactions.index'))
            ->assertRedirect(route('login'));
    }

    public function test_only_admin_can_access_transaction_monitoring(): void
    {
        foreach (['vendor', 'customer', 'relawan'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.transactions.index'))
                ->assertForbidden();
        }
    }

    public function test_admin_sees_all_orders_and_claims_without_duplicate_multi_item_orders(): void
    {
        [$admin, $vendor, $customer, $relawan] = $this->accounts();
        $listing = $this->listing($vendor, 'Makanan Monitoring');
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'order_status' => 'completed',
            'vendor_name_snapshot' => $vendor->name,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => 'Item Monitoring Satu',
            'quantity' => 1,
            'price' => 12000,
            'subtotal' => 12000,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => 'Item Monitoring Dua',
            'quantity' => 2,
            'price' => 8000,
            'subtotal' => 16000,
        ]);
        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $listing->id,
            'user_id' => $relawan->id,
            'status' => 'distributed',
            'food_name_snapshot' => 'Donasi Monitoring',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transactions.index'));

        $response->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT))
            ->assertSee('Item Monitoring Satu');
        $this->assertSame(1, substr_count($response->getContent(), $order->order_code));
    }

    public function test_admin_can_filter_monitoring_by_type_and_status(): void
    {
        [$admin, $vendor, $customer, $relawan] = $this->accounts();
        $listing = $this->listing($vendor, 'Makanan Filter Admin');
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

        $orders = $this->actingAs($admin)->get(route('admin.transactions.index', [
            'type' => 'order',
            'status' => 'cancelled',
        ]));
        $orders->assertOk()
            ->assertSee($order->order_code)
            ->assertDontSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT));

        $claims = $this->actingAs($admin)->get(route('admin.transactions.index', [
            'type' => 'donation',
            'status' => 'picked_up',
        ]));
        $claims->assertOk()
            ->assertSee('#CLAIM-' . str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT))
            ->assertDontSee($order->order_code);
    }

    public function test_invalid_monitoring_filters_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.transactions.index', ['type' => 'unknown']))
            ->assertSessionHasErrors('type');
        $this->actingAs($admin)
            ->get(route('admin.transactions.index', ['status' => 'unknown']))
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_open_order_and_claim_details_and_monitoring_is_read_only(): void
    {
        [$admin, $vendor, $customer, $relawan] = $this->accounts();
        $listing = $this->listing($vendor, 'Detail Monitoring');
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => 'Vendor Monitoring Lama',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'food_listing_id' => $listing->id,
            'food_name_snapshot' => 'Order Monitoring Lama',
            'pickup_location_snapshot' => 'Lokasi Monitoring Lama',
            'quantity' => 1,
            'price' => 10000,
            'subtotal' => 10000,
        ]);
        $claim = DonationClaim::factory()->create([
            'food_listing_id' => $listing->id,
            'user_id' => $relawan->id,
            'food_name_snapshot' => 'Claim Monitoring Lama',
            'pickup_location_snapshot' => 'Lokasi Claim Lama',
        ]);
        $beforeOrder = $order->fresh()->getRawOriginal();
        $beforeClaim = $claim->fresh()->getRawOriginal();

        $this->actingAs($admin)
            ->get(route('admin.transactions.show', ['type' => 'order', 'transaction' => $order->id]))
            ->assertOk()
            ->assertSee('Order Monitoring Lama')
            ->assertSee('Vendor Monitoring Lama');
        $this->actingAs($admin)
            ->get(route('admin.transactions.show', ['type' => 'donation', 'transaction' => $claim->id]))
            ->assertOk()
            ->assertSee('Claim Monitoring Lama')
            ->assertSee('Lokasi Claim Lama');

        $this->assertSame($beforeOrder, $order->fresh()->getRawOriginal());
        $this->assertSame($beforeClaim, $claim->fresh()->getRawOriginal());
    }

    private function accounts(): array
    {
        return [
            User::factory()->create(['role' => 'admin']),
            User::factory()->create(['role' => 'vendor']),
            User::factory()->create(['role' => 'customer']),
            User::factory()->create(['role' => 'relawan']),
        ];
    }

    private function listing(User $vendor, string $name): FoodListing
    {
        return FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'donation',
            'name' => $name,
        ]);
    }
}

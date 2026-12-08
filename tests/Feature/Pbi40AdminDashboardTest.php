<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use App\Queries\AdminActivitySummary;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Pbi40AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_counts_all_dates_order_payment_and_claim_statuses(): void
    {
        foreach (Order::ORDER_STATUSES as $status) {
            foreach (Order::PAYMENT_STATUSES as $payment) {
                Order::factory()->create(['order_status' => $status, 'payment_status' => $payment,
                    'created_at' => '2020-01-01 00:00:00']);
            }
        }
        $listing = FoodListing::factory()->approved()->create();
        foreach (DonationClaim::STATUSES as $status) {
            DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'status' => $status,
                'claimed_at' => '2020-01-01 00:00:00', 'created_at' => '2020-01-01 00:00:00']);
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/dashboard?period=today&status=completed&type=donation')
            ->assertOk()->assertViewHas('adminActivity', ['orders' => 8, 'claims' => 5, 'pending' => 0, 'listings' => 1])
            ->assertSeeText('Total Pesanan')->assertSeeText('Total Klaim Donasi')
            ->assertSeeText('Pengajuan Menunggu Validasi')->assertSeeText('Total Makanan Terdaftar')
            ->assertSeeText('Seluruh periode.')->assertSeeText('termasuk dibatalkan');
    }

    public function test_admin_counts_all_listing_mechanisms_and_states_including_ineligible_pending(): void
    {
        foreach (FoodListing::MECHANISMS as $mechanism) {
            foreach (FoodListing::APPROVAL_STATUSES as $approval) {
                foreach (FoodListing::STATUSES as $status) {
                    FoodListing::factory()->create(['mechanism' => $mechanism, 'approval_status' => $approval,
                        'status' => $status, 'available_quantity' => 0, 'expiry_date' => '2020-01-01']);
                }
            }
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard')
            ->assertOk()->assertViewHas('adminActivity', ['orders' => 0, 'claims' => 0, 'pending' => 8, 'listings' => 24])
            ->assertViewHas('summary', ['pending' => 8])->assertDontSee('dusk="admin-activity-empty"', false);
    }

    public function test_admin_empty_database_displays_four_real_zeroes_and_empty_message(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard');
        $response->assertOk()->assertViewHas('adminActivity', ['orders' => 0, 'claims' => 0, 'pending' => 0, 'listings' => 0])
            ->assertSeeText('Belum ada aktivitas pesanan, klaim donasi, atau makanan terdaftar.')
            ->assertSeeText('Tidak ada pengajuan yang menunggu validasi.');
        foreach (['orders', 'claims', 'pending', 'listings'] as $key) {
            $response->assertSee('dusk="dashboard-count-'.$key.'">0</p>', false);
        }
    }

    public function test_multiple_items_and_claims_do_not_multiply_parent_counts_or_change_history(): void
    {
        $listing = FoodListing::factory()->approved()->create();
        $order = Order::factory()->create();
        foreach ([2, 3] as $quantity) {
            $order->items()->create(['food_listing_id' => $listing->id, 'quantity' => $quantity,
                'price' => 10000, 'subtotal' => $quantity * 10000]);
        }
        DonationClaim::factory()->count(2)->create(['food_listing_id' => $listing->id]);
        $expected = ['orders' => 1, 'claims' => 2, 'pending' => 0, 'listings' => 1];
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertViewHas('adminActivity', $expected);
        $listing->update(['name' => 'Nama diperbarui', 'price' => 99999, 'status' => 'completed']);
        $this->get('/dashboard')->assertOk()->assertViewHas('adminActivity', $expected);
        $this->assertSame(5, (int) $order->items()->sum('quantity'));
        $this->assertSame('10000.00', $order->items()->first()->price);
    }

    public function test_admin_refresh_reads_new_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard')
            ->assertOk()->assertViewHas('adminActivity', ['orders' => 0, 'claims' => 0, 'pending' => 0, 'listings' => 0]);
        Order::factory()->create(['order_status' => 'cancelled']);
        $this->get('/dashboard')->assertOk()
            ->assertViewHas('adminActivity', ['orders' => 1, 'claims' => 0, 'pending' => 0, 'listings' => 0]);
    }

    public function test_admin_query_failure_shows_error_instead_of_zero_metrics_and_keeps_queue(): void
    {
        $this->mock(AdminActivitySummary::class, function ($mock) {
            $mock->shouldReceive('get')->once()->andThrow(new QueryException(
                'sqlite', 'select count(*) from orders', [], new PDOException('Simulated query failure')
            ));
        });
        $listing = FoodListing::factory()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard')
            ->assertOk()->assertViewHas('adminActivity', null)->assertViewHas('summary', ['pending' => 1])
            ->assertSeeText('Ringkasan aktivitas gagal dimuat. Silakan coba lagi.')
            ->assertSeeText($listing->name)->assertSeeText('Coba lagi')
            ->assertDontSee('dusk="admin-activity-metrics"', false)
            ->assertDontSee('dusk="admin-activity-empty"', false)
            ->assertDontSeeText('Simulated query failure');
    }

    public function test_guest_is_redirected_before_activity_query(): void
    {
        $this->mock(AdminActivitySummary::class, fn ($mock) => $mock->shouldNotReceive('get'));
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public static function otherRoles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('otherRoles')]
    public function test_non_admin_keeps_owned_dashboard_without_running_global_query(string $role): void
    {
        $this->mock(AdminActivitySummary::class, fn ($mock) => $mock->shouldNotReceive('get'));
        $user = User::factory()->create(['role' => $role]);
        $listing = FoodListing::factory()->create(['user_id' => $role === 'vendor' ? $user->id : User::factory()->create(['role' => 'vendor'])->id]);
        $order = Order::factory()->create(['user_id' => $role === 'customer' ? $user->id : User::factory()->create(['role' => 'customer'])->id]);
        $claim = DonationClaim::factory()->create(['food_listing_id' => $listing->id,
            'user_id' => $role === 'relawan' ? $user->id : User::factory()->create(['role' => 'relawan'])->id]);
        $response = $this->actingAs($user)->get('/dashboard?role=admin')->assertOk()
            ->assertViewHas('adminActivity', null)->assertDontSee('dusk="admin-activity"', false)
            ->assertDontSeeText('Total Pesanan')->assertDontSeeText('Total Klaim Donasi');
        if ($role === 'vendor') {
            $response->assertViewHas('summary', ['total' => 1, 'pending' => 1, 'active' => 0, 'rejected' => 0])
                ->assertSeeText($listing->name);
        } elseif ($role === 'customer') {
            $response->assertViewHas('recentOrders', fn ($rows) => $rows->count() === 1 && $rows->first()->id === $order->id)
                ->assertSeeText($order->order_code);
        } else {
            $response->assertViewHas('recentClaims', fn ($rows) => $rows->count() === 1 && $rows->first()->id === $claim->id)
                ->assertSee(route('donation-claims.show', $claim), false);
        }
    }
}

<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;

class Pbi40AdminDashboardTest extends DuskTestCase
{
    // DuskTestCase refuses any database except the dedicated MySQL santap_dusk.
    use DatabaseMigrations;

    public function test_admin_reads_four_metrics_refreshes_and_keeps_validation_navigation_on_mobile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $listing = FoodListing::factory()->create(['name' => 'Pengajuan PBI40']);
        $donation = FoodListing::factory()->approved()->create();
        $order = Order::factory()->create();
        Order::factory()->create(['order_status' => 'cancelled', 'created_at' => '2020-01-01 00:00:00']);
        foreach ([2, 3] as $quantity) {
            $order->items()->create(['food_listing_id' => $donation->id, 'quantity' => $quantity,
                'price' => 10000, 'subtotal' => $quantity * 10000]);
        }
        DonationClaim::factory()->count(2)->create(['food_listing_id' => $donation->id]);

        $this->browse(function (Browser $browser) use ($admin, $listing) {
            $browser->resize(1440, 1000)->visit('/login')->type('email', $admin->email)
                ->type('password', 'password')->click('@login-submit')->waitForLocation('/dashboard')
                ->assertSeeIn('@admin-activity', 'Total Pesanan')
                ->assertSeeIn('@admin-activity', 'Total Klaim Donasi')
                ->assertSeeIn('@admin-activity', 'Pengajuan Menunggu Validasi')
                ->assertSeeIn('@admin-activity', 'Total Makanan Terdaftar')
                ->assertSeeIn('@dashboard-count-orders', '2')->assertSeeIn('@dashboard-count-claims', '2')
                ->assertSeeIn('@dashboard-count-pending', '1')->assertSeeIn('@dashboard-count-listings', '2')
                ->assertSeeIn('@admin-activity', 'Seluruh periode.')
                ->assertSeeIn('@admin-activity', 'bukan transaksi berhasil')
                ->screenshot('pbi40-admin-metrics-desktop');
            Order::factory()->create();
            $browser->refresh()->waitFor('@admin-activity-metrics')->assertSeeIn('@dashboard-count-orders', '3')
                ->resize(390, 844)->assertVisible('@dashboard-count-listings')
                ->screenshot('pbi40-admin-metrics-mobile');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
            $browser->click('@admin-submissions-dashboard-link')->waitForLocation('/admin/food-submissions')
                ->assertSee($listing->name);
        });
    }

    public function test_admin_empty_dashboard_displays_zeroes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->visit('/dashboard')->assertVisible('@admin-activity-empty');
            foreach (['orders', 'claims', 'pending', 'listings'] as $key) {
                $browser->assertSeeIn('@dashboard-count-'.$key, '0');
            }
            $browser->assertSee('Tidak ada pengajuan yang menunggu validasi.')
                ->screenshot('pbi40-admin-empty-desktop');
        });
    }

    public static function otherRoles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('otherRoles')]
    public function test_other_role_dashboard_retains_owned_activity_without_admin_metrics(string $role): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $user = ['vendor' => $vendor, 'customer' => $customer, 'relawan' => $relawan][$role];
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Makanan pemilik PBI40']);
        $order = Order::factory()->create(['user_id' => $customer->id, 'vendor_id' => $vendor->id]);
        $claim = DonationClaim::factory()->create(['user_id' => $relawan->id, 'food_listing_id' => $listing->id]);
        $otherListing = FoodListing::factory()->create(['name' => 'Makanan vendor lain PBI40']);
        $otherOrder = Order::factory()->create();
        $otherClaim = DonationClaim::factory()->create(['food_listing_id' => $otherListing->id]);
        $this->browse(function (Browser $browser) use ($user, $role, $listing, $order, $claim, $otherListing, $otherOrder, $otherClaim) {
            $browser->resize(390, 844)->visit('/login')->type('email', $user->email)
                ->type('password', 'password')->click('@login-submit')->waitForLocation('/dashboard')
                ->visit('/dashboard?role=admin')->assertPathIs('/dashboard')->assertMissing('@admin-activity')
                ->assertSeeIn('@authenticated-heading', $role === 'vendor'
                    ? 'Pantau dan kelola seluruh pengajuan makanan Anda.'
                    : 'Anda berhasil masuk');
            if ($role === 'vendor') {
                $browser->assertSeeIn('@dashboard-count-total', '1')->assertVisible('@dashboard-food-'.$listing->id)
                    ->assertMissing('@dashboard-food-'.$otherListing->id);
            } elseif ($role === 'customer') {
                $browser->assertVisible('@dashboard-order-'.$order->id)->assertMissing('@dashboard-order-'.$otherOrder->id);
            } else {
                $browser->assertVisible('@dashboard-claim-'.$claim->id)->assertMissing('@dashboard-claim-'.$otherClaim->id);
            }
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
            $browser->screenshot('pbi40-'.$role.'-regression-mobile');
        });
    }

    public function test_guest_dashboard_redirects_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/dashboard')->waitForLocation('/login')->assertMissing('@admin-activity');
        });
    }
}

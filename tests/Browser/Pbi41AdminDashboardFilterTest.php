<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi41AdminDashboardFilterTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function setDates(Browser $browser, string $start, string $end): void
    {
        // Native date controls receive ISO values, then the real GET form is submitted.
        $browser->script('for (const [name, value] of Object.entries('.json_encode(['start_date' => $start, 'end_date' => $end]).')) { const input=document.querySelector(`[name="${name}"]`); input.value=value; input.dispatchEvent(new Event("input",{bubbles:true})); input.dispatchEvent(new Event("change",{bubbles:true})); }');
    }

    public function test_admin_filters_period_type_status_refreshes_and_resets_on_desktop_and_mobile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Terkini']);
        $pending = FoodListing::factory()->create(['user_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00']);
        $donation = FoodListing::factory()->approved()->create(['user_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00']);
        $global = FoodListing::factory()->create(['user_id' => $vendor->id, 'name' => 'Antrean di luar periode', 'created_at' => '2020-01-01 00:00:00']);
        $order = Order::factory()->create(['vendor_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00']);
        Order::factory()->create(['vendor_id' => $vendor->id, 'created_at' => '2026-12-16 16:59:59', 'order_status' => 'cancelled']);
        Order::factory()->create(['vendor_id' => $vendor->id, 'created_at' => '2026-12-15 16:59:59']);
        DonationClaim::factory()->create(['food_listing_id' => $donation->id, 'claimed_at' => '2026-12-15 17:00:00']);
        $claim = DonationClaim::factory()->create(['food_listing_id' => $donation->id, 'status' => 'distributed',
            'vendor_name_snapshot' => 'Vendor Saat Klaim', 'claimed_at' => '2026-12-16 16:59:59']);
        DonationClaim::factory()->create(['food_listing_id' => $donation->id, 'claimed_at' => '2026-12-16 17:00:00']);
        $this->browse(function (Browser $browser) use ($admin, $order, $claim, $pending, $global) {
            $browser->resize(1440, 1000)->visit('/login')->type('email', $admin->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')->assertVisible('@admin-activity-filter')
                ->assertSeeIn('@dashboard-count-orders', '3')->assertSeeIn('@dashboard-count-claims', '3');
            $this->setDates($browser, '2026-12-16', '2026-12-16');
            $browser->select('@activity-type', 'claims')->select('@activity-status', 'distributed')
                ->click('@activity-apply')->waitFor('@activity-report-table')
                ->assertQueryStringHas('start_date', '2026-12-16')->assertQueryStringHas('type', 'claims')
                ->assertSelected('@activity-type', 'claims')->assertSelected('@activity-status', 'distributed')
                ->assertInputValue('start_date', '2026-12-16')->assertInputValue('end_date', '2026-12-16')
                ->assertSeeIn('@dashboard-count-orders', '2')->assertSeeIn('@dashboard-count-claims', '2')
                ->assertSeeIn('@dashboard-count-pending', '1')->assertSeeIn('@dashboard-count-listings', '2')
                ->assertSeeIn('@activity-period', '16/12/2026')->assertSeeIn('@activity-report-total', '1 catatan')
                ->assertSeeIn('@report-row-claims-'.$claim->id, 'Vendor Saat Klaim')
                ->assertMissing('@report-row-orders-'.$order->id)->assertSee($global->name)
                ->screenshot('pbi41-admin-filter-desktop')->refresh()->waitFor('@activity-report-table')
                ->assertSelected('@activity-status', 'distributed');
            $browser->select('@activity-type', 'orders')->assertSelected('@activity-status', '')
                ->select('@activity-status', 'pending')->click('@activity-apply')->waitFor('@activity-report-table')
                ->assertVisible('@report-row-orders-'.$order->id)->assertSeeIn('@activity-report-total', '1 catatan');
            $browser->select('@activity-type', 'submissions')->select('@activity-status', 'pending')
                ->click('@activity-apply')->waitFor('@activity-report-table')->assertVisible('@report-row-submissions-'.$pending->id)
                ->resize(390, 844)->screenshot('pbi41-admin-filter-mobile')
                ->scrollIntoView('@admin-report')->screenshot('pbi41-admin-report-mobile');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
            $browser->click('@activity-reset')->waitForLocation('/dashboard')->assertQueryStringMissing('start_date')
                ->assertSelected('@activity-type', 'all')->assertInputValue('start_date', '')
                ->assertSeeIn('@activity-period', 'Seluruh periode.')->assertSeeIn('@dashboard-count-orders', '3')
                ->assertSeeIn('@dashboard-count-pending', '2');
        });
    }

    public function test_admin_validation_errors_and_empty_period_are_visible(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Order::factory()->create(['created_at' => '2020-01-01 00:00:00']);
        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)->resize(390, 844)->visit('/dashboard');
            $this->setDates($browser, '2026-12-17', '2026-12-16');
            $browser->click('@activity-apply')->waitFor('@validation-errors')->assertSeeIn('@validation-errors', 'Tanggal Akhir tidak boleh sebelum Tanggal Mulai.')
                ->assertInputValue('start_date', '2026-12-17')->assertInputValue('end_date', '2026-12-16')
                ->screenshot('pbi41-admin-validation-mobile');
            $this->setDates($browser, '2026-12-16', '');
            $browser->click('@activity-apply')->waitFor('@validation-errors')->assertSeeIn('@validation-errors', 'wajib diisi berpasangan');
            $this->setDates($browser, '2026-12-16', '2026-12-16');
            $browser->select('@activity-type', 'orders');
            // Forge a status absent from the allowlist to verify server validation through the real form.
            $browser->script('const select=document.querySelector("[name=status]");const option=new Option("Invalid","paid");select.append(option);select.value="paid";');
            $browser->click('@activity-apply')->waitFor('@validation-errors')->assertSeeIn('@validation-errors', 'Status tidak sesuai dengan jenis aktivitas.')
                ->click('@activity-reset')->waitForLocation('/dashboard');
            $this->setDates($browser, '2026-12-16', '2026-12-16');
            $browser->click('@activity-apply')->waitFor('@activity-report-empty')->assertSeeIn('@dashboard-count-orders', '0')
                ->assertSeeIn('@admin-activity-empty', 'pada periode ini')->screenshot('pbi41-admin-empty-mobile');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
        });
    }

    public function test_admin_pagination_preserves_filters_and_tie_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $orders = Order::factory()->count(12)->create(['user_id' => $customer->id, 'vendor_id' => $vendor->id,
            'order_status' => 'cancelled', 'created_at' => '2026-12-15 17:00:00']);
        $this->browse(function (Browser $browser) use ($admin, $orders) {
            $browser->loginAs($admin)->resize(1440, 1000)->visit('/dashboard');
            $this->setDates($browser, '2026-12-16', '2026-12-16');
            $browser->select('@activity-type', 'orders')->select('@activity-status', 'cancelled')
                ->click('@activity-apply')->waitFor('@activity-pagination')
                ->assertVisible('@report-row-orders-'.$orders->last()->id)->assertMissing('@report-row-orders-'.$orders->first()->id);
            $this->assertSame(10, $browser->script('return document.querySelectorAll("[dusk=activity-report-table] tbody tr").length;')[0]);
            $browser->click('[dusk="activity-pagination"] .d-sm-flex a[rel="next"]')->waitForText('12 catatan sesuai filter.')
                ->assertQueryStringHas('page', '2')->assertQueryStringHas('status', 'cancelled')
                ->assertQueryStringHas('end_date', '2026-12-16')->assertVisible('@report-row-orders-'.$orders->first()->id);
            $this->assertSame(2, $browser->script('return document.querySelectorAll("[dusk=activity-report-table] tbody tr").length;')[0]);
            $browser->resize(390, 844)->click('[dusk="activity-pagination"] .d-sm-none a[rel="prev"]')
                ->assertQueryStringHas('page', '1')->assertQueryStringHas('status', 'cancelled')
                ->assertVisible('@report-row-orders-'.$orders->last()->id)->scrollIntoView('@activity-pagination')
                ->screenshot('pbi41-admin-pagination-mobile');
            $this->assertSame(10, $browser->script('return document.querySelectorAll("[dusk=activity-report-table] tbody tr").length;')[0]);
        });
    }

    public function test_mysql_system_session_filters_exact_wib_day_boundaries_without_timezone_changes(): void
    {
        $before = DB::selectOne('SELECT @@session.time_zone AS zone')->zone;
        $this->assertSame('SYSTEM', $before);
        $admin = User::factory()->create(['role' => 'admin']);
        $included = [];
        $excluded = [];
        foreach (['2026-12-15 16:59:59', '2026-12-15 17:00:00', '2026-12-15 17:00:01',
            '2026-12-16 16:59:59', '2026-12-16 17:00:00', '2026-12-16 17:00:01'] as $i => $at) {
            $listing = FoodListing::factory()->create(['created_at' => $at]);
            $order = Order::factory()->create(['created_at' => $at]);
            $claim = DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'claimed_at' => $at, 'created_at' => '2020-01-01 00:00:00']);
            foreach (['orders' => $order, 'claims' => $claim, 'submissions' => $listing] as $type => $model) {
                $selector = '@report-row-'.$type.'-'.$model->id;
                if (in_array($i, [1, 2, 3], true)) {
                    $included[] = $selector;
                } else {
                    $excluded[] = $selector;
                }
            }
        }
        $this->browse(function (Browser $browser) use ($admin, $included, $excluded) {
            $browser->loginAs($admin)->resize(1440, 1000)->visit('/dashboard');
            $this->setDates($browser, '2026-12-16', '2026-12-16');
            $browser->click('@activity-apply')->waitFor('@activity-report-table')->assertSeeIn('@activity-report-total', '9 catatan')
                ->assertSeeIn('@dashboard-count-orders', '3')->assertSeeIn('@dashboard-count-claims', '3')
                ->assertSeeIn('@dashboard-count-pending', '3')->assertSeeIn('@dashboard-count-listings', '3')
                ->assertSeeIn('@activity-report-table', '16/12/2026 00:00:00')
                ->assertSeeIn('@activity-report-table', '16/12/2026 23:59:59');
            foreach ($included as $selector) {
                $browser->assertVisible($selector);
            }
            foreach ($excluded as $selector) {
                $browser->assertMissing($selector);
            }
            $browser->screenshot('pbi41-admin-boundary-mysql');
        });
        $this->assertSame($before, DB::selectOne('SELECT @@session.time_zone AS zone')->zone);
    }
}

<?php

namespace Tests\Browser;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use App\Queries\AdminActivityReport;
use App\Reports\AdminActivityFilter;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;

class Pbi42AdminReportExportTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_admin_applies_filters_and_uses_export_link_on_desktop_and_mobile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        FoodListing::factory()->create(['user_id' => $vendor->id]);
        Order::factory()->count(12)->create(['vendor_id' => $vendor->id, 'order_status' => 'cancelled', 'created_at' => '2026-12-15 17:00:00']);
        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->resize(1440, 1000)->visit('/login')->type('email', $admin->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')->assertVisible('@activity-export');
            $browser->script('for (const name of ["start_date", "end_date"]) { const input = document.querySelector(`[name="${name}"]`); input.value = "2026-12-16"; input.dispatchEvent(new Event("change", {bubbles:true})); }');
            $browser->select('@activity-type', 'orders')->select('@activity-status', 'cancelled')->click('@activity-apply')
                ->waitFor('@activity-report-table')->assertSeeIn('@activity-report-total', '12 catatan');
            $browser->click('[dusk="activity-pagination"] .d-none.d-sm-flex a[rel="next"]')->waitUntil('new URLSearchParams(window.location.search).get("page") === "2"');
            // Pagination can reorder query parameters; read the actual export URL instead of assuming its string order.
            $link = $browser->attribute('@activity-export', 'href');
            parse_str(parse_url($link, PHP_URL_QUERY), $params);
            $this->assertEquals(['start_date' => '2026-12-16', 'end_date' => '2026-12-16', 'type' => 'orders', 'status' => 'cancelled'], $params);
            $this->assertSame('/admin/reports/export', parse_url($link, PHP_URL_PATH));
            // Fetch the same endpoint using the authenticated browser session, then exercise the real download link.
            $browser->script('window.exportCheck = null; fetch('.json_encode($link).').then(async r => { window.exportCheck = {status:r.status, type:r.headers.get("content-type"), disposition:r.headers.get("content-disposition"), text:await r.text()}; });');
            $browser->waitUntil('window.exportCheck !== null');
            $download = $browser->script('return window.exportCheck;')[0];
            $this->assertSame(200, $download['status']);
            $this->assertStringContainsString('text/csv', $download['type']);
            $this->assertStringContainsString('attachment;', $download['disposition']);
            $this->assertSame(13, count(array_filter(explode("\r\n", $download['text']))));
            $browser->click('@activity-export')->assertPathIs('/dashboard')->assertQueryStringHas('page', '2')
                ->screenshot('pbi42-export-desktop')->resize(390, 844)->assertVisible('@activity-export')
                ->scrollIntoView('@activity-export')->screenshot('pbi42-export-mobile');
            $this->assertTrue($browser->script('return document.documentElement.scrollWidth <= window.innerWidth;')[0]);
            $browser->click('@activity-reset')->waitForLocation('/dashboard')->assertVisible('@activity-export');
            $this->assertNull(parse_url($browser->attribute('@activity-export', 'href'), PHP_URL_QUERY));
        });
    }

    public function test_mysql_keyset_export_crosses_batches_with_ties_and_null_timestamps(): void
    {
        $settings = DB::selectOne('SELECT @@session.time_zone AS zone, @@session.transaction_isolation AS isolation_level');
        $this->assertSame('SYSTEM', $settings->zone);
        $this->assertSame('REPEATABLE-READ', $settings->isolation_level);
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Batch MySQL']);
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        Order::factory()->count(505)->create(['user_id' => $customer->id, 'vendor_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00']);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00']);
        DonationClaim::factory()->count(2)->create(['user_id' => $relawan->id, 'food_listing_id' => $listing->id, 'claimed_at' => '2026-12-15 17:00:00']);
        FoodListing::factory()->count(505)->create(['user_id' => $vendor->id]);
        DB::table('food_listings')->where('id', '!=', $listing->id)->update(['created_at' => null]);
        $expected = app(AdminActivityReport::class)->query(new AdminActivityFilter)->get()->map(fn ($row) => match ($row->activity_type) {
            'claims' => '#CLAIM-'.str_pad($row->reference, 5, '0', STR_PAD_LEFT),
            'submissions' => 'Pengajuan #'.$row->reference,
            default => $row->reference,
        })->all();
        $this->browse(function (Browser $browser) use ($admin, $expected): void {
            $browser->loginAs($admin)->visit('/dashboard')->assertVisible('@activity-export');
            $browser->script('window.batchExport = null; fetch("/admin/reports/export?page=2").then(async r => { window.batchExport = {status:r.status, text:await r.text()}; });');
            $browser->waitUntil('window.batchExport !== null', 30);
            $result = $browser->script('return window.batchExport;')[0];
            $this->assertSame(200, $result['status']);
            $file = fopen('php://temp', 'w+');
            fwrite($file, $result['text']);
            rewind($file);
            fgetcsv($file, null, ',', '"', '');
            $rows = [];
            while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
                $rows[] = $row;
            }
            fclose($file);
            $this->assertCount(1013, $rows);
            $this->assertSame($expected, array_column($rows, 2));
            $this->assertCount(1013, array_unique(array_column($rows, 2)));
            $this->assertCount(505, array_filter($rows, fn ($row) => $row[0] === 'Tidak tercatat'));
        });
    }

    public static function roles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('roles')]
    public function test_non_admin_has_no_button_and_direct_export_is_forbidden(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->browse(function (Browser $browser) use ($user): void {
            $browser->resize(390, 844)->visit('/login')->type('email', $user->email)->type('password', 'password')
                ->click('@login-submit')->waitForLocation('/dashboard')->assertMissing('@activity-export')
                ->visit('/admin/reports/export')->assertSee('403');
        });
    }
}

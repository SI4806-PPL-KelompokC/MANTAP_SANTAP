<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use App\Queries\AdminActivityReport;
use App\Reports\AdminActivityCsv;
use App\Reports\AdminActivityFilter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class Pbi42AdminReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function csv(array $params = []): array
    {
        $response = $this->get(route('admin.reports.export', $params))->assertOk();
        $this->assertSame('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $file = fopen('php://temp', 'w+');
        fwrite($file, substr($content, 3));
        rewind($file);
        $rows = [];
        while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($file);
        $this->assertSame(AdminActivityCsv::HEADER, array_shift($rows));

        return $rows;
    }

    public static function roles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    public function test_guest_cannot_download(): void
    {
        $this->get(route('admin.reports.export'))->assertRedirect(route('login'));
    }

    #[DataProvider('roles')]
    public function test_non_admin_cannot_download_or_see_button(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get(route('admin.reports.export'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('dusk="activity-export"', false);
    }

    public function test_download_headers_filename_and_empty_csv(): void
    {
        $this->actingAs($this->admin());
        $this->travelTo(CarbonImmutable::parse('2026-12-18 18:00:00', 'UTC'));
        $response = $this->get(route('admin.reports.export'))->assertOk();
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('santap-laporan-aktivitas-2026-12-19.csv', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertSame([], $this->csv());
    }

    private function dataset(string $at): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $listing = null;
        foreach (FoodListing::APPROVAL_STATUSES as $status) {
            $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'approval_status' => $status, 'created_at' => $at]);
        }
        foreach (Order::ORDER_STATUSES as $status) {
            Order::factory()->create(['user_id' => $customer->id, 'vendor_id' => $vendor->id, 'order_status' => $status,
                'payment_status' => $status === 'completed' ? 'paid' : 'unpaid', 'created_at' => $at]);
        }
        foreach (DonationClaim::STATUSES as $status) {
            DonationClaim::factory()->create(['user_id' => $relawan->id, 'food_listing_id' => $listing->id,
                'status' => $status, 'claimed_at' => $at, 'created_at' => '2000-01-01 00:00:00']);
        }
    }

    public static function matrix(): array
    {
        $cases = [];
        foreach ([false, true] as $period) {
            foreach (['all' => [], 'orders' => Order::ORDER_STATUSES, 'claims' => DonationClaim::STATUSES,
                'submissions' => FoodListing::APPROVAL_STATUSES] as $type => $statuses) {
                foreach ([null, ...$statuses] as $status) {
                    $cases[$type.'-'.($status ?? 'any').'-'.(int) $period] = [$type, $status, $period];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('matrix')]
    public function test_all_valid_filter_combinations_match_report(string $type, ?string $status, bool $period): void
    {
        $this->dataset('2026-12-15 17:00:00');
        $this->dataset('2020-01-01 00:00:00');
        $this->actingAs($this->admin());
        $params = ['type' => $type, 'status' => $status];
        if ($period) {
            $params += ['start_date' => '2026-12-16', 'end_date' => '2026-12-16'];
        }
        $rows = $this->csv($params);
        $expected = ($status === null ? ['all' => 12, 'orders' => 4, 'claims' => 5, 'submissions' => 3][$type] : 1) * ($period ? 1 : 2);
        $this->assertCount($expected, $rows);
        $source = app(AdminActivityReport::class)->query(AdminActivityFilter::fromValidated($params))->get();
        $this->assertSame($source->map(fn ($r) => $this->reference($r))->all(), array_column($rows, 2));
        foreach ($rows as $row) {
            $this->assertCount(5, $row);
            if ($type !== 'all') {
                $this->assertSame(AdminActivityFilter::types()[$type], $row[1]);
                if ($status !== null) {
                    $this->assertSame(AdminActivityFilter::statusesFor($type)[$status], $row[4]);
                }
            }
        }
    }

    private function reference(object $row): string
    {
        return match ($row->activity_type) {
            'claims' => '#CLAIM-'.str_pad($row->reference, 5, '0', STR_PAD_LEFT),
            'submissions' => 'Pengajuan #'.$row->reference,
            default => $row->reference,
        };
    }

    public static function invalid(): array
    {
        return [
            [['start_date' => '2026-12-16'], 'end_date'],
            [['end_date' => '2026-12-16'], 'start_date'],
            [['start_date' => '2026-12-17', 'end_date' => '2026-12-16'], 'end_date'],
            [['start_date' => '2026-02-30', 'end_date' => '2026-03-01'], 'start_date'],
            [['start_date' => ['2026-12-16'], 'end_date' => '2026-12-16'], 'start_date'],
            [['type' => 'payment'], 'type'],
            [['type' => ['orders']], 'type'],
            [['type' => 'all', 'status' => 'pending'], 'status'],
            [['type' => 'orders', 'status' => 'paid'], 'status'],
            [['type' => 'claims', 'status' => 'approved'], 'status'],
            [['type' => 'submissions', 'status' => 'completed'], 'status'],
            [['type' => 'orders', 'status' => ['pending']], 'status'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_filters_are_rejected(array $params, string $field): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.reports.export', $params))->assertRedirect(route('dashboard'))->assertSessionHasErrors($field);
    }

    public function test_wib_boundaries_use_claimed_at_and_exclude_outside_and_null_dates(): void
    {
        foreach (['2026-12-15 16:59:59', '2026-12-15 17:00:00', '2026-12-15 17:00:01',
            '2026-12-16 16:59:59', '2026-12-16 17:00:00', '2026-12-16 17:00:01'] as $at) {
            $this->dataset($at);
        }
        $nullListing = FoodListing::factory()->create();
        DB::table('food_listings')->where('id', $nullListing->id)->update(['created_at' => null]);
        $this->actingAs($this->admin());
        $rows = $this->csv(['start_date' => '2026-12-16', 'end_date' => '2026-12-16']);
        $this->assertCount(36, $rows);
        $dates = array_unique(array_column($rows, 0));
        sort($dates);
        $this->assertSame(['16/12/2026 00:00:00', '16/12/2026 00:00:01', '16/12/2026 23:59:59'], $dates);
        $this->assertSame([], $this->csv(['start_date' => '1990-01-01', 'end_date' => '1990-01-01']));
    }

    public function test_keyset_crosses_batches_ties_types_and_null_dates_without_offset_or_duplicates(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        Order::factory()->count(505)->create(['user_id' => $customer->id, 'vendor_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00']);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00']);
        DonationClaim::factory()->count(2)->create(['user_id' => User::factory()->create(['role' => 'relawan'])->id, 'food_listing_id' => $listing->id, 'claimed_at' => '2026-12-15 17:00:00']);
        FoodListing::factory()->count(505)->create(['user_id' => $vendor->id, 'created_at' => '2000-01-01']);
        DB::table('food_listings')->where('id', '!=', $listing->id)->update(['created_at' => null]);
        $this->actingAs($this->admin());
        $expected = app(AdminActivityReport::class)->query(new AdminActivityFilter)->get()->map(fn ($r) => $this->reference($r))->all();
        DB::enableQueryLog();
        $rows = $this->csv(['page' => 'ignored-even-if-invalid']);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertCount(1013, $rows);
        $this->assertSame($expected, array_column($rows, 2));
        $this->assertCount(count($rows), array_unique(array_column($rows, 2)));
        $this->assertCount(505, array_filter($rows, fn ($r) => $r[0] === 'Tidak tercatat'));
        $batches = array_filter($queries, fn ($q) => str_contains($q['query'], 'as "activities"'));
        $this->assertCount(3, $batches);
        foreach ($batches as $query) {
            $this->assertStringNotContainsString('offset', strtolower($query['query']));
        }
        $dashboard = $this->get(route('dashboard', ['page' => 2]))->assertOk();
        $this->assertCount(10, $dashboard->viewData('activityRows'));
        $this->assertSame(1013, $dashboard->viewData('activityRows')->total());
    }

    public function test_snapshot_legacy_fallback_and_multi_item_order_keep_one_row(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor baru']);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);
        $order = Order::factory()->create(['vendor_id' => $vendor->id, 'vendor_name_snapshot' => 'Vendor historis']);
        foreach ([1, 2] as $quantity) {
            $order->items()->create(['food_listing_id' => $listing->id, 'quantity' => $quantity, 'price' => 10000, 'subtotal' => 10000 * $quantity]);
        }
        $legacy = Order::factory()->create(['vendor_id' => $vendor->id, 'vendor_name_snapshot' => '']);
        $claim = DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'vendor_name_snapshot' => 'Vendor klaim lama']);
        $legacyClaim = DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'vendor_name_snapshot' => null]);
        $vendor->update(['name' => 'Vendor berubah']);
        $listing->update(['name' => 'Makanan berubah']);
        $this->actingAs($this->admin());
        $rows = $this->csv();
        $byReference = array_column($rows, 3, 2);
        $this->assertCount(5, $rows);
        $this->assertSame('Vendor historis', $byReference[$order->order_code]);
        $this->assertSame('Vendor berubah', $byReference[$legacy->order_code]);
        $this->assertSame('Vendor klaim lama', $byReference[$claim->referenceCode()]);
        $this->assertSame('Vendor berubah', $byReference[$legacyClaim->referenceCode()]);
        $this->assertSame('Vendor berubah', $byReference['Pengajuan #'.$listing->id]);
    }

    public static function unsafeText(): array
    {
        return array_map(fn ($value) => [$value], ['=1+1', '+SUM(1)', '-1+2', '@SUM(1)', " \t=1+1", "\r\n+1", "\u{00A0}@SUM(1)"]);
    }

    #[DataProvider('unsafeText')]
    public function test_formula_injection_is_blocked_for_database_text_columns(string $text): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => $text]);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);
        Order::factory()->create(['vendor_id' => $vendor->id, 'vendor_name_snapshot' => $text, 'order_code' => $text]);
        DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'vendor_name_snapshot' => $text, 'status' => $text]);
        $this->actingAs($this->admin());
        $rows = $this->csv();
        foreach ($rows as $row) {
            $this->assertSame("'".$text, $row[3]);
            if ($row[1] === 'Pesanan') {
                $this->assertSame("'".$text, $row[2]);
            } elseif ($row[1] === 'Klaim Donasi') {
                $this->assertSame("'".$text, $row[4]);
            }
        }
    }

    public function test_csv_roundtrips_quotes_commas_newlines_and_indonesian_without_private_fields(): void
    {
        $name = "Warung Ibu, \"Berkah\"\nSayur & café Indonesia";
        Order::factory()->create(['vendor_name_snapshot' => $name]);
        $this->actingAs($this->admin());
        $rows = $this->csv();
        $this->assertSame($name, $rows[0][3]);
        $this->assertCount(5, $rows[0]);
        $this->assertStringNotContainsString('@example', implode(',', $rows[0]));
        $this->assertStringNotContainsString('password', implode(',', $rows[0]));
    }

    public function test_preparation_failure_redirects_safely_with_filters_and_retry_button(): void
    {
        $this->mock(AdminActivityCsv::class)->shouldReceive('prepare')->once()->andThrow(new RuntimeException('private SQL detail must not reach user'));
        $this->actingAs($this->admin());
        $params = ['type' => 'orders', 'status' => 'cancelled', 'start_date' => '2026-12-16', 'end_date' => '2026-12-16'];
        $this->get(route('admin.reports.export', $params))->assertRedirect(route('dashboard', AdminActivityFilter::fromValidated($params)->parameters()))
            ->assertSessionHas('error', 'Ekspor laporan gagal. Silakan coba lagi melalui tombol Export CSV.');
        $this->get(route('dashboard', $params))->assertOk()->assertSee('Ekspor laporan gagal.')
            ->assertDontSee('private SQL detail')->assertSee('dusk="activity-export"', false);
    }

    public function test_temp_file_is_closed_after_download_and_query_failure(): void
    {
        $this->actingAs($this->admin());
        $file = tmpfile();
        fwrite($file, 'test');
        rewind($file);
        $uri = stream_get_meta_data($file)['uri'];
        $this->mock(AdminActivityCsv::class)->shouldReceive('prepare')->once()->andReturn($file);
        $this->assertSame('test', $this->get(route('admin.reports.export'))->assertOk()->streamedContent());
        $this->assertFalse(is_resource($file));
        $this->assertFileDoesNotExist($uri);
        $this->app->forgetInstance(AdminActivityCsv::class);
        $this->mock(AdminActivityReport::class)->shouldReceive('query')->once()->andThrow(new RuntimeException('query failed'));
        $before = glob(sys_get_temp_dir().'/php*');
        try {
            app(AdminActivityCsv::class)->prepare(new AdminActivityFilter);
            $this->fail('Query failure must propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('query failed', $exception->getMessage());
        }
        $this->assertSame($before, glob(sys_get_temp_dir().'/php*'));
    }

    public function test_button_uses_applied_filters_only_and_drops_page_and_unknown_parameters(): void
    {
        $this->actingAs($this->admin());
        $params = ['type' => 'orders', 'status' => 'pending', 'page' => 2, 'untrusted' => 'value'];
        $response = $this->get(route('dashboard', $params))->assertOk();
        $response->assertSee(route('admin.reports.export', ['type' => 'orders', 'status' => 'pending']));
        $response->assertSee('Export CSV');
    }
}

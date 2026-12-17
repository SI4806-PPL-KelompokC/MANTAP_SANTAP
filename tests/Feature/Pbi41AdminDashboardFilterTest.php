<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\User;
use App\Queries\AdminActivityReport;
use App\Queries\AdminActivitySummary;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Pbi41AdminDashboardFilterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function dataset(string $at): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $customer = User::factory()->create(['role' => 'customer']);
        $relawan = User::factory()->create(['role' => 'relawan']);
        $listings = [];
        foreach (FoodListing::APPROVAL_STATUSES as $status) {
            $listings[$status] = FoodListing::factory()->create(['user_id' => $vendor->id,
                'approval_status' => $status, 'created_at' => $at, 'expiry_date' => '2020-01-01', 'available_quantity' => 0]);
        }
        foreach (Order::ORDER_STATUSES as $status) {
            Order::factory()->create(['user_id' => $customer->id, 'vendor_id' => $vendor->id,
                'order_status' => $status, 'payment_status' => $status === 'completed' ? 'paid' : 'unpaid', 'created_at' => $at]);
        }
        foreach (DonationClaim::STATUSES as $status) {
            DonationClaim::factory()->create(['user_id' => $relawan->id, 'food_listing_id' => $listings['approved']->id,
                'status' => $status, 'claimed_at' => $at, 'created_at' => '2020-01-01 00:00:00']);
        }
    }

    public static function statusMatrix(): array
    {
        $types = ['all' => [null], 'orders' => [null, 'pending', 'confirmed', 'completed', 'cancelled'],
            'claims' => [null, 'claimed', 'picked_up', 'distributed', 'completed', 'cancelled'],
            'submissions' => [null, 'pending', 'approved', 'rejected']];
        $cases = [];
        foreach ([false, true] as $period) {
            foreach ($types as $type => $statuses) {
                foreach ($statuses as $status) {
                    $cases[$type.'-'.($status ?? 'all').'-'.($period ? 'period' : 'all-dates')] = [$type, $status, $period];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('statusMatrix')]
    public function test_admin_filters_each_type_and_status_without_changing_other_cards(string $type, ?string $status, bool $period): void
    {
        $this->dataset('2026-12-15 17:00:00');
        $this->dataset('2020-01-01 00:00:00');
        $params = ['type' => $type, 'status' => $status];
        if ($period) {
            $params += ['start_date' => '2026-12-16', 'end_date' => '2026-12-16'];
        }
        $multiplier = $period ? 1 : 2;
        $expected = ($status !== null ? 1 : ['all' => 12, 'orders' => 4, 'claims' => 5, 'submissions' => 3][$type]) * $multiplier;
        $response = $this->actingAs($this->admin())->get('/dashboard?'.http_build_query($params))->assertOk()
            ->assertViewHas('adminActivity', ['orders' => 4 * $multiplier, 'claims' => 5 * $multiplier,
                'pending' => $multiplier, 'listings' => 3 * $multiplier])
            ->assertViewHas('summary', ['pending' => 2]);
        $rows = $response->viewData('activityRows');
        $this->assertSame($expected, $rows->total());
        $this->assertLessThanOrEqual(10, $rows->count());
        foreach ($rows as $row) {
            if ($type !== 'all') {
                $this->assertSame($type, $row->activity_type);
            }
            if ($status !== null) {
                $this->assertSame($status, $row->activity_status);
            }
        }
        $filter = $response->viewData('activityFilter');
        $this->assertSame($expected, app(AdminActivityReport::class)->query($filter)->count());
    }

    public function test_wib_boundaries_and_claim_date_are_applied_once_to_all_metrics(): void
    {
        $dates = ['2026-12-15 16:59:59', '2026-12-15 17:00:00', '2026-12-15 17:00:01',
            '2026-12-16 16:59:59', '2026-12-16 17:00:00', '2026-12-16 17:00:01'];
        $included = [];
        $excluded = [];
        foreach ($dates as $i => $at) {
            $listing = FoodListing::factory()->create(['created_at' => $at]);
            $order = Order::factory()->create(['created_at' => $at]);
            $claim = DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'claimed_at' => $at,
                'created_at' => '2020-01-01 00:00:00', 'picked_up_at' => '2027-01-01 00:00:00']);
            foreach (['orders' => $order, 'claims' => $claim, 'submissions' => $listing] as $type => $model) {
                if (in_array($i, [1, 2, 3], true)) {
                    $included[] = $type.'-'.$model->id;
                } else {
                    $excluded[] = $type.'-'.$model->id;
                }
            }
        }
        $response = $this->actingAs($this->admin())->get('/dashboard?start_date=2026-12-16&end_date=2026-12-16')
            ->assertOk()->assertViewHas('adminActivity', ['orders' => 3, 'claims' => 3, 'pending' => 3, 'listings' => 3])
            ->assertSeeText('16/12/2026 00:00:00')->assertSeeText('16/12/2026 23:59:59');
        $keys = $response->viewData('activityRows')->map(fn ($row) => $row->activity_type.'-'.$row->id)->all();
        $this->assertEqualsCanonicalizing($included, $keys);
        $this->assertEmpty(array_intersect($excluded, $keys));
        $filter = $response->viewData('activityFilter');
        $this->assertSame('2026-12-15 17:00:00', $filter->startUtc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-16 17:00:00', $filter->endUtc()->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', config('app.timezone'));
    }

    public static function invalidFilters(): array
    {
        return [
            'start only' => [['start_date' => '2026-12-16'], 'end_date'],
            'end only' => [['end_date' => '2026-12-16'], 'start_date'],
            'reversed' => [['start_date' => '2026-12-17', 'end_date' => '2026-12-16'], 'end_date'],
            'impossible start' => [['start_date' => '2026-02-30', 'end_date' => '2026-03-01'], 'start_date'],
            'impossible end' => [['start_date' => '2026-02-01', 'end_date' => '2026-02-30'], 'end_date'],
            'wrong format' => [['start_date' => '16/12/2026', 'end_date' => '2026-12-16'], 'start_date'],
            'datetime supplied' => [['start_date' => '2026-12-16 00:00:00', 'end_date' => '2026-12-16'], 'start_date'],
            'date array' => [['start_date' => ['2026-12-16'], 'end_date' => '2026-12-16'], 'start_date'],
            'unknown type' => [['type' => 'donation'], 'type'],
            'type array' => [['type' => ['orders']], 'type'],
            'all status' => [['type' => 'all', 'status' => 'pending'], 'status'],
            'missing type with status' => [['status' => 'pending'], 'status'],
            'payment status' => [['type' => 'orders', 'status' => 'paid'], 'status'],
            'claim order status' => [['type' => 'claims', 'status' => 'confirmed'], 'status'],
            'approval availability' => [['type' => 'submissions', 'status' => 'active'], 'status'],
            'unknown status' => [['type' => 'orders', 'status' => 'hacked'], 'status'],
            'status array' => [['type' => 'orders', 'status' => ['pending']], 'status'],
            'page zero' => [['page' => 0], 'page'],
            'page array' => [['page' => [1]], 'page'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_rejected_and_old_input_renders_safely(array $params, string $field): void
    {
        $this->actingAs($this->admin())->get('/dashboard?'.http_build_query($params))
            ->assertRedirect('/dashboard')->assertSessionHasErrors($field);
        $this->withCookie(config('session.cookie'), session()->getId())->get('/dashboard')
            ->assertOk()->assertSee('dusk="validation-errors"', false);
    }

    public function test_empty_filters_and_empty_period_are_distinct_from_query_errors(): void
    {
        $this->dataset('2020-01-01 00:00:00');
        $this->actingAs($this->admin())->get('/dashboard?start_date=&end_date=&type=all&status=')
            ->assertOk()->assertViewHas('adminActivity', ['orders' => 4, 'claims' => 5, 'pending' => 1, 'listings' => 3]);
        $response = $this->get('/dashboard?start_date=2026-12-16&end_date=2026-12-16')->assertOk()
            ->assertViewHas('adminActivity', ['orders' => 0, 'claims' => 0, 'pending' => 0, 'listings' => 0])
            ->assertSee('dusk="activity-report-empty"', false)->assertDontSee('dusk="activity-report-error"', false)
            ->assertSeeText('Antrean validasi — seluruh periode.');
        $this->assertSame(0, $response->viewData('activityRows')->total());
    }

    public function test_pagination_keeps_filters_has_stable_order_and_unpaginated_query_is_reusable(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        Order::factory()->count(12)->create(['vendor_id' => $vendor->id, 'created_at' => '2026-12-15 17:00:00', 'order_status' => 'cancelled']);
        $params = ['start_date' => '2026-12-16', 'end_date' => '2026-12-16', 'type' => 'orders', 'status' => 'cancelled'];
        $first = $this->actingAs($this->admin())->get('/dashboard?'.http_build_query($params))->assertOk();
        $rows = $first->viewData('activityRows');
        $this->assertCount(10, $rows);
        parse_str(parse_url($rows->nextPageUrl(), PHP_URL_QUERY), $nextParams);
        $this->assertEquals($params + ['page' => '2'], $nextParams);
        $next = $this->get($rows->nextPageUrl())->assertOk()->viewData('activityRows');
        $this->assertCount(2, $next);
        $this->assertEmpty(array_intersect($rows->pluck('id')->all(), $next->pluck('id')->all()));
        $this->assertGreaterThan($next->first()->id, $rows->last()->id);
        $this->assertCount(12, app(AdminActivityReport::class)->query($first->viewData('activityFilter'))->get());
        $this->get('/dashboard')->assertOk()->assertViewHas('activityFilter', fn ($f) => $f->parameters() === []);
    }

    public function test_snapshots_legacy_fallback_escaping_and_multiple_items_keep_one_order_row(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Vendor Terbaru']);
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);
        $snapshot = Order::factory()->create(['vendor_id' => $vendor->id, 'vendor_name_snapshot' => 'Vendor Saat Order']);
        foreach ([2, 3] as $quantity) {
            $snapshot->items()->create(['food_listing_id' => $listing->id, 'quantity' => $quantity, 'price' => 10000, 'subtotal' => 10000 * $quantity]);
        }
        $legacy = Order::factory()->create(['vendor_id' => $vendor->id, 'vendor_name_snapshot' => null]);
        $claim = DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'vendor_name_snapshot' => 'Vendor Saat Klaim']);
        $legacyClaim = DonationClaim::factory()->create(['food_listing_id' => $listing->id, 'vendor_name_snapshot' => null]);
        $vendor->update(['name' => 'Vendor Setelah Edit']);
        $listing->update(['name' => 'Nama Makanan Diubah']);
        $response = $this->actingAs($this->admin())->get('/dashboard')->assertOk();
        $rows = $response->viewData('activityRows')->keyBy(fn ($row) => $row->activity_type.'-'.$row->id);
        $this->assertCount(5, $rows);
        $this->assertSame('Vendor Saat Order', $rows['orders-'.$snapshot->id]->vendor_name);
        $this->assertSame('Vendor Saat Klaim', $rows['claims-'.$claim->id]->vendor_name);
        $this->assertSame('Vendor Setelah Edit', $rows['orders-'.$legacy->id]->vendor_name);
        $this->assertSame('Vendor Setelah Edit', $rows['claims-'.$legacyClaim->id]->vendor_name);
        $snapshot->update(['vendor_name_snapshot' => '<script>alert(1)</script>']);
        $this->get('/dashboard')->assertOk()->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_report_failure_preserves_cards_and_filter_retry_without_zero_results(): void
    {
        $this->mock(AdminActivityReport::class, function ($mock) {
            $mock->shouldReceive('query')->once()->andThrow(new QueryException('sqlite', 'select broken', [], new PDOException('private detail')));
        });
        $this->dataset('2026-12-15 17:00:00');
        $this->actingAs($this->admin())->get('/dashboard?start_date=2026-12-16&end_date=2026-12-16&type=claims&status=claimed')
            ->assertOk()->assertViewHas('adminActivity', ['orders' => 4, 'claims' => 5, 'pending' => 1, 'listings' => 3])
            ->assertViewHas('activityRows', null)->assertSee('dusk="activity-report-error"', false)
            ->assertDontSee('dusk="activity-report-empty"', false)->assertDontSeeText('private detail')
            ->assertSee('start_date=2026-12-16', false)->assertSee('status=claimed', false);
    }

    public static function nonAdminRoles(): array
    {
        return [['vendor'], ['customer'], ['relawan']];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admin_ignores_admin_parameters_without_accessing_report(string $role): void
    {
        $this->mock(AdminActivitySummary::class, fn ($mock) => $mock->shouldNotReceive('get'));
        $this->mock(AdminActivityReport::class, fn ($mock) => $mock->shouldNotReceive('query'));
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/dashboard?type=orders&status=invalid&start_date=invalid')
            ->assertOk()->assertViewHas('activityRows', null)->assertDontSee('dusk="admin-activity-filter"', false)
            ->assertDontSee('dusk="admin-report"', false);
    }

    public function test_guest_cannot_access_report(): void
    {
        $this->get('/dashboard?type=orders')->assertRedirect('/login');
    }
}

<?php

namespace App\Queries;

use App\Reports\AdminActivityFilter;
use Illuminate\Database\Query\Builder;

class AdminActivityReport
{
    public function __construct(private readonly AdminActivitySummary $summary) {}

    /** Unpaginated query shared with future PBI-42. Each source contributes exactly one row per parent. */
    public function query(AdminActivityFilter $filter): Builder
    {
        $sources = $filter->type === 'all' ? ['orders', 'claims', 'submissions'] : [$filter->type];
        $union = null;
        foreach ($sources as $type) {
            [$query, $table, $date, $status, $reference] = match ($type) {
                'orders' => [$this->summary->orders($filter), 'orders', 'created_at', 'order_status', 'order_code'],
                'claims' => [$this->summary->claims($filter), 'donation_claims', 'claimed_at', 'status', 'id'],
                'submissions' => [$this->summary->submissions($filter), 'food_listings', 'created_at', 'approval_status', 'id'],
            };
            if ($type === 'claims') {
                $query->leftJoin('food_listings as report_listing', 'report_listing.id', '=', 'donation_claims.food_listing_id')
                    ->leftJoin('users as report_vendor', 'report_vendor.id', '=', 'report_listing.user_id');
            } else {
                $query->leftJoin('users as report_vendor', 'report_vendor.id', '=', $table.'.'.($type === 'orders' ? 'vendor_id' : 'user_id'));
            }
            if ($filter->status !== null && $filter->status !== '') {
                $query->where($table.'.'.$status, $filter->status);
            }
            $query->select($table.'.id', $table.'.'.$date.' as event_at', $table.'.'.$status.' as activity_status')
                ->selectRaw('? as activity_type', [$type])
                ->selectRaw('CAST('.$table.'.'.$reference.' AS CHAR) as reference');
            $vendor = $type === 'submissions' ? 'report_vendor.name' : "COALESCE(NULLIF($table.vendor_name_snapshot, ''), report_vendor.name)";
            $query->selectRaw("COALESCE($vendor, 'Vendor tidak tersedia') as vendor_name");
            $base = $query->toBase();
            $union = $union === null ? $base : $union->unionAll($base);
        }

        return $union->getConnection()->query()->fromSub($union, 'activities')
            ->orderByDesc('event_at')->orderBy('activity_type')->orderByDesc('id');
    }
}

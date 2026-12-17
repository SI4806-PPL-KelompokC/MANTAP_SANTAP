<?php

namespace App\Queries;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use App\Reports\AdminActivityFilter;
use Illuminate\Database\Eloquent\Builder;

class AdminActivitySummary
{
    public function orders(AdminActivityFilter $filter): Builder
    {
        return $filter->applyPeriod(Order::query(), 'orders.created_at');
    }

    public function claims(AdminActivityFilter $filter): Builder
    {
        return $filter->applyPeriod(DonationClaim::query(), 'donation_claims.claimed_at');
    }

    public function submissions(AdminActivityFilter $filter): Builder
    {
        return $filter->applyPeriod(FoodListing::query(), 'food_listings.created_at');
    }

    /**
     * Period applies to cards; type/status apply only to the report. Count parent rows, not successful transactions.
     *
     * @return array{orders: int, claims: int, pending: int, listings: int}
     */
    public function get(?AdminActivityFilter $filter = null): array
    {
        $filter ??= new AdminActivityFilter;

        return [
            'orders' => $this->orders($filter)->count(),
            'claims' => $this->claims($filter)->count(),
            'pending' => $this->submissions($filter)->where('approval_status', 'pending')->count(),
            'listings' => $this->submissions($filter)->count(),
        ];
    }
}

<?php

namespace App\Queries;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;

class AdminActivitySummary
{
    /**
     * Count recorded activity across all dates and statuses, not successful transactions.
     * Each count reads its parent table directly, so child rows cannot multiply it.
     *
     * @return array{orders: int, claims: int, pending: int, listings: int}
     */
    public function get(): array
    {
        return [
            'orders' => Order::query()->count(),
            'claims' => DonationClaim::query()->count(),
            'pending' => FoodListing::query()->where('approval_status', 'pending')->count(),
            'listings' => FoodListing::query()->count(),
        ];
    }
}

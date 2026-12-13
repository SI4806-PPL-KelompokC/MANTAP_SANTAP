<?php

namespace App\Models;

use Database\Factories\DonationClaimFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationClaim extends Model
{
    /** @use HasFactory<DonationClaimFactory> */
    use HasFactory;

    public const STATUSES = ['claimed', 'picked_up', 'distributed', 'completed', 'cancelled'];

    public const ACTIVE_STATUSES = ['claimed', 'picked_up', 'distributed'];

    protected $fillable = [
        'food_listing_id',
        'user_id',
        'vendor_name_snapshot',
        'food_name_snapshot',
        'pickup_location_snapshot',
        'pickup_time_start_snapshot',
        'pickup_time_end_snapshot',
        'quantity',
        'status',
        'pickup_notes',
        'proof_photo',
        'claimed_at',
        'picked_up_at',
        'distributed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'claimed_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'distributed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Relawan yang melakukan klaim.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Food listing yang diklaim.
     */
    public function foodListing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class);
    }
}


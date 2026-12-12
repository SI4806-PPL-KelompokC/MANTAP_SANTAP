<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodListingDecisionHistory extends Model
{
    use HasFactory;

    public const ACTION_REJECTED = 'rejected';

    public const ACTION_RESUBMITTED = 'resubmitted';

    public const ACTION_APPROVED = 'approved';

    public const ACTIONS = [
        self::ACTION_REJECTED,
        self::ACTION_RESUBMITTED,
        self::ACTION_APPROVED,
    ];

    public const ACTION_LABELS = [
        self::ACTION_REJECTED => 'Ditolak Admin',
        self::ACTION_RESUBMITTED => 'Diajukan Ulang Vendor',
        self::ACTION_APPROVED => 'Disetujui Admin',
    ];

    protected $fillable = [
        'food_listing_id',
        'actor_id',
        'action',
        'approval_status_from',
        'approval_status_to',
        'notes',
    ];

    public function foodListing(): BelongsTo
    {
        return $this->belongsTo(FoodListing::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

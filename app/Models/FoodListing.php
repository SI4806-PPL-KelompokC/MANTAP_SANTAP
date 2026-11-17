<?php

namespace App\Models;

use Database\Factories\FoodListingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodListing extends Model
{
    /** @use HasFactory<FoodListingFactory> */
    use HasFactory;

    public const MECHANISMS = ['donation', 'special_discount'];

    public const APPROVAL_STATUSES = ['pending', 'approved', 'rejected'];

    public const STATUSES = ['pending', 'active', 'completed', 'cancelled'];

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'category',
        'initial_quantity',
        'available_quantity',
        'pickup_location',
        'pickup_time_start',
        'pickup_time_end',
        'expiry_date',
        'price',
        'discount_percentage',
        'photo',
        'mechanism',
        'approval_status',
        'revision_notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'initial_quantity' => 'integer',
            'available_quantity' => 'integer',
            'expiry_date' => 'date',
            'price' => 'decimal:2',
            'discount_percentage' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function donationClaims(): HasMany
    {
        return $this->hasMany(DonationClaim::class);
    }
}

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

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'food_listing_id');
    }

    public function isOutOfStock(): bool
    {
        return (int) $this->available_quantity <= 0;
    }

    public function decisionHistories(): HasMany
    {
        return $this->hasMany(FoodListingDecisionHistory::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function isExpired(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        $today = now()->toDateString();
        $expiryDate = $this->expiry_date->toDateString();

        if ($expiryDate < $today) {
            return true;
        }

        if ($expiryDate === $today && filled($this->pickup_time_end)) {
            $endTime = strlen((string) $this->pickup_time_end) === 5
                ? $this->pickup_time_end.':00'
                : (string) $this->pickup_time_end;

            return $endTime < now()->format('H:i:s');
        }

        return false;
    }

    public function isRevisable(): bool
    {
        return $this->approval_status === 'rejected'
            && $this->status === 'pending'
            && ! $this->isExpired();
    }
}

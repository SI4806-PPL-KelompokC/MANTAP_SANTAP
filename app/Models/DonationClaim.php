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

    public const STATUSES = [
        'claimed',
        'picked_up',
        'distributed',
        'completed',
        'cancelled',
    ];

    public const ACTIVE_STATUSES = [
        'claimed',
        'picked_up',
        'distributed',
    ];

    public const STATUS_META = [
        'claimed' => [
            'class' => 'bg-info-subtle text-info-emphasis border-info-subtle',
            'label' => 'Menunggu Pengambilan',
        ],
        'picked_up' => [
            'class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
            'label' => 'Sudah Diambil',
        ],
        'distributed' => [
            'class' => 'bg-primary-subtle text-primary-emphasis border-primary-subtle',
            'label' => 'Didistribusikan',
        ],
        'completed' => [
            'class' => 'bg-success-subtle text-success-emphasis border-success-subtle',
            'label' => 'Selesai',
        ],
        'cancelled' => [
            'class' => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
            'label' => 'Dibatalkan',
        ],
    ];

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
        'distribution_notes',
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

    /**
     * Mengembalikan metadata label dan class badge
     * status klaim secara konsisten (DEC-023).
     *
     * @return array{class: string, label: string}
     */
    public static function statusMeta(?string $status): array
    {
        return self::STATUS_META[$status] ?? [
            'class' => 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle',
            'label' => ucfirst((string) $status),
        ];
    }

    /**
     * Kode referensi bukti klaim resmi.
     */
    public function referenceCode(): string
    {
        return '#CLAIM-' . str_pad(
            (string) $this->id,
            5,
            '0',
            STR_PAD_LEFT
        );
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    use HasFactory;

    public const TYPE_TRANSFER = 'transfer';

    public const TYPE_QRIS = 'qris';

    public const TYPE_LABELS = [
        self::TYPE_TRANSFER => 'Transfer Bank',
        self::TYPE_QRIS => 'QRIS',
    ];

    protected $fillable = [
        'vendor_id',
        'type',
        'account_name',
        'bank_name',
        'account_number',
        'qris_image',
        'instructions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? 'Tidak diketahui';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('vendor_id', $vendorId);
    }
}

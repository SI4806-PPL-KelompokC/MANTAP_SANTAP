<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    public const ORDER_STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    public const PAYMENT_STATUSES = ['unpaid', 'paid'];

    public const PICKUP_METHODS = ['pickup', 'delivery'];

    protected $fillable = [
        'order_code',
        'user_id',
        'vendor_id',
        'vendor_name_snapshot',
        'total_price',
        'order_status',
        'payment_status',
        'pickup_method',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
        ];
    }

    public static function generateOrderCode(): string
    {
        $datePrefix = 'ORD-' . now()->format('Ymd') . '-';

        do {
            $code = $datePrefix . strtoupper(Str::random(4));
        } while (self::where('order_code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }
}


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

    public const ORDER_STATUS_LABELS = [
        'pending' => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const PAYMENT_STATUS_LABELS = [
        'unpaid' => 'Belum Dibayar',
        'paid' => 'Sudah Dibayar',
    ];

    public const PICKUP_METHOD_LABELS = [
        'pickup' => 'Ambil Langsung di Lokasi (Self-Pickup)',
        'delivery' => 'Pengantaran oleh Vendor',
    ];

    protected $fillable = [
        'order_code',
        'user_id',
        'vendor_id',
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

    public function canBeConfirmed(): bool
    {
        return $this->order_status === 'pending';
    }

    public function canBeCompleted(): bool
    {
        return $this->order_status === 'confirmed' && $this->payment_status === 'paid';
    }

    public function canBeCancelledBeforePayment(): bool
    {
        return in_array($this->order_status, ['pending', 'confirmed'], true)
            && $this->payment_status === 'unpaid';
    }
}


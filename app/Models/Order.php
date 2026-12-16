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

    public const ORDER_STATUSES = [
        'pending',
        'confirmed',
        'completed',
        'cancelled',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid',
        'paid',
    ];

    public const PICKUP_METHODS = [
        'pickup',
        'delivery',
    ];

    public const DELIVERY_FEE_STATUSES = [
        'pending',
        'awaiting_approval',
        'approved',
        'rejected',
    ];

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

    public const DELIVERY_FEE_STATUS_LABELS = [
        'pending' => 'Menunggu Estimasi Vendor',
        'awaiting_approval' => 'Menunggu Persetujuan Pelanggan',
        'approved' => 'Ongkir Disetujui',
        'rejected' => 'Ongkir Ditolak',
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
        'delivery_address',
        'delivery_distance_km',
        'delivery_rate_per_km',
        'delivery_fee',
        'delivery_fee_status',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
            'delivery_distance_km' => 'decimal:2',
            'delivery_rate_per_km' => 'integer',
            'delivery_fee' => 'integer',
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

    /**
     * Pesanan delivery hanya bisa dikonfirmasi setelah ongkir disetujui customer.
     */
    public function canBeConfirmed(): bool
    {
        if ($this->order_status !== 'pending') {
            return false;
        }

        if ($this->pickup_method === 'delivery') {
            return $this->delivery_fee_status === 'approved';
        }

        return true;
    }

    /**
     * Pesanan hanya bisa diselesaikan setelah dikonfirmasi dan dibayar.
     */
    public function canBeCompleted(): bool
    {
        return $this->order_status === 'confirmed'
            && $this->payment_status === 'paid';
    }

    /**
     * Pesanan yang belum dibayar dapat dibatalkan,
     * kecuali ongkir delivery sudah ditolak.
     */
    public function canBeCancelledBeforePayment(): bool
    {
        if (
            ! in_array($this->order_status, ['pending', 'confirmed'], true)
            || $this->payment_status !== 'unpaid'
        ) {
            return false;
        }

        if (
            $this->pickup_method === 'delivery'
            && $this->delivery_fee_status === 'rejected'
        ) {
            return false;
        }

        return true;
    }
}
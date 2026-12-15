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
        'vendor_name_snapshot',
        'total_price',
        'order_status',
        'payment_status',
        'pickup_method',
        'notes',
        // PBI-23 — Pilihan metode pembayaran Customer (Michael)
        'payment_method_id',
        'payment_marked_at',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
            'payment_marked_at' => 'datetime',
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

    // PBI-23 — Pemilihan metode pembayaran Customer (Michael)

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    /**
     * Customer baru boleh memilih/menandai metode pembayaran setelah
     * Vendor menerima pesanan (DEC-019) dan belum ditandai sebelumnya.
     * payment_status tetap 'unpaid' di sini — hanya PBI-24 (verifikasi
     * Vendor) yang mengubahnya menjadi 'paid'.
     */
    public function canSelectPaymentMethod(): bool
    {
        return $this->order_status === 'confirmed'
            && $this->payment_status === 'unpaid'
            && $this->payment_marked_at === null;
    }
}


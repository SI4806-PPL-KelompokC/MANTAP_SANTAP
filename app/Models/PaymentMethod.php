<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PBI-22 — Metode Pembayaran Vendor (Michael).
 *
 * Model ini melengkapi kontrak yang sudah dipakai oleh
 * PaymentMethodController, PaymentMethodRequest, dan PaymentMethodFactory
 * (lihat docs/PBI-22.md §4). Tidak ada perubahan skema/bisnis baru di sini —
 * hanya realisasi kontrak yang sudah disetujui.
 *
 * DEC-018: pembayaran di luar aplikasi (transfer/QRIS). SANTAP hanya
 * menyimpan dan menampilkan informasinya, bukan memproses dana.
 */
class PaymentMethod extends Model
{
    use HasFactory;

    public const TYPE_TRANSFER = 'transfer';

    public const TYPE_QRIS = 'qris';

    public const TYPES = [self::TYPE_TRANSFER, self::TYPE_QRIS];

    public const TYPE_LABELS = [
        self::TYPE_TRANSFER => 'Transfer Bank',
        self::TYPE_QRIS     => 'QRIS',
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

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    // -------------------------------------------------------------------------
    // Scopes — dipakai PaymentMethodController (PBI-22) dan kontrak PBI-23/24
    // -------------------------------------------------------------------------

    public function scopeForVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    /**
     * Ringkasan info pembayaran untuk ditampilkan kepada Customer (PBI-23).
     * DEC-018: SANTAP hanya menampilkan info; tidak memproses dana.
     */
    public function paymentSummary(): string
    {
        return match ($this->type) {
            self::TYPE_TRANSFER => "{$this->bank_name} — {$this->account_number} a.n. {$this->account_name}",
            self::TYPE_QRIS     => "QRIS a.n. {$this->account_name}",
            default             => '-',
        };
    }
}

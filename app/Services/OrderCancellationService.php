<?php

namespace App\Services;

use App\Models\FoodListing;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Pemilik tunggal transisi penolakan/pembatalan order sebelum pembayaran terverifikasi
 * dan pengembalian stok secara atomik agar tidak terjadi double-restock (DEC-019).
 */
class OrderCancellationService
{
    public const RESULT_CANCELLED = 'cancelled';

    public const RESULT_ALREADY_PAID = 'already_paid';

    public const RESULT_INVALID_STATUS = 'invalid_status';

    /**
     * Batalkan pesanan yang belum terverifikasi pembayarannya dan kembalikan stok item tepat satu kali.
     */
    public function cancelBeforePayment(Order $order): string
    {
        return DB::transaction(function () use ($order): string {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || ! in_array($lockedOrder->order_status, ['pending', 'confirmed'], true)) {
                return self::RESULT_INVALID_STATUS;
            }

            if ($lockedOrder->payment_status === 'paid') {
                return self::RESULT_ALREADY_PAID;
            }

            $lockedOrder->order_status = 'cancelled';
            $lockedOrder->save();

            $quantitiesByListing = $lockedOrder->orderItems()
                ->orderBy('food_listing_id')
                ->get()
                ->groupBy('food_listing_id')
                ->map(fn ($items) => (int) $items->sum('quantity'));

            foreach ($quantitiesByListing as $listingId => $quantity) {
                if ($quantity <= 0) {
                    continue;
                }

                /** @var FoodListing|null $lockedListing */
                $lockedListing = FoodListing::query()
                    ->whereKey($listingId)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedListing) {
                    continue;
                }

                // Kembalikan stok tereservasi tanpa mengaktifkan ulang listing yang dibatalkan/tidak layak (DEC-017/DEC-019).
                $lockedListing->available_quantity += $quantity;
                $lockedListing->save();
            }

            return self::RESULT_CANCELLED;
        });
    }
}
//test
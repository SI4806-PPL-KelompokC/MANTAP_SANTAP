<?php

namespace App\Services;

use App\Models\FoodListing;
use App\Models\Order;

/**
 * PBI-35 — Sinkronisasi ketersediaan dan status listing makanan ketika transaksi order selesai.
 *
 * Tetap menggunakan 4 status resmi DEC-010 (pending, active, completed, cancelled).
 * Hanya mengubah food_listings.status dari 'active' menjadi 'completed' apabila:
 * 1. mechanism === 'special_discount'
 * 2. available_quantity === 0
 * 3. Tidak ada lagi order aktif ('pending' atau 'confirmed') pada listing tersebut.
 *
 * Listing berstatus 'cancelled' tidak pernah ditimpa (DEC-017/DEC-019), dan listing yang
 * masih memiliki order 'pending'/'confirmed' tetap 'active' agar kompatibel dengan
 * restock pembatalan pra-bayar (PBI-33/PBI-36).
 */
class FoodAvailabilitySyncService
{
    /**
     * Sinkronkan status listing terkait setelah sebuah order ditandai 'completed'.
     * Harus dipanggil di dalam DB::transaction() setelah status order disimpan.
     */
    public function syncAfterOrderCompleted(Order $order): void
    {
        $listingIds = $order->orderItems()
            ->orderBy('food_listing_id')
            ->pluck('food_listing_id')
            ->unique()
            ->values();

        foreach ($listingIds as $listingId) {
            /** @var FoodListing|null $lockedListing */
            $lockedListing = FoodListing::query()
                ->whereKey($listingId)
                ->lockForUpdate()
                ->first();

            if (
                ! $lockedListing
                || $lockedListing->mechanism !== 'special_discount'
                || $lockedListing->status !== 'active'
                || $lockedListing->available_quantity > 0
            ) {
                continue;
            }

            $hasOpenOrders = Order::query()
                ->where('id', '!=', $order->id)
                ->whereIn('order_status', ['pending', 'confirmed'])
                ->whereHas('orderItems', fn ($query) => $query->where('food_listing_id', $lockedListing->id))
                ->exists();

            if ($hasOpenOrders) {
                continue;
            }

            $lockedListing->status = 'completed';
            $lockedListing->save();
        }
    }
}

<?php

namespace App\Services;

use App\Models\FoodListing;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderCancellationService
{
    public const RESULT_CANCELLED = 'cancelled';

    public const RESULT_ALREADY_PAID = 'already_paid';

    public const RESULT_INVALID_STATUS = 'invalid_status';

    /**
     * Membatalkan pesanan sebelum pembayaran dan mengembalikan stok.
     */
    public function cancelBeforePayment(Order $order): string
    {
        return DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder) {
                return self::RESULT_INVALID_STATUS;
            }

            if ($lockedOrder->payment_status === 'paid') {
                return self::RESULT_ALREADY_PAID;
            }

            if (! in_array($lockedOrder->order_status, ['pending', 'confirmed'], true)) {
                return self::RESULT_INVALID_STATUS;
            }

            if (
                $lockedOrder->pickup_method === 'delivery'
                && $lockedOrder->delivery_fee_status === 'rejected'
            ) {
                return self::RESULT_INVALID_STATUS;
            }

            return $this->cancelLockedOrder($lockedOrder);
        });
    }

    /**
     * PBI-26: Menolak estimasi ongkir, membatalkan pesanan,
     * dan mengembalikan stok dalam satu transaksi.
     */
    public function rejectDeliveryFee(Order $order): string
    {
        return DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder) {
                return self::RESULT_INVALID_STATUS;
            }

            if ($lockedOrder->payment_status === 'paid') {
                return self::RESULT_ALREADY_PAID;
            }

            if (
                $lockedOrder->pickup_method !== 'delivery'
                || $lockedOrder->delivery_fee_status !== 'awaiting_approval'
                || $lockedOrder->order_status !== 'pending'
            ) {
                return self::RESULT_INVALID_STATUS;
            }

            $result = $this->cancelLockedOrder($lockedOrder);

            if ($result !== self::RESULT_CANCELLED) {
                return $result;
            }

            $lockedOrder->delivery_fee_status = 'rejected';
            $lockedOrder->save();

            return self::RESULT_CANCELLED;
        });
    }

    /**
     * Membatalkan order yang sudah dikunci dan mengembalikan stok.
     * Method ini hanya dipanggil dari dalam transaksi.
     */
    private function cancelLockedOrder(Order $lockedOrder): string
    {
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

            $lockedListing = FoodListing::query()
                ->whereKey($listingId)
                ->lockForUpdate()
                ->first();

            if (! $lockedListing) {
                continue;
            }

            $lockedListing->available_quantity += $quantity;
            $lockedListing->save();
        }

        return self::RESULT_CANCELLED;
    }
}
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderPaymentRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * PBI-23 — Customer memilih metode pembayaran (Michael).
 *
 * DEC-018: pembayaran dilakukan di luar aplikasi. Endpoint ini hanya
 * mencatat pilihan metode Customer dan waktu penandaan "sudah bayar".
 * payment_status TETAP 'unpaid' di sini — hanya PBI-24 (Vendor
 * memverifikasi) yang mengubahnya menjadi 'paid'. Tidak ada payment
 * gateway atau verifikasi otomatis.
 */
class OrderPaymentController extends Controller
{
    public function store(StoreOrderPaymentRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();

        $marked = DB::transaction(function () use ($order, $validated): bool {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || ! $lockedOrder->canSelectPaymentMethod()) {
                return false;
            }

            $lockedOrder->payment_method_id = $validated['payment_method_id'];
            $lockedOrder->payment_marked_at = now();
            $lockedOrder->save();

            return true;
        });

        if (! $marked) {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'Metode pembayaran tidak dapat dipilih untuk pesanan ini. Pastikan pesanan sudah dikonfirmasi Vendor dan belum ditandai sebelumnya.');
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Pembayaran berhasil ditandai. Vendor akan memverifikasi penerimaan dana Anda.');
    }
}

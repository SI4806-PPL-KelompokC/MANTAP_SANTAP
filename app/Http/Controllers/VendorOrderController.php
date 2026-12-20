<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\FoodAvailabilitySyncService;
use App\Services\OrderCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorOrderController extends Controller
{
    public function __construct(
        private readonly OrderCancellationService $cancellationService,
        private readonly FoodAvailabilitySyncService $availabilitySyncService,
    ) {}

    /**
     * PBI-31 — Tampilkan daftar order Special Discount masuk milik Vendor.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'order_status' => ['nullable', Rule::in(Order::ORDER_STATUSES)],
            'payment_status' => ['nullable', Rule::in(Order::PAYMENT_STATUSES)],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('vendor.orders.index')
                ->withErrors($validator);
        }

        $filters = $validator->validated();

        $query = Order::query()
            ->with(['customer', 'items.foodListing', 'paymentMethod'])
            ->where('vendor_id', $request->user()->id);

        if (filled($filters['order_status'] ?? null)) {
            $query->where('order_status', $filters['order_status']);
        }

        if (filled($filters['payment_status'] ?? null)) {
            $query->where('payment_status', $filters['payment_status']);
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        $baseVendorOrders = Order::query()
            ->where('vendor_id', $request->user()->id);

        $statusCounts = [
            'all' => (clone $baseVendorOrders)->count(),
            'pending' => (clone $baseVendorOrders)->where('order_status', 'pending')->count(),
            'confirmed' => (clone $baseVendorOrders)->where('order_status', 'confirmed')->count(),
            'completed' => (clone $baseVendorOrders)->where('order_status', 'completed')->count(),
            'cancelled' => (clone $baseVendorOrders)->where('order_status', 'cancelled')->count(),
        ];

        return view('vendor.orders.index', compact('orders', 'filters', 'statusCounts'));
    }

    /**
     * PBI-31 — Tampilkan detail satu order masuk milik Vendor.
     */
    public function show(Request $request, Order $order): View
    {
        $this->authorizeVendor($request, $order);

        $order->load(['customer', 'items.foodListing', 'paymentMethod']);

        return view('vendor.orders.show', compact('order'));
    }

    /**
     * PBI-26 — Vendor mengirim estimasi jarak dan sistem menghitung ongkir.
     */
    public function submitDeliveryEstimate(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeVendor($request, $order);

        $validated = $request->validate([
            'delivery_distance_km' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'lte:10',
            ],
        ], [
            'delivery_distance_km.required' => 'Estimasi jarak wajib diisi.',
            'delivery_distance_km.numeric' => 'Estimasi jarak harus berupa angka.',
            'delivery_distance_km.decimal' => 'Estimasi jarak maksimal menggunakan 2 angka desimal.',
            'delivery_distance_km.gt' => 'Estimasi jarak harus lebih dari 0 km.',
            'delivery_distance_km.lte' => 'Jarak maksimal layanan delivery adalah 10 km.',
        ]);

        $result = DB::transaction(function () use ($order, $validated): string {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || $lockedOrder->pickup_method !== 'delivery') {
                return 'invalid_method';
            }

            if (
                $lockedOrder->delivery_fee_status !== 'pending'
                || $lockedOrder->payment_status !== 'unpaid'
                || $lockedOrder->order_status !== 'pending'
            ) {
                return 'invalid_status';
            }

            $vendorProfile = $lockedOrder->vendor()
                ->first()
                ?->vendorProfile()
                ->first();

            if (
                ! $vendorProfile
                || ! $vendorProfile->offers_delivery
                || ! $vendorProfile->delivery_rate_per_km
            ) {
                return 'missing_rate';
            }

            $distance = (float) $validated['delivery_distance_km'];
            $rate = (int) $vendorProfile->delivery_rate_per_km;
            $fee = (int) round($distance * $rate);

            if ($fee > 100000) {
                return 'fee_exceeded';
            }

            $lockedOrder->delivery_distance_km = $distance;
            $lockedOrder->delivery_rate_per_km = $rate;
            $lockedOrder->delivery_fee = $fee;
            $lockedOrder->delivery_fee_status = 'awaiting_approval';
            $lockedOrder->save();

            return 'success';
        });

        if ($result !== 'success') {
            $messages = [
                'invalid_method' => 'Estimasi ongkir hanya berlaku untuk pesanan delivery.',
                'invalid_status' => 'Estimasi ongkir tidak dapat dikirim karena status pesanan sudah berubah.',
                'missing_rate' => 'Tarif delivery belum tersedia. Periksa pengaturan tarif di profil vendor.',
                'fee_exceeded' => 'Ongkir melebihi batas maksimal Rp100.000.',
            ];

            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', $messages[$result] ?? 'Estimasi ongkir gagal disimpan.');
        }

        return redirect()
            ->route('vendor.orders.show', $order)
            ->with('success', 'Estimasi jarak dan ongkir berhasil dikirim kepada customer untuk disetujui.');
    }

    /**
     * PBI-32 — Konfirmasi penerimaan pesanan oleh Vendor.
     */
    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeVendor($request, $order);

        $result = DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || $lockedOrder->order_status !== 'pending') {
                return 'invalid_status';
            }

            if ($lockedOrder->pickup_method === 'delivery' && $lockedOrder->delivery_fee_status !== 'approved') {
                return 'awaiting_delivery_approval';
            }

            if (! $lockedOrder->canBeConfirmed()) {
                return 'invalid_status';
            }

            $lockedOrder->order_status = 'confirmed';
            $lockedOrder->save();

            return 'confirmed';
        });

        if ($result === 'awaiting_delivery_approval') {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Pesanan delivery baru dapat dikonfirmasi setelah ongkos kirim disetujui oleh Customer.');
        }

        if ($result !== 'confirmed') {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Pesanan tidak dapat dikonfirmasi karena statusnya sudah berubah.');
        }

        return redirect()
            ->route('vendor.orders.show', $order)
            ->with('success', 'Pesanan berhasil dikonfirmasi.');
    }

    /**
     * PBI-24 — Vendor memverifikasi pembayaran yang ditandai Customer (PBI-23).
     *
     * DEC-018: verifikasi dilakukan manual oleh Vendor setelah memeriksa
     * penerimaan dana di luar aplikasi (rekening/QRIS). Tidak ada
     * verifikasi otomatis atau payment gateway. Hanya aksi ini yang boleh
     * mengubah payment_status dari 'unpaid' menjadi 'paid'.
     */
    public function verifyPayment(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeVendor($request, $order);

        $result = DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || ! $lockedOrder->canVerifyPayment()) {
                return 'invalid_status';
            }

            $lockedOrder->payment_status = 'paid';
            $lockedOrder->save();

            return 'verified';
        });

        if ($result !== 'verified') {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Pembayaran tidak dapat diverifikasi. Pastikan Customer sudah menandai pembayaran dan belum pernah diverifikasi sebelumnya.');
        }

        return redirect()
            ->route('vendor.orders.show', $order)
            ->with('success', 'Pembayaran berhasil diverifikasi. Pesanan sekarang dapat diselesaikan.');
    }

    /**
     * PBI-33 — Tandai pesanan selesai setelah pembayaran terverifikasi.
     */
    public function complete(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeVendor($request, $order);

        $result = DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || $lockedOrder->order_status !== 'confirmed') {
                return 'invalid_status';
            }

            if ($lockedOrder->payment_status !== 'paid') {
                return 'unpaid';
            }

            $lockedOrder->order_status = 'completed';
            $lockedOrder->save();

            // PBI-35 — Sinkronkan status listing menjadi 'completed' bila stok habis dan tidak ada order aktif tersisa.
            $this->availabilitySyncService->syncAfterOrderCompleted($lockedOrder);

            return 'completed';
        });

        if ($result === 'unpaid') {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Pesanan tidak dapat diselesaikan sebelum pembayaran diverifikasi.');
        }

        if ($result !== 'completed') {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Hanya pesanan berstatus dikonfirmasi yang dapat diselesaikan.');
        }

        return redirect()
            ->route('vendor.orders.show', $order)
            ->with('success', 'Pesanan berhasil ditandai selesai.');
    }

    /**
     * PBI-33 — Batalkan pesanan sebelum pembayaran dan kembalikan stok.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeVendor($request, $order);

        $result = $this->cancellationService->cancelBeforePayment($order);

        if ($result === OrderCancellationService::RESULT_ALREADY_PAID) {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Pesanan yang sudah dibayar tidak dapat dibatalkan melalui aplikasi dan ditangani secara manual di luar aplikasi.');
        }

        if ($result !== OrderCancellationService::RESULT_CANCELLED) {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Pesanan yang sudah selesai atau dibatalkan tidak dapat dibatalkan lagi.');
        }

        return redirect()
            ->route('vendor.orders.show', $order)
            ->with('success', 'Pesanan berhasil dibatalkan dan stok makanan telah dikembalikan.');
    }

    private function authorizeVendor(Request $request, Order $order): void
    {
        abort_unless((int) $order->vendor_id === (int) $request->user()->id, 403);
    }
}

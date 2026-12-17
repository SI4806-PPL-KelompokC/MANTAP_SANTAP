<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\FoodAvailabilitySyncService;
use App\Services\OrderCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorOrderController extends Controller
{
    public function __construct(
        private readonly OrderCancellationService $cancellationService,
        private readonly FoodAvailabilitySyncService $availabilitySyncService,
    ) {}

    /**
     * PBI-31 — Tampilkan daftar order Special Discount masuk milik Vendor yang sedang login.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'order_status' => ['nullable', Rule::in(Order::ORDER_STATUSES)],
            'payment_status' => ['nullable', Rule::in(Order::PAYMENT_STATUSES)],
        ]);

        $query = Order::query()
            ->with(['customer', 'items.foodListing'])
            ->where('vendor_id', $request->user()->id);

        if (filled($filters['order_status'] ?? null)) {
            $query->where('order_status', $filters['order_status']);
        }

        if (filled($filters['payment_status'] ?? null)) {
            $query->where('payment_status', $filters['payment_status']);
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        $baseVendorOrders = Order::query()->where('vendor_id', $request->user()->id);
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

        $order->load(['customer', 'items.foodListing']);

        return view('vendor.orders.show', compact('order'));
    }

    /**
     * PBI-32 — Konfirmasi penerimaan pesanan oleh Vendor (pending -> confirmed).
     */
    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeVendor($request, $order);

        $confirmed = DB::transaction(function () use ($order): bool {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || ! $lockedOrder->canBeConfirmed()) {
                return false;
            }

            $lockedOrder->order_status = 'confirmed';
            $lockedOrder->save();

            return true;
        });

        if (! $confirmed) {
            return redirect()
                ->route('vendor.orders.show', $order)
                ->with('error', 'Pesanan tidak dapat dikonfirmasi karena statusnya sudah berubah.');
        }

        return redirect()
            ->route('vendor.orders.show', $order)
            ->with('success', 'Pesanan berhasil dikonfirmasi.');
    }

    /**
     * PBI-33 — Tandai pesanan selesai oleh Vendor setelah pembayaran terverifikasi (confirmed + paid -> completed).
     */
    public function complete(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeVendor($request, $order);

        $result = DB::transaction(function () use ($order): string {
            /** @var Order|null $lockedOrder */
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
     * PBI-33 — Tolak/batalkan pesanan sebelum pembayaran terverifikasi dan kembalikan stok secara atomik.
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

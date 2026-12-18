<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Tampilkan katalog Special Discount yang tersedia.
     */
    public function catalog(): View
    {
        $selectedCategory = request('category');
        $today = now()->toDateString();

        $eligibleListings = FoodListing::with('user')
            ->where('mechanism', 'special_discount')
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', $today)
            ->latest()
            ->get()
            ->reject(fn (FoodListing $listing): bool => $listing->isExpired())
            ->values();

        $categories = $eligibleListings
            ->groupBy('category')
            ->map(fn ($items): int => $items->count());

        $listings = $selectedCategory
            ? $eligibleListings->where('category', $selectedCategory)->values()
            : $eligibleListings;

        return view('orders.catalog', compact(
            'listings',
            'categories',
            'selectedCategory'
        ));
    }

    /**
     * Tampilkan form pemesanan Special Discount.
     */
    public function create(FoodListing $foodListing): View
    {
        abort_unless(
            $foodListing->mechanism === 'special_discount'
            && $foodListing->approval_status === 'approved'
            && $foodListing->status === 'active'
            && ! $foodListing->isExpired(),
            404,
            'Penawaran Special Discount tidak tersedia.'
        );

        $foodListing->load('user.vendorProfile');

        return view('orders.create', compact('foodListing'));
    }

    /**
     * Simpan pesanan dengan validasi metode penerimaan dan stok.
     */
    public function store(
        StoreOrderRequest $request,
        ?FoodListing $foodListing = null
    ): RedirectResponse {
        $validated = $request->validated();

        $listingId = $foodListing?->id
            ?? $validated['food_listing_id']
            ?? null;

        if (! $listingId) {
            throw ValidationException::withMessages([
                'food_listing_id' => 'Penawaran makanan wajib dipilih.',
            ]);
        }

        $quantity = (int) $validated['quantity'];
        $pickupMethod = $validated['pickup_method'] ?? 'pickup';

        $order = DB::transaction(function () use (
            $request,
            $listingId,
            $quantity,
            $validated,
            $pickupMethod
        ) {
            $lockedListing = FoodListing::whereKey($listingId)
                ->lockForUpdate()
                ->first();

            if (
                ! $lockedListing
                || $lockedListing->mechanism !== 'special_discount'
                || $lockedListing->approval_status !== 'approved'
                || $lockedListing->status !== 'active'
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'Makanan Special Discount ini sudah tidak aktif atau tidak tersedia untuk dipesan.',
                ]);
            }

            // Pastikan makanan belum melewati batas kedaluwarsa (DEC-019 poin 5).
            if ($lockedListing->isExpired()) {
                throw ValidationException::withMessages([
                    'quantity' => 'Makanan Special Discount ini sudah kedaluwarsa dan tidak dapat dipesan.',
                ]);
            }

            // Pastikan vendor menyediakan layanan delivery.
            if ($pickupMethod === 'delivery') {
                $lockedListing->load('user.vendorProfile');

                $offersDelivery = (bool) (
                    $lockedListing->user?->vendorProfile?->offers_delivery ?? false
                );

                if (! $offersDelivery) {
                    throw ValidationException::withMessages([
                        'pickup_method' => 'Vendor ini tidak menyediakan layanan delivery. Silakan pilih pickup.',
                    ]);
                }
            }

            if ($lockedListing->available_quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok makanan tidak mencukupi. Sisa stok tersedia: {$lockedListing->available_quantity} porsi.",
                ]);
            }

            $unitPrice = (float) $lockedListing->price;
            $subtotal = round($unitPrice * $quantity, 2);
            $lockedListing->loadMissing('user');

            $lockedListing->available_quantity -= $quantity;
            $lockedListing->save();

            $newOrder = Order::create([
                'order_code' => Order::generateOrderCode(),
                'user_id' => $request->user()->id,
                'vendor_id' => $lockedListing->user_id,
                'vendor_name_snapshot' => $lockedListing->user?->name,
                'total_price' => $subtotal,
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'pickup_method' => $pickupMethod,
                'notes' => $validated['notes'] ?? null,

                'delivery_address' => $pickupMethod === 'delivery'
                    ? $validated['delivery_address']
                    : null,

                'delivery_fee_status' => $pickupMethod === 'delivery'
                    ? 'pending'
                    : null,
            ]);

            OrderItem::create([
                'order_id' => $newOrder->id,
                'food_listing_id' => $lockedListing->id,
                'food_name_snapshot' => $lockedListing->name,
                'pickup_location_snapshot' => $lockedListing->pickup_location,
                'pickup_time_start_snapshot' => $lockedListing->pickup_time_start,
                'pickup_time_end_snapshot' => $lockedListing->pickup_time_end,
                'quantity' => $quantity,
                'price' => $unitPrice,
                'subtotal' => $subtotal,
            ]);

            return $newOrder;
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Pesanan Special Discount berhasil dibuat.');
    }

    /**
     * Tampilkan detail pesanan milik customer.
     */
    public function show(Order $order): View
    {
        $this->authorizeCustomer($order);

        $order->load(['vendor', 'items.foodListing']);

        return view('orders.show', compact('order'));
    }

    /**
     * PBI-26: Customer menyetujui estimasi ongkir.
     */
    public function approveDeliveryFee(Order $order): RedirectResponse
    {
        $this->authorizeCustomer($order);

        $result = DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder) {
                return 'not_found';
            }

            if (
                $lockedOrder->pickup_method !== 'delivery'
                || $lockedOrder->delivery_fee_status !== 'awaiting_approval'
                || $lockedOrder->payment_status !== 'unpaid'
                || $lockedOrder->order_status !== 'pending'
            ) {
                return 'invalid_status';
            }

            $lockedOrder->delivery_fee_status = 'approved';
            $lockedOrder->save();

            return 'success';
        });

        if ($result !== 'success') {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'Estimasi ongkir tidak dapat disetujui karena status pesanan sudah berubah.');
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Ongkos kirim berhasil disetujui. Vendor sekarang dapat mengonfirmasi pesanan.');
    }

    /**
     * PBI-26: Customer menolak estimasi ongkir.
     * Pembatalan dan pengembalian stok ditangani oleh service.
     */
    public function rejectDeliveryFee(
        Order $order,
        OrderCancellationService $cancellationService
    ): RedirectResponse {
        $this->authorizeCustomer($order);

        $result = $cancellationService->rejectDeliveryFee($order);

        if ($result !== OrderCancellationService::RESULT_CANCELLED) {
            $message = $result === OrderCancellationService::RESULT_ALREADY_PAID
                ? 'Pesanan sudah dibayar sehingga ongkir tidak dapat ditolak.'
                : 'Pesanan tidak dapat dibatalkan melalui penolakan ongkir karena statusnya sudah berubah.';

            return redirect()
                ->route('orders.show', $order)
                ->with('error', $message);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Ongkos kirim ditolak. Pesanan dibatalkan dan stok makanan telah dikembalikan.');
    }

    /**
     * Pastikan customer hanya dapat mengakses pesanan miliknya.
     */
    private function authorizeCustomer(Order $order): void
    {
        abort_unless(
            (int) $order->user_id === (int) auth()->id(),
            403
        );
    }
}

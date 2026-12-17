<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\FoodListing;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Tampilkan katalog penawaran Special Discount yang tersedia.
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

        // Memuat profil vendor untuk mengecek ketersediaan delivery.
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
            /** @var FoodListing|null $lockedListing */
            $lockedListing = FoodListing::whereKey($listingId)
                ->lockForUpdate()
                ->first();

            // Pastikan makanan masih tersedia.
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

            // Periksa stok sebelum mengurangi jumlah yang tersedia.
            if ($lockedListing->available_quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok makanan tidak mencukupi. Sisa stok tersedia: {$lockedListing->available_quantity} porsi.",
                ]);
            }

            $unitPrice = (float) $lockedListing->price;
            $subtotal = round($unitPrice * $quantity, 2);
            $lockedListing->loadMissing('user');

            // Kurangi stok makanan.
            $lockedListing->available_quantity -= $quantity;
            $lockedListing->save();

            // Simpan pesanan beserta metode penerimaan.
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
            ]);

            // Simpan detail pesanan.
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
     * Tampilkan detail pesanan untuk customer pemilik pesanan.
     */
    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load(['vendor', 'items.foodListing']);

        return view('orders.show', compact('order'));
    }
}

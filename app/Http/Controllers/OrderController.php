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
     * Tampilkan katalog penawaran Special Discount yang tersedia untuk dipesan customer (PG-03).
     */
    public function catalog(): View
    {
        $selectedCategory = request('category');

        $query = FoodListing::with('user')
            ->where('mechanism', 'special_discount')
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where('available_quantity', '>', 0);

        if ($selectedCategory) {
            $query->where('category', $selectedCategory);
        }

        $listings = $query->latest()->get();

        $categories = FoodListing::query()
            ->where('mechanism', 'special_discount')
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('orders.catalog', compact('listings', 'categories', 'selectedCategory'));
    }

    /**
     * Tampilkan form pemesanan Special Discount (PBI #19).
     */
    public function create(FoodListing $foodListing): View
    {
        abort_unless(
            $foodListing->mechanism === 'special_discount'
            && $foodListing->approval_status === 'approved'
            && $foodListing->status === 'active',
            404,
            'Penawaran Special Discount tidak tersedia.'
        );

        $foodListing->load('user');

        return view('orders.create', compact('foodListing'));
    }

    /**
     * Periksa ketersediaan stok secara atomic dan simpan pesanan baru (PBI #19 & PBI #20).
     */
    public function store(StoreOrderRequest $request, ?FoodListing $foodListing = null): RedirectResponse
    {
        $validated = $request->validated();
        $listingId = $foodListing?->id ?? $validated['food_listing_id'] ?? null;

        if (! $listingId) {
            throw ValidationException::withMessages([
                'food_listing_id' => 'Penawaran makanan wajib dipilih.',
            ]);
        }

        $quantity = (int) $validated['quantity'];

        $order = DB::transaction(function () use ($request, $listingId, $quantity, $validated) {
            /** @var FoodListing|null $lockedListing */
            $lockedListing = FoodListing::whereKey($listingId)->lockForUpdate()->first();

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
                'pickup_method' => $validated['pickup_method'] ?? 'pickup',
                'notes' => $validated['notes'] ?? null,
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
     * Tampilkan detail dan status awal pesanan untuk customer pemilik pesanan (PBI #21).
     */
    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load(['vendor', 'items.foodListing']);

        return view('orders.show', compact('order'));
    }
}


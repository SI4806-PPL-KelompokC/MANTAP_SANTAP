<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpecialDiscountRequest;
use App\Http\Requests\UpdateSpecialDiscountRequest;
use App\Models\FoodListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SpecialDiscountController extends Controller
{
    // =========================================================================
    // Sisi Vendor (PBI-10 & PBI-11)
    // =========================================================================

    /**
     * Menampilkan daftar penawaran special discount milik vendor yang sedang login.
     * (PBI-10 & PBI-11)
     */
    public function index(Request $request): View
    {
        $listings = FoodListing::query()
            ->where('user_id', $request->user()->id)
            ->where('mechanism', 'special_discount')
            ->latest()
            ->paginate(10);

        return view('vendor.special_discounts.index', compact('listings'));
    }

    public function vendorIndex(Request $request): View
    {
        return $this->index($request);
    }

    /**
     * Menampilkan formulir pembuatan penawaran special discount oleh vendor.
     * (PBI-10)
     */
    public function create(): View
    {
        return view('vendor.special_discounts.create');
    }

    /**
     * Menyimpan penawaran special discount baru.
     * (PBI-10)
     */
    public function store(StoreSpecialDiscountRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('food-listings', 'public');
        }

        $foodListing = new FoodListing();
        $foodListing->user_id = $request->user()->id;
        $foodListing->name = $validated['name'];
        $foodListing->description = $validated['description'];
        $foodListing->category = $validated['category'];
        $foodListing->initial_quantity = $validated['initial_quantity'];
        $foodListing->available_quantity = $validated['initial_quantity'];
        $foodListing->pickup_location = $validated['pickup_location'];
        $foodListing->pickup_time_start = $validated['pickup_time_start'];
        $foodListing->pickup_time_end = $validated['pickup_time_end'];
        $foodListing->expiry_date = $validated['expiry_date'];
        $foodListing->mechanism = 'special_discount';
        $foodListing->price = $validated['price'];
        $foodListing->discount_percentage = $validated['discount_percentage'] ?? null;
        $foodListing->photo = $photoPath;
        $foodListing->approval_status = 'pending';
        $foodListing->status = 'pending';
        $foodListing->save();

        return redirect()
            ->route('vendor.special-discounts.index')
            ->with('success', 'Penawaran special discount berhasil dibuat dan sedang menunggu validasi admin.');
    }

    /**
     * Menampilkan formulir ubah penawaran special discount milik vendor.
     * (PBI-11)
     */
    public function edit(Request $request, FoodListing $foodListing): View|RedirectResponse
    {
        if ($foodListing->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki hak untuk mengubah penawaran ini.');
        }

        if ($foodListing->mechanism !== 'special_discount') {
            abort(404, 'Penawaran tidak ditemukan.');
        }

        if ($foodListing->status === 'completed') {
            return redirect()
                ->route('vendor.special-discounts.index')
                ->with('error', 'Penawaran yang telah selesai tidak dapat diubah.');
        }

        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');
        $isExpired = ($foodListing->expiry_date->toDateString() < $today) ||
            ($foodListing->expiry_date->toDateString() === $today && $foodListing->pickup_time_end < $currentTime);

        if ($isExpired) {
            return redirect()
                ->route('vendor.special-discounts.index')
                ->with('error', 'Penawaran yang telah melewati batas waktu tidak dapat diubah.');
        }

        return view('vendor.special_discounts.edit', compact('foodListing'));
    }

    /**
     * Memperbarui informasi penawaran special discount oleh vendor.
     * (PBI-11)
     */
    public function update(UpdateSpecialDiscountRequest $request, FoodListing $foodListing): RedirectResponse
    {
        if ($foodListing->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki hak untuk memperbarui penawaran ini.');
        }

        if ($foodListing->mechanism !== 'special_discount') {
            abort(404, 'Penawaran tidak ditemukan.');
        }

        if ($foodListing->status === 'completed') {
            return redirect()
                ->route('vendor.special-discounts.index')
                ->with('error', 'Penawaran yang telah selesai tidak dapat diubah.');
        }

        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');
        $isExpired = ($foodListing->expiry_date->toDateString() < $today) ||
            ($foodListing->expiry_date->toDateString() === $today && $foodListing->pickup_time_end < $currentTime);

        if ($isExpired) {
            return redirect()
                ->route('vendor.special-discounts.index')
                ->with('error', 'Penawaran yang telah melewati batas waktu tidak dapat diubah.');
        }

        $validated = $request->validated();

        if ($request->hasFile('photo')) {
            if ($foodListing->photo) {
                Storage::disk('public')->delete($foodListing->photo);
            }
            $foodListing->photo = $request->file('photo')->store('food-listings', 'public');
        }

        $foodListing->name = $validated['name'];
        $foodListing->description = $validated['description'];
        $foodListing->category = $validated['category'];
        $foodListing->available_quantity = $validated['available_quantity'];

        if ($foodListing->initial_quantity < $validated['available_quantity']) {
            $foodListing->initial_quantity = $validated['available_quantity'];
        }

        $foodListing->pickup_location = $validated['pickup_location'];
        $foodListing->pickup_time_start = $validated['pickup_time_start'];
        $foodListing->pickup_time_end = $validated['pickup_time_end'];
        $foodListing->expiry_date = $validated['expiry_date'];
        $foodListing->price = $validated['price'];
        $foodListing->discount_percentage = $validated['discount_percentage'] ?? null;
        $foodListing->save();

        return redirect()
            ->route('vendor.special-discounts.index')
            ->with('success', 'Penawaran special discount berhasil diperbarui.');
    }

    /**
     * Menonaktifkan atau mengaktifkan kembali penawaran special discount.
     * (PBI-11)
     */
    public function toggleStatus(Request $request, FoodListing $foodListing): RedirectResponse
    {
        if ($foodListing->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki hak untuk mengubah status penawaran ini.');
        }

        if ($foodListing->mechanism !== 'special_discount') {
            abort(404, 'Penawaran tidak ditemukan.');
        }

        if ($foodListing->status === 'completed') {
            return redirect()
                ->route('vendor.special-discounts.index')
                ->with('error', 'Penawaran yang telah selesai tidak dapat diubah statusnya.');
        }

        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');
        $isExpired = ($foodListing->expiry_date->toDateString() < $today) ||
            ($foodListing->expiry_date->toDateString() === $today && $foodListing->pickup_time_end < $currentTime);

        if ($isExpired) {
            return redirect()
                ->route('vendor.special-discounts.index')
                ->with('error', 'Penawaran yang telah melewati batas waktu tidak dapat diubah statusnya.');
        }

        if ($foodListing->status !== 'cancelled') {
            $foodListing->status = 'cancelled';
            $foodListing->save();

            return redirect()
                ->route('vendor.special-discounts.index')
                ->with('success', 'Penawaran special discount berhasil dinonaktifkan.');
        }

        // Jika sebelumnya dinonaktifkan (cancelled), aktifkan kembali sesuai status persetujuan
        $foodListing->status = ($foodListing->approval_status === 'approved') ? 'active' : 'pending';
        $foodListing->save();

        return redirect()
            ->route('vendor.special-discounts.index')
            ->with('success', 'Penawaran special discount berhasil diaktifkan kembali.');
    }

    // =========================================================================
    // Sisi Customer (PBI-12)
    // =========================================================================

    /**
     * Menampilkan katalog penawaran special discount untuk customer.
     * Filter: status = active, quantity > 0, dan waktu pengambilan (pickup_end) belum terlewat.
     * (PBI-12 & Mockup PG-03)
     */
    public function customerIndex(Request $request): View
    {
        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');

        $query = FoodListing::with('user')
            ->where('mechanism', 'special_discount')
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->where(function ($q) use ($today, $currentTime) {
                $q->whereDate('expiry_date', '>', $today)
                  ->orWhere(function ($q2) use ($today, $currentTime) {
                      $q2->whereDate('expiry_date', '=', $today)
                         ->where('pickup_time_end', '>=', $currentTime);
                  });
            });

        // Filter kategori opsional
        $selectedCategory = $request->query('category');
        if ($selectedCategory && $selectedCategory !== 'all') {
            $query->where('category', $selectedCategory);
        }

        // Pencarian teks opsional
        $search = $request->query('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('pickup_location', 'like', "%{$search}%");
            });
        }

        // Kategori dinamis dengan total penawaran aktif
        $categories = FoodListing::query()
            ->where('mechanism', 'special_discount')
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->where(function ($q) use ($today, $currentTime) {
                $q->whereDate('expiry_date', '>', $today)
                  ->orWhere(function ($q2) use ($today, $currentTime) {
                      $q2->whereDate('expiry_date', '=', $today)
                         ->where('pickup_time_end', '>=', $currentTime);
                  });
            })
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $listings = $query->latest()->paginate(12)->withQueryString();

        return view('special_discounts.index', compact('listings', 'categories', 'selectedCategory', 'search'));
    }

    public function catalog(Request $request): View
    {
        return $this->customerIndex($request);
    }

    /**
     * Menampilkan detail penawaran special discount untuk customer.
     * Apabila penawaran tidak aktif, kuota habis, atau waktu telah kedaluwarsa,
     * sistem secara aman me-redirect customer ke katalog dengan pesan peringatan ramah (tanpa memunculkan error sistem).
     * (PBI-12 & UC-07 Alur Pengecualian 4b)
     */
    public function customerShow(FoodListing $foodListing): View|RedirectResponse
    {
        $today = now()->toDateString();
        $currentTime = now()->format('H:i:s');

        $isValidPickupTime = ($foodListing->expiry_date->toDateString() > $today) ||
            ($foodListing->expiry_date->toDateString() === $today && $foodListing->pickup_time_end >= $currentTime);

        if (
            $foodListing->mechanism !== 'special_discount'
            || $foodListing->approval_status !== 'approved'
            || $foodListing->status !== 'active'
            || $foodListing->available_quantity <= 0
            || ! $isValidPickupTime
        ) {
            return redirect()
                ->route('special-discounts.index')
                ->with('error', 'Penawaran makanan ini sudah tidak aktif, stok telah habis, atau waktu pengambilannya telah terlewat.');
        }

        $foodListing->load('user');

        return view('special_discounts.show', compact('foodListing'));
    }

    public function show(FoodListing $foodListing): View|RedirectResponse
    {
        return $this->customerShow($foodListing);
    }
}

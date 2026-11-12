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
}

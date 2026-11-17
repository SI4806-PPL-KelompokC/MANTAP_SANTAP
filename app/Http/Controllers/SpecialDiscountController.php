<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpecialDiscountRequest;
use App\Models\FoodListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpecialDiscountController extends Controller
{
    /**
     * Menampilkan daftar penawaran special discount milik vendor yang sedang login.
     * (PBI-10 & fondasi PBI-11)
     */
    public function vendorIndex(Request $request): View
    {
        $listings = FoodListing::query()
            ->where('user_id', $request->user()->id)
            ->where('mechanism', 'special_discount')
            ->latest()
            ->paginate(10);

        return view('vendor.special_discounts.index', compact('listings'));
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
}

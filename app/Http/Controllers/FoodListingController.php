<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFoodListingRequest;
use App\Models\FoodListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FoodListingController extends Controller
{
    public function index(): View
    {
        $foodListings = FoodListing::where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('food_listings.index', compact('foodListings'));
    }

    public function create(): View
    {
        return view('food_listings.create');
    }

    public function store(StoreFoodListingRequest $request): RedirectResponse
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
        $foodListing->mechanism = $validated['mechanism'];

        if ($validated['mechanism'] === 'special_discount') {
            $foodListing->price = $validated['price'];
            $foodListing->discount_percentage = $validated['discount_percentage'] ?? null;
        } else {
            $foodListing->price = null;
            $foodListing->discount_percentage = null;
        }

        $foodListing->photo = $photoPath;
        $foodListing->approval_status = 'pending';
        $foodListing->status = 'pending';
        $foodListing->save();

        return redirect()->route('dashboard')->with('success', 'Informasi makanan surplus berhasil ditambahkan dan sedang menunggu validasi admin.');
    }
}
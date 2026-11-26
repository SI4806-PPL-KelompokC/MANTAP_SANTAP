<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFoodListingRequest;
use App\Http\Requests\UpdateFoodListingRequest;
use App\Models\FoodListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FoodListingController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'mechanism' => ['nullable', Rule::in(FoodListing::MECHANISMS)],
            'status' => ['nullable', Rule::in(FoodListing::STATUSES)],
            'approval_status' => ['nullable', Rule::in(FoodListing::APPROVAL_STATUSES)],
        ]);
        $query = FoodListing::query()->where('user_id', $request->user()->id);
        foreach (['mechanism', 'status', 'approval_status'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }
        $listings = $query->latest()->paginate(10)->withQueryString();

        return view('food_listings.index', compact('listings'));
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

        $foodListing = new FoodListing;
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

    public function edit(Request $request, FoodListing $foodListing): View|RedirectResponse
    {
        $this->authorizeOwner($request, $foodListing);

        if (! $this->isEditable($foodListing)) {
            return $this->notEditableResponse();
        }

        return view('food_listings.edit', ['listing' => $foodListing]);
    }

    public function update(UpdateFoodListingRequest $request, FoodListing $foodListing): RedirectResponse
    {
        $this->authorizeOwner($request, $foodListing);

        $validated = $request->validated();
        $newPhoto = $request->hasFile('photo')
            ? $request->file('photo')->store('food-listings', 'public')
            : null;
        $oldPhoto = null;

        $saved = DB::transaction(function () use ($foodListing, $validated, $newPhoto, &$oldPhoto) {
            $locked = FoodListing::whereKey($foodListing->id)->lockForUpdate()->first();

            if (! $locked || ! $this->isEditable($locked)) {
                return false;
            }

            $locked->name = $validated['name'];
            $locked->description = $validated['description'];
            $locked->category = $validated['category'];
            $locked->initial_quantity = $validated['initial_quantity'];
            $locked->available_quantity = $validated['initial_quantity'];
            $locked->pickup_location = $validated['pickup_location'];
            $locked->pickup_time_start = $validated['pickup_time_start'];
            $locked->pickup_time_end = $validated['pickup_time_end'];
            $locked->expiry_date = $validated['expiry_date'];

            if ($locked->mechanism === 'special_discount') {
                $locked->price = $validated['price'];
                $locked->discount_percentage = $validated['discount_percentage'] ?? null;
            }

            if ($newPhoto) {
                $oldPhoto = $locked->photo;
                $locked->photo = $newPhoto;
            }

            $locked->save();

            return true;
        });

        if (! $saved) {
            if ($newPhoto) {
                Storage::disk('public')->delete($newPhoto);
            }

            return $this->notEditableResponse();
        }

        if ($oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()
            ->route('food-listings.index')
            ->with('success', 'Informasi makanan surplus berhasil diperbarui.');
    }

    /**
     * PBI-06 — Membatalkan makanan surplus yang sudah tidak tersedia.
     *
     * Hanya mengubah `status` menjadi `cancelled`. Karena klaim donasi dan pemesanan
     * hanya menerima listing berstatus `active`, listing yang dibatalkan tidak dapat
     * diproses lebih lanjut. Stok, approval_status, klaim, dan order yang sudah ada tidak diubah.
     */
    public function cancel(Request $request, FoodListing $foodListing): RedirectResponse
    {
        $this->authorizeOwner($request, $foodListing);

        $cancelled = DB::transaction(function () use ($foodListing) {
            $locked = FoodListing::whereKey($foodListing->id)->lockForUpdate()->first();

            if (! $locked || ! $this->isCancellable($locked)) {
                return false;
            }

            $locked->status = 'cancelled';
            $locked->save();

            return true;
        });

        if (! $cancelled) {
            return redirect()
                ->route('food-listings.index')
                ->with('error', 'Makanan surplus ini sudah selesai atau sudah dibatalkan sehingga tidak dapat dibatalkan lagi.');
        }

        return redirect()
            ->route('food-listings.index')
            ->with('success', 'Makanan surplus berhasil dibatalkan dan tidak dapat diproses lebih lanjut.');
    }

    private function authorizeOwner(Request $request, FoodListing $foodListing): void
    {
        abort_unless($foodListing->user_id === $request->user()->id, 403);
    }

    private function isEditable(FoodListing $foodListing): bool
    {
        return $foodListing->approval_status === 'pending' && $foodListing->status === 'pending';
    }

    /**
     * Listing dapat dibatalkan selama belum selesai (completed) atau belum dibatalkan.
     */
    private function isCancellable(FoodListing $foodListing): bool
    {
        return in_array($foodListing->status, ['pending', 'active'], true);
    }

    private function notEditableResponse(): RedirectResponse
    {
        return redirect()
            ->route('food-listings.index')
            ->with('error', 'Makanan surplus ini sudah diproses sehingga tidak dapat diubah.');
    }
}

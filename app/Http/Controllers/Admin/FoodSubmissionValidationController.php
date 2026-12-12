<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoodListing;
use App\Models\FoodListingDecisionHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FoodSubmissionValidationController extends Controller
{
    public function index(): View
    {
        $foodListings = FoodListing::with('user.vendorProfile')
            ->where('approval_status', 'pending')
            ->latest()
            ->get();

        return view('admin.food-submissions.index', compact('foodListings'));
    }

    public function approve(FoodListing $foodListing): RedirectResponse
    {
        $approved = DB::transaction(function () use ($foodListing) {
            $listing = FoodListing::query()
                ->whereKey($foodListing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($listing->approval_status !== 'pending') {
                return false;
            }

            if (
                $listing->status === 'cancelled'
                || $listing->available_quantity <= 0
            ) {
                return false;
            }

            $today = now()->toDateString();
            $currentTime = now()->format('H:i:s');
            $expiryDate = $listing->expiry_date->toDateString();

            // Tolak jika tanggal kedaluwarsa sudah lewat.
            if ($expiryDate < $today) {
                return false;
            }

            // Special discount harus memperhatikan batas akhir pickup.
            if (
                $listing->mechanism === 'special_discount'
                && $expiryDate === $today
                && $listing->pickup_time_end < $currentTime
            ) {
                return false;
            }

            $listing->update([
                'approval_status' => 'approved',
                'status' => 'active',
            ]);

            FoodListingDecisionHistory::create([
                'food_listing_id' => $listing->id,
                'actor_id' => auth()->id(),
                'action' => FoodListingDecisionHistory::ACTION_APPROVED,
                'approval_status_from' => 'pending',
                'approval_status_to' => 'approved',
                'notes' => null,
            ]);

            return true;
        });

        if (! $approved) {
            return redirect()
                ->route('admin.food-submissions.index')
                ->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        return redirect()
            ->route('admin.food-submissions.index')
            ->with('success', 'Pengajuan makanan berhasil disetujui.');
    }

    public function reject(
        Request $request,
        FoodListing $foodListing
    ): RedirectResponse {
        $validated = $request->validate([
            'revision_notes' => ['required', 'string', 'max:2000'],
        ]);

        $rejected = DB::transaction(function () use ($foodListing, $validated) {
            $listing = FoodListing::query()
                ->whereKey($foodListing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($listing->approval_status !== 'pending') {
                return false;
            }

            $listing->update([
                'approval_status' => 'rejected',
                'revision_notes' => $validated['revision_notes'],
            ]);

            FoodListingDecisionHistory::create([
                'food_listing_id' => $listing->id,
                'actor_id' => auth()->id(),
                'action' => FoodListingDecisionHistory::ACTION_REJECTED,
                'approval_status_from' => 'pending',
                'approval_status_to' => 'rejected',
                'notes' => $validated['revision_notes'],
            ]);

            return true;
        });

        if (! $rejected) {
            return redirect()
                ->route('admin.food-submissions.index')
                ->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        return redirect()
            ->route('admin.food-submissions.index')
            ->with('success', 'Pengajuan makanan berhasil ditolak.');
    }
}
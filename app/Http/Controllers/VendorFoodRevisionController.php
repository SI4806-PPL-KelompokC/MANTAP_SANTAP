<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResubmitFoodListingRequest;
use App\Models\FoodListing;
use App\Models\FoodListingDecisionHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VendorFoodRevisionController extends Controller
{
    /**
     * PBI-13 Replacement — Tampilkan form revisi dan riwayat keputusan untuk listing berstatus rejected.
     */
    public function revise(Request $request, FoodListing $foodListing): View|RedirectResponse
    {
        $this->authorizeOwner($request, $foodListing);

        if ($rejectionReason = $this->ineligibleReason($foodListing)) {
            return redirect()
                ->route('food-listings.index')
                ->with('error', $rejectionReason);
        }

        $foodListing->load([
            'decisionHistories' => fn ($query) => $query->with('actor')->orderBy('created_at')->orderBy('id'),
        ]);

        return view('food_listings.revise', [
            'listing' => $foodListing,
            'histories' => $foodListing->decisionHistories,
        ]);
    }

    /**
     * PBI-13 Replacement — Perbarui listing rejected dan ajukan ulang ke status pending dalam satu transaksi.
     */
    public function resubmit(ResubmitFoodListingRequest $request, FoodListing $foodListing): RedirectResponse
    {
        $this->authorizeOwner($request, $foodListing);

        $validated = $request->validated();
        $newPhoto = $request->hasFile('photo')
            ? $request->file('photo')->store('food-listings', 'public')
            : null;
        $oldPhoto = null;
        $errorMessage = null;

        $saved = DB::transaction(function () use ($request, $foodListing, $validated, $newPhoto, &$oldPhoto, &$errorMessage): bool {
            /** @var FoodListing|null $locked */
            $locked = FoodListing::query()
                ->whereKey($foodListing->id)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                $errorMessage = 'Data makanan surplus tidak ditemukan.';

                return false;
            }

            if ($reason = $this->ineligibleReason($locked)) {
                $errorMessage = $reason;

                return false;
            }

            // Jika controller validasi Admin belum mencatat penolakan ke tabel histori,
            // simpan snapshot catatan penolakan terakhir agar tidak tertimpa pada siklus berikutnya.
            $latestHistory = FoodListingDecisionHistory::query()
                ->where('food_listing_id', $locked->id)
                ->latest('id')
                ->first();
            if (filled($locked->revision_notes) && $latestHistory?->action !== FoodListingDecisionHistory::ACTION_REJECTED) {
                FoodListingDecisionHistory::create([
                    'food_listing_id' => $locked->id,
                    'actor_id' => null,
                    'action' => FoodListingDecisionHistory::ACTION_REJECTED,
                    'approval_status_from' => 'pending',
                    'approval_status_to' => 'rejected',
                    'notes' => $locked->revision_notes,
                ]);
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

            $locked->approval_status = 'pending';
            $locked->status = 'pending';
            $locked->save();

            FoodListingDecisionHistory::create([
                'food_listing_id' => $locked->id,
                'actor_id' => $request->user()->id,
                'action' => FoodListingDecisionHistory::ACTION_RESUBMITTED,
                'approval_status_from' => 'rejected',
                'approval_status_to' => 'pending',
                'notes' => filled($validated['resubmission_notes'] ?? null)
                    ? trim((string) $validated['resubmission_notes'])
                    : null,
            ]);

            return true;
        });

        if (! $saved) {
            if ($newPhoto) {
                Storage::disk('public')->delete($newPhoto);
            }

            return redirect()
                ->route('food-listings.index')
                ->with('error', $errorMessage ?? 'Pengajuan makanan tidak dapat diajukan ulang.');
        }

        if ($oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()
            ->route('food-listings.index')
            ->with('success', 'Pengajuan makanan berhasil diperbaiki dan diajukan ulang untuk validasi admin.');
    }

    private function authorizeOwner(Request $request, FoodListing $foodListing): void
    {
        abort_unless((int) $foodListing->user_id === (int) $request->user()->id, 403);
    }

    private function ineligibleReason(FoodListing $foodListing): ?string
    {
        if ($foodListing->status === 'cancelled') {
            return 'Makanan surplus yang sudah dibatalkan tidak dapat diajukan ulang.';
        }

        if ($foodListing->approval_status !== 'rejected' || $foodListing->status !== 'pending') {
            return 'Hanya pengajuan makanan berstatus ditolak yang dapat direvisi dan diajukan ulang.';
        }

        if ($foodListing->isExpired()) {
            return 'Makanan surplus yang sudah melewati batas waktu konsumsi tidak dapat diajukan ulang.';
        }

        return null;
    }
}

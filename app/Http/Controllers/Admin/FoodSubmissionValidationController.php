<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FoodListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class FoodSubmissionValidationController extends Controller
{
    public function index(): View
    {
        $foodListings = FoodListing::with('user')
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

            $listing->update([
                'approval_status' => 'approved',
                'status' => 'active',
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
}
<?php

namespace App\Http\Controllers;

use App\Models\FoodListing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorDonationController extends Controller
{
    public function index(Request $request): View
    {
        $donations = $request->user()
            ->foodListings()
            ->where('mechanism', 'donation')
            ->withCount([
                'donationClaims as total_claims_count',
                'donationClaims as distributed_claims_count' => fn ($query) => $query->where('status', 'distributed'),
            ])
            ->latest()
            ->paginate(10);

        return view('vendor.donations.index', compact('donations'));
    }

    /**
     * Menampilkan daftar klaim, status, dan bukti penyaluran donasi milik vendor (PBI-30).
     */
    public function show(Request $request, FoodListing $foodListing): View
    {
        abort_unless($foodListing->user_id === $request->user()->id, 403);
        abort_unless($foodListing->mechanism === 'donation', 404);

        $claims = $foodListing->donationClaims()
            ->with(['user', 'foodListing'])
            ->latest('claimed_at')
            ->latest('id')
            ->get();

        return view('vendor.donations.show', compact('foodListing', 'claims'));
    }
}
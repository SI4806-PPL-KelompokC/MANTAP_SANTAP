<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationClaim;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationMonitoringController extends Controller
{
    /**
     * Menampilkan daftar pemantauan status dan bukti penyaluran donasi untuk Admin (PBI-30).
     * Bersifat read-only dan menggunakan definisi status tunggal sesuai DEC-022 & DEC-023.
     */
    public function index(Request $request): View
    {
        $selectedStatus = $request->query('status');
        if (! is_string($selectedStatus) || ! in_array($selectedStatus, DonationClaim::STATUSES, true)) {
            $selectedStatus = '';
        }

        $search = trim((string) $request->query('search', ''));

        $summary = [
            'total' => DonationClaim::query()->count(),
            'claimed' => DonationClaim::query()->where('status', 'claimed')->count(),
            'picked_up' => DonationClaim::query()->where('status', 'picked_up')->count(),
            'distributed' => DonationClaim::query()->where('status', 'distributed')->count(),
        ];

        $claims = DonationClaim::query()
            ->with(['foodListing.user', 'user'])
            ->when($selectedStatus !== '', fn ($query) => $query->where('status', $selectedStatus))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('food_name_snapshot', 'like', "%{$search}%")
                        ->orWhere('vendor_name_snapshot', 'like', "%{$search}%")
                        ->orWhereHas('foodListing', fn ($food) => $food->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($relawan) => $relawan->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('claimed_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.donations.index', compact('claims', 'summary', 'selectedStatus', 'search'));
    }

    /**
     * Menampilkan detail bukti dan kronologi penyaluran sebuah klaim donasi untuk Admin (PBI-30).
     */
    public function show(DonationClaim $donationClaim): View
    {
        $donationClaim->load(['foodListing.user', 'user']);

        return view('admin.donations.show', compact('donationClaim'));
    }
}

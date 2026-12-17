<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDonationClaimRequest;
use App\Http\Requests\StoreDonationDistributionRequest;
use App\Models\DonationClaim;
use App\Models\FoodListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DonationClaimController extends Controller
{
    /**
     * Menampilkan daftar donasi makanan surplus yang aktif dan siap diklaim relawan.
     */
    public function availableDonations(Request $request): View
    {
        $foodListings = FoodListing::with('user')
            ->where('mechanism', 'donation')
            ->where('approval_status', 'approved')
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->latest()
            ->paginate(9);

        return view('donations.index', compact('foodListings'));
    }

    /**
     * Menampilkan detail makanan donasi dan formulir klaim porsi.
     */
    public function showDonation(FoodListing $foodListing): View
    {
       abort_unless(
    $foodListing->mechanism === 'donation' &&
    $foodListing->approval_status === 'approved' &&
    $foodListing->status === 'active' &&
    $foodListing->available_quantity > 0 &&
    $foodListing->expiry_date->toDateString() >= now()->toDateString(),
    404
        );

        $foodListing->load('user');

        $existingClaim = DonationClaim::where('food_listing_id', $foodListing->id)
            ->where('user_id', auth()->id())
            ->whereIn('status', DonationClaim::ACTIVE_STATUSES)
            ->first();

        return view('donations.show', compact('foodListing', 'existingClaim'));
    }

    /**
     * Menyimpan klaim donasi secara atomic, mencegah klaim ganda, dan memotong available_quantity.
     */
    public function store(StoreDonationClaimRequest $request, FoodListing $foodListing): RedirectResponse
    {
        $validated = $request->validated();
        $requestedQuantity = (int) $validated['quantity'];

        $claim = DB::transaction(function () use ($foodListing, $request, $requestedQuantity, $validated) {
            $lockedListing = FoodListing::where('id', $foodListing->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Mencegah klaim ganda oleh relawan yang sama pada makanan yang sama
            $alreadyClaimed = DonationClaim::where('food_listing_id', $lockedListing->id)
                ->where('user_id', $request->user()->id)
                ->whereIn('status', DonationClaim::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->exists();

            if ($alreadyClaimed) {
                throw ValidationException::withMessages([
                    'quantity' => 'Anda sudah memiliki klaim aktif untuk makanan donasi ini yang sedang menunggu pengambilan.',
                ]);
            }

            if (
                $lockedListing->mechanism !== 'donation' ||
                $lockedListing->approval_status !== 'approved' ||
                $lockedListing->status !== 'active' ||
                $lockedListing->available_quantity <= 0 ||
                $lockedListing->expiry_date < now()->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'Makanan donasi ini sudah tidak tersedia atau sudah habis diklaim.',
                ]);
            }

            if ($lockedListing->available_quantity < $requestedQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah porsi yang diminta ({$requestedQuantity}) melebihi sisa stok donasi yang tersedia ({$lockedListing->available_quantity}).",
                ]);
            }

            $lockedListing->loadMissing('user');

            $donationClaim = DonationClaim::create([
                'food_listing_id' => $lockedListing->id,
                'user_id' => $request->user()->id,
                'vendor_name_snapshot' => $lockedListing->user?->name,
                'food_name_snapshot' => $lockedListing->name,
                'pickup_location_snapshot' => $lockedListing->pickup_location,
                'pickup_time_start_snapshot' => $lockedListing->pickup_time_start,
                'pickup_time_end_snapshot' => $lockedListing->pickup_time_end,
                'quantity' => $requestedQuantity,
                'status' => 'claimed',
                'pickup_notes' => $validated['pickup_notes'] ?? null,
                'claimed_at' => now(),
            ]);

            $lockedListing->available_quantity -= $requestedQuantity;
            if ($lockedListing->available_quantity === 0) {
                $lockedListing->status = 'completed';
            }
            $lockedListing->save();

            return $donationClaim;
        });

        return redirect()
            ->route('donation-claims.show', $claim)
            ->with('success', 'Donasi berhasil diklaim! Silakan lakukan pengambilan sesuai jadwal.');
    }

    /**
     * Menampilkan riwayat klaim donasi milik relawan yang sedang terautentikasi.
     */
    public function index(Request $request): View
    {
        $claims = DonationClaim::with(['foodListing.user'])
            ->where('user_id', $request->user()->id)
            ->latest('claimed_at')
            ->paginate(10);

        return view('donation_claims.index', compact('claims'));
    }

    /**
     * Menampilkan detail spesifik dari sebuah klaim donasi relawan.
     */
    public function show(DonationClaim $donationClaim): View
    {
        abort_unless($donationClaim->user_id === auth()->id(), 403);

        $donationClaim->load(['foodListing.user', 'user']);

        return view('donation_claims.show', compact('donationClaim'));
    }

    /**
     * Mengonfirmasi pengambilan makanan donasi oleh relawan pemilik klaim (PBI-28).
     * Transisi sah: claimed -> picked_up, tanpa mengubah stok food_listings (DEC-022).
     */
    public function confirmPickup(Request $request, DonationClaim $donationClaim): RedirectResponse
    {
        abort_unless($donationClaim->user_id === $request->user()->id, 403);

        $result = DB::transaction(function () use ($donationClaim, $request) {
            $lockedClaim = DonationClaim::whereKey($donationClaim->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedClaim->user_id === $request->user()->id, 403);

            if ($lockedClaim->status !== 'claimed') {
                $message = match ($lockedClaim->status) {
                    'cancelled' => 'Klaim donasi yang telah dibatalkan tidak dapat dikonfirmasi pengambilannya.',
                    'picked_up', 'distributed', 'completed' => 'Pengambilan donasi ini sudah pernah dikonfirmasi sebelumnya.',
                    default => 'Status klaim donasi tidak valid untuk konfirmasi pengambilan.',
                };

                return ['updated' => false, 'message' => $message];
            }

            $lockedClaim->status = 'picked_up';
            $lockedClaim->picked_up_at = now();
            $lockedClaim->save();

            return [
                'updated' => true,
                'message' => 'Pengambilan makanan donasi berhasil dikonfirmasi.',
            ];
        });

        return redirect()
            ->route('donation-claims.show', $donationClaim)
            ->with($result['updated'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Menyimpan catatan dan foto bukti penyaluran donasi oleh relawan pemilik klaim (PBI-29).
     * Transisi sah: picked_up -> distributed, tanpa mengubah stok food_listings (DEC-022).
     */
    public function distribute(StoreDonationDistributionRequest $request, DonationClaim $donationClaim): RedirectResponse
    {
        abort_unless($donationClaim->user_id === $request->user()->id, 403);

        $validated = $request->validated();
        $storedPhotoPath = null;

        try {
            $result = DB::transaction(function () use ($donationClaim, $request, $validated, &$storedPhotoPath) {
                $lockedClaim = DonationClaim::whereKey($donationClaim->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($lockedClaim->user_id === $request->user()->id, 403);

                if ($lockedClaim->status !== 'picked_up') {
                    $message = match ($lockedClaim->status) {
                        'claimed' => 'Harap konfirmasi pengambilan makanan terlebih dahulu sebelum menambahkan bukti penyaluran.',
                        'distributed', 'completed' => 'Catatan dan bukti penyaluran untuk klaim ini sudah pernah dikirim.',
                        'cancelled' => 'Klaim donasi yang telah dibatalkan tidak dapat didokumentasikan penyalurannya.',
                        default => 'Status klaim donasi tidak valid untuk dokumentasi penyaluran.',
                    };

                    return ['updated' => false, 'message' => $message];
                }

                $storedPhotoPath = $request->file('proof_photo')->store('donation-proofs', 'public');

                $lockedClaim->status = 'distributed';
                $lockedClaim->distribution_notes = trim((string) $validated['distribution_notes']);
                $lockedClaim->proof_photo = $storedPhotoPath;
                $lockedClaim->distributed_at = now();
                $lockedClaim->save();

                return [
                    'updated' => true,
                    'message' => 'Catatan dan bukti penyaluran donasi berhasil disimpan.',
                ];
            });
        } catch (\Throwable $e) {
            if ($storedPhotoPath) {
                Storage::disk('public')->delete($storedPhotoPath);
            }

            throw $e;
        }

        return redirect()
            ->route('donation-claims.show', $donationClaim)
            ->with($result['updated'] ? 'success' : 'error', $result['message']);
    }
}


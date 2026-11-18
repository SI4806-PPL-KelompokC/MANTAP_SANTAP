<?php

namespace App\Http\Controllers;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $summary = [];
        $recentListings = collect();
        $recentOrders = collect();
        $recentClaims = collect();
        $donationCount = 0;
        if ($request->user()->role === 'admin') {
            $pending = FoodListing::query()->where('approval_status', 'pending');
            $summary['pending'] = (clone $pending)->count();
            $recentListings = $pending->with('user')->latest()->limit(5)->get();
        } elseif ($request->user()->role === 'vendor') {
            $own = FoodListing::query()->where('user_id', $request->user()->id);
            $summary = [
                'total' => (clone $own)->count(),
                'pending' => (clone $own)->where('approval_status', 'pending')->count(),
                'active' => (clone $own)->where('status', 'active')->count(),
                'rejected' => (clone $own)->where('approval_status', 'rejected')->count(),
            ];
            $donationCount = (clone $own)->where('mechanism', 'donation')->count();
            $recentListings = $own->latest()->limit(5)->get();
        }

        if ($request->user()->role === 'customer') {
            $recentOrders = Order::query()->where('user_id', $request->user()->id)
                ->with('items.foodListing')->latest()->limit(3)->get();
        } elseif ($request->user()->role === 'relawan') {
            $recentClaims = DonationClaim::query()->where('user_id', $request->user()->id)
                ->with('foodListing')->latest()->limit(3)->get();
        }

        return view('auth.dashboard', compact('summary', 'recentListings', 'recentOrders', 'recentClaims', 'donationCount'));
    }
}

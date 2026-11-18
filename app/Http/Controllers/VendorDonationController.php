<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorDonationController extends Controller
{
    public function index(Request $request): View
    {
        $donations = $request->user()
            ->foodListings()
            ->where('mechanism', 'donation')
            ->latest()
            ->paginate(10);

        return view('vendor.donations.index', compact('donations'));
    }
}
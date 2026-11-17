<?php

use App\Http\Controllers\DonationClaimController;
use App\Http\Controllers\FoodListingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\FoodSubmissionValidationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/profile', [ProfileController::class, 'show'])->middleware('auth')->name('profile.show');

Route::middleware(['auth', 'role:vendor'])->prefix('food-listings')->name('food-listings.')->group(function () {
    Route::get('/', [FoodListingController::class, 'index'])->name('index');
    Route::get('/create', [FoodListingController::class, 'create'])->name('create');
    Route::post('/', [FoodListingController::class, 'store'])->name('store');
});

Route::middleware(['auth', 'role:relawan'])->group(function () {
    Route::get('/donations', [DonationClaimController::class, 'availableDonations'])->name('donations.index');
    Route::get('/donations/{foodListing}', [DonationClaimController::class, 'showDonation'])->name('donations.show');
    Route::post('/donations/{foodListing}/claim', [DonationClaimController::class, 'store'])->name('donation-claims.store');
    Route::get('/donation-claims', [DonationClaimController::class, 'index'])->name('donation-claims.index');
    Route::get('/donation-claims/{donationClaim}', [DonationClaimController::class, 'show'])->name('donation-claims.show');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/food-submissions', [FoodSubmissionValidationController::class, 'index'])
        ->name('admin.food-submissions.index');

    Route::post('/admin/food-submissions/{foodListing}/approve', [FoodSubmissionValidationController::class, 'approve'])
        ->name('admin.food-submissions.approve');

    Route::post('/admin/food-submissions/{foodListing}/reject', [FoodSubmissionValidationController::class, 'reject'])
        ->name('admin.food-submissions.reject');
});

require __DIR__.'/auth.php';
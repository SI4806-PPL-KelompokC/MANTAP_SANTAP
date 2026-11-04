<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/profile', [ProfileController::class, 'show'])->middleware('auth')->name('profile.show');

Route::middleware(['auth', 'role:vendor'])->prefix('food-listings')->name('food-listings.')->group(function () {
    Route::get('/create', [\App\Http\Controllers\FoodListingController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\FoodListingController::class, 'store'])->name('store');
});

Route::middleware(['auth', 'role:vendor'])->prefix('vendor/special-discounts')->name('vendor.special-discounts.')->group(function () {
    Route::get('/', [\App\Http\Controllers\SpecialDiscountController::class, 'vendorIndex'])->name('index');
    Route::get('/create', [\App\Http\Controllers\SpecialDiscountController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\SpecialDiscountController::class, 'store'])->name('store');
});

require __DIR__.'/auth.php';

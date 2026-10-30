<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\FoodSubmissionValidationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/profile', [ProfileController::class, 'show'])->middleware('auth')->name('profile.show');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/food-submissions', [FoodSubmissionValidationController::class, 'index'])
        ->name('admin.food-submissions.index');
});

require __DIR__.'/auth.php';
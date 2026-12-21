<?php

use App\Http\Controllers\Admin\AdminReportExportController;
use App\Http\Controllers\Admin\DonationMonitoringController;
use App\Http\Controllers\Admin\FoodSubmissionValidationController;
use App\Http\Controllers\Admin\TransactionMonitoringController;
use App\Http\Controllers\CustomerOrderHistoryController;
use App\Http\Controllers\DonationClaimController;
use App\Http\Controllers\FoodListingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SpecialDiscountController;
use App\Http\Controllers\Vendor\PaymentMethodController;
use App\Http\Controllers\VendorDonationController;
use App\Http\Controllers\VendorFoodRevisionController;
use App\Http\Controllers\VendorOrderController;
use App\Http\Controllers\VendorTransactionController;
use Illuminate\Support\Facades\Route;

// Homepage
Route::get('/', function () {
    return view('welcome');
});

// PBI-01–02 — Profile (Alil)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])
        ->name('profile.show');

    Route::get('/profile/edit', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});

// PBI-04–05 — Food Listing (Michael)
Route::middleware(['auth', 'role:vendor'])
    ->prefix('food-listings')
    ->name('food-listings.')
    ->group(function () {
        Route::get('/create', [FoodListingController::class, 'create'])
            ->name('create');

        Route::post('/', [FoodListingController::class, 'store'])
            ->name('store');

        Route::get('/', [FoodListingController::class, 'index'])
            ->name('index');

        Route::get('/{foodListing}/edit', [FoodListingController::class, 'edit'])
            ->whereNumber('foodListing')
            ->name('edit');

        Route::put('/{foodListing}', [FoodListingController::class, 'update'])
            ->whereNumber('foodListing')
            ->name('update');

        // PBI-06 — Batalkan makanan surplus (Michael)
        Route::patch('/{foodListing}/cancel', [FoodListingController::class, 'cancel'])
            ->whereNumber('foodListing')
            ->name('cancel');

        // PBI-13 Replacement — Revisi & Ajukan Ulang (Farhan)
        Route::get('/{foodListing}/revise', [VendorFoodRevisionController::class, 'revise'])
            ->whereNumber('foodListing')
            ->name('revise');

        Route::put('/{foodListing}/resubmit', [VendorFoodRevisionController::class, 'resubmit'])
            ->whereNumber('foodListing')
            ->name('resubmit');
    });

// PBI-10–11 — Special Discount Vendor (Queen)
Route::middleware(['auth', 'role:vendor'])
    ->prefix('vendor/special-discounts')
    ->name('vendor.special-discounts.')
    ->group(function () {
        Route::get('/', [SpecialDiscountController::class, 'index'])
            ->name('index');

        Route::get('/create', [SpecialDiscountController::class, 'create'])
            ->name('create');

        Route::post('/', [SpecialDiscountController::class, 'store'])
            ->name('store');

        Route::get('/{foodListing}/edit', [SpecialDiscountController::class, 'edit'])
            ->whereNumber('foodListing')
            ->name('edit');

        Route::put('/{foodListing}', [SpecialDiscountController::class, 'update'])
            ->whereNumber('foodListing')
            ->name('update');

        Route::patch('/{foodListing}/toggle-status', [SpecialDiscountController::class, 'toggleStatus'])
            ->whereNumber('foodListing')
            ->name('toggle-status');
    });

// PBI-12 — Special Discount Customer Catalog & Detail (Queen)
Route::middleware(['auth', 'role:customer'])
    ->prefix('special-discounts')
    ->name('special-discounts.')
    ->group(function () {
        Route::get('/', [SpecialDiscountController::class, 'customerIndex'])
            ->name('index');

        Route::get('/{foodListing}', [SpecialDiscountController::class, 'customerShow'])
            ->whereNumber('foodListing')
            ->name('show');
    });

// PBI-38 — Vendor Transaction History (Melita)
Route::middleware(['auth', 'role:vendor'])
    ->prefix('vendor/transactions')
    ->name('vendor.transactions.')
    ->group(function () {
        Route::get('/', [VendorTransactionController::class, 'index'])
            ->name('index');

        Route::get('/{type}/{transaction}', [VendorTransactionController::class, 'show'])
            ->whereIn('type', ['order', 'donation'])
            ->whereNumber('transaction')
            ->name('show');
    });

// PBI-13–15 — Donation Management (Farhan)
Route::middleware(['auth', 'role:vendor'])
    ->prefix('vendor/donations')
    ->name('vendor.donations.')
    ->group(function () {
        Route::get('/', [VendorDonationController::class, 'index'])
            ->name('index');

        // PBI-30 — Vendor melihat bukti dan status penyaluran (Queen)
        Route::get('/{foodListing}', [VendorDonationController::class, 'show'])
            ->whereNumber('foodListing')
            ->name('show');
    });

// PBI-31–33 + PBI-26 — Order Management & Delivery Estimate
Route::middleware(['auth', 'role:vendor'])
    ->prefix('vendor/orders')
    ->name('vendor.orders.')
    ->group(function () {
        Route::get('/', [VendorOrderController::class, 'index'])
            ->name('index');

        Route::get('/{order}', [VendorOrderController::class, 'show'])
            ->whereNumber('order')
            ->name('show');

        // PBI-26 — Vendor mengirim estimasi jarak dan ongkir
        Route::patch('/{order}/delivery-estimate', [VendorOrderController::class, 'submitDeliveryEstimate'])
            ->whereNumber('order')
            ->name('delivery-estimate');

        Route::patch('/{order}/confirm', [VendorOrderController::class, 'confirm'])
            ->whereNumber('order')
            ->name('confirm');

        // PBI-24 — Vendor memverifikasi pembayaran (Michael)
        Route::patch('/{order}/verify-payment', [VendorOrderController::class, 'verifyPayment'])
            ->whereNumber('order')
            ->name('verify-payment');

        Route::patch('/{order}/complete', [VendorOrderController::class, 'complete'])
            ->whereNumber('order')
            ->name('complete');

        Route::patch('/{order}/cancel', [VendorOrderController::class, 'cancel'])
            ->whereNumber('order')
            ->name('cancel');
    });

// PBI-22 — Metode Pembayaran Vendor (Michael)
Route::middleware(['auth', 'role:vendor'])
    ->prefix('vendor/payment-methods')
    ->name('vendor.payment-methods.')
    ->group(function () {
        Route::get('/', [PaymentMethodController::class, 'index'])
            ->name('index');

        Route::get('/create', [PaymentMethodController::class, 'create'])
            ->name('create');

        Route::post('/', [PaymentMethodController::class, 'store'])
            ->name('store');

        Route::get('/{paymentMethod}/edit', [PaymentMethodController::class, 'edit'])
            ->whereNumber('paymentMethod')
            ->name('edit');

        Route::put('/{paymentMethod}', [PaymentMethodController::class, 'update'])
            ->whereNumber('paymentMethod')
            ->name('update');

        Route::patch('/{paymentMethod}/toggle', [PaymentMethodController::class, 'toggle'])
            ->whereNumber('paymentMethod')
            ->name('toggle');
    });

// PBI-16 + PBI-28–29 — Donation Claim (Melita & Queen)
Route::middleware(['auth', 'role:relawan'])
    ->group(function () {
        Route::get('/donations', [DonationClaimController::class, 'availableDonations'])
            ->name('donations.index');

        Route::get('/donations/{foodListing}', [DonationClaimController::class, 'showDonation'])
            ->name('donations.show');

        Route::post('/donations/{foodListing}/claim', [DonationClaimController::class, 'store'])
            ->name('donation-claims.store');

        Route::get('/donation-claims', [DonationClaimController::class, 'index'])
            ->name('donation-claims.index');

        Route::get('/donation-claims/{donationClaim}', [DonationClaimController::class, 'show'])
            ->whereNumber('donationClaim')
            ->name('donation-claims.show');

        // PBI-28 — Konfirmasi Pengambilan (Queen)
        Route::patch('/donation-claims/{donationClaim}/confirm-pickup', [DonationClaimController::class, 'confirmPickup'])
            ->whereNumber('donationClaim')
            ->name('donation-claims.confirm-pickup');

        // PBI-29 — Dokumentasi Penyaluran (Queen)
        Route::post('/donation-claims/{donationClaim}/distribute', [DonationClaimController::class, 'distribute'])
            ->whereNumber('donationClaim')
            ->name('donation-claims.distribute');
    });

// PBI-39 — Admin Transaction Monitoring (Melita)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin/transactions')
    ->name('admin.transactions.')
    ->group(function () {
        Route::get('/', [TransactionMonitoringController::class, 'index'])
            ->name('index');

        Route::get('/{type}/{transaction}', [TransactionMonitoringController::class, 'show'])
            ->whereIn('type', ['order', 'donation'])
            ->whereNumber('transaction')
            ->name('show');
    });

// PBI-07–09 — Admin Food Validation (Gladys)
// PBI-30 — Admin Donation Monitoring (Queen)
Route::middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/admin/food-submissions', [FoodSubmissionValidationController::class, 'index'])
            ->name('admin.food-submissions.index');

        Route::post('/admin/food-submissions/{foodListing}/approve', [FoodSubmissionValidationController::class, 'approve'])
            ->name('admin.food-submissions.approve');

        Route::post('/admin/food-submissions/{foodListing}/reject', [FoodSubmissionValidationController::class, 'reject'])
            ->name('admin.food-submissions.reject');

        Route::get('/admin/donations', [DonationMonitoringController::class, 'index'])
            ->name('admin.donations.index');

        Route::get('/admin/donations/{donationClaim}', [DonationMonitoringController::class, 'show'])
            ->whereNumber('donationClaim')
            ->name('admin.donations.show');
    });

// PBI-19–21 + PBI-23 + PBI-26 — Special Discount Ordering
Route::middleware(['auth', 'role:customer'])
    ->prefix('orders')
    ->name('orders.')
    ->group(function () {
        Route::get('/', [CustomerOrderHistoryController::class, 'index'])
            ->name('index');

        Route::get('/catalog', [OrderController::class, 'catalog'])
            ->name('catalog');

        Route::get('/create/{foodListing}', [OrderController::class, 'create'])
            ->name('create');

        Route::post('/{foodListing?}', [OrderController::class, 'store'])
            ->name('store');

        // PBI-26 — Customer menyetujui estimasi ongkir
        Route::patch('/{order}/delivery-approve', [OrderController::class, 'approveDeliveryFee'])
            ->whereNumber('order')
            ->name('delivery-approve');

        // PBI-26 — Customer menolak estimasi ongkir
        Route::patch('/{order}/delivery-reject', [OrderController::class, 'rejectDeliveryFee'])
            ->whereNumber('order')
            ->name('delivery-reject');

        Route::get('/{order}', [OrderController::class, 'show'])
            ->whereNumber('order')
            ->name('show');

        // PBI-23 — Customer memilih metode pembayaran (Michael)
        Route::post('/{order}/payment', [OrderPaymentController::class, 'store'])
            ->whereNumber('order')
            ->name('payment.store');
    });

// Authentication
require __DIR__.'/auth.php';

// PBI-42 — Alil: read-only export using the PBI-41 report contract.
Route::get('/admin/reports/export', AdminReportExportController::class)
    ->middleware(['auth', 'role:admin'])
    ->name('admin.reports.export');

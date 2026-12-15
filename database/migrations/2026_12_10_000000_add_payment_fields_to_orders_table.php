<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PBI-23 — Customer memilih metode pembayaran (Michael)
//
// Additive only: tidak mengubah enum `payment_status` (tetap unpaid/paid)
// atau migration orders/order_items lama. Ini sesuai DEC-018 poin 2–3
// yang membedakan "Customer menandai sudah bayar" dari "Vendor
// memverifikasi" (PBI-24, yang nanti mengubah payment_status -> paid).
//
// Tidak menyentuh logika VendorOrderController::complete()/cancel()
// (Farhan, PBI-32/33): keduanya tetap membaca payment_status apa adanya,
// sehingga order yang baru "ditandai" tapi belum diverifikasi tetap
// payment_status = 'unpaid' dan masih bisa ditolak Vendor sesuai DEC-019.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('payment_method_id')
                ->nullable()
                ->after('payment_status')
                ->constrained('payment_methods')
                ->nullOnDelete();

            $table->timestamp('payment_marked_at')
                ->nullable()
                ->after('payment_method_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_method_id');
            $table->dropColumn('payment_marked_at');
        });
    }
};

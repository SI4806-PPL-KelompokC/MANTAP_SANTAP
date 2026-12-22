<?php

namespace Database\Seeders;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\FoodListingDecisionHistory;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Only the guarded demo-kit runner may invoke this seeder. */
class SantapDemoSeeder extends Seeder
{
    public function run(): void
    {
        $context = app()->bound('santap.demo-kit') ? app('santap.demo-kit') : null;
        if (! app()->environment('local') || ! is_array($context)
            || ! preg_match('/\A(?:santap_team_demo|santap_demo_kit_verify_[0-9]{14})\z/D', $context['database'] ?? '')
            || DB::connection()->getDatabaseName() !== $context['database']
            || DB::connection()->getConfig('host') !== '127.0.0.1'
            || (int) DB::connection()->getConfig('port') !== 3306
            || DB::connection()->transactionLevel() < 1
            || strlen($context['password'] ?? '') < 8) {
            throw new RuntimeException('Demo seeder requires the guarded local runner and an active transaction.');
        }

        foreach (['users', 'vendor_profiles', 'payment_methods', 'food_listings', 'orders', 'order_items',
            'donation_claims', 'food_listing_decision_histories'] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException('Demo seeder refuses an existing dataset.');
            }
        }

        $now = now('UTC')->startOfSecond();
        $yesterday = $now->copy()->subDay();
        $users = [];
        foreach (['admin' => 'Admin', 'vendor' => 'Vendor', 'customer' => 'Customer', 'relawan' => 'Relawan'] as $role => $name) {
            $user = new User;
            $user->forceFill(['name' => $name, 'email' => $role.'@santap.test', 'role' => $role,
                'password' => Hash::make($context['password']), 'phone_number' => '0800000000',
                'address' => 'Alamat Simulasi SANTAP', 'email_verified_at' => $now])->save();
            $users[$role] = $user;
        }
        $users['vendor']->vendorProfile()->create(['vendor_name' => 'Dapur Demo SANTAP',
            'vendor_address' => 'Alamat Demo SANTAP', 'offers_delivery' => false, 'delivery_rate_per_km' => null]);
        PaymentMethod::create(['vendor_id' => $users['vendor']->id, 'type' => 'transfer',
            'account_name' => 'SIMULASI DEMO - BUKAN PEMBAYARAN NYATA', 'bank_name' => 'Bank Demo',
            'account_number' => '0000000000', 'instructions' => 'Simulasi lokal. Jangan melakukan transfer nyata.', 'is_active' => true]);

        $definitions = [
            ['Roti Sarapan Demo', 'special_discount', 'pending', 6, 6, '10000.00'],
            ['Paket Nasi Demo', 'donation', 'pending', 8, 8, null],
            ['Nasi Ayam Hemat Demo', 'special_discount', 'approved', 10, 8, '15000.00'],
            ['Paket Sayur Demo', 'donation', 'approved', 10, 7, null],
            ['Roti Sore Revisi Demo', 'special_discount', 'rejected', 5, 5, '8000.00'],
        ];
        $listings = [];
        foreach ($definitions as $index => [$name, $mechanism, $approval, $initial, $available, $price]) {
            $at = $index < 2 ? $now->copy()->subMinutes(15 - $index * 5) : $yesterday->copy();
            $listing = new FoodListing;
            $listing->forceFill(['user_id' => $users['vendor']->id, 'name' => $name,
                'description' => 'Data demonstrasi lokal SANTAP: '.$name.'.', 'category' => 'Makanan Siap Saji',
                'initial_quantity' => $initial, 'available_quantity' => $available,
                'pickup_location' => 'Dapur Demo SANTAP', 'pickup_time_start' => '08:00:00', 'pickup_time_end' => '20:00:00',
                'expiry_date' => $now->copy()->timezone('Asia/Jakarta')->addDays(7)->toDateString(),
                'price' => $price, 'discount_percentage' => $mechanism === 'special_discount' ? 20 : null,
                'photo' => null, 'mechanism' => $mechanism, 'approval_status' => $approval,
                'revision_notes' => $approval === 'rejected' ? 'Lengkapi deskripsi dan konfirmasi lokasi pengambilan sebelum diajukan ulang.' : null,
                'status' => $approval === 'approved' ? 'active' : 'pending', 'created_at' => $at, 'updated_at' => $at])->save();
            $listings[] = $listing;
            if ($approval !== 'pending') {
                $history = new FoodListingDecisionHistory;
                $history->forceFill(['food_listing_id' => $listing->id, 'actor_id' => $users['admin']->id,
                    'action' => $approval, 'approval_status_from' => 'pending', 'approval_status_to' => $approval,
                    'notes' => $listing->revision_notes, 'created_at' => $at->copy()->addMinutes(10),
                    'updated_at' => $at->copy()->addMinutes(10)])->save();
            }
        }
        $order = new Order;
        $order->forceFill(['order_code' => 'ORD-DEMO-BASELINE', 'user_id' => $users['customer']->id,
            'vendor_id' => $users['vendor']->id, 'vendor_name_snapshot' => $users['vendor']->name,
            'total_price' => '30000.00', 'order_status' => 'pending', 'payment_status' => 'unpaid',
            'pickup_method' => 'pickup', 'notes' => 'Pesanan demo lokal, dua porsi.',
            'created_at' => $now->copy()->subMinutes(4), 'updated_at' => $now->copy()->subMinutes(4)])->save();
        $order->items()->create(['food_listing_id' => $listings[2]->id, 'quantity' => 2,
            'price' => '15000.00', 'subtotal' => '30000.00', 'food_name_snapshot' => $listings[2]->name,
            'pickup_location_snapshot' => $listings[2]->pickup_location, 'pickup_time_start_snapshot' => '08:00:00',
            'pickup_time_end_snapshot' => '20:00:00']);
        DonationClaim::create(['food_listing_id' => $listings[3]->id, 'user_id' => $users['relawan']->id,
            'vendor_name_snapshot' => $users['vendor']->name, 'food_name_snapshot' => $listings[3]->name,
            'pickup_location_snapshot' => $listings[3]->pickup_location, 'pickup_time_start_snapshot' => '08:00:00',
            'pickup_time_end_snapshot' => '20:00:00', 'quantity' => 3, 'status' => 'claimed',
            'pickup_notes' => 'Klaim demo lokal untuk tiga porsi.', 'claimed_at' => $now->copy()->subMinutes(5)]);
    }
}

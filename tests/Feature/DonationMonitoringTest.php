<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_view_own_donation_claims_and_proof_even_when_stock_is_zero(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Warung Berkah']);
        $relawan = User::factory()->create(['role' => 'relawan', 'name' => 'Rina Relawan', 'phone_number' => '08123450001']);

        $donation = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Nasi Kotak Stok Habis PBI30',
            'mechanism' => 'donation',
            'initial_quantity' => 10,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);

        $distributedClaim = DonationClaim::factory()->distributed()->create([
            'food_listing_id' => $donation->id,
            'user_id' => $relawan->id,
            'quantity' => 6,
            'distribution_notes' => 'Enam porsi telah diterima warga RW 02.',
            'proof_photo' => 'donation-proofs/bukti-rw02.jpg',
        ]);

        $pendingPickupClaim = DonationClaim::factory()->create([
            'food_listing_id' => $donation->id,
            'quantity' => 4,
            'status' => 'claimed',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.donations.index'))
            ->assertOk()
            ->assertSee('Nasi Kotak Stok Habis PBI30')
            ->assertSee('Stok habis')
            ->assertSee('2 klaim')
            ->assertSee('1 didistribusikan')
            ->assertSee('Lihat Penyaluran');

        $this->actingAs($vendor)
            ->get(route('vendor.donations.show', $donation))
            ->assertOk()
            ->assertSee('Detail Penyaluran Donasi')
            ->assertSee('Stok habis')
            ->assertSee('1 dari 2 klaim')
            ->assertSee($distributedClaim->referenceCode())
            ->assertSee('Rina Relawan')
            ->assertSee('Didistribusikan')
            ->assertSee('Enam porsi telah diterima warga RW 02.')
            ->assertSee('donation-proofs/bukti-rw02.jpg')
            ->assertSee($pendingPickupClaim->referenceCode())
            ->assertSee('Menunggu Pengambilan');
    }

    public function test_vendor_sees_empty_state_when_donation_has_no_claims(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $donation = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'donation',
            'name' => 'Donasi Belum Ada Klaim',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.donations.show', $donation))
            ->assertOk()
            ->assertSee('Donasi Belum Ada Klaim')
            ->assertSee('Belum Ada Klaim Relawan');
    }

    public function test_vendor_cannot_view_other_vendors_donation_detail_or_special_discount(): void
    {
        $vendorA = User::factory()->create(['role' => 'vendor']);
        $vendorB = User::factory()->create(['role' => 'vendor']);

        $donationA = FoodListing::factory()->approved()->create([
            'user_id' => $vendorA->id,
            'mechanism' => 'donation',
        ]);

        $specialDiscountA = FoodListing::factory()->approved()->specialDiscount()->create([
            'user_id' => $vendorA->id,
        ]);

        $this->actingAs($vendorB)
            ->get(route('vendor.donations.show', $donationA))
            ->assertForbidden();

        $this->actingAs($vendorA)
            ->get(route('vendor.donations.show', $specialDiscountA))
            ->assertNotFound();
    }

    public function test_guest_and_non_vendor_roles_cannot_access_vendor_donation_detail(): void
    {
        $donation = FoodListing::factory()->approved()->create(['mechanism' => 'donation']);

        $this->get(route('vendor.donations.show', $donation))
            ->assertRedirect(route('login'));

        foreach (['customer', 'relawan', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('vendor.donations.show', $donation))
                ->assertForbidden();
        }
    }

    public function test_admin_can_view_monitoring_index_summary_and_claim_detail_with_proof(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Dapur Peduli']);
        $relawan = User::factory()->create(['role' => 'relawan', 'name' => 'Andi Relawan']);

        $donation = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Sup Ayam Hangat',
            'mechanism' => 'donation',
        ]);

        $distributedClaim = DonationClaim::factory()->distributed()->create([
            'food_listing_id' => $donation->id,
            'user_id' => $relawan->id,
            'vendor_name_snapshot' => 'Dapur Peduli',
            'food_name_snapshot' => 'Sup Ayam Hangat',
            'quantity' => 5,
            'distribution_notes' => 'Disalurkan ke posko banjir.',
            'proof_photo' => 'donation-proofs/sup-ayam.png',
        ]);

        DonationClaim::factory()->pickedUp()->create(['food_listing_id' => $donation->id]);
        DonationClaim::factory()->cancelled()->create(['food_listing_id' => $donation->id]);

        $this->actingAs($admin)
            ->get(route('admin.donations.index'))
            ->assertOk()
            ->assertSee('Monitoring Penyaluran Donasi')
            ->assertSee('Sup Ayam Hangat')
            ->assertSee('Dapur Peduli')
            ->assertSee('Andi Relawan')
            ->assertSee('Ada Bukti')
            ->assertViewHas('summary', [
                'total' => 3,
                'claimed' => 0,
                'picked_up' => 1,
                'distributed' => 1,
            ]);

        $this->actingAs($admin)
            ->get(route('admin.donations.show', $distributedClaim))
            ->assertOk()
            ->assertSee($distributedClaim->referenceCode())
            ->assertSee('Sup Ayam Hangat')
            ->assertSee('Dapur Peduli')
            ->assertSee('Andi Relawan')
            ->assertSee('Disalurkan ke posko banjir.')
            ->assertSee('donation-proofs/sup-ayam.png');
    }

    public function test_admin_can_filter_monitoring_by_status_and_search_keyword(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $relawan = User::factory()->create(['role' => 'relawan', 'name' => 'Siti Relawan']);

        $foodA = FoodListing::factory()->approved()->create(['name' => 'Roti Manis PBI30']);
        $foodB = FoodListing::factory()->approved()->create(['name' => 'Nasi Goreng PBI30']);

        DonationClaim::factory()->distributed()->create([
            'food_listing_id' => $foodA->id,
            'user_id' => $relawan->id,
            'food_name_snapshot' => 'Roti Manis PBI30',
        ]);

        DonationClaim::factory()->create([
            'food_listing_id' => $foodB->id,
            'status' => 'claimed',
            'food_name_snapshot' => 'Nasi Goreng PBI30',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['status' => 'distributed']))
            ->assertOk()
            ->assertSee('Roti Manis PBI30')
            ->assertDontSee('Nasi Goreng PBI30');

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['search' => 'Siti Relawan']))
            ->assertOk()
            ->assertSee('Roti Manis PBI30')
            ->assertDontSee('Nasi Goreng PBI30');

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['search' => 'TidakAdaDataSepertiIni']))
            ->assertOk()
            ->assertSee('Belum Ada Data Penyaluran Donasi');
    }

    public function test_admin_monitoring_preserves_historical_snapshot_when_listing_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor', 'name' => 'Warung Asli']);

        $donation = FoodListing::factory()->approved()->create([
            'user_id' => $vendor->id,
            'name' => 'Menu Donasi Awal',
            'pickup_location' => 'Jl. Historis No. 1',
            'pickup_time_start' => '09:00',
            'pickup_time_end' => '11:00',
        ]);

        $claim = DonationClaim::factory()->distributed()->create([
            'food_listing_id' => $donation->id,
            'vendor_name_snapshot' => 'Warung Asli',
            'food_name_snapshot' => 'Menu Donasi Awal',
            'pickup_location_snapshot' => 'Jl. Historis No. 1',
            'pickup_time_start_snapshot' => '09:00:00',
            'pickup_time_end_snapshot' => '11:00:00',
        ]);

        // Perbarui data listing setelah transaksi terjadi
        $donation->update([
            'name' => 'Menu Donasi Revisi Terbaru',
            'pickup_location' => 'Jl. Baru No. 99',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.donations.index'))
            ->assertOk()
            ->assertSee('Menu Donasi Awal')
            ->assertDontSee('Menu Donasi Revisi Terbaru');

        $this->actingAs($admin)
            ->get(route('admin.donations.show', $claim))
            ->assertOk()
            ->assertSee('Menu Donasi Awal')
            ->assertSee('Jl. Historis No. 1')
            ->assertDontSee('Menu Donasi Revisi Terbaru')
            ->assertDontSee('Jl. Baru No. 99');
    }

    public function test_guest_and_non_admin_roles_cannot_access_admin_donation_monitoring(): void
    {
        $claim = DonationClaim::factory()->distributed()->create();

        $this->get(route('admin.donations.index'))->assertRedirect(route('login'));
        $this->get(route('admin.donations.show', $claim))->assertRedirect(route('login'));

        foreach (['vendor', 'customer', 'relawan'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('admin.donations.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.donations.show', $claim))->assertForbidden();
        }
    }
}

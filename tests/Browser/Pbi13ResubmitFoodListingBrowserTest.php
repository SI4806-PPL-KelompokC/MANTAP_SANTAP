<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi13ResubmitFoodListingBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_vendor_revises_and_resubmits_rejected_listing_and_admin_approves_through_ui(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-pbi13@example.test',
            'role' => 'admin',
        ]);

        $vendor = User::factory()->create([
            'email' => 'vendor-pbi13@example.test',
            'role' => 'vendor',
        ]);

        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Nasi Uduk Awal PBI13',
            'description' => 'Deskripsi awal singkat',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);

        $rejectionNote = 'Mohon lengkapi deskripsi lauk dan perbarui porsi menjadi 12.';

        $this->browse(function (Browser $adminBrowser, Browser $vendorBrowser) use ($admin, $vendor, $listing, $rejectionNote) {
            // 1. Admin menolak pengajuan awal dengan catatan revisi.
            $adminBrowser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $admin->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/admin/food-submissions')
                ->assertSee($listing->name)
                ->type('#revision_notes_' . $listing->id, $rejectionNote)
                ->click('@review-rejection-' . $listing->id)
                ->waitFor('#reject-modal-' . $listing->id . '.show')
                ->click('@confirm-rejection-' . $listing->id)
                ->waitForText('Pengajuan makanan berhasil ditolak.');

            // 2. Vendor membuka Makanan Saya, melihat tombol revisi, lalu memperbaiki & mengajukan ulang.
            $vendorBrowser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $vendor->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/food-listings')
                ->assertSee($listing->name)
                ->click('@revise-food-' . $listing->id)
                ->waitForLocation('/food-listings/' . $listing->id . '/revise')
                ->assertSeeIn('@revise-heading', 'Perbaiki & Ajukan Ulang Makanan Surplus')
                ->assertSeeIn('@latest-rejection-note', $rejectionNote)
                ->clear('name')
                ->type('name', 'Nasi Uduk Komplit Revisi')
                ->clear('description')
                ->type('description', 'Nasi uduk ayam goreng, tempe orek, dan sambal layak konsumsi.')
                ->clear('initial_quantity')
                ->type('initial_quantity', '12')
                ->type('resubmission_notes', 'Deskripsi lauk dan porsi sudah diperbarui.')
                ->screenshot('pbi13-vendor-revise-form')
                ->click('@resubmit-button')
                ->waitForLocation('/food-listings')
                ->assertSee('Pengajuan makanan berhasil diperbaiki dan diajukan ulang untuk validasi admin.')
                ->assertSee('Nasi Uduk Komplit Revisi')
                ->assertSee('Menunggu Validasi')
                ->screenshot('pbi13-vendor-resubmitted-list');

            // 3. Admin memvalidasi ulang dan menyetujui listing hasil resubmission.
            $adminBrowser->visit('/admin/food-submissions')
                ->assertSee('Nasi Uduk Komplit Revisi')
                ->press('Setujui')
                ->acceptDialog()
                ->waitForText('Pengajuan makanan berhasil disetujui.')
                ->screenshot('pbi13-admin-reapproved');
        });

        $fresh = $listing->fresh();
        $this->assertSame('Nasi Uduk Komplit Revisi', $fresh->name);
        $this->assertSame(12, $fresh->initial_quantity);
        $this->assertSame(12, $fresh->available_quantity);
        $this->assertSame('approved', $fresh->approval_status);
        $this->assertSame('active', $fresh->status);
        $this->assertSame(
            ['rejected', 'resubmitted', 'approved'],
            $fresh->decisionHistories->pluck('action')->all()
        );
    }

    public function test_vendor_cannot_revise_cancelled_or_other_vendors_listing_in_browser(): void
    {
        $vendorA = User::factory()->create(['role' => 'vendor']);
        $vendorB = User::factory()->create(['role' => 'vendor']);

        $cancelled = FoodListing::factory()->create([
            'user_id' => $vendorA->id,
            'approval_status' => 'rejected',
            'status' => 'cancelled',
        ]);

        $other = FoodListing::factory()->create([
            'user_id' => $vendorB->id,
            'approval_status' => 'rejected',
            'status' => 'pending',
        ]);

        $this->browse(function (Browser $browser) use ($vendorA, $cancelled, $other) {
            $browser->resize(1440, 1000)
                ->visit('/login')
                ->type('#email', $vendorA->email)
                ->type('#password', 'password')
                ->click('@login-submit')
                ->waitForLocation('/dashboard')
                ->visit('/food-listings/' . $cancelled->id . '/revise')
                ->waitForLocation('/food-listings')
                ->assertSee('Makanan surplus yang sudah dibatalkan tidak dapat diajukan ulang.')
                ->visit('/food-listings/' . $other->id . '/revise')
                ->assertSee('403');
        });
    }
}

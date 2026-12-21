<?php

namespace Tests\Browser;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-07/08/09 - Perjalanan UI admin pada validasi pengajuan (UC-13). */
class Pbi08AdminValidationTest extends DuskTestCase
{
    use DatabaseMigrations;

    // F07-HP01 / PBI-07 + PBI-08: antrean -> setujui -> keluar dari antrean
    public function test_admin_approves_pending_listing_through_ui(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $listing = FoodListing::factory()->create(['name' => 'Roti Uji Dusk']);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/food-submissions')
                ->assertSee('Validasi Pengajuan Makanan')
                ->assertSee('Roti Uji Dusk')
                ->assertSee('Menunggu Validasi')
                ->press('Setujui')
                ->acceptDialog()
                ->waitForText('Pengajuan makanan berhasil disetujui.')
                ->assertPathIs('/admin/food-submissions')
                ->assertDontSee('Roti Uji Dusk')
                ->assertSee('Belum ada data pengajuan')
                ->screenshot('pbi08-admin-approve-desktop');
        });

        $fresh = $listing->fresh();
        $this->assertSame('approved', $fresh->approval_status);
        $this->assertSame('active', $fresh->status);
        $this->assertSame(10, (int) $fresh->available_quantity);
    }

    // F09-HP01 / PBI-09: tolak dengan catatan -> vendor owner membaca catatan
    public function test_admin_rejects_with_notes_and_vendor_sees_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Nasi Uji Dusk',
        ]);
        $notes = 'Foto kurang jelas, mohon unggah ulang.';

        $this->browse(function (Browser $first, Browser $second) use ($admin, $vendor, $listing, $notes) {
            $first->loginAs($admin)
                ->visit('/admin/food-submissions')
                ->assertSee('Nasi Uji Dusk')
                ->type('#revision_notes_'.$listing->id, $notes)
                ->click('@review-rejection-'.$listing->id)
                ->waitFor('#reject-modal-'.$listing->id.'.show')
                ->assertSeeIn('@rejection-preview-'.$listing->id, $notes)
                ->click('@confirm-rejection-'.$listing->id)
                ->waitForText('Pengajuan makanan berhasil ditolak.')
                ->assertDontSee('Nasi Uji Dusk')
                ->screenshot('pbi09-admin-reject-desktop');

            // Vendor pemilik membuka halaman Makanan Saya. Pakai source karena
            // catatan bisa berada di elemen yang tersembunyi (collapse/modal).
            $second->loginAs($vendor)
                ->visit('/food-listings')
                ->assertSourceHas($notes)
                ->screenshot('pbi09-vendor-notes-desktop');
        });

        $fresh = $listing->fresh();
        $this->assertSame('rejected', $fresh->approval_status);
        $this->assertSame($notes, $fresh->revision_notes);
    }

    // F07-P02 / UC-13 alur 2a: antrean kosong menampilkan informasi
    public function test_empty_queue_shows_information_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/food-submissions')
                ->assertSee('Belum ada data pengajuan')
                ->assertSee('Belum ada pengajuan makanan yang menunggu validasi.')
                ->screenshot('pbi07-admin-empty-desktop');
        });
    }
}
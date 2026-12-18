<?php

namespace Tests\Feature;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonationDistributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_relawan_owner_can_submit_distribution_notes_and_proof_photo(): void
    {
        Storage::fake('public');

        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'initial_quantity' => 10,
            'available_quantity' => 6,
            'status' => 'active',
        ]);

        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'quantity' => 4,
            'distributed_at' => null,
            'distribution_notes' => null,
            'proof_photo' => null,
        ]);

        $photo = UploadedFile::fake()->image('bukti-penyaluran.jpg', 800, 600);

        $response = $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => 'Makanan telah dibagikan kepada 4 keluarga penerima manfaat di RW 03.',
                'proof_photo' => $photo,
            ]);

        $response->assertRedirect(route('donation-claims.show', $claim));
        $response->assertSessionHas('success', 'Catatan dan bukti penyaluran donasi berhasil disimpan.');

        $claim->refresh();
        $this->assertSame('distributed', $claim->status);
        $this->assertSame('Makanan telah dibagikan kepada 4 keluarga penerima manfaat di RW 03.', $claim->distribution_notes);
        $this->assertNotNull($claim->distributed_at);
        $this->assertNotNull($claim->proof_photo);
        $this->assertStringStartsWith('donation-proofs/', $claim->proof_photo);
        Storage::disk('public')->assertExists($claim->proof_photo);

        // Integritas stok DEC-022: dokumentasi penyaluran tidak memotong ulang stok listing.
        $food->refresh();
        $this->assertSame(6, $food->available_quantity);
        $this->assertSame('active', $food->status);
    }

    public function test_distribute_accepts_png_and_webp_and_preserves_completed_listing_status(): void
    {
        Storage::fake('public');

        $relawan = User::factory()->create(['role' => 'relawan']);

        $food = FoodListing::factory()->approved()->create([
            'mechanism' => 'donation',
            'initial_quantity' => 5,
            'available_quantity' => 0,
            'status' => 'completed',
        ]);

        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
            'quantity' => 5,
        ]);

        $photo = UploadedFile::fake()->image('bukti.webp', 400, 400);

        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => 'Disalurkan tuntas di panti asuhan.',
                'proof_photo' => $photo,
            ])
            ->assertRedirect(route('donation-claims.show', $claim))
            ->assertSessionHas('success');

        $claim->refresh();
        $this->assertSame('distributed', $claim->status);
        Storage::disk('public')->assertExists($claim->proof_photo);

        $this->assertSame(0, $food->fresh()->available_quantity);
        $this->assertSame('completed', $food->fresh()->status);
    }

    public function test_claim_detail_shows_distribution_form_only_for_picked_up_and_shows_result_after_distributed(): void
    {
        Storage::fake('public');

        $relawan = User::factory()->create(['role' => 'relawan']);

        $claimed = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'status' => 'claimed',
        ]);

        $pickedUp = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
        ]);

        $this->actingAs($relawan)
            ->get(route('donation-claims.show', $claimed))
            ->assertOk()
            ->assertDontSee('Dokumentasi Penyaluran Donasi')
            ->assertDontSee('Simpan Bukti Penyaluran');

        $this->actingAs($relawan)
            ->get(route('donation-claims.show', $pickedUp))
            ->assertOk()
            ->assertSee('Dokumentasi Penyaluran Donasi')
            ->assertSee('Simpan Bukti Penyaluran');

        $photo = UploadedFile::fake()->image('bukti-tampil.png');

        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $pickedUp), [
                'distribution_notes' => 'Sudah disalurkan kepada pekerja harian sekitar stasiun.',
                'proof_photo' => $photo,
            ])
            ->assertSessionHas('success');

        $pickedUp->refresh();

        $this->actingAs($relawan)
            ->get(route('donation-claims.show', $pickedUp))
            ->assertOk()
            ->assertSee('Didistribusikan')
            ->assertSee('Penyaluran Terdokumentasi')
            ->assertSee('Sudah disalurkan kepada pekerja harian sekitar stasiun.')
            ->assertSee($pickedUp->proof_photo)
            ->assertDontSee('Simpan Bukti Penyaluran');
    }

    public function test_claims_index_shows_distributed_status_and_timestamp(): void
    {
        Storage::fake('public');

        $relawan = User::factory()->create(['role' => 'relawan']);
        $food = FoodListing::factory()->approved()->create(['name' => 'Donasi Nasi Kotak PBI29']);

        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
            'food_listing_id' => $food->id,
        ]);

        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => 'Telah dibagikan di balai warga.',
                'proof_photo' => UploadedFile::fake()->image('bukti-index.jpg'),
            ])
            ->assertSessionHas('success');

        $this->actingAs($relawan)
            ->get(route('donation-claims.index'))
            ->assertOk()
            ->assertSee('Donasi Nasi Kotak PBI29')
            ->assertSee('Didistribusikan')
            ->assertSee('Disalurkan:');
    }

    public function test_guest_cannot_submit_distribution_documentation(): void
    {
        Storage::fake('public');

        $claim = DonationClaim::factory()->pickedUp()->create();

        $response = $this->post(route('donation-claims.distribute', $claim), [
            'distribution_notes' => 'Catatan tamu.',
            'proof_photo' => UploadedFile::fake()->image('guest.jpg'),
        ]);

        $response->assertRedirect(route('login'));
        $this->assertSame('picked_up', $claim->fresh()->status);
        $this->assertNull($claim->fresh()->proof_photo);
        $this->assertEmpty(Storage::disk('public')->allFiles('donation-proofs'));
    }

    public function test_non_relawan_roles_cannot_submit_distribution_documentation(): void
    {
        Storage::fake('public');

        $claim = DonationClaim::factory()->pickedUp()->create();

        foreach (['vendor', 'customer', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->post(route('donation-claims.distribute', $claim), [
                    'distribution_notes' => 'Catatan tidak berhak.',
                    'proof_photo' => UploadedFile::fake()->image('non-relawan.jpg'),
                ])
                ->assertForbidden();
        }

        $this->assertSame('picked_up', $claim->fresh()->status);
        $this->assertNull($claim->fresh()->proof_photo);
        $this->assertEmpty(Storage::disk('public')->allFiles('donation-proofs'));
    }

    public function test_other_relawan_cannot_submit_distribution_even_with_empty_payload(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => 'relawan']);
        $otherRelawan = User::factory()->create(['role' => 'relawan']);

        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $owner->id,
        ]);

        // Payload kosong harus tetap ditolak 403 (bukan 302 validation error).
        $this->actingAs($otherRelawan)
            ->post(route('donation-claims.distribute', $claim), [])
            ->assertForbidden();

        // Payload valid oleh relawan lain juga harus ditolak 403.
        $this->actingAs($otherRelawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => 'Mencoba mengirim bukti klaim relawan lain.',
                'proof_photo' => UploadedFile::fake()->image('intruder.jpg'),
            ])
            ->assertForbidden();

        $this->assertSame('picked_up', $claim->fresh()->status);
        $this->assertEmpty(Storage::disk('public')->allFiles('donation-proofs'));
    }

    public function test_cannot_submit_distribution_before_pickup_or_repeat_or_when_cancelled_or_completed(): void
    {
        Storage::fake('public');

        $relawan = User::factory()->create(['role' => 'relawan']);

        $claimed = DonationClaim::factory()->create([
            'user_id' => $relawan->id,
            'status' => 'claimed',
        ]);

        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claimed), [
                'distribution_notes' => 'Belum konfirmasi ambil tapi coba langsung distribusi.',
                'proof_photo' => UploadedFile::fake()->image('early.jpg'),
            ])
            ->assertRedirect(route('donation-claims.show', $claimed))
            ->assertSessionHas('error', 'Harap konfirmasi pengambilan makanan terlebih dahulu sebelum menambahkan bukti penyaluran.');

        $this->assertSame('claimed', $claimed->fresh()->status);
        $this->assertNull($claimed->fresh()->proof_photo);

        $distributed = DonationClaim::factory()->distributed()->create([
            'user_id' => $relawan->id,
        ]);
        $distributed->refresh();
        $originalNotes = $distributed->distribution_notes;
        $originalPhoto = $distributed->proof_photo;
        $originalDistributedAt = $distributed->distributed_at;

        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $distributed), [
                'distribution_notes' => 'Mencoba kirim bukti penyaluran kedua kalinya.',
                'proof_photo' => UploadedFile::fake()->image('repeat.jpg'),
            ])
            ->assertRedirect(route('donation-claims.show', $distributed))
            ->assertSessionHas('error', 'Catatan dan bukti penyaluran untuk klaim ini sudah pernah dikirim.');

        $distributed->refresh();
        $this->assertSame('distributed', $distributed->status);
        $this->assertSame($originalNotes, $distributed->distribution_notes);
        $this->assertSame($originalPhoto, $distributed->proof_photo);
        $this->assertTrue($distributed->distributed_at->equalTo($originalDistributedAt));

        $completed = DonationClaim::factory()->completed()->create([
            'user_id' => $relawan->id,
        ]);

        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $completed), [
                'distribution_notes' => 'Mencoba ubah klaim completed.',
                'proof_photo' => UploadedFile::fake()->image('completed.jpg'),
            ])
            ->assertRedirect(route('donation-claims.show', $completed))
            ->assertSessionHas('error', 'Catatan dan bukti penyaluran untuk klaim ini sudah pernah dikirim.');

        $this->assertSame('completed', $completed->fresh()->status);

        $cancelled = DonationClaim::factory()->cancelled()->create([
            'user_id' => $relawan->id,
        ]);

        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $cancelled), [
                'distribution_notes' => 'Mencoba distribusi klaim yang sudah batal.',
                'proof_photo' => UploadedFile::fake()->image('cancelled.jpg'),
            ])
            ->assertRedirect(route('donation-claims.show', $cancelled))
            ->assertSessionHas('error', 'Klaim donasi yang telah dibatalkan tidak dapat didokumentasikan penyalurannya.');

        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertEmpty(Storage::disk('public')->allFiles('donation-proofs'));
    }

    public function test_distribution_validation_rejects_invalid_notes_and_files(): void
    {
        Storage::fake('public');

        $relawan = User::factory()->create(['role' => 'relawan']);
        $claim = DonationClaim::factory()->pickedUp()->create([
            'user_id' => $relawan->id,
        ]);

        // 1. Kosong seluruhnya
        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [])
            ->assertSessionHasErrors(['distribution_notes', 'proof_photo']);

        // 2. Catatan terlalu pendek (< 5 karakter)
        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => 'Oke',
                'proof_photo' => UploadedFile::fake()->image('ok.jpg'),
            ])
            ->assertSessionHasErrors('distribution_notes');

        // 3. Catatan melebihi 2000 karakter
        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => str_repeat('a', 2001),
                'proof_photo' => UploadedFile::fake()->image('ok.jpg'),
            ])
            ->assertSessionHasErrors('distribution_notes');

        // 4. File bukan gambar (PDF)
        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => 'Catatan valid untuk file non-gambar.',
                'proof_photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('proof_photo');

        // 5. Ukuran gambar melebihi 2 MB (2048 KB)
        $this->actingAs($relawan)
            ->post(route('donation-claims.distribute', $claim), [
                'distribution_notes' => 'Catatan valid untuk file terlalu besar.',
                'proof_photo' => UploadedFile::fake()->image('besar.jpg')->size(2500),
            ])
            ->assertSessionHasErrors('proof_photo');

        $claim->refresh();
        $this->assertSame('picked_up', $claim->status);
        $this->assertNull($claim->distribution_notes);
        $this->assertNull($claim->proof_photo);
        $this->assertEmpty(Storage::disk('public')->allFiles('donation-proofs'));
    }

    public function test_distribute_returns_404_for_missing_claim(): void
    {
        Storage::fake('public');

        $relawan = User::factory()->create(['role' => 'relawan']);

        $this->actingAs($relawan)
            ->post('/donation-claims/999999/distribute', [
                'distribution_notes' => 'Catatan klaim tidak ada.',
                'proof_photo' => UploadedFile::fake()->image('missing.jpg'),
            ])
            ->assertNotFound();
    }
}

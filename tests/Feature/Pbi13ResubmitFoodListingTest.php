<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\FoodListingDecisionHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Pbi13ResubmitFoodListingTest extends TestCase
{
    use RefreshDatabase;

    private function vendor(): User
    {
        return User::factory()->create(['role' => 'vendor']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nasi Kotak Revisi Layak',
            'description' => 'Sudah diperbaiki dengan keterangan lengkap.',
            'category' => 'Makanan Berat',
            'initial_quantity' => 15,
            'pickup_location' => 'Jl. Merdeka No. 10, Bandung',
            'pickup_time_start' => '16:00',
            'pickup_time_end' => '19:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'resubmission_notes' => 'Deskripsi dan jadwal sudah diperjelas.',
        ], $overrides);
    }

    public function test_guest_cannot_access_revise_or_resubmit_endpoints(): void
    {
        $listing = FoodListing::factory()->create([
            'approval_status' => 'rejected',
            'revision_notes' => 'Perbaiki foto',
        ]);

        $this->get(route('food-listings.revise', $listing))->assertRedirect(route('login'));
        $this->put(route('food-listings.resubmit', $listing), $this->validPayload())->assertRedirect(route('login'));
    }

    public function test_non_vendor_roles_cannot_access_revise_or_resubmit_endpoints(): void
    {
        $listing = FoodListing::factory()->create([
            'approval_status' => 'rejected',
            'revision_notes' => 'Perbaiki foto',
        ]);

        foreach (['customer', 'relawan', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('food-listings.revise', $listing))->assertForbidden();
            $this->actingAs($user)->put(route('food-listings.resubmit', $listing), $this->validPayload())->assertForbidden();
        }
    }

    public function test_vendor_cannot_revise_or_resubmit_another_vendors_rejected_listing(): void
    {
        $owner = $this->vendor();
        $otherVendor = $this->vendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Donasi Pemilik Asli',
            'approval_status' => 'rejected',
            'revision_notes' => 'Catatan pemilik asli',
        ]);

        $this->actingAs($otherVendor)->get(route('food-listings.revise', $listing))->assertForbidden();
        $this->actingAs($otherVendor)->put(route('food-listings.resubmit', $listing), $this->validPayload())->assertForbidden();

        $fresh = $listing->fresh();
        $this->assertSame('Donasi Pemilik Asli', $fresh->name);
        $this->assertSame('rejected', $fresh->approval_status);
        $this->assertDatabaseCount('food_listing_decision_histories', 0);
    }

    public function test_vendor_can_view_revise_form_with_rejection_note_and_chronological_history(): void
    {
        $vendor = $this->vendor();
        $admin = $this->admin();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Roti Manis Ditolak',
            'approval_status' => 'rejected',
            'revision_notes' => 'Tolong sertakan detail porsi',
        ]);

        $firstHistory = FoodListingDecisionHistory::create([
            'food_listing_id' => $listing->id,
            'actor_id' => $admin->id,
            'action' => FoodListingDecisionHistory::ACTION_REJECTED,
            'approval_status_from' => 'pending',
            'approval_status_to' => 'rejected',
            'notes' => 'Catatan historis pertama',
        ]);

        $response = $this->actingAs($vendor)->get(route('food-listings.revise', $listing));

        $response->assertOk()
            ->assertSeeText('Perbaiki & Ajukan Ulang Makanan Surplus')
            ->assertSee('Roti Manis Ditolak')
            ->assertSee('Tolong sertakan detail porsi')
            ->assertSee('Catatan historis pertama')
            ->assertSee((string) $firstHistory->id);
    }

    public function test_vendor_can_resubmit_rejected_donation_listing_using_same_id_and_preserves_old_rejection_note(): void
    {
        $vendor = $this->vendor();
        $admin = $this->admin();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Paket Awal',
            'initial_quantity' => 5,
            'available_quantity' => 5,
            'approval_status' => 'rejected',
            'revision_notes' => 'Foto kurang jelas, mohon perbaiki.',
            'status' => 'pending',
        ]);

        $this->actingAs($vendor)
            ->put(route('food-listings.resubmit', $listing), $this->validPayload())
            ->assertRedirect(route('food-listings.index'))
            ->assertSessionHas('success');

        $fresh = $listing->fresh();
        $this->assertSame($listing->id, $fresh->id);
        $this->assertSame('Nasi Kotak Revisi Layak', $fresh->name);
        $this->assertSame(15, $fresh->initial_quantity);
        $this->assertSame(15, $fresh->available_quantity);
        $this->assertSame('pending', $fresh->approval_status);
        $this->assertSame('pending', $fresh->status);
        $this->assertSame('Foto kurang jelas, mohon perbaiki.', $fresh->revision_notes);
        $this->assertNull($fresh->price);

        $histories = $fresh->decisionHistories;
        $this->assertCount(2, $histories);
        $this->assertSame('rejected', $histories[0]->action);
        $this->assertSame('Foto kurang jelas, mohon perbaiki.', $histories[0]->notes);
        $this->assertSame('resubmitted', $histories[1]->action);
        $this->assertSame('rejected', $histories[1]->approval_status_from);
        $this->assertSame('pending', $histories[1]->approval_status_to);
        $this->assertSame('Deskripsi dan jadwal sudah diperjelas.', $histories[1]->notes);

        // Admin sekarang bisa menyetujui pengajuan ulang tersebut.
        $this->actingAs($admin)
            ->post(route('admin.food-submissions.approve', $fresh))
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('success');

        $approved = $fresh->fresh();
        $this->assertSame('approved', $approved->approval_status);
        $this->assertSame('active', $approved->status);
        $this->assertSame(
            ['rejected', 'resubmitted', 'approved'],
            $approved->decisionHistories->pluck('action')->all()
        );
    }

    public function test_vendor_can_resubmit_rejected_special_discount_listing_with_price_and_discount(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->specialDiscount()->create([
            'user_id' => $vendor->id,
            'approval_status' => 'rejected',
            'revision_notes' => 'Harga diskon terlalu tinggi',
            'price' => 25000.00,
        ]);

        $this->actingAs($vendor)
            ->put(route('food-listings.resubmit', $listing), $this->validPayload([
                'price' => 12000,
                'discount_percentage' => 50,
            ]))
            ->assertRedirect(route('food-listings.index'))
            ->assertSessionHas('success');

        $fresh = $listing->fresh();
        $this->assertSame('pending', $fresh->approval_status);
        $this->assertSame('special_discount', $fresh->mechanism);
        $this->assertSame('12000.00', $fresh->price);
        $this->assertSame(50, $fresh->discount_percentage);
    }

    public function test_multi_cycle_reject_resubmit_reject_preserves_all_previous_rejection_notes(): void
    {
        $vendor = $this->vendor();
        $admin = $this->admin();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
        ]);

        // Siklus 1: Admin menolak dengan catatan 1.
        $this->actingAs($admin)
            ->post(route('admin.food-submissions.reject', $listing), [
                'revision_notes' => 'Catatan penolakan siklus 1',
            ])
            ->assertSessionHas('success');

        // Vendor revisi & resubmit 1.
        $this->actingAs($vendor)
            ->put(route('food-listings.resubmit', $listing), $this->validPayload([
                'name' => 'Revisi Pertama',
                'resubmission_notes' => 'Perbaikan siklus 1',
            ]))
            ->assertSessionHas('success');

        // Siklus 2: Admin menolak lagi dengan catatan 2.
        $this->actingAs($admin)
            ->post(route('admin.food-submissions.reject', $listing), [
                'revision_notes' => 'Catatan penolakan siklus 2',
            ])
            ->assertSessionHas('success');

        // Vendor revisi & resubmit 2.
        $this->actingAs($vendor)
            ->put(route('food-listings.resubmit', $listing), $this->validPayload([
                'name' => 'Revisi Kedua',
                'resubmission_notes' => 'Perbaikan siklus 2',
            ]))
            ->assertSessionHas('success');

        $histories = $listing->fresh()->decisionHistories;
        $this->assertSame(
            ['rejected', 'resubmitted', 'rejected', 'resubmitted'],
            $histories->pluck('action')->all()
        );
        $this->assertSame(
            ['Catatan penolakan siklus 1', 'Perbaikan siklus 1', 'Catatan penolakan siklus 2', 'Perbaikan siklus 2'],
            $histories->pluck('notes')->all()
        );
    }

    public function test_cancelled_expired_or_non_rejected_listings_cannot_be_revised_or_resubmitted(): void
    {
        Carbon::setTestNow('2026-12-09 14:00:00');

        try {
            $vendor = $this->vendor();

            $cases = [
                FoodListing::factory()->create([
                    'user_id' => $vendor->id,
                    'name' => 'Pending Tetap',
                    'approval_status' => 'pending',
                    'status' => 'pending',
                ]),
                FoodListing::factory()->approved()->create([
                    'user_id' => $vendor->id,
                    'name' => 'Approved Tetap',
                ]),
                FoodListing::factory()->create([
                    'user_id' => $vendor->id,
                    'name' => 'Rejected Cancelled Tetap',
                    'approval_status' => 'rejected',
                    'status' => 'cancelled',
                    'revision_notes' => 'Ditolak lalu dibatalkan',
                ]),
                FoodListing::factory()->create([
                    'user_id' => $vendor->id,
                    'name' => 'Rejected Expired Date Tetap',
                    'approval_status' => 'rejected',
                    'status' => 'pending',
                    'expiry_date' => '2026-12-08',
                    'revision_notes' => 'Sudah lewat tanggal',
                ]),
                FoodListing::factory()->create([
                    'user_id' => $vendor->id,
                    'name' => 'Rejected Expired Time Today Tetap',
                    'approval_status' => 'rejected',
                    'status' => 'pending',
                    'expiry_date' => '2026-12-09',
                    'pickup_time_start' => '10:00',
                    'pickup_time_end' => '13:00',
                    'revision_notes' => 'Jam ambil hari ini sudah lewat',
                ]),
            ];

            foreach ($cases as $listing) {
                $originalName = $listing->name;

                $this->actingAs($vendor)
                    ->get(route('food-listings.revise', $listing))
                    ->assertRedirect(route('food-listings.index'))
                    ->assertSessionHas('error');

                $this->actingAs($vendor)
                    ->put(route('food-listings.resubmit', $listing), $this->validPayload())
                    ->assertRedirect(route('food-listings.index'))
                    ->assertSessionHas('error');

                $this->assertSame($originalName, $listing->fresh()->name);
            }

            $this->assertDatabaseCount('food_listing_decision_histories', 0);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_validation_rules_and_mechanism_immutability_on_resubmit(): void
    {
        Carbon::setTestNow('2026-12-09 14:00:00');

        try {
            $vendor = $this->vendor();

            $donation = FoodListing::factory()->create([
                'user_id' => $vendor->id,
                'approval_status' => 'rejected',
                'expiry_date' => '2026-12-10',
            ]);

            $this->actingAs($vendor)->put(route('food-listings.resubmit', $donation), $this->validPayload([
                'expiry_date' => '2026-12-08',
                'price' => 5000,
                'pickup_time_start' => '18:00',
                'pickup_time_end' => '17:00',
            ]))->assertSessionHasErrors(['expiry_date', 'price', 'pickup_time_end']);

            // Tanggal hari ini namun pickup_time_end sudah lewat -> ditolak.
            $this->actingAs($vendor)->put(route('food-listings.resubmit', $donation), $this->validPayload([
                'expiry_date' => '2026-12-09',
                'pickup_time_start' => '10:00',
                'pickup_time_end' => '13:30',
            ]))->assertSessionHasErrors(['pickup_time_end']);

            // Mekanisme tidak dapat diubah lewat request resubmit.
            $this->actingAs($vendor)->put(route('food-listings.resubmit', $donation), $this->validPayload([
                'mechanism' => 'special_discount',
                'approval_status' => 'approved',
                'status' => 'active',
                'expiry_date' => '2026-12-11',
            ]))->assertRedirect(route('food-listings.index'))
                ->assertSessionHas('success');

            $fresh = $donation->fresh();
            $this->assertSame('donation', $fresh->mechanism);
            $this->assertSame('pending', $fresh->approval_status);
            $this->assertSame('pending', $fresh->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_resubmit_replaces_photo_and_deletes_old_file(): void
    {
        Storage::fake('public');
        $vendor = $this->vendor();
        Storage::disk('public')->put('food-listings/old-rejected.jpg', 'old');

        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'approval_status' => 'rejected',
            'photo' => 'food-listings/old-rejected.jpg',
        ]);

        $this->actingAs($vendor)->put(route('food-listings.resubmit', $listing), $this->validPayload([
            'photo' => UploadedFile::fake()->create('revised.jpg', 120, 'image/jpeg'),
        ]))->assertRedirect(route('food-listings.index'));

        $fresh = $listing->fresh();
        $this->assertNotSame('food-listings/old-rejected.jpg', $fresh->photo);
        Storage::disk('public')->assertExists($fresh->photo);
        Storage::disk('public')->assertMissing('food-listings/old-rejected.jpg');
    }

    public function test_food_listing_cannot_be_deleted_when_decision_history_exists(): void
    {
        $vendor = $this->vendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'approval_status' => 'rejected',
            'revision_notes' => 'Perbaiki foto',
        ]);

        $this->actingAs($vendor)
            ->put(route('food-listings.resubmit', $listing), $this->validPayload())
            ->assertRedirect(route('food-listings.index'));

        $this->expectException(QueryException::class);
        $listing->delete();
    }

    public function test_admin_approve_records_decision_history(): void
    {
        $admin = $this->admin();
        $listing = FoodListing::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.food-submissions.approve', $listing))
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('success');

        $histories = $listing->fresh()->decisionHistories;
        $this->assertCount(1, $histories);
        $this->assertSame('approved', $histories[0]->action);
        $this->assertSame($admin->id, $histories[0]->actor_id);
        $this->assertSame('pending', $histories[0]->approval_status_from);
        $this->assertSame('approved', $histories[0]->approval_status_to);
        $this->assertNull($histories[0]->notes);
    }

    public function test_admin_reject_records_decision_history_and_resubmit_does_not_duplicate_it(): void
    {
        $vendor = $this->vendor();
        $admin = $this->admin();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->actingAs($admin)
            ->post(route('admin.food-submissions.reject', $listing), [
                'revision_notes' => 'Foto belum jelas.',
            ])
            ->assertRedirect(route('admin.food-submissions.index'))
            ->assertSessionHas('success');

        $afterReject = $listing->fresh()->decisionHistories;
        $this->assertCount(1, $afterReject);
        $this->assertSame('rejected', $afterReject[0]->action);
        $this->assertSame($admin->id, $afterReject[0]->actor_id);
        $this->assertSame('Foto belum jelas.', $afterReject[0]->notes);

        // Resubmit tidak boleh menggandakan catatan rejected yang sudah dicatat oleh Admin.
        $this->actingAs($vendor)
            ->put(route('food-listings.resubmit', $listing), $this->validPayload([
                'resubmission_notes' => 'Sudah diganti foto terang.',
            ]))
            ->assertRedirect(route('food-listings.index'))
            ->assertSessionHas('success');

        $afterResubmit = $listing->fresh()->decisionHistories;
        $this->assertCount(2, $afterResubmit);
        $this->assertSame(['rejected', 'resubmitted'], $afterResubmit->pluck('action')->all());
        $this->assertSame(['Foto belum jelas.', 'Sudah diganti foto terang.'], $afterResubmit->pluck('notes')->all());
    }

    public function test_full_cycle_reject_resubmit_reject_resubmit_approve_preserves_complete_history(): void
    {
        $vendor = $this->vendor();
        $admin = $this->admin();
        $listing = FoodListing::factory()->create(['user_id' => $vendor->id]);

        $this->actingAs($admin)->post(route('admin.food-submissions.reject', $listing), [
            'revision_notes' => 'Tolak 1: alamat kurang detail.',
        ])->assertSessionHas('success');

        $this->actingAs($vendor)->put(route('food-listings.resubmit', $listing), $this->validPayload([
            'resubmission_notes' => 'Revisi 1: alamat dilengkapi.',
        ]))->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.food-submissions.reject', $listing), [
            'revision_notes' => 'Tolak 2: jam ambil terlalu singkat.',
        ])->assertSessionHas('success');

        $this->actingAs($vendor)->put(route('food-listings.resubmit', $listing), $this->validPayload([
            'resubmission_notes' => 'Revisi 2: jam ambil diperpanjang.',
        ]))->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.food-submissions.approve', $listing))
            ->assertSessionHas('success');

        $fresh = $listing->fresh();
        $this->assertSame('approved', $fresh->approval_status);
        $this->assertSame('active', $fresh->status);

        $histories = $fresh->decisionHistories;
        $this->assertSame(
            ['rejected', 'resubmitted', 'rejected', 'resubmitted', 'approved'],
            $histories->pluck('action')->all()
        );
        $this->assertSame(
            [
                'Tolak 1: alamat kurang detail.',
                'Revisi 1: alamat dilengkapi.',
                'Tolak 2: jam ambil terlalu singkat.',
                'Revisi 2: jam ambil diperpanjang.',
                null,
            ],
            $histories->pluck('notes')->all()
        );
    }

    public function test_failed_admin_approve_or_reject_does_not_create_decision_history(): void
    {
        $admin = $this->admin();

        $cancelled = FoodListing::factory()->create(['status' => 'cancelled']);
        $zeroStock = FoodListing::factory()->create(['available_quantity' => 0]);
        $alreadyApproved = FoodListing::factory()->approved()->create();
        $alreadyRejected = FoodListing::factory()->create([
            'approval_status' => 'rejected',
            'revision_notes' => 'Catatan awal',
        ]);

        $this->actingAs($admin)->post(route('admin.food-submissions.approve', $cancelled))->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.food-submissions.approve', $zeroStock))->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.food-submissions.approve', $alreadyApproved))->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.food-submissions.reject', $alreadyRejected), [
            'revision_notes' => 'Catatan baru',
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('food_listing_decision_histories', 0);
    }
}

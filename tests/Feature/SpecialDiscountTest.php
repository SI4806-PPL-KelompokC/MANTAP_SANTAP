<?php

namespace Tests\Feature;

use App\Models\FoodListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpecialDiscountTest extends TestCase
{
    use RefreshDatabase;

    // =========================================================================
    // Helper Methods
    // =========================================================================

    private function createVendor(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'vendor',
        ], $attributes));
    }

    private function createCustomer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'customer',
        ], $attributes));
    }

    private function createRelawan(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'relawan',
        ], $attributes));
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Paket Donat Spesial',
            'description' => 'Paket donat aneka rasa masih sangat segar dan layak konsumsi.',
            'category' => 'Roti & Kue',
            'initial_quantity' => 10,
            'pickup_location' => 'Rasa Nyaman Bakery, Jl. Senopati No. 42',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 25000,
            'discount_percentage' => 50,
        ], $overrides);
    }

    // =========================================================================
    // PBI-10 (Create Special Discount) — Positive Tests
    // =========================================================================

    public function test_vendor_can_view_special_discounts_index_page(): void
    {
        $vendor = $this->createVendor();

        $response = $this->actingAs($vendor)->get(route('vendor.special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Penawaran Special Discount');
        $response->assertSee('+ Buat Penawaran Diskon');
    }

    public function test_vendor_can_view_create_special_discount_page(): void
    {
        $vendor = $this->createVendor();

        $response = $this->actingAs($vendor)->get(route('vendor.special-discounts.create'));

        $response->assertOk();
        $response->assertSee('Buat Penawaran Diskon Makanan');
        $response->assertSee('Harga Diskon (Rp)');
    }

    public function test_vendor_can_create_special_discount_offer_successfully(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'name' => 'Croissant Butter Cokelat',
            'price' => 18000,
            'discount_percentage' => 40,
            'initial_quantity' => 8,
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => 'Croissant Butter Cokelat',
            'category' => 'Roti & Kue',
            'mechanism' => 'special_discount',
            'price' => 18000.00,
            'discount_percentage' => 40,
            'initial_quantity' => 8,
            'available_quantity' => 8,
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);
    }

    public function test_vendor_can_create_special_discount_with_large_discount_percentage(): void
    {
        $vendor = $this->createVendor();

        // Uji diskon 90%
        $payload90 = $this->validPayload([
            'name' => 'Puding Cokelat Diskon Super 90%',
            'price' => 3000,
            'discount_percentage' => 90,
        ]);
        $response90 = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload90);
        $response90->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'name' => 'Puding Cokelat Diskon Super 90%',
            'discount_percentage' => 90,
        ]);

        // Uji batas maksimum diskon 100%
        $payload100 = $this->validPayload([
            'name' => 'Roti Gratis Diskon 100%',
            'price' => 0,
            'discount_percentage' => 100,
        ]);
        $response100 = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload100);
        $response100->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'name' => 'Roti Gratis Diskon 100%',
            'discount_percentage' => 100,
        ]);
    }

    public function test_vendor_can_create_special_discount_with_small_discount_percentage(): void
    {
        $vendor = $this->createVendor();

        // Uji batas minimum diskon 1%
        $payload1 = $this->validPayload([
            'name' => 'Kopi Arabika Diskon Tipis 1%',
            'price' => 49500,
            'discount_percentage' => 1,
        ]);
        $response1 = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload1);
        $response1->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'name' => 'Kopi Arabika Diskon Tipis 1%',
            'discount_percentage' => 1,
        ]);

        // Uji diskon kecil 5%
        $payload5 = $this->validPayload([
            'name' => 'Pastry Keju Diskon 5%',
            'price' => 19000,
            'discount_percentage' => 5,
        ]);
        $response5 = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload5);
        $response5->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'name' => 'Pastry Keju Diskon 5%',
            'discount_percentage' => 5,
        ]);
    }

    public function test_vendor_can_create_special_discount_with_minimum_stock(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'name' => 'Porsi Terakhir Kue Tart',
            'initial_quantity' => 1,
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'name' => 'Porsi Terakhir Kue Tart',
            'initial_quantity' => 1,
            'available_quantity' => 1,
        ]);
    }

    public function test_vendor_can_create_special_discount_with_large_stock(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'name' => 'Roti Massal Acara Pabrik',
            'initial_quantity' => 9999,
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'name' => 'Roti Massal Acara Pabrik',
            'initial_quantity' => 9999,
            'available_quantity' => 9999,
        ]);
    }

    public function test_vendor_can_create_special_discount_with_various_valid_pickup_time_windows(): void
    {
        $vendor = $this->createVendor();

        // Pagi ke Siang
        $payloadMorning = $this->validPayload([
            'name' => 'Sarapan Pagi',
            'pickup_time_start' => '06:00',
            'pickup_time_end' => '10:30',
        ]);
        $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payloadMorning)->assertRedirect(route('vendor.special-discounts.index'));

        // Siang ke Sore
        $payloadAfternoon = $this->validPayload([
            'name' => 'Makan Siang Sore',
            'pickup_time_start' => '13:00',
            'pickup_time_end' => '17:45',
        ]);
        $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payloadAfternoon)->assertRedirect(route('vendor.special-discounts.index'));

        // Malam hingga menjelang tengah malam
        $payloadNight = $this->validPayload([
            'name' => 'Makan Malam Late Night',
            'pickup_time_start' => '21:00',
            'pickup_time_end' => '23:59',
        ]);
        $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payloadNight)->assertRedirect(route('vendor.special-discounts.index'));

        // Rentang 24 jam penuh
        $payloadFullDay = $this->validPayload([
            'name' => 'Ambil Kapan Saja',
            'pickup_time_start' => '00:00',
            'pickup_time_end' => '23:59',
        ]);
        $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payloadFullDay)->assertRedirect(route('vendor.special-discounts.index'));
    }

    public function test_vendor_can_create_special_discount_with_expiry_date_today(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'name' => 'Makanan Siap Santap Hari Ini',
            'expiry_date' => now()->toDateString(),
            'pickup_time_start' => '10:00',
            'pickup_time_end' => '23:59',
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $listing = FoodListing::where('name', 'Makanan Siap Santap Hari Ini')->first();
        $this->assertNotNull($listing);
        $this->assertSame(now()->toDateString(), $listing->expiry_date->toDateString());
    }

    public function test_vendor_can_create_special_discount_without_optional_fields(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'name' => 'Makanan Tanpa Foto dan Tanpa Persentase',
            'discount_percentage' => null,
            'photo' => null,
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'name' => 'Makanan Tanpa Foto dan Tanpa Persentase',
            'discount_percentage' => null,
            'photo' => null,
        ]);
    }

    public function test_vendor_can_upload_valid_photo(): void
    {
        Storage::fake('public');
        $vendor = $this->createVendor();

        $photo = UploadedFile::fake()->image('croissant.jpg', 600, 600);
        $payload = $this->validPayload(['photo' => $photo]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));

        $listing = FoodListing::where('user_id', $vendor->id)->first();
        $this->assertNotNull($listing->photo);
        Storage::disk('public')->assertExists($listing->photo);
    }

    public function test_vendor_can_create_special_discount_across_all_valid_categories(): void
    {
        $vendor = $this->createVendor();
        $categories = [
            'Makanan Berat',
            'Roti & Kue',
            'Kudapan / Snack',
            'Minuman',
            'Bahan Segar',
            'Lainnya',
        ];

        foreach ($categories as $category) {
            $payload = $this->validPayload([
                'name' => 'Produk Kategori ' . $category,
                'category' => $category,
            ]);

            $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);
            $response->assertRedirect(route('vendor.special-discounts.index'));

            $this->assertDatabaseHas('food_listings', [
                'name' => 'Produk Kategori ' . $category,
                'category' => $category,
            ]);
        }
    }

    public function test_system_safely_sanitizes_potential_sql_injection_payloads(): void
    {
        $vendor = $this->createVendor();
        $sqlInjectionName = "Donat Lezat'; DROP TABLE food_listings; --";
        $sqlInjectionDesc = "' OR '1'='1'; --";
        $xssLocation = "<script>alert('pwned')</script> Jl. Merdeka No. 1";

        $payload = $this->validPayload([
            'name' => $sqlInjectionName,
            'description' => $sqlInjectionDesc,
            'pickup_location' => $xssLocation,
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));

        // Pastikan tabel food_listings tetap utuh dan data tersimpan sebagai literal string aman
        $this->assertDatabaseHas('food_listings', [
            'user_id' => $vendor->id,
            'name' => $sqlInjectionName,
            'description' => $sqlInjectionDesc,
            'pickup_location' => $xssLocation,
        ]);
        $this->assertTrue(DB::table('food_listings')->count() > 0);
    }

    // =========================================================================
    // PBI-10 (Create Special Discount) — Negative Tests
    // =========================================================================

    public function test_create_fails_when_discounted_price_is_greater_than_original_price(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'price' => 30000,
            'original_price' => 20000, // Harga diskon lebih mahal dari harga asli
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['price']);
    }

    public function test_create_fails_when_discounted_price_is_equal_to_original_price(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'price' => 20000,
            'original_price' => 20000, // Harga diskon sama persis dengan harga asli
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['price']);
    }

    public function test_create_fails_with_negative_stock(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload(['initial_quantity' => -5]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['initial_quantity']);
    }

    public function test_create_fails_with_zero_stock(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload(['initial_quantity' => 0]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['initial_quantity']);
    }

    public function test_create_fails_with_inverted_pickup_times(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'pickup_time_start' => '21:00',
            'pickup_time_end' => '18:00', // Jam selesai lebih awal dari jam mulai
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['pickup_time_end']);
    }

    public function test_create_fails_with_identical_pickup_times(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload([
            'pickup_time_start' => '15:00',
            'pickup_time_end' => '15:00',
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['pickup_time_end']);
    }

    public function test_create_fails_with_invalid_pickup_time_formats(): void
    {
        $vendor = $this->createVendor();

        $invalidTimes = ['25:00', 'invalid-time', '12:65', '8:00 AM'];

        foreach ($invalidTimes as $time) {
            $payload = $this->validPayload([
                'pickup_time_start' => $time,
            ]);

            $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);
            $response->assertSessionHasErrors(['pickup_time_start']);
        }
    }

    public function test_create_fails_when_required_fields_are_missing_one_by_one(): void
    {
        $vendor = $this->createVendor();

        $requiredFields = [
            'name',
            'description',
            'category',
            'initial_quantity',
            'pickup_location',
            'pickup_time_start',
            'pickup_time_end',
            'expiry_date',
            'price',
        ];

        foreach ($requiredFields as $field) {
            $payload = $this->validPayload([$field => null]);

            $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);
            $response->assertSessionHasErrors([$field]);
        }
    }

    public function test_create_fails_with_negative_price(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload(['price' => -10000]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['price']);
    }

    public function test_create_fails_with_out_of_bounds_discount_percentages(): void
    {
        $vendor = $this->createVendor();

        // 0%
        $this->actingAs($vendor)
            ->post(route('vendor.special-discounts.store'), $this->validPayload(['discount_percentage' => 0]))
            ->assertSessionHasErrors(['discount_percentage']);

        // Negatif
        $this->actingAs($vendor)
            ->post(route('vendor.special-discounts.store'), $this->validPayload(['discount_percentage' => -10]))
            ->assertSessionHasErrors(['discount_percentage']);

        // Melebihi 100%
        $this->actingAs($vendor)
            ->post(route('vendor.special-discounts.store'), $this->validPayload(['discount_percentage' => 101]))
            ->assertSessionHasErrors(['discount_percentage']);

        $this->actingAs($vendor)
            ->post(route('vendor.special-discounts.store'), $this->validPayload(['discount_percentage' => 250]))
            ->assertSessionHasErrors(['discount_percentage']);
    }

    public function test_create_fails_when_expiry_date_is_in_the_past(): void
    {
        $vendor = $this->createVendor();
        $payload = $this->validPayload(['expiry_date' => now()->subDay()->format('Y-m-d')]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['expiry_date']);
    }

    public function test_create_fails_when_uploaded_photo_is_not_an_image(): void
    {
        Storage::fake('public');
        $vendor = $this->createVendor();

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $payload = $this->validPayload(['photo' => $invalidFile]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['photo']);
    }

    public function test_create_fails_when_uploaded_photo_exceeds_maximum_file_size(): void
    {
        Storage::fake('public');
        $vendor = $this->createVendor();

        // Batas maksimal 2048 KB (2MB). Buat file 3000 KB.
        $oversizedPhoto = UploadedFile::fake()->image('large.jpg')->size(3000);
        $payload = $this->validPayload(['photo' => $oversizedPhoto]);

        $response = $this->actingAs($vendor)->post(route('vendor.special-discounts.store'), $payload);

        $response->assertSessionHasErrors(['photo']);
    }

    public function test_vendor_cannot_spoof_user_id_when_creating_special_discount(): void
    {
        $vendorA = $this->createVendor();
        $vendorB = $this->createVendor();

        // Vendor A mencoba menyisipkan user_id milik Vendor B
        $payload = $this->validPayload([
            'user_id' => $vendorB->id,
            'name' => 'Donat Bajakan',
        ]);

        $response = $this->actingAs($vendorA)->post(route('vendor.special-discounts.store'), $payload);
        $response->assertRedirect(route('vendor.special-discounts.index'));

        // Sistem harus tetap menetapkan user_id = vendorA->id (dari Auth user)
        $listing = FoodListing::where('name', 'Donat Bajakan')->first();
        $this->assertNotNull($listing);
        $this->assertSame($vendorA->id, $listing->user_id);
        $this->assertNotSame($vendorB->id, $listing->user_id);
    }

    public function test_guest_cannot_access_create_special_discount(): void
    {
        $this->get(route('vendor.special-discounts.create'))
            ->assertRedirect(route('login'));

        $this->post(route('vendor.special-discounts.store'), $this->validPayload())
            ->assertRedirect(route('login'));
    }

    public function test_non_vendor_roles_are_forbidden_from_creating_special_discounts(): void
    {
        $customer = $this->createCustomer();
        $relawan = $this->createRelawan();

        // Customer
        $this->actingAs($customer)
            ->get(route('vendor.special-discounts.create'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('vendor.special-discounts.store'), $this->validPayload())
            ->assertForbidden();

        // Relawan
        $this->actingAs($relawan)
            ->get(route('vendor.special-discounts.create'))
            ->assertForbidden();

        $this->actingAs($relawan)
            ->post(route('vendor.special-discounts.store'), $this->validPayload())
            ->assertForbidden();
    }

    public function test_vendor_index_only_shows_authenticated_vendors_own_discount_listings(): void
    {
        $vendorA = $this->createVendor();
        $vendorB = $this->createVendor();

        $listingA = FoodListing::factory()->create([
            'user_id' => $vendorA->id,
            'name' => 'Produk Milik Vendor A',
            'mechanism' => 'special_discount',
            'price' => 15000,
        ]);

        $listingB = FoodListing::factory()->create([
            'user_id' => $vendorB->id,
            'name' => 'Produk Milik Vendor B',
            'mechanism' => 'special_discount',
            'price' => 20000,
        ]);

        $response = $this->actingAs($vendorA)->get(route('vendor.special-discounts.index'));

        $response->assertOk();
        $response->assertSee('Produk Milik Vendor A');
        $response->assertDontSee('Produk Milik Vendor B');
    }

    // =========================================================================
    // PBI-11 (Edit & Deactivate Special Discount) — Positive Tests
    // =========================================================================

    public function test_vendor_can_view_edit_page_for_their_own_special_discount(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Roti Manis Cokelat',
            'mechanism' => 'special_discount',
            'price' => 12000,
            'available_quantity' => 5,
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($vendor)->get(route('vendor.special-discounts.edit', $listing));

        $response->assertOk();
        $response->assertSee('Ubah Penawaran Special Discount');
        $response->assertSee('Roti Manis Cokelat');
        $response->assertSee('12000');
    }

    public function test_vendor_can_update_all_fields_of_special_discount(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Nama Awal',
            'description' => 'Deskripsi Awal',
            'category' => 'Roti & Kue',
            'mechanism' => 'special_discount',
            'price' => 20000,
            'discount_percentage' => 30,
            'available_quantity' => 5,
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $updatePayload = [
            'name' => 'Nama Baru Diperbarui Lengkap',
            'description' => 'Deskripsi baru setelah diperbarui secara menyeluruh.',
            'category' => 'Makanan Berat',
            'available_quantity' => 15,
            'pickup_location' => 'Lokasi Baru, Jl. Sudirman No. 10',
            'pickup_time_start' => '17:00',
            'pickup_time_end' => '20:00',
            'expiry_date' => now()->addDays(3)->format('Y-m-d'),
            'price' => 12500,
            'discount_percentage' => 60,
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $updatePayload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'name' => 'Nama Baru Diperbarui Lengkap',
            'description' => 'Deskripsi baru setelah diperbarui secara menyeluruh.',
            'category' => 'Makanan Berat',
            'price' => 12500.00,
            'discount_percentage' => 60,
            'available_quantity' => 15,
            'pickup_location' => 'Lokasi Baru, Jl. Sudirman No. 10',
        ]);
    }

    public function test_vendor_can_partially_update_price_and_available_quantity(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'name' => 'Roti Sobek Cokelat',
            'description' => 'Tetap rasa yang sama.',
            'category' => 'Roti & Kue',
            'mechanism' => 'special_discount',
            'price' => 18000,
            'available_quantity' => 4,
            'pickup_location' => 'Toko Roti Sejahtera',
            'pickup_time_start' => '14:00',
            'pickup_time_end' => '18:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $partialPayload = [
            'name' => 'Roti Sobek Cokelat',
            'description' => 'Tetap rasa yang sama.',
            'category' => 'Roti & Kue',
            'available_quantity' => 9, // Stok diperbarui
            'pickup_location' => 'Toko Roti Sejahtera',
            'pickup_time_start' => '14:00',
            'pickup_time_end' => '18:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 14000, // Harga didiskon lebih dalam
            'discount_percentage' => 40,
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $partialPayload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $this->assertDatabaseHas('food_listings', [
            'id' => $listing->id,
            'available_quantity' => 9,
            'price' => 14000.00,
        ]);
    }

    public function test_vendor_can_update_photo_and_old_photo_is_deleted(): void
    {
        Storage::fake('public');
        $vendor = $this->createVendor();

        $oldPhoto = UploadedFile::fake()->image('old_photo.jpg');
        $oldPath = $oldPhoto->store('food-listings', 'public');

        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'price' => 25000,
            'photo' => $oldPath,
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        Storage::disk('public')->assertExists($oldPath);

        $newPhoto = UploadedFile::fake()->image('new_photo.png');
        $payload = [
            'name' => $listing->name,
            'description' => $listing->description,
            'category' => $listing->category,
            'available_quantity' => $listing->available_quantity,
            'pickup_location' => $listing->pickup_location,
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 20000,
            'photo' => $newPhoto,
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));

        // Foto lama harus terhapus dari disk, foto baru harus tersimpan
        Storage::disk('public')->assertMissing($oldPath);
        $listing->refresh();
        Storage::disk('public')->assertExists($listing->photo);
    }

    public function test_vendor_can_deactivate_special_discount_offer(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'approval_status' => 'approved',
            'status' => 'active',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($vendor)->patch(route('vendor.special-discounts.toggle-status', $listing));

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('success', 'Penawaran special discount berhasil dinonaktifkan.');

        $listing->refresh();
        $this->assertSame('cancelled', $listing->status);
    }

    public function test_vendor_can_reactivate_cancelled_special_discount_offer(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'approval_status' => 'approved',
            'status' => 'cancelled',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($vendor)->patch(route('vendor.special-discounts.toggle-status', $listing));

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('success', 'Penawaran special discount berhasil diaktifkan kembali.');

        $listing->refresh();
        $this->assertSame('active', $listing->status);
    }

    // =========================================================================
    // PBI-11 (Edit & Deactivate Special Discount) — Negative Tests
    // =========================================================================

    public function test_update_fails_when_required_fields_are_empty(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $emptyPayload = [
            'name' => '',
            'description' => '',
            'category' => '',
            'available_quantity' => '',
            'pickup_location' => '',
            'pickup_time_start' => '',
            'pickup_time_end' => '',
            'expiry_date' => '',
            'price' => '',
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $emptyPayload);

        $response->assertSessionHasErrors([
            'name',
            'description',
            'category',
            'available_quantity',
            'pickup_location',
            'pickup_time_start',
            'pickup_time_end',
            'expiry_date',
            'price',
        ]);
    }

    public function test_update_fails_with_negative_available_quantity(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $payload = [
            'name' => 'Nama Valid',
            'description' => 'Deskripsi Valid',
            'category' => 'Roti & Kue',
            'available_quantity' => -3,
            'pickup_location' => 'Lokasi Valid',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 15000,
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $payload);

        $response->assertSessionHasErrors(['available_quantity']);
    }

    public function test_update_fails_with_negative_price(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $payload = [
            'name' => 'Nama Valid',
            'description' => 'Deskripsi Valid',
            'category' => 'Roti & Kue',
            'available_quantity' => 5,
            'pickup_location' => 'Lokasi Valid',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => -20000,
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $payload);

        $response->assertSessionHasErrors(['price']);
    }

    public function test_update_fails_when_discounted_price_is_greater_than_or_equal_to_original_price(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        // Lebih besar
        $payloadGreater = [
            'name' => 'Nama Valid',
            'description' => 'Deskripsi Valid',
            'category' => 'Roti & Kue',
            'available_quantity' => 5,
            'pickup_location' => 'Lokasi Valid',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 50000,
            'original_price' => 40000,
        ];
        $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $payloadGreater)->assertSessionHasErrors(['price']);

        // Sama persis
        $payloadEqual = [
            'name' => 'Nama Valid',
            'description' => 'Deskripsi Valid',
            'category' => 'Roti & Kue',
            'available_quantity' => 5,
            'pickup_location' => 'Lokasi Valid',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 40000,
            'original_price' => 40000,
        ];
        $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $payloadEqual)->assertSessionHasErrors(['price']);
    }

    public function test_update_fails_with_inverted_pickup_times(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $payload = [
            'name' => 'Nama Valid',
            'description' => 'Deskripsi Valid',
            'category' => 'Roti & Kue',
            'available_quantity' => 5,
            'pickup_location' => 'Lokasi Valid',
            'pickup_time_start' => '22:00',
            'pickup_time_end' => '19:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 20000,
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $listing), $payload);

        $response->assertSessionHasErrors(['pickup_time_end']);
    }

    public function test_vendor_cannot_view_edit_page_for_other_vendors_special_discount(): void
    {
        $vendorA = $this->createVendor();
        $vendorB = $this->createVendor();

        $listingB = FoodListing::factory()->create([
            'user_id' => $vendorB->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->actingAs($vendorA)
            ->get(route('vendor.special-discounts.edit', $listingB))
            ->assertForbidden();
    }

    public function test_vendor_cannot_update_special_discount_of_other_vendor(): void
    {
        $vendorA = $this->createVendor();
        $vendorB = $this->createVendor();

        $listingB = FoodListing::factory()->create([
            'user_id' => $vendorB->id,
            'mechanism' => 'special_discount',
            'price' => 20000,
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $updatePayload = [
            'name' => 'Mencoba Bajak',
            'description' => 'Deskripsi bajak.',
            'category' => 'Roti & Kue',
            'available_quantity' => 2,
            'pickup_location' => 'Lokasi Bajak',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 5000,
        ];

        $this->actingAs($vendorA)
            ->put(route('vendor.special-discounts.update', $listingB), $updatePayload)
            ->assertForbidden();
    }

    public function test_vendor_cannot_toggle_status_of_other_vendors_listing(): void
    {
        $vendorA = $this->createVendor();
        $vendorB = $this->createVendor();

        $listingB = FoodListing::factory()->create([
            'user_id' => $vendorB->id,
            'mechanism' => 'special_discount',
            'status' => 'active',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        $this->actingAs($vendorA)
            ->patch(route('vendor.special-discounts.toggle-status', $listingB))
            ->assertForbidden();
    }

    public function test_vendor_cannot_edit_expired_special_discount(): void
    {
        $vendor = $this->createVendor();
        $expiredListing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->subDay()->format('Y-m-d'),
            'pickup_time_end' => '21:00',
        ]);

        $response = $this->actingAs($vendor)->get(route('vendor.special-discounts.edit', $expiredListing));

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_vendor_cannot_update_expired_special_discount(): void
    {
        $vendor = $this->createVendor();
        $expiredListing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->subDay()->format('Y-m-d'),
            'pickup_time_end' => '21:00',
        ]);

        $payload = [
            'name' => 'Update Listing Expired',
            'description' => 'Deskripsi',
            'category' => 'Roti & Kue',
            'available_quantity' => 3,
            'pickup_location' => 'Lokasi',
            'pickup_time_start' => '18:00',
            'pickup_time_end' => '21:00',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
            'price' => 15000,
        ];

        $response = $this->actingAs($vendor)->put(route('vendor.special-discounts.update', $expiredListing), $payload);

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_vendor_cannot_toggle_status_of_expired_special_discount(): void
    {
        $vendor = $this->createVendor();
        $expiredListing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'expiry_date' => now()->subDays(2)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($vendor)->patch(route('vendor.special-discounts.toggle-status', $expiredListing));

        $response->assertRedirect(route('vendor.special-discounts.index'));
        $response->assertSessionHas('error');
    }

    public function test_completed_special_discount_cannot_be_edited_updated_or_toggled(): void
    {
        $vendor = $this->createVendor();
        $listing = FoodListing::factory()->create([
            'user_id' => $vendor->id,
            'mechanism' => 'special_discount',
            'status' => 'completed',
            'expiry_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        // Attempt edit
        $this->actingAs($vendor)
            ->get(route('vendor.special-discounts.edit', $listing))
            ->assertRedirect(route('vendor.special-discounts.index'))
            ->assertSessionHas('error');

        // Attempt update
        $this->actingAs($vendor)
            ->put(route('vendor.special-discounts.update', $listing), [
                'name' => 'Diubah',
                'description' => 'Deskripsi',
                'category' => 'Roti & Kue',
                'available_quantity' => 1,
                'pickup_location' => 'Lokasi',
                'pickup_time_start' => '18:00',
                'pickup_time_end' => '21:00',
                'expiry_date' => now()->addDays(2)->format('Y-m-d'),
                'price' => 10000,
            ])
            ->assertRedirect(route('vendor.special-discounts.index'))
            ->assertSessionHas('error');

        // Attempt toggle
        $this->actingAs($vendor)
            ->patch(route('vendor.special-discounts.toggle-status', $listing))
            ->assertRedirect(route('vendor.special-discounts.index'))
            ->assertSessionHas('error');
    }
}

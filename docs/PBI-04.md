# PBI-04 — Menambahkan Informasi Makanan Surplus

Owner: Michael William Setiawan Wee (102022400122)  
Sprint:1  
Refinement: Approved DEC-005, DEC-010

## 1. Scope & Flow

- Actor: Pengguna dengan role `vendor`.
- Precondition: Vendor telah terautentikasi (`auth`, `role:vendor`).
- Endpoint:
    - `GET /food-listings/create` (`food-listings.create`): Menampilkan formulir pendaftaran makanan surplus.
    - `POST /food-listings` (`food-listings.store`): Memvalidasi input dan menyimpan entitas makanan surplus baru.

### Aturan Bisnis & Validasi

1. Status awal otomatis: `approval_status = 'pending'`, `status = 'pending'`.
2. Stok: `initial_quantity` (jumlah porsi awal) dicatat dan otomatis mengisi `available_quantity` awal yang sama.
3. Mekanisme pemanfaatan:
    - `donation`: Harga (`price`) dan `discount_percentage` disimpan `null`.
    - `special_discount`: Kolom `price` wajib diisi (minimal Rp 0), `discount_percentage` opsional (1–100%).
4. Waktu pengambilan: `pickup_time_end` wajib setelah `pickup_time_start`.
5. Batas kelayakan konsumsi: `expiry_date` tidak boleh tanggal lampau (`after_or_equal:today`).
6. Unggah foto: Disimpan pada storage publik (`storage/app/public/food-listings/`).

---

## 2. Shared Impact & Modifikasi

- File Baru:
    - `database/migrations/2026_10_30_000000_create_food_listings_table.php`
    - `app/Models/FoodListing.php`
    - `app/Http/Requests/StoreFoodListingRequest.php`
    - `app/Http/Controllers/FoodListingController.php`
    - `resources/views/food_listings/create.blade.php`
    - `database/factories/FoodListingFactory.php`
    - `tests/Feature/FoodListingTest.php`
- Shared Files Diubah (Minimal & Append-Only):
    - `app/Models/User.php`: Menambahkan relasi `foodListings(): HasMany`.
    - `routes/web.php`: Menambahkan route group prefix `food-listings`.
    - `resources/views/layouts/app.blade.php`: Menambahkan tombol `+ Tambah Makanan` pada navigasi untuk pengguna dengan role `vendor`.
    - `docs/TEAM_DECISIONS.md`: Mencatat DEC-010 dengan status `APPROVED`.

---

## 3. Hasil Pengujian

- Feature Tests:
  `php artisan test --filter=FoodListingTest`
    - `test_guest_cannot_access_create_food_listing_page` (Passed)
    - `test_non_vendor_roles_are_forbidden_from_create_food_listing_page` (Passed)
    - `test_vendor_can_view_create_food_listing_page` (Passed)
    - `test_vendor_can_submit_donation_food_listing_successfully` (Passed)
    - `test_vendor_can_submit_special_discount_food_listing_successfully` (Passed)
    - `test_special_discount_requires_price` (Passed)
    - `test_expiry_date_cannot_be_in_the_past` (Passed)
    - `test_pickup_time_end_must_be_after_pickup_time_start` (Passed)
- Full Suite Regression:
  `php artisan test` (54 passed, 245 assertions).

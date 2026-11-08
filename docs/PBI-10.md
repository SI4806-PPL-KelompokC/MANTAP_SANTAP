# PBI-10 — Membuat Penawaran Special Discount

Owner: Queen Naomi Liklikwatil (102022400336)  
Sprint: 1  
Refinement: Approved DEC-005, DEC-010  
Kebutuhan Fungsional: FR-05 (Pengelolaan Special Discount)

---

## 1. Scope & Flow

- **Aktor:** Pengguna dengan role `vendor`.
- **Precondition:** Vendor telah terautentikasi (`auth`, `role:vendor`).
- **Endpoint:**
  - `GET /vendor/special-discounts` (`vendor.special-discounts.index`): Menampilkan daftar penawaran makanan diskon khusus milik vendor beserta status validasi admin dan kuota porsi.
  - `GET /vendor/special-discounts/create` (`vendor.special-discounts.create`): Menampilkan formulir pendaftaran penawaran special discount.
  - `POST /vendor/special-discounts` (`vendor.special-discounts.store`): Memvalidasi input dan menyimpan entitas makanan surplus jalur diskon khusus.

### Aturan Bisnis & Validasi

1. **Mekanisme Otomatis:** Mekanisme pemanfaatan otomatis diset ke `special_discount`.
2. **Harga Khusus (`price`):** Wajib diisi dalam format desimal/angka, minimal Rp 0 (tidak boleh negatif).
3. **Persentase Diskon (`discount_percentage`):** Opsional (1–100%).
4. **Stok Porsi:** `initial_quantity` minimal 1 porsi, dan otomatis mengisi `available_quantity` awal yang sama.
5. **Status Awal:** `approval_status = 'pending'`, `status = 'pending'` (menunggu verifikasi admin sebelum tampil di katalog pembeli).
6. **Waktu Pengambilan:** `pickup_time_end` wajib setelah `pickup_time_start`.
7. **Batas Kelayakan:** `expiry_date` tidak boleh tanggal lampau (`after_or_equal:today`).
8. **Foto Makanan:** Opsional, disimpan pada storage publik (`storage/app/public/food-listings/`).
9. **Otorisasi:** Dibatasi ketat hanya untuk peran `vendor`. Pengguna guest diarahkan ke login, role non-vendor (customer, relawan) mendapatkan HTTP 403 Forbidden. Vendor hanya melihat penawaran miliknya sendiri.

---

## 2. Shared Impact & Modifikasi

- **File Baru:**
  - `app/Http/Requests/StoreSpecialDiscountRequest.php`
  - `app/Http/Controllers/SpecialDiscountController.php`
  - `resources/views/vendor/special_discounts/index.blade.php`
  - `resources/views/vendor/special_discounts/create.blade.php`
  - `tests/Feature/SpecialDiscountTest.php`
  - `docs/PBI-10.md`
- **Shared Files Diubah (Minimal & Append-Only):**
  - `routes/web.php`: Menambahkan route group prefix `vendor/special-discounts`.
  - `resources/views/layouts/app.blade.php`: Menambahkan link menu navigasi "Kelola Diskon" pada navbar khusus role `vendor`.
- **Database Impact:**
  - Tidak ada perubahan skema baru. Menggunakan skema tabel `food_listings` yang telah disetujui bersama pada DEC-010.

---

## 3. Hasil Pengujian

- **Feature Tests:**  
  `php artisan test --filter=SpecialDiscountTest`
  - `test_guest_cannot_access_vendor_special_discounts_index` (Passed)
  - `test_guest_cannot_access_create_special_discount_page` (Passed)
  - `test_non_vendor_roles_are_forbidden_from_special_discount_management` (Passed)
  - `test_vendor_can_view_special_discounts_index_page` (Passed)
  - `test_vendor_can_view_create_special_discount_page` (Passed)
  - `test_vendor_can_create_special_discount_offer_successfully` (Passed)
  - `test_vendor_index_only_shows_authenticated_vendors_own_discount_listings` (Passed)
  - `test_price_is_required_for_special_discount` (Passed)
  - `test_price_cannot_be_negative` (Passed)
  - `test_discount_percentage_validation` (Passed)
  - `test_expiry_date_cannot_be_in_the_past` (Passed)
  - `test_pickup_time_end_must_be_after_pickup_time_start` (Passed)
  - `test_vendor_can_upload_photo_for_special_discount` (Passed)
- **Full Suite Regression:**  
  `php artisan test` (67 passed, 281 assertions).

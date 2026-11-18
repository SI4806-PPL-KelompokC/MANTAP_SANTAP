# PBI-11 — Mengubah atau Menonaktifkan Penawaran Special Discount

Owner: Queen Naomi Liklikwatil (102022400336)  
Sprint: 1  
Refinement: Approved DEC-005, DEC-010  
Kebutuhan Fungsional: FR-05 (Pengelolaan Special Discount)

---

## 1. Scope & Flow

- **Aktor:** Pengguna dengan role `vendor`.
- **Precondition:** Vendor telah terautentikasi (`auth`, `role:vendor`) dan memiliki penawaran *special discount*.
- **Endpoint:**
  - `GET /vendor/special-discounts/{foodListing}/edit` (`vendor.special-discounts.edit`): Menampilkan formulir ubah penawaran *special discount*.
  - `PUT /vendor/special-discounts/{foodListing}` (`vendor.special-discounts.update`): Menyimpan perubahan data penawaran (*update* harga diskon, persentase diskon, ketersediaan porsi, waktu pengambilan, tanggal kedaluwarsa, lokasi, dan foto).
  - `PATCH /vendor/special-discounts/{foodListing}/toggle-status` (`vendor.special-discounts.toggle-status`): Menonaktifkan penawaran aktif menjadi status `cancelled`, atau mengaktifkannya kembali jika sebelumnya dinonaktifkan.

### Aturan Bisnis & Validasi

1. **Otorisasi Kepemilikan (Ownership):** Vendor hanya dapat mengubah atau menonaktifkan penawaran miliknya sendiri (`user_id === auth()->id()`). Akses terhadap penawaran vendor lain menghasilkan HTTP 403 Forbidden.
2. **Kesesuaian Mekanisme:** Hanya entitas dengan `mechanism = 'special_discount'` yang dapat diproses melalui modul ini.
3. **Penawaran Selesai:** Penawaran dengan status `completed` (telah selesai ditransaksikan) dikunci dan tidak dapat diubah maupun dinonaktifkan.
4. **Validasi Perubahan Data:**
   - `price` wajib diisi dan minimal Rp 0 (tidak boleh negatif).
   - `available_quantity` wajib diisi dan minimal 0 (sesuai kondisi stok riil).
   - Jika `available_quantity` diperbarui lebih besar dari `initial_quantity`, maka `initial_quantity` disesuaikan secara otomatis.
   - `expiry_date` tidak boleh tanggal lampau (`after_or_equal:today`).
   - `pickup_time_end` wajib setelah `pickup_time_start`.
5. **Transisi Status (Deaktivasi / Reaktivasi):**
   - Penonaktifan penawaran mengubah `status` menjadi `cancelled`, sehingga penawaran tidak lagi tersedia untuk pemesanan pelanggan.
   - Jika penawaran yang telah `cancelled` diaktifkan kembali: status menjadi `active` jika sudah disetujui admin (`approval_status = 'approved'`), atau `pending` jika masih menunggu validasi admin.

---

## 2. Shared Impact & Modifikasi

- **File Baru:**
  - `app/Http/Requests/UpdateSpecialDiscountRequest.php`
  - `resources/views/vendor/special_discounts/edit.blade.php`
  - `docs/PBI-11.md`
- **File Dimodifikasi (Modul Queen):**
  - `app/Http/Controllers/SpecialDiscountController.php` (menambahkan method `edit`, `update`, `toggleStatus`)
  - `resources/views/vendor/special_discounts/index.blade.php` (menambahkan kolom Aksi untuk tombol "Ubah" dan "Nonaktifkan/Aktifkan")
  - `tests/Feature/SpecialDiscountTest.php` (menambahkan 8 feature test cases untuk PBI-11)
- **Shared Files Dimodifikasi (Minimal & Append-Only):**
  - `routes/web.php` (menambahkan route `edit`, `update`, `toggle-status` dalam route group `vendor.special-discounts.`)
- **Database Impact:**
  - Nol perubahan skema baru. Menggunakan tabel `food_listings` yang telah disetujui pada DEC-010.

---

## 3. Hasil Pengujian

- **Feature Tests:**  
  `php artisan test --filter=SpecialDiscountTest`
  - **21 passed, 64 assertions (100% lulus)**
  - Mencakup pengujian akses edit, penolakan akses vendor lain (403), validasi input harga & porsi, update foto, deaktifasi penawaran (`cancelled`), reaktivasi penawaran, serta pencegahan modifikasi listing berstatus `completed`.
- **Full Suite Regression:**  
  `php artisan test`
  - **142 passed, 735 assertions (100% lulus tanpa ada regresi di seluruh sistem)**.

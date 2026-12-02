# PBI-04 (Improvement) — Pengelolaan Makanan Surplus
**Owner:** Michael William Setiawan Wee  
**Sprint:** Sprint 1 Improvement (dikerjakan pada Sprint 2)  
**User Story:**  
> Sebagai Vendor, saya ingin menambahkan makanan surplus melalui satu form dengan pilihan donasi atau special discount agar proses pengajuan lebih mudah.
---
## 1. Ringkasan Kondisi Awal & Improvement
Pada codebase Sprint 1, form pengajuan makanan surplus (`resources/views/food_listings/create.blade.php`), validasi (`StoreFoodListingRequest.php`), dan controller (`FoodListingController.php`) sudah mendukung pengajuan `donation` dan `special_discount` dalam satu form.
Improvement yang dilakukan berfokus pada kemudahan penggunaan (UX) dan keandalan state form di sisi client:
1. **Pemilihan Mekanisme Berbasis Card (`donation` vs `special_discount`):** Menambahkan deskripsi singkat pada masing-masing opsi serta highlight visual (`border-primary bg-light`) agar Vendor lebih mudah memahami perbedaan kedua jalur.
2. **Sinkronisasi State & Guard Input Kondisional:** Memanggil `toggleMechanismFields()` saat `DOMContentLoaded` dan menonaktifkan (`disabled`) serta mengatur `required` pada input `price` dan `discount_percentage` ketika opsi `Donasi Gratis` dipilih, sehingga tidak ada nilai sisa yang ikut terkirim.
3. **Preview Foto Makanan:** Menambahkan preview gambar langsung sebelum submit (`previewPhoto`) agar Vendor dapat memverifikasi foto yang diunggah.
---
## 2. File yang Diubah
- `resources/views/food_listings/create.blade.php`
*Catatan:* `StoreFoodListingRequest.php`, `FoodListingController.php`, `FoodListing.php`, `routes/web.php`, dan migration tidak diubah sesuai **Rule of Minimum Change** (`AI_TEAM_GUIDELINES.md` §18) karena logika backend dan kontrak schema sudah memenuhi kebutuhan.
---
## 3. Keputusan `APPROVED` yang Diikuti
- **DEC-001 & DEC-002:** Role `vendor` dan konvensi `users.id`.
- **DEC-004:** MySQL & Laravel migrations.
- **DEC-005 & DEC-010:** Satu tabel `food_listings` dengan `mechanism` (`donation` | `special_discount`), pemisahan `approval_status` dan `status`, serta akses khusus `vendor`.
- **DEC-008:** Bootstrap 5 via npm/Vite dan shared layout `layouts.app`.
- **DEC-009:** Laravel Dusk (`santap_dusk`) dan PHPUnit.
- **DEC-013 & DEC-017:** Transisi approval `pending` → `approved`/`active` dan aturan kelayakan/revisi listing.
---
## 4. Verifikasi & Testing
Setelah environment memiliki `vendor/` (`composer install`) dan database MySQL aktif, jalankan:
```bash
php artisan test tests/Feature/FoodListingTest.php
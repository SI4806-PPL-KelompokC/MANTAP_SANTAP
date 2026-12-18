# PBI-35 — Sinkronisasi Ketersediaan dan Status Makanan Lintas Transaksi

Owner: Hafsya Khairin Nurwandi (PBI-34–36 — Sinkronisasi Stok dan Status Makanan)  
Sprint: 2 (`hafsya_SPRINT2`)  
Acuan Resmi: `DEC-010`, `DEC-016`, `DEC-017`, `DEC-018`, `DEC-019`, `DEC-022`, `DEC-024`

---

## 1. Scope & User Story

- **User Story (Proposal Tabel 19 / FR-13):**  
  *"Sebagai pengguna, saya ingin sistem memperbarui ketersediaan makanan ketika donasi diklaim atau transaksi selesai agar makanan yang sudah tidak tersedia tidak dapat diproses kembali."*
- **Kontrak Status Resmi (`DEC-010` & `DEC-024`):**  
  Tetap menggunakan 4 status resmi `food_listings.status` (`pending`, `active`, `completed`, `cancelled`) tanpa menambah nilai status database baru.
  1. **Jalur Donasi (`donation`):** Ketika klaim menghabiskan seluruh stok (`available_quantity === 0`) di `DonationClaimController::store()`, `food_listings.status` berubah menjadi `'completed'` dan tidak dapat diklaim kembali. Lanjutan lifecycle `confirmPickup` (PBI-28) & `distribute` (PBI-29) tidak mengubah stok/status listing (`DEC-022`).
  2. **Jalur Special Discount (`special_discount`):**
     - Selama `available_quantity === 0` namun masih ada order aktif (`pending` atau `confirmed`), `food_listings.status` tetap `'active'` agar tetap kompatibel dengan restock pembatalan pra-bayar (`OrderCancellationService`, PBI-33/36). Seluruh pintu masuk pemesanan tetap memblokir order baru dan UI menampilkan indikator **`Stok Habis`**.
     - Ketika transaksi order diselesaikan melalui `VendorOrderController::complete()`, `FoodAvailabilitySyncService::syncAfterOrderCompleted()` mengunci `food_listings` secara deterministik (`lockForUpdate()`) di dalam transaksi yang sama: jika `mechanism === 'special_discount'`, `status === 'active'`, `available_quantity === 0`, dan **tidak ada lagi order aktif (`pending` / `confirmed`)**, maka `food_listings.status` diperbarui menjadi **`'completed'`**.
     - Listing yang sudah `'cancelled'` tidak pernah ditimpa menjadi `'completed'` (`DEC-017`, `DEC-019`).

---

## 2. Perubahan File & Dampak Shared

- **File Baru Khusus PBI-35:**
  - `app/Services/FoodAvailabilitySyncService.php`: writer atomik sinkronisasi `food_listings.status` setelah order selesai (`syncAfterOrderCompleted()`).
  - `tests/Feature/Pbi35FoodAvailabilitySyncTest.php`: 6 skenario Feature & Integration test (single order habis → selesai, multi-order parsial & selesai penuh, multi-order dengan pembatalan/restock PBI-36, sisa stok > 0 tetap `active`, listing `cancelled` tidak tertimpa, dan verifikasi jalur donasi klaim habis → pickup → distribusi).
  - `tests/Browser/Pbi35FoodAvailabilitySyncBrowserTest.php`: 2 skenario Laravel Dusk end-to-end (alur Special Discount Customer + Vendor hingga `Selesai`, serta alur Donasi Relawan + Vendor `Stok habis`).
  - `docs/PBI-35.md`: dokumen spesifikasi dan hasil pengujian ini.
- **Shared Files Diubah (Minimal):**
  - `app/Models/FoodListing.php`: menambahkan relasi read-only `orderItems(): HasMany` dan helper `isOutOfStock(): bool`.
  - `app/Http/Controllers/VendorOrderController.php`: memanggil `FoodAvailabilitySyncService::syncAfterOrderCompleted($lockedOrder)` di dalam transaksi `complete()`.
  - `resources/views/orders/create.blade.php`: menambahkan alert banner `dusk="stock-exhausted-alert"` serta menonaktifkan input `quantity` dan tombol stepper saat `isOutOfStock()` (tanpa mengubah atribut `dusk="..."` existing).
  - `resources/views/food_listings/index.blade.php` & `resources/views/vendor/special_discounts/index.blade.php`: menambahkan badge `Stok Habis` di samping badge `Aktif` ketika `status === 'active' && isOutOfStock()` (tanpa mengubah teks `Aktif` maupun selector Dusk milik anggota lain).
- **Tidak diubah:** `DonationClaimController.php`, `OrderCancellationService.php`, migrations/schema database, `routes/web.php`, `app/Models/Order.php`, maupun `resources/views/layouts/app.blade.php`.

---

## 3. Hasil Pengujian Aktual

Snapshot eksekusi:
- **Branch:** `hafsya_SPRINT2` (berbasis HEAD `2de9637` + perubahan lokal PBI-35 sebelum commit)
- **Waktu eksekusi:** 17 Desember 2026 (WIB, `+07:00`)
- **Runtime:** PHP `8.5.12` (dengan ekstensi `pdo_sqlite`, `sqlite3`, `gd`), PHPUnit `12.5.42`, Chrome `159.0.8154.60`, ChromeDriver `159.0.8154.107`

### A. PHPUnit Feature & Integration Regression Suite (`phpunit.xml`)

Perintah:
```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 -d extension=gd vendor/bin/phpunit -c phpunit.xml --filter="(Pbi35FoodAvailabilitySyncTest|Pbi34OrderStockIntegrityTest|SpecialDiscountOrderTest|VendorOrderTest|DonationClaimTest|SpecialDiscountTest|SpecialDiscountCustomerTest|FoodListingCancelTest)"
```

Hasil: **PASS — 147 tests, 845 assertions** (`exit code: 0`, durasi `7.11s`):
- `Pbi35FoodAvailabilitySyncTest`: **6/6 PASS**
- `Pbi34OrderStockIntegrityTest`: **9/9 PASS**
- `SpecialDiscountOrderTest`: **8/8 PASS**
- `VendorOrderTest` (regresi Farhan PBI-31–33): **15/15 PASS**
- `DonationClaimTest` (regresi Melita PBI-16–18): **21/21 PASS**
- `SpecialDiscountTest` & `SpecialDiscountCustomerTest` (regresi Queen PBI-10–12): **PASS**
- `FoodListingCancelTest` (regresi Michael PBI-06): **13/13 PASS**

### B. Laravel Dusk Browser Tests (`phpunit.dusk.xml`, `santap_dusk`, `127.0.0.1:8011`, tanpa pertukaran `.env`)

1. **`tests/Browser/Pbi35FoodAvailabilitySyncBrowserTest.php`:**
   - **Hasil:** **PASS — 2 tests, 20 assertions** (`exit code: 0`, durasi `21.56s`, `ENV_UNCHANGED: True`):
     - `Special discount out of stock and order completion syncs vendor and customer ui` (**PASS**) — memverifikasi alert `Stok Habis` & disable input/tombol pada `/orders/create/{id}`, penghilangan dari `/special-discounts` & `/orders/catalog`, badge `Stok Habis` di `/food-listings` & `/vendor/special-discounts`, hingga transisi status listing menjadi `Selesai` (`completed`) setelah order diselesaikan.
     - `Donation claim exhausting stock updates relawan and vendor availability ui` (**PASS**) — memverifikasi klaim donasi hingga habis menghilangkan listing dari `/donations` dan menampilkan `Stok habis` di `/vendor/donations`.
   - Bukti screenshot lokal (di-ignore Git): `pbi35-customer-stock-exhausted-alert-desktop.png`, `pbi35-vendor-listing-completed-desktop.png`, `pbi35-donation-exhausted-vendor-desktop.png`.
2. **`tests/Browser/Pbi34OrderStockSyncBrowserTest.php` (regresi Browser PBI-34):**
   - **Hasil:** **PASS — 3 tests, 19 assertions** (`ENV_UNCHANGED: True`).

---

## 4. Keterbatasan & Tindak Lanjut

- Verifikasi pembayaran Vendor (**PBI-24**, Michael) belum berada di HEAD `2de9637`, sehingga simulasi `payment_status = 'paid'` sebelum `vendor.orders.complete` tetap memakai fixture model (selaras dengan `VendorOrderTest` dan `Pbi34OrderStockIntegrityTest`).
- Pada Windows, eksekusi multi-class Dusk dalam satu proses PHPUnit dapat menutup ChromeDriver di akhir class pertama, sehingga tiap class Browser test dijalankan dalam proses PHPUnit terpisah sesuai panduan `TESTING_GUIDELINES.md` §9.
- Koordinasi pembatalan dan restock atomik lanjutan dilanjutkan pada **PBI-36**.

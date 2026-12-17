# PBI-34 — Integritas Pengurangan Stok Saat Order Dibuat

Owner: Hafsya Khairin Nurwandi (PBI-34–36 — Sinkronisasi Stok dan Status Makanan)  
Sprint: 2 (`hafsya_SPRINT2`)  
Acuan Resmi: `DEC-010`, `DEC-011`, `DEC-018`, `DEC-019`, `DEC-020`, `DEC-024`

---

## 1. Scope & User Story

- **User Story (Proposal Tabel 19 / FR-13):**  
  *"Sebagai pengguna, saya ingin sistem mengurangi stok ketika pesanan berhasil dibuat agar jumlah makanan yang tersedia tetap akurat."*
- **Fokus Sprint 2 (`SPRINT2_PLAN.md` & `DEC-019`):**  
  Pengurangan stok dasar sudah diimplementasikan pada Sprint 1 di `OrderController::store()` menggunakan `DB::transaction()` dan `lockForUpdate()`. Pekerjaan PBI-34 berfokus pada:
  1. Pengetatan guard kelayakan kedaluwarsa (`FoodListing::isExpired()`) sesuai `DEC-019` poin 5 agar pesanan baru tidak dapat dibuat pada listing yang sudah kedaluwarsa.
  2. Verifikasi regresi lintas modul Sprint 2 (`OrderController`, `VendorOrderController`, `OrderPaymentController`) untuk memastikan stok dikurangi **tepat satu kali** saat order dibuat (`no double-decrement`, sesuai `DEC-018` dan `DEC-019` poin 1).
  3. Pembuktian *simultaneous concurrency* nyata pada MySQL (`santap_dusk`) menggunakan dua proses PHP dan koneksi database independen dengan barrier.
  4. Verifikasi UI end-to-end dengan Laravel Dusk untuk sinkronisasi tampilan sisa stok pada katalog dan form pemesanan.

---

## 2. Aturan Bisnis & Batasan Cakupan

1. **Pengurangan Stok Tunggal & Atomik (`DEC-011`, `DEC-019` poin 1):**
   - Pengecekan kelayakan, pengecekan stok, pengurangan `food_listings.available_quantity`, penyimpanan `orders` (beserta snapshot `DEC-024`), dan penyimpanan `order_items` (beserta snapshot `DEC-024`) dieksekusi secara atomik di dalam `DB::transaction()` dengan `FoodListing::whereKey($listingId)->lockForUpdate()->first()`.
   - Tahap lanjutan lifecycle order — konfirmasi Vendor (`vendor.orders.confirm`, PBI-32), pemilihan/penandaan pembayaran Customer (`orders.payment.store`, PBI-23), maupun penyelesaian order (`vendor.orders.complete`, PBI-33) — **tidak** mengurangi stok kedua kali.
2. **Guard Kedaluwarsa (`DEC-019` poin 5):**
   - `OrderController::catalog()` menyaring listing yang sudah melewati `expiry_date` maupun `pickup_time_end` hari ini menggunakan `FoodListing::isExpired()`.
   - `OrderController::create()` mengembalikan `404` untuk listing yang sudah kedaluwarsa.
   - `OrderController::store()` memeriksa `$lockedListing->isExpired()` di dalam transaksi terkunci sebelum mengurangi stok; listing kedaluwarsa ditolak dengan `ValidationException` tanpa membuat order atau mengubah stok.
3. **Batas Status Listing saat Stok Mencapai `0` (Isolasi PBI-34 vs PBI-35 & PBI-36):**
   - Saat `available_quantity` berkurang hingga `0`, PBI-34 **mempertahankan `food_listings.status` tetap `'active'`** (hanya menyembunyikan listing dari katalog dan menolak pemesanan lanjutan karena `available_quantity < quantity`).
   - Keputusan ini menjaga isolasi ruang lingkup terhadap **PBI-35** (sinkronisasi status ketersediaan lintas transaksi) dan kompatibilitas **PBI-36 / `OrderCancellationService`** (restock pembatalan pra-bayar tidak mengubah `food_listings.status`).
4. **Kompatibilitas Modul Rekan Tim:**
   - Guard `offers_delivery` milik Gladys (PBI-25 / `DEC-020`) tetap terjaga di `OrderController::store()`; kegagalan validasi delivery membatalkan transaksi tanpa mengurangi stok.
   - Snapshot histori transaksi milik Melita (`DEC-024` / PBI-37) tetap tersimpan utuh di `orders` dan `order_items`.

---

## 3. Perubahan File & Dampak Shared

- **File Shared yang Diubah (Minimal):**
  - `app/Http/Controllers/OrderController.php`: menambahkan filter/guard `isExpired()` pada `catalog()`, `create()`, dan di dalam lock transaksi `store()`.
- **File Baru Khusus PBI-34:**
  - `tests/Feature/Pbi34OrderStockIntegrityTest.php`: 9 skenario Feature & Integration test (BVA quantity, exact stock & stok `0`, multi-customer sequential conservation, BVA expiry kemarin & hari ini lewat/belum lewat `pickup_time_end`, status listing invalid, rollback saat delivery ditolak, no double-decrement lintas PBI-23/32/33, dan integritas snapshot `DEC-024`).
  - `tests/Support/run_order_stock_concurrency.php`: harness simultaneous concurrency MySQL (`santap_dusk`) dengan dua proses PHP independen + file barrier untuk skenario `split_capacity`, `oversell_attempt`, dan `last_unit_race`.
  - `tests/Browser/Pbi34OrderStockSyncBrowserTest.php`: 3 skenario Laravel Dusk untuk sinkronisasi tampilan sisa stok di katalog & form, perilaku stok habis tepat, dan penolakan *stale stock* di browser.
  - `docs/PBI-34.md`: dokumen spesifikasi dan catatan hasil pengujian ini.
- **Tidak ada perubahan pada:** schema/migrations, `routes/web.php`, `app/Models/Order.php`, `app/Models/FoodListing.php`, `app/Services/OrderCancellationService.php`, `resources/views/layouts/app.blade.php`, maupun `composer.json`/`package.json`.

---

## 4. Hasil Pengujian Aktual

Snapshot eksekusi:
- **Branch:** `hafsya_SPRINT2` (berbasis HEAD `4e304b1` + perubahan lokal PBI-34 sebelum commit)
- **Waktu eksekusi:** 16 Desember 2026 (WIB, `+07:00`)
- **Runtime:** PHP `8.5.12`, PHPUnit `12.5.42`, Chrome `159.0.8154.59`, ChromeDriver `159.0.8154.107`

### A. PHPUnit Feature & Integration Tests (SQLite `:memory:` via `phpunit.xml`)

Perintah:
```powershell
vendor/bin/phpunit -c phpunit.xml --filter="(Pbi34OrderStockIntegrityTest|SpecialDiscountOrderTest|VendorOrderTest|OrderPaymentTest)" --testdox
```

Hasil: **PASS — 44 tests, 317 assertions** (`exit code: 0`):
- `Pbi34OrderStockIntegrityTest`: **9/9 PASS**
- `SpecialDiscountOrderTest` (regresi PBI-19–21): **8/8 PASS**
- `VendorOrderTest` (regresi PBI-31–33): **15/15 PASS**
- `OrderPaymentTest` (regresi PBI-23): **12/12 PASS**

### B. Simultaneous MySQL Concurrency Harness (`santap_dusk`)

Perintah:
```powershell
$env:DB_CONNECTION="mysql"; $env:DB_DATABASE="santap_dusk"; php tests/Support/run_order_stock_concurrency.php
```

Run ID: `20261216_031252_27d4cf` (bukti tersimpan di `storage/framework/testing/order-concurrency/20261216_031252_27d4cf/summary.json`):
- `split_capacity` (stok `5`, Customer A pesan `2` + Customer B pesan `3` simultan): **PASS** — keduanya berhasil (`2` order, `2` order_items, `0` orphan), total terpesan `5`, stok akhir `0`, status listing `active`, `intervals_overlap: true`.
- `oversell_attempt` (stok `5`, Customer A pesan `4` + Customer B pesan `3` simultan): **PASS** — tepat `1` berhasil (B=3) dan `1` ditolak dengan pesan sisa stok aktual (`2 porsi`), `1` order, `1` order_item, `0` orphan, konservasi stok `3 + 2 = 5`, `intervals_overlap: true`.
- `last_unit_race` (stok `1`, Customer A pesan `1` + Customer B pesan `1` simultan): **PASS** — tepat `1` berhasil (A=1) dan `1` ditolak dengan pesan sisa stok `0 porsi`, `1` order, `1` order_item, `0` orphan, stok akhir `0`, `intervals_overlap: true`.

### C. Laravel Dusk Browser Tests (`santap_dusk`, `127.0.0.1:8011`, tanpa pertukaran `.env`)

Perintah:
```powershell
php vendor/phpunit/phpunit/phpunit -c phpunit.dusk.xml --filter="(Pbi34OrderStockSyncBrowserTest|SpecialDiscountOrderTest)" --testdox
```

Hasil: **PASS — 6 tests, 38 assertions** (`exit code: 0`, verifikasi SHA256 `.env` utama `ENV_UNCHANGED: True`):
- `Pbi34OrderStockSyncBrowserTest`:
  - `test_customer_sees_updated_remaining_stock_across_catalog_and_order_form_after_ordering` (**PASS**)
  - `test_ordering_exact_remaining_stock_removes_listing_from_catalog_and_disables_submit` (**PASS**)
  - `test_stale_stock_change_before_submit_is_rejected_with_actual_remaining_stock_in_browser` (**PASS**)
- `SpecialDiscountOrderTest` (regresi Browser PBI-19–21): **3/3 PASS**

---

## 5. Keterbatasan & Tindak Lanjut

- Verifikasi pembayaran Vendor oleh Michael (**PBI-24**) belum tersedia pada branch baseline `4e304b1`, sehingga pengujian transisi `vendor.orders.complete` pada `Pbi34OrderStockIntegrityTest` sementara menyetel `payment_status = 'paid'` melalui fixture model (mengikuti pola `VendorOrderTest`). Retest integrasi penuh tetap disarankan setelah PBI-24 di-merge.
- Sinkronisasi status listing `food_listings.status` ketika stok mencapai `0` dan koordinasi lintas donasi/order dilanjutkan pada **PBI-35**, sedangkan verifikasi/integrasi restock pembatalan dilanjutkan pada **PBI-36**.

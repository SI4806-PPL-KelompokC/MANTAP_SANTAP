# PBI-36 — Pengembalian Stok saat Transaksi Dibatalkan

Owner: Hafsya Khairin Nurwandi (PBI-34–36 — Sinkronisasi Stok dan Status Makanan)  
Sprint: 2 (`hafsya_SPRINT2`)  
Acuan Resmi: `DEC-010`, `DEC-017`, `DEC-018`, `DEC-019`, `DEC-024`, `docs/PBI-33.md`, `docs/PBI-34.md`, `docs/PBI-35.md`

---

## 1. Scope & User Story

- **User Story (Proposal Tabel 19 / FR-13):**  
  *"Sebagai vendor, saya ingin sistem mengembalikan stok dan status makanan ketika transaksi dibatalkan agar makanan yang masih tersedia dapat dimanfaatkan kembali."*
- **Arsitektur Satu Writer Atomik (`DEC-019` & `INTEGRATION_GUIDE.md` §2):**  
  Seluruh pembatalan order pra-bayar dan pengembalian stok dijalankan melalui satu pemilik tunggal, [`App\Services\OrderCancellationService`](../app/Services/OrderCancellationService.php), tanpa menambah handler restock kedua:
  1. `OrderCancellationService::cancelBeforePayment()` — dipanggil oleh `VendorOrderController::cancel()` (`PATCH /vendor/orders/{order}/cancel`, PBI-33 Farhan).
  2. `OrderCancellationService::rejectDeliveryFee()` — dipanggil oleh `OrderController::rejectDeliveryFee()` (`PATCH /orders/{order}/delivery-reject`, PBI-26 Gladys).
  3. Kedua jalur memanggil `cancelLockedOrder()` di dalam `DB::transaction()` setelah mengunci baris `orders` (`lockForUpdate()`), mengubah `orders.order_status = 'cancelled'`, lalu mengunci baris `food_listings` secara deterministik (`orderBy('food_listing_id')` + `lockForUpdate()`) dan mengembalikan `available_quantity += $quantity` **tepat satu kali** tanpa mengubah `food_listings.status` maupun `approval_status`.

---

## 2. Aturan Bisnis & Integrasi Lintas Modul

1. **Anti *Double-Restock* & Idempotensi (`DEC-019`):**
   - Pembatalan berulang maupun simultan (2x `cancelBeforePayment()`, race `cancelBeforePayment()` vs `rejectDeliveryFee()`, serta race `cancelBeforePayment()` vs penyelesaian order) dikunci pada baris `orders` sehingga tepat satu transisi yang menang dan stok tidak pernah dikembalikan dua kali.
2. **Pemulihan Ketersediaan dari Stok `0` (Integrasi PBI-34 & PBI-35):**
   - Karena PBI-34 dan PBI-35 mempertahankan `food_listings.status = 'active'` saat stok habis sementara masih ada order `pending`/`confirmed`, pembatalan order pra-bayar langsung memulihkan `available_quantity > 0`.
   - Listing yang masih layak otomatis muncul kembali pada `/orders/catalog` dan `/special-discounts`, alert `Stok Habis` pada `/orders/create/{id}` hilang, badge `Stok Habis` pada halaman Vendor (`/food-listings` & `/vendor/special-discounts`) hilang, dan Customer lain dapat memesan porsi yang dipulihkan.
3. **Perlindungan Listing Tidak Layak (`DEC-017` & `DEC-019` poin 2):**
   - Listing yang sudah **kedaluwarsa (`isExpired()`)** atau sudah **`cancelled`** oleh Vendor tidak diaktifkan kembali oleh restock; listing tetap tersembunyi dari katalog dan ditolak pada seluruh endpoint pemesanan.
4. **Batasan Pembatalan Pra-Bayar (`DEC-018` & `DEC-019`):**
   - Order yang baru ditandai bayar Customer (`payment_marked_at !== null`, PBI-23) tetapi masih `payment_status === 'unpaid'` tetap dapat dibatalkan Vendor dan memulihkan stok tepat 1x.
   - Order berstatus `payment_status === 'paid'` atau `order_status === 'completed'` ditolak tanpa mengubah stok.
5. **Otorisasi Ketat:**
   - Guest, Vendor bukan pemilik, Customer lain, Relawan, dan Admin ditolak (`302`/`403`) tanpa mengubah status order maupun stok.

---

## 3. Perubahan File & Dampak Shared

- **Production Code:** **Tidak ada perubahan** pada `app/`, `routes/`, `resources/`, maupun migrations (`OrderCancellationService` dan `VendorOrderController::cancel()` dipertahankan utuh sesuai *Rule of Minimum Change*).
- **Perbaikan Minor Test Regresi:**
  - `tests/Feature/Pbi34OrderStockIntegrityTest.php`: menambahkan `'delivery_address' => 'Jl. Pengiriman 12'` pada `test_failed_delivery_validation_does_not_decrement_stock_or_create_partial_records` agar selaras dengan validasi `StoreOrderRequest` dari PBI-26.
- **File Baru Khusus PBI-36:**
  - `tests/Feature/Pbi36OrderCancellationRestockTest.php`: 7 skenario Feature & Integration test.
  - `tests/Support/run_order_cancel_concurrency.php`: harness simultaneous concurrency MySQL (`santap_dusk`) dengan dua proses PHP independen + file barrier untuk membuktikan anti *double-restock*.
  - `tests/Browser/Pbi36OrderCancellationRestockBrowserTest.php`: skenario Laravel Dusk end-to-end (stok habis → Vendor cancel → UI pulih → Customer lain berhasil pesan).
  - `docs/PBI-36.md`: dokumen spesifikasi dan hasil pengujian ini.

---

## 4. Hasil Pengujian Aktual

Snapshot eksekusi:
- **Branch:** `hafsya_SPRINT2` (berbasis HEAD `c525bf2` + perubahan lokal PBI-36 sebelum commit)
- **Waktu eksekusi:** 17 Desember 2026 (WIB, `+07:00`)
- **Runtime:** PHP `8.5.12` (`pdo_sqlite`, `sqlite3`, `gd`, `pdo_mysql`), PHPUnit `12.5.42`, Chrome `159.0.8154.60`, ChromeDriver `159.0.8154.107`

### A. PHPUnit Feature & Integration Regression Suite (`phpunit.xml`)

Perintah:
```powershell
php -d extension=pdo_sqlite -d extension=sqlite3 -d extension=gd vendor/bin/phpunit -c phpunit.xml --filter="(Pbi36OrderCancellationRestockTest|Pbi34OrderStockIntegrityTest|Pbi35FoodAvailabilitySyncTest|SpecialDiscountOrderTest|VendorOrderTest|OrderPaymentTest)" --testdox
```

Hasil: **PASS — 65 tests, 631 assertions** (`exit code: 0`, durasi `5.21s`):
- `Pbi36OrderCancellationRestockTest`: **7/7 PASS**
- `Pbi34OrderStockIntegrityTest`: **9/9 PASS**
- `Pbi35FoodAvailabilitySyncTest`: **6/6 PASS**
- `SpecialDiscountOrderTest`: **8/8 PASS**
- `VendorOrderTest` (regresi Farhan PBI-31–33 & Gladys PBI-26): **23/23 PASS**
- `OrderPaymentTest` (regresi Michael PBI-23): **12/12 PASS**

### B. Simultaneous MySQL Concurrency Harness (`santap_dusk`)

Perintah:
```powershell
$env:DB_CONNECTION="mysql"; $env:DB_DATABASE="santap_dusk"; php tests/Support/run_order_cancel_concurrency.php
```

Run ID: `20261217_141547_b086f3` (bukti tersimpan di `storage/framework/testing/order-cancel-concurrency/20261217_141547_b086f3/summary.json`):
- `double_cancel_race` (2x `cancelBeforePayment` simultan, stok awal `6/10`, qty order `4`): **PASS** — Worker A `cancelled`, Worker B `invalid_status`, stok akhir tepat `10` (bukan `14`), `intervals_overlap: true`.
- `cancel_vs_reject_delivery_fee_race` (`cancelBeforePayment` vs `rejectDeliveryFee` simultan, stok `2/5`, qty `3`): **PASS** — Worker A `cancelled`, Worker B `invalid_status`, stok akhir tepat `5` (bukan `8`), `intervals_overlap: true`.
- `cancel_vs_complete_race` (`cancelBeforePayment` vs `verify_and_complete` simultan, stok `2/5`, qty `3`): **PASS** — Worker B `completed`, Worker A `already_paid`, order berakhir `completed` + `paid`, stok tetap `2` (tidak ada restock ilegal), `intervals_overlap: true`.

### C. Laravel Dusk Browser Test (`phpunit.dusk.xml`, `santap_dusk`, `127.0.0.1:8011`, tanpa pertukaran `.env`)

Perintah:
```powershell
php vendor/phpunit/phpunit/phpunit -c phpunit.dusk.xml tests/Browser/Pbi36OrderCancellationRestockBrowserTest.php --testdox
```

Hasil: **PASS — 1 test, 17 assertions** (`exit code: 0`, durasi `18.50s`, `ENV_UNCHANGED: True`):
- `Vendor cancelling exhausted order restores stock and allows another customer to reorder` (**PASS**) — memverifikasi seluruh siklus: Customer A menghabiskan stok (`3/3`) → katalog & form menampilkan `Stok Habis` → Vendor melihat badge `Stok Habis` lalu membatalkan pesanan via modal konfirmasi → badge `Stok Habis` hilang → Customer A melihat status `Dibatalkan` → Customer B melihat makanan muncul kembali di `/orders/catalog` & `/special-discounts` dan berhasil membuat pesanan baru (`2/3`, stok akhir `1`).
- Bukti screenshot lokal (di-ignore Git): `pbi36-vendor-cancelled-restocked-desktop.png`, `pbi36-customer-reorder-after-restock-desktop.png`.

---

## 5. Keterbatasan

- Verifikasi pembayaran Vendor (**PBI-24**, Michael) belum berada di HEAD `c525bf2`, sehingga simulasi order `paid` dan skenario `verify_and_complete` pada concurrency harness tetap menggunakan transisi model/transaksi eksplisit yang konsisten dengan kontrak `DEC-018`/`DEC-019`.
- Pembatalan setelah pembayaran terverifikasi (`paid`) tetap di luar cakupan aplikasi sesuai `DEC-019` dan `docs/PBI-33.md`.

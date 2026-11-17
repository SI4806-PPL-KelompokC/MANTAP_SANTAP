# PBI-06 — Membatalkan Makanan Surplus yang Tidak Tersedia

**Owner:** Michael William Setiawan Wee (102022400122)  
**Sprint:** 1  
**Refinement:** Approved DEC-005, DEC-010, DEC-012 (Food Submission Approval Transition).  
**Kebutuhan Fungsional:** FR-03 / UC-03 alur alternatif 3b.

## 1. Scope & Flow

- **Actor:** `vendor` (`auth`, `role:vendor`) pada listing miliknya sendiri.
- **Endpoint:** `PATCH /food-listings/{foodListing}/cancel` (`food-listings.cancel`).
- **UI:** tombol **Batalkan** + modal konfirmasi pada `GET /food-listings` (Makanan Saya).

### Aturan

1. **Ownership** dicek di backend: listing milik vendor lain menghasilkan HTTP 403. Role selain vendor → 403, guest → redirect login.
2. Listing dengan `status` `pending` atau `active` (donasi maupun special discount) dapat dibatalkan. `completed` dan `cancelled` ditolak dengan pesan error.
3. Pembatalan hanya mengubah `status` menjadi `cancelled`. `approval_status`, stok (`initial_quantity`, `available_quantity`), klaim, dan order yang sudah ada **tidak diubah**.
4. Status diperiksa ulang di dalam `DB::transaction()` dengan `lockForUpdate()`.
5. Listing `cancelled` tidak dapat diproses lagi: klaim donasi (PBI-16) dan pemesanan (PBI-19–21) hanya menerima `status = active` di bawah lock, katalog/daftar sudah menyaring `active`, dan PBI-05 hanya mengizinkan edit untuk `pending/pending`.
6. Hanya route `PATCH`; request `GET` ke URL pembatalan menghasilkan 405.

## 2. Tidak termasuk / TEAM DECISION REQUIRED (belum APPROVED)

- **Klaim atau order yang sudah berjalan** saat listing dibatalkan (relawan sudah klaim, customer sudah memesan): tidak diubah oleh PBI-06. Penanganannya (blokir pembatalan, otomatis batalkan klaim/order, atau kembalikan stok) menyangkut PBI-16–21 dan PBI sprint berikutnya.
- **Aktivasi kembali.** PBI-11 (Queen) menyediakan `toggle-status` yang dapat mengaktifkan kembali listing special discount berstatus `cancelled`, sehingga pembatalan dari PBI-06 pada special discount dapat dibalik lewat jalur itu. Perlu kesepakatan apakah pembatalan bersifat final.
- Alasan pembatalan tidak disimpan karena schema DEC-010 tidak memiliki kolom untuk itu.

## 3. Dampak

- **File baru:** `tests/Feature/FoodListingCancelTest.php`, `docs/PBI-06.md`.
- **File Michael diubah:** `app/Http/Controllers/FoodListingController.php` (method `cancel`), `resources/views/food_listings/index.blade.php` (tombol, modal, label status).
- **Shared (append-only):** `routes/web.php` (1 route `PATCH` di grup `food-listings`).
- **Database:** tidak ada migration. **Dependensi:** tidak ada.

## 4. Pengujian

```bash
php artisan test --filter=FoodListingCancelTest
php artisan test
```

**Manual:**
1. Login vendor → **Makanan Saya**.
2. Klik **Batalkan** pada listing pending/active → konfirmasi **Ya, Batalkan** → status menjadi **Dibatalkan**, tombol hilang.
3. Login relawan: donasi yang dibatalkan tidak muncul di **Donasi Makanan**. Login customer: special discount yang dibatalkan tidak muncul di katalog.
4. Login vendor lain lalu kirim `PATCH` ke listing yang bukan miliknya → 403.

Suggested commit: `Implement PBI-06 vendor cancel surplus food listing`

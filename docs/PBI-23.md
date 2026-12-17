# PBI-23 — Customer Memilih Metode Pembayaran

Owner: Michael William Setiawan Wee (PBI-22–24 — Pengelolaan Pembayaran)
Sprint: 2 (`michael_SPRINT2`), jadwal 10–16 Des (Week 13)
Refinement: APPROVED `DEC-018` (pembayaran eksternal, verifikasi manual Vendor), `DEC-019` (lifecycle order)

## 1. Scope

- **User story:** Sebagai Customer, saya ingin memilih metode pembayaran agar dapat membayar pesanan sesuai pilihan yang tersedia.
- **Aktor:** role `customer` (`auth`, ownership order).
- Customer memilih satu metode pembayaran **aktif** milik Vendor pemilik order, lalu menandai bahwa pembayaran telah dilakukan.
- Penandaan Customer **bukan** verifikasi pembayaran (DEC-018 poin 2). `payment_status` tetap `unpaid` sampai Vendor memverifikasi secara manual pada PBI-24.
- Tidak ada payment gateway, upload bukti wajib, atau verifikasi otomatis.

## 2. Prasyarat dan gap yang diselesaikan bersama PBI ini

1. **`app/Models/PaymentMethod.php` dilengkapi.** File ini sebelumnya tidak ada padahal sudah dipakai `PaymentMethodController`, `PaymentMethodRequest`, dan `PaymentMethodFactory` (PBI-22). Tidak ada perubahan kontrak — hanya realisasi `TYPE_TRANSFER`, `TYPE_QRIS`, `TYPES`, scope `forVendor()`/`active()`, relasi `vendor()`, sesuai yang sudah dirujuk kode existing.
2. **Kolom baru pada `orders` (additive, disetujui pemilik PBI sebelum implementasi):**
   - `payment_method_id` (nullable FK → `payment_methods.id`, `nullOnDelete`)
   - `payment_marked_at` (nullable timestamp)

   Tidak mengubah enum `payment_status` (`unpaid`/`paid`) atau migration `orders`/`order_items` lama. `VendorOrderController::complete()`/`cancel()` (Farhan, PBI-32/33) tetap membaca `payment_status` apa adanya tanpa perubahan — order yang baru ditandai tapi belum diverifikasi tetap `unpaid`, sehingga Vendor masih bisa menolak pesanan sesuai DEC-019 poin 2.

## 3. Endpoint

| Method | URI | Route name |
| --- | --- | --- |
| GET | `/orders/{order}` *(sudah ada, PBI-19–21 Hafsya)* | `orders.show` — ditambah section pilih metode pembayaran |
| POST | `/orders/{order}/payment` | `orders.payment.store` |

## 4. Aturan bisnis

1. Hanya Customer pemilik order (`order->user_id === auth()->id()`) yang dapat memilih metode pembayaran order tersebut.
2. Pemilihan hanya diizinkan ketika `order_status = 'confirmed'` **dan** `payment_status = 'unpaid'` **dan** `payment_marked_at` masih kosong (`Order::canSelectPaymentMethod()`). Order yang masih `pending` (belum diterima Vendor) tidak dapat memilih metode pembayaran — sesuai alur DEC-019: Customer buat order → Vendor terima → **Customer bayar** → Vendor verifikasi.
3. Metode yang dipilih harus milik Vendor pemilik order (`vendor_id` sama) dan `is_active = true`.
4. Setelah berhasil: `payment_method_id` dan `payment_marked_at` terisi. **`payment_status` tetap `'unpaid'`** — hanya PBI-24 (Vendor memverifikasi) yang mengubahnya menjadi `'paid'`.
5. Tidak dapat memilih ulang/mengganti metode setelah `payment_marked_at` terisi (mencegah double-mark); operasi dilindungi `DB::transaction()` + `lockForUpdate()` mengikuti pola existing (`OrderController::store()`, `VendorOrderController::confirm()`).
6. Vendor lain, Customer lain, atau guest mendapat 403/redirect.

## 5. Perubahan pada file shared

- `resources/views/orders/create.blade.php` — teks statis "Tunai / QRIS / Transfer" diperbaiki menjadi "QRIS / Transfer" (tunai tidak didukung DEC-018/kontrak PBI-22), ditambah kalimat bahwa pemilihan metode terjadi setelah konfirmasi Vendor.
- `resources/views/orders/show.blade.php` — ditambah section baru untuk pilih metode pembayaran. Tidak ada bagian existing (rincian item, info vendor, pickup/delivery) yang diubah atau dihapus.
- `routes/web.php` — 1 route baru dalam group `orders.` existing (Hafsya), 1 import baru.
- `app/Models/Order.php` — tambah `payment_method_id`/`payment_marked_at` ke `$fillable`, cast `payment_marked_at` ke `datetime`, relasi `paymentMethod()`, helper `canSelectPaymentMethod()`. Tidak mengubah `canBeCancelledBeforePayment()`, `canBeConfirmed()`, atau `canBeCompleted()` (kontrak Farhan).

## 6. Kontrak untuk PBI-24

- `Order::paymentMethod()` tersedia untuk ditampilkan pada halaman verifikasi Vendor.
- `orders.payment_method_id` + `orders.payment_marked_at` menjadi sumber informasi "Customer sudah menandai bayar jam berapa, pakai metode apa" untuk PBI-24 memverifikasi.
- PBI-24 bertanggung jawab mengubah `payment_status` dari `unpaid` → `paid`. PBI-23 **tidak** mengubah status ini.

## 7. Pengujian

Feature: akses guest/Customer lain/role lain, ownership, order masih `pending` ditolak, metode milik vendor lain ditolak, metode nonaktif ditolak, submit berhasil pada order `confirmed` (payment_status tetap unpaid, payment_marked_at & payment_method_id terisi), submit kedua kali ditolak (idempotensi), order `cancelled`/`completed` ditolak.

Dusk: Customer buka order confirmed → pilih metode → tandai bayar → tampil info "menunggu verifikasi"; order masih pending → section pilih metode tidak tampil; vendor tanpa metode aktif → pesan peringatan.

Status: belum dijalankan (lihat laporan Tahap C).

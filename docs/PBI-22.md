# PBI-22 — Mengelola Metode Pembayaran

Owner: Michael William Setiawan Wee (PBI-22–24 — Pengelolaan Pembayaran)
Sprint: 2 (`michael_SPRINT2`), jadwal 4–9 Des
Refinement: APPROVED `DEC-018` (pembayaran eksternal, verifikasi manual Vendor)

## 1. Scope

- **User story:** Sebagai Vendor, saya ingin mengatur metode pembayaran agar Customer mengetahui pilihan pembayaran yang tersedia.
- **Aktor:** role `vendor` (`auth`, `role:vendor`).
- **Jenis metode:** `transfer` (nama penerima, bank, nomor rekening) dan `qris` (nama penerima, gambar QRIS). Tunai tidak didukung (DEC-018).
- SANTAP hanya menyimpan informasi; tidak ada payment gateway atau pemrosesan dana. Tidak ada upload bukti bayar.

## 2. Endpoint

| Method | URI | Route name |
| --- | --- | --- |
| GET | `/vendor/payment-methods` | `vendor.payment-methods.index` |
| GET | `/vendor/payment-methods/create` | `vendor.payment-methods.create` |
| POST | `/vendor/payment-methods` | `vendor.payment-methods.store` |
| GET | `/vendor/payment-methods/{paymentMethod}/edit` | `vendor.payment-methods.edit` |
| PUT | `/vendor/payment-methods/{paymentMethod}` | `vendor.payment-methods.update` |
| PATCH | `/vendor/payment-methods/{paymentMethod}/toggle` | `vendor.payment-methods.toggle` |

## 3. Aturan bisnis

1. Vendor hanya melihat dan mengubah metode miliknya; Vendor lain mendapat 403.
2. Transfer: `bank_name` wajib, `account_number` wajib berupa 5–30 digit. QRIS: gambar wajib saat membuat (JPEG/PNG/WEBP, maks 2MB); saat ubah, kosong berarti gambar lama dipertahankan.
3. Jenis metode tidak dapat diubah setelah dibuat. Field yang tidak relevan dengan jenis diabaikan dan disimpan null.
4. Tidak ada hard delete; metode dinonaktifkan melalui `is_active` agar histori tidak hilang (DEC-023). Metode baru otomatis aktif.
5. `vendor_id` dan `is_active` tidak dapat diinjeksi lewat input form.

## 4. Kontrak untuk PBI-23/24

- Tabel `payment_methods`: `id`, `vendor_id` (FK `users.id`, cascade), `type`, `account_name`, `bank_name`, `account_number`, `qris_image`, `instructions`, `is_active`, timestamps; indeks `(vendor_id, is_active)`.
- `PaymentMethod::active()->forVendor($vendorId)` mengembalikan metode yang boleh dipilih Customer.
- PBI-22 tidak mengubah `orders`/`payment_status`. Status "Customer menandai sudah bayar" vs "Vendor memverifikasi" (DEC-018) masih NEEDS SPECIFICATION untuk PBI-23/24.
- Teks statis "Tunai / QRIS / Transfer" di `orders/create.blade.php` bertentangan dengan DEC-018 dan menjadi bagian alur order/PBI-23.

## 5. File

Baru: migration `2026_12_04_000000_create_payment_methods_table.php`, `PaymentMethod`, `PaymentMethodFactory`, `PaymentMethodRequest`, `Vendor/PaymentMethodController`, view `vendor/payment_methods/{index,create,edit,_form}`, `tests/Feature/PaymentMethodTest.php`, `tests/Browser/PaymentMethodBrowserTest.php`.
Shared (diubah minimal): `routes/web.php` (1 grup route + 1 import), `layouts/app.blade.php` (1 link navbar Vendor).

## 6. Pengujian

Feature: akses guest/role lain, ownership, CRUD transfer/QRIS, validasi, tipe tunai ditolak, mass-assignment, ganti gambar QRIS, toggle, scope `active()`.
Dusk: tambah → ubah → nonaktifkan; error validasi dan toggle bagian form; Customer tidak melihat menu.
Status: belum dijalankan (lihat laporan Tahap C).

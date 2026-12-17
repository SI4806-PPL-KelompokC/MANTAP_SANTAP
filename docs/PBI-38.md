# PBI-38 — Riwayat Transaksi Vendor

Owner: Melita  
Sprint: 2

## Scope

Vendor dapat melihat histori read-only dari dua sumber transaksi:

- order Special Discount yang memiliki `orders.vendor_id` sama dengan Vendor login;
- donation claim pada `food_listings` milik Vendor login.

PBI-38 tidak mengubah status order/claim, stok, pembayaran, pickup, distribusi, atau pembatalan. Aksi lifecycle tetap menjadi tanggung jawab PBI owner masing-masing.

## Implementasi

- `GET /vendor/transactions` menampilkan daftar gabungan order dan donation claim.
- Filter `type`: semua, Special Discount, atau donasi.
- Filter `status` menggunakan status existing masing-masing domain.
- Pagination dilakukan setelah dua sumber digabung dan diurutkan terbaru.
- Order multi-item tetap satu baris transaksi.
- `GET /vendor/transactions/{type}/{transaction}` menampilkan detail read-only.
- Ownership diperiksa server-side dan mengembalikan `403` untuk transaksi Vendor lain.
- Snapshot histori diprioritaskan; data legacy tanpa snapshot memakai fallback relasi.

## File utama

- `app/Http/Controllers/VendorTransactionController.php`
- `resources/views/vendor/transactions/index.blade.php`
- `resources/views/vendor/transactions/show.blade.php`
- `routes/web.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/auth/dashboard.blade.php`
- `tests/Feature/VendorTransactionTest.php`
- `tests/Browser/VendorTransactionTest.php`

## Pengujian

Feature test `VendorTransactionTest`: 6 tests passed, 32 assertions.

Dusk flow sudah dibuat, tetapi run terakhir terblokir sebelum test dimulai karena koneksi MySQL `santap_dusk` pada `127.0.0.1:3306` ditolak. Tidak ada klaim Dusk PASS sampai database testing tersedia.

## Dependensi integrasi

Status final order dan claim tetap mengikuti DEC-018, DEC-019, DEC-022, DEC-023, dan DEC-024 serta implementasi Farhan, Michael, Gladys, dan Queen. Halaman ini hanya membaca data dan tidak menggantikan modul fulfillment/payment/pickup/distribusi.

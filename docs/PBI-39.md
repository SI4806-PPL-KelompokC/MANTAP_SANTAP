# PBI-39 — Monitoring Transaksi dan Donasi Admin

Owner: Melita  
Sprint: 2

## Scope

Admin dapat memantau secara read-only seluruh order Special Discount dan donation claim lintas Vendor, Customer, dan Relawan.

PBI-39 tidak mengubah status order/claim, stok, pembayaran, pickup, distribusi, atau pembatalan. Lifecycle tetap menjadi tanggung jawab owner domain masing-masing.

## Implementasi

- `GET /admin/transactions` menampilkan daftar gabungan order dan donation claim.
- Filter `type`: semua, Special Discount, atau donasi.
- Filter status memakai status existing pada masing-masing domain.
- Order multi-item tetap satu baris transaksi; item hanya dipakai untuk ringkasan/detail.
- `GET /admin/transactions/{type}/{transaction}` menampilkan detail read-only.
- Akses dibatasi server-side dengan `auth` dan `role:admin`.
- Snapshot histori diprioritaskan; data legacy tanpa snapshot memakai fallback relasi.
- `cancelled` tetap ditampilkan sebagai histori dan tidak diberi perlakuan sebagai transaksi berhasil.
- Status listing habis tidak menggantikan status lifecycle donation claim.

## File utama

- `app/Http/Controllers/Admin/TransactionMonitoringController.php`
- `resources/views/admin/transactions/index.blade.php`
- `resources/views/admin/transactions/show.blade.php`
- `routes/web.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/auth/dashboard.blade.php`
- `tests/Feature/Admin/TransactionMonitoringTest.php`
- `tests/Browser/TransactionMonitoringTest.php`

## Pengujian

Feature test `TransactionMonitoringTest`: 6 tests passed, 28 assertions.

Dusk flow tersedia pada `tests/Browser/TransactionMonitoringTest.php` dan perlu dijalankan pada `santap_dusk` dengan server aplikasi aktif.

## Batasan metrik

PBI-39 menyediakan monitoring transaksi dan status, bukan dashboard metrik transaksi berhasil, laporan periode, atau export. Definisi unit hitung, status sukses, periode, timezone, dan nilai transaksi mengikuti kontrak DEC-023 serta koordinasi Alil40–42.

## Dependensi integrasi

Status final end-to-end tetap bergantung pada lifecycle Queen28–30, Farhan31–33, Michael24, Gladys27, dan definisi metrik Alil40–42. Monitoring membaca data tanpa menambahkan transisi atau efek samping baru.

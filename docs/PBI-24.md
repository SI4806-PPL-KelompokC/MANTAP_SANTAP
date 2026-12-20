# PBI-24 — Vendor Memverifikasi Pembayaran

Owner: Michael William Setiawan Wee (PBI-22–24 — Pengelolaan Pembayaran)
Sprint: 2 (`michael_SPRINT2`), jadwal 17–24 Des (Week 15)
Depends on: PBI-23 (Customer menandai pembayaran)
Refinement: APPROVED `DEC-018` (verifikasi manual Vendor, bukan otomatis)

## 1. Scope

- **User story:** Sebagai Vendor, saya ingin memverifikasi pembayaran Customer agar pesanan dapat diproses.
- Vendor memeriksa penerimaan dana secara manual **di luar aplikasi** (mutasi rekening/QRIS), lalu menekan **"Verifikasi Pembayaran"** di halaman detail pesanan masuk.
- Setelah diverifikasi: `payment_status` berubah dari `unpaid` → `paid`. Ini satu-satunya titik dalam seluruh aplikasi yang mengubah `payment_status` menjadi `paid`.
- Tidak ada verifikasi otomatis, payment gateway, atau pengecekan mutasi bank — sesuai DEC-018.

## 2. Aturan bisnis (`Order::canVerifyPayment()`)

Vendor hanya bisa memverifikasi ketika:
1. `order_status = 'confirmed'`
2. `payment_status = 'unpaid'`
3. `payment_marked_at` **tidak null** (Customer sudah menandai sudah bayar — PBI-23)

Order yang belum ditandai Customer (`payment_marked_at` masih null) **tidak bisa** diverifikasi langsung oleh Vendor — mencegah Vendor menandai "paid" tanpa ada niat bayar tercatat dari Customer.

## 3. Endpoint

| Method | URI | Route name |
| --- | --- | --- |
| PATCH | `/vendor/orders/{order}/verify-payment` | `vendor.orders.verify-payment` |

Mengikuti pola persis `confirm()`/`complete()` existing (Farhan): `DB::transaction()` + `lockForUpdate()`, authorize ownership vendor, re-check status di dalam lock sebelum menyimpan.

## 4. Efek ke PBI lain (tidak diubah, hanya "dibuka kuncinya")

- `VendorOrderController::complete()` (PBI-33, Farhan) sudah menunggu `payment_status === 'paid'` sejak awal — PBI-24 adalah satu-satunya cara itu terjadi. Tidak ada kode Farhan yang diubah.
- `Order::canBeCancelledBeforePayment()` tetap mensyaratkan `payment_status === 'unpaid'`, sehingga begitu Vendor memverifikasi, order otomatis tidak bisa lagi dibatalkan lewat tombol itu — sesuai DEC-019 ("pembayaran yang sudah terverifikasi ditangani manual di luar aplikasi bila ada kendala").

## 5. Perbaikan terkait yang disertakan (bukan scope PBI-24, tapi ditemukan Customer saat uji PBI-23)

**Bug:** gambar QRIS tidak pernah tampil ke Customer di `resources/views/orders/show.blade.php` — sebelumnya hanya menampilkan `paymentSummary()` (teks), padahal `PaymentMethod::qris_image` sudah tersimpan benar oleh PBI-22 (`storage/payment-methods/...`). Pola render yang benar sudah ada di sisi Vendor (`vendor/payment_methods/form.blade.php`: `asset('storage/'.$method->qris_image)`), hanya belum diterapkan di sisi Customer. Diperbaiki di dua tempat:
- Saat memilih metode (daftar pilihan)
- Saat sudah ditandai, menunggu verifikasi (agar Customer bisa cek ulang)

## 6. File yang diubah

| File | Aksi |
|---|---|
| `app/Models/Order.php` | + `canVerifyPayment()` |
| `app/Http/Controllers/VendorOrderController.php` | + `verifyPayment()` |
| `routes/web.php` | + 1 route |
| `resources/views/vendor/orders/show.blade.php` | + tombol "Verifikasi Pembayaran", perbaiki notice unpaid |
| `resources/views/orders/show.blade.php` | Fix bug gambar QRIS tidak tampil (lihat §5) |
| `tests/Feature/VendorPaymentVerificationTest.php` | 🆕 |
| `tests/Browser/VendorPaymentVerificationBrowserTest.php` | 🆕 |

Tidak menyentuh `complete()`, `cancel()`, `confirm()`, atau migration manapun.

## 7. Pengujian

Feature: vendor lain ditolak (403), guest/customer/role lain ditolak, verifikasi gagal jika belum ditandai Customer (`payment_marked_at` null), verifikasi gagal jika order belum `confirmed`, verifikasi gagal jika sudah `paid` (tidak bisa dobel), verifikasi berhasil mengubah `payment_status` jadi `paid` tepat ketika syarat terpenuhi, setelah verifikasi `canBeCompleted()` bernilai true.

Dusk: Vendor login → buka order yang sudah ditandai Customer → klik "Verifikasi Pembayaran" → badge status berubah jadi "Sudah Dibayar" → tombol "Selesaikan Pesanan" muncul. Order yang belum ditandai Customer → tombol verifikasi tidak muncul.

Status: belum dijalankan (tidak ada PHP/Composer di sandbox ini) — jalankan manual sebelum commit.

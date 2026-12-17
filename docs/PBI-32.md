# PBI-32 — Perbarui Status Pemenuhan Order Vendor

Owner: Farhan (PBI-31–33 — Pengelolaan Order Vendor)  
Sprint: 2  
Acuan Resmi: `DEC-018`, `DEC-019`, `DEC-020`

---

## 1. Scope & Alur yang Disepakati

- **Actor:** Pengguna dengan role `vendor` (pemilik `order.vendor_id`).
- **Alur Order Sprint 2 (menggunakan status `orders` existing tanpa menambah status `preparing`/`ready`/`delivering`):**
  `Customer order (pending, unpaid) → [khusus delivery: estimasi & persetujuan ongkir PBI-26] → Vendor terima (confirmed) → Customer bayar & tandai bayar (PBI-23) → Vendor verifikasi (paid, PBI-24) → order diselesaikan (completed)`.
- **Endpoint PBI-32:**
  - `PATCH /vendor/orders/{order}/confirm` (`vendor.orders.confirm`): Mengubah `order_status` dari `pending` menjadi `confirmed` secara atomik (`DB::transaction()` + `lockForUpdate()`).
- **Aturan Bisnis:**
  1. Stok tidak dikurangi ulang saat konfirmasi maupun penyelesaian (`DEC-019` poin 1; stok sudah direservasi saat order dibuat oleh `OrderController::store()`).
  2. Hanya pesanan berstatus `pending` milik Vendor bersangkutan yang dapat dikonfirmasi (`Order::canBeConfirmed()`).
  3. **Integrasi Delivery (PBI-26):** Untuk `pickup_method === 'delivery'`, pesanan hanya dapat dikonfirmasi setelah `delivery_fee_status === 'approved'`. Jika belum disetujui Customer, konfirmasi ditolak server-side dan halaman detail menampilkan peringatan penunggu persetujuan ongkir.
  4. **Guard Pembayaran (`DEC-019` poin 3):** Pesanan **tidak boleh** diselesaikan (`completed`) sebelum pembayaran terverifikasi (`payment_status === 'paid'`), meskipun Customer sudah menandai pembayaran lewat PBI-23 (`payment_marked_at !== null`).

---

## 2. Integrasi & Ketergantungan Tim

- **Pemilihan Pembayaran Customer (Michael — PBI-23):** Konfirmasi pesanan (`order_status === 'confirmed'`) menjadi prasyarat bagi Customer untuk memilih metode pembayaran dan menandai sudah bayar (`Order::canSelectPaymentMethod()`).
- **Verifikasi Pembayaran Vendor (Michael — PBI-24):** Tahap penyelesaian order (`completed`) mengandalkan `orders.payment_status === 'paid'` yang diperbarui oleh modul verifikasi pembayaran Vendor (PBI-24).
- **Estimasi & Persetujuan Ongkir Delivery (Gladys — PBI-26):** `Order::canBeConfirmed()` dan `VendorOrderController::confirm()` menegakkan syarat `delivery_fee_status === 'approved'` untuk pesanan delivery.
- **Catatan `TEAM_DECISIONS.md`:** Perubahan status resmi tim pada `docs/TEAM_DECISIONS.md` tetap dikelola bersama PM/tim; implementasi saat ini tidak mengubah enum `orders.order_status` (`pending`, `confirmed`, `completed`, `cancelled`).

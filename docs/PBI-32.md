# PBI-32 — Perbarui Status Pemenuhan Order Vendor

Owner: Farhan (PBI-31–33 — Pengelolaan Order Vendor)  
Sprint: 2  
Acuan Resmi: `DEC-018`, `DEC-019`, `DEC-020`

---

## 1. Scope & Alur yang Disepakati

- **Actor:** Pengguna dengan role `vendor` (pemilik `order.vendor_id`).
- **Alur Order Sprint 2 (menggunakan status `orders` existing tanpa menambah status `preparing`/`ready`/`delivering`):**
  `Customer order (pending, unpaid) → Vendor terima (confirmed) → Customer bayar & Vendor verifikasi (paid) → order diselesaikan (completed)`.
- **Endpoint PBI-32:**
  - `PATCH /vendor/orders/{order}/confirm` (`vendor.orders.confirm`): Mengubah `order_status` dari `pending` menjadi `confirmed` secara atomik (`DB::transaction()` + `lockForUpdate()`).
- **Aturan Bisnis:**
  1. Stok tidak dikurangi ulang saat konfirmasi maupun penyelesaian (`DEC-019` poin 1; stok sudah direservasi saat order dibuat oleh `OrderController::store()`).
  2. Hanya pesanan berstatus `pending` milik Vendor bersangkutan yang dapat dikonfirmasi.
  3. Sesuai `DEC-019` poin 3, pesanan **tidak boleh** diselesaikan (`completed`) sebelum pembayaran terverifikasi (`payment_status === 'paid'`).

---

## 2. Integrasi & Ketergantungan Tim

- **Verifikasi Pembayaran (Michael — PBI-24):** PBI-32/33 mengandalkan `orders.payment_status === 'paid'` yang diperbarui oleh alur verifikasi pembayaran Vendor (PBI-24).
- **Catatan `TEAM_DECISIONS.md`:** Perubahan status resmi tim pada `docs/TEAM_DECISIONS.md` tetap dikelola bersama PM/tim; implementasi saat ini tidak mengubah enum `orders.order_status` (`pending`, `confirmed`, `completed`, `cancelled`).

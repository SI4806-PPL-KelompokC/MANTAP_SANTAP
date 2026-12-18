# PBI-33 — Selesaikan dan Batalkan Order Vendor

Owner: Farhan (PBI-31–33 — Pengelolaan Order Vendor)  
Sprint: 2  
Acuan Resmi: `DEC-017`, `DEC-019`, `DEC-023`

---

## 1. Scope & Alur yang Disepakati

- **Actor:** Pengguna dengan role `vendor` (pemilik `order.vendor_id`).
- **Endpoints:**
  - `PATCH /vendor/orders/{order}/complete` (`vendor.orders.complete`): Menandai order selesai (`confirmed` + `paid` → `completed`).
  - `PATCH /vendor/orders/{order}/cancel` (`vendor.orders.cancel`): Menolak/membatalkan order yang masih `unpaid` sebelum dipenuhi (`pending` / `confirmed` dengan `payment_status = 'unpaid'` → `cancelled`) melalui satu pemilik atomik `App\Services\OrderCancellationService`.

### Aturan Bisnis & Integritas Data

1. **Penyelesaian Order (`complete`):**
   - Hanya sah jika `order_status === 'confirmed'` **dan** `payment_status === 'paid'` (`DEC-019` poin 3).
   - Pesanan berstatus `pending`, `cancelled`, `completed`, atau `unpaid` ditolak server-side.
   - Stok tidak berubah saat order diselesaikan; menyinkronkan status listing `special_discount` ke `'completed'` melalui `FoodAvailabilitySyncService::syncAfterOrderCompleted()` (PBI-35) bila stok habis dan tidak ada order aktif tersisa.
2. **Pembatalan Order Pra-Bayar (`cancel`):**
   - Dijalankan melalui satu writer atomik `OrderCancellationService::cancelBeforePayment()` (`DB::transaction()` + `lockForUpdate()` pada `orders` lalu `food_listings` terurut berdasarkan `food_listing_id`).
   - Hanya sah jika `order_status` masih `pending` atau `confirmed`, `payment_status === 'unpaid'`, serta bukan pesanan `delivery` dengan `delivery_fee_status === 'rejected'` (selaras dengan `Order::canBeCancelledBeforePayment()`).
   - Mengembalikan `food_listings.available_quantity` sebesar `order_items.quantity` **tepat satu kali**; request ulang / double submit pada order yang sudah `cancelled` tidak menambah stok kedua kali.
   - Tidak mengubah `food_listings.status` atau `approval_status`, sehingga listing `cancelled` atau tidak layak tidak aktif kembali hanya karena restock (`DEC-017`, `DEC-019`).
3. **Order Sudah Dibayar (`paid`):**
   - Pembatalan setelah `payment_status === 'paid'` **tidak diizinkan** melalui aplikasi dan ditangani secara manual di luar aplikasi.
4. **Integritas Histori (`DEC-023`):**
   - Nilai `order_items.price`, `order_items.subtotal`, dan `orders.total_price` tidak berubah.

---

## 2. Integrasi & Ketergantungan Tim

- **Sinkronisasi Ketersediaan (Hafsya — PBI-35):** `VendorOrderController::complete()` memanggil `App\Services\FoodAvailabilitySyncService::syncAfterOrderCompleted()` di dalam transaksi yang sama.
- **Integrasi Restock (Hafsya — PBI-36):** `App\Services\OrderCancellationService` menjadi satu-satunya pemilik transisi pembatalan dan restock agar tidak ada dua handler yang mengembalikan stok dua kali (`INTEGRATION_GUIDE.md` bagian 2).
- **Monitoring & Laporan (Melita PBI-37–39 & Alil PBI-40–42):** Menggunakan status terminal standar `completed` dan `cancelled` (`DEC-023`).

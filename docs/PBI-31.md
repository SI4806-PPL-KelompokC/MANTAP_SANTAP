# PBI-31 — Daftar dan Detail Order Masuk Vendor

Owner: Farhan (PBI-31–33 — Pengelolaan Order Vendor)  
Sprint: 2  
Acuan Resmi: `DEC-011`, `DEC-018`, `DEC-019`, `DEC-020`, `DEC-023`, `DEC-024`

---

## 1. Scope & Flow

- **Actor:** Pengguna dengan role `vendor`.
- **Precondition:** Pengguna telah login dengan akun ber-role `vendor` (`auth`, `role:vendor`).
- **Endpoints:**
  - `GET /vendor/orders` (`vendor.orders.index`): Menampilkan daftar order Special Discount masuk milik Vendor yang sedang login (pagination 10 per halaman), ringkasan jumlah per status (`all`, `pending`, `confirmed`, `completed`, `cancelled`), filter berdasarkan `order_status` dan `payment_status`, serta total tagihan konsisten dengan detail (`total_price + delivery_fee` untuk pesanan delivery).
  - `GET /vendor/orders/{order}` (`vendor.orders.show`): Menampilkan detail pesanan (kode order, waktu dibuat WIB, item makanan berbasis snapshot `DEC-024`, jumlah porsi, harga satuan, subtotal, total tagihan, informasi customer, metode penerimaan & detail ongkir PBI-26, catatan, info penandaan pembayaran Customer dari PBI-23, tombol verifikasi PBI-24, serta panel aksi PBI-32/33).

### Aturan Bisnis & Otorisasi

1. Vendor hanya dapat melihat order dengan `orders.vendor_id === auth()->id()`.
2. Akses oleh guest diarahkan ke `/login`; akses oleh role selain `vendor` atau oleh Vendor lain ditolak HTTP `403`.
3. Filter query `order_status` dan `payment_status` divalidasi terhadap `Order::ORDER_STATUSES` dan `Order::PAYMENT_STATUSES`; query tidak valid diarahkan kembali ke `vendor.orders.index` dengan pesan validasi.
4. Nama makanan, lokasi pengambilan, dan jam pengambilan pada daftar dan detail order memprioritaskan kolom snapshot historis `order_items` (`DEC-024`) agar tidak berubah ketika `food_listings` diperbarui.
5. Jika Customer telah menandai pembayaran melalui PBI-23 (`payment_marked_at !== null` sementara `payment_status === 'unpaid'`), daftar dan detail order menampilkan status `Menunggu Verifikasi` beserta metode pembayaran dan waktu penandaannya.

---

## 2. Shared Impact & Modifikasi

- **File Baru:**
  - `app/Http/Controllers/VendorOrderController.php`
  - `resources/views/vendor/orders/index.blade.php`
  - `resources/views/vendor/orders/show.blade.php`
  - `tests/Feature/VendorOrderTest.php`
  - `tests/Browser/VendorOrderTest.php`
- **Shared Files Diubah (Minimal):**
  - `routes/web.php`: Menambahkan grup route `vendor/orders` untuk role `vendor`.
  - `resources/views/layouts/app.blade.php`: Menambahkan tautan navigasi `Pesanan Masuk` untuk role `vendor`.
  - `resources/views/auth/dashboard.blade.php`: Menambahkan tombol akses cepat `Pesanan Masuk` di dashboard Vendor.
  - `app/Models/Order.php`: Menambahkan konstanta label tampilan dan helper read-only status transisi.

---

## 3. Catatan Integrasi

- Tampilan informasi metode penerimaan & biaya delivery penuh terintegrasi dengan PBI-25–27 (Gladys).
- Tampilan informasi verifikasi pembayaran manual terintegrasi dengan PBI-22–24 (Michael).

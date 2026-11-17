# PBI-12 — Melihat Daftar dan Detail Makanan Special Discount

Owner: Queen Naomi Liklikwatil (102022400336)  
Sprint: 1  
Refinement: Approved DEC-005, DEC-010  
Kebutuhan Fungsional: FR-05 (Pengelolaan Special Discount)

---

## 1. Scope & Flow

- **Aktor:** Pengguna dengan role `customer`.
- **Precondition:** Customer telah terautentikasi (`auth`, `role:customer`).
- **Endpoint:**
  - `GET /special-discounts` (`special-discounts.index`): Menampilkan etalase katalog penawaran makanan *special discount* aktif yang dapat dipilih oleh customer (Mockup PG-03).
  - `GET /special-discounts/{foodListing}` (`special-discounts.show`): Menampilkan rincian detail makanan *special discount*, foto, harga diskon, porsi tersedia, waktu pengambilan, dan titik penjemputan sebelum customer melanjutkan ke alur pemesanan.

### Aturan Bisnis & Ketentuan Query Filter

1. **Mekanisme Khusus:** Hanya makanan dengan `mechanism = 'special_discount'` dan telah disetujui admin (`approval_status = 'approved'`).
2. **Status Aktif:** Hanya menampilkan penawaran dengan status operasional `status = 'active'` (mengecualikan `pending`, `cancelled`, dan `completed`).
3. **Ketersediaan Stok:** Hanya menampilkan makanan dengan kuota porsi yang masih tersedia (`available_quantity > 0`). Makanan dengan kuota habis otomatis terfilter dari etalase.
4. **Batas Waktu Pengambilan (*Pickup End Time*):**
   - Waktu akhir pengambilan (`pickup_time_end`) belum melewati waktu saat ini (`now()`).
   - Apabila tanggal batas konsumsi (`expiry_date`) adalah hari ini, maka `pickup_time_end >= now()->format('H:i:s')`.
   - Apabila `expiry_date` masih di masa depan (`> today`), penawaran tetap valid.
   - Penawaran dengan tanggal atau jam penjemputan yang telah lampau tidak ditampilkan di katalog dan menghasilkan HTTP 404 pada halaman detail.
5. **Fitur Filter & Pencarian:**
   - Filter kategori makanan (`Makanan Berat`, `Roti & Kue`, `Kudapan / Snack`, `Minuman`, `Bahan Segar`, `Lainnya`).
   - Pencarian kata kunci nama makanan, deskripsi, atau alamat lokasi toko.
6. **Integrasi Downstream:** Halaman detail penawaran menyediakan tombol aksi *"Pesan Makanan Ini Sekarang"* yang mengarahkan customer ke formulir pembuatan pesanan (`orders.create` — PBI-19 Hafsya).

---

## 2. Shared Impact & Modifikasi

- **File Baru:**
  - `resources/views/special_discounts/index.blade.php` (Katalog customer PG-03)
  - `resources/views/special_discounts/show.blade.php` (Detail penawaran customer)
  - `tests/Feature/SpecialDiscountCustomerTest.php` (Feature tests PBI-12)
  - `docs/PBI-12.md` (Dokumentasi resmi PBI-12)
- **File Dimodifikasi (Modul Queen):**
  - `app/Http/Controllers/SpecialDiscountController.php` (Menambahkan method `customerIndex` / `catalog` dan `customerShow` / `show`)
- **Shared Files Dimodifikasi (Minimal & Append-Only):**
  - `routes/web.php` (Menambahkan route group `special-discounts` untuk customer)
  - `resources/views/layouts/app.blade.php` (Menambahkan tautan navigasi *"Special Discount"* untuk customer)
- **Database Impact:**
  - Nol perubahan skema baru. Menggunakan skema `food_listings` yang disetujui pada **DEC-010**.

---

## 3. Hasil Pengujian

- **Feature Tests:**  
  `php artisan test --filter=SpecialDiscountCustomerTest`
  - **11 passed, 41 assertions (100% lulus)**
  - Menguji: autentikasi guest, otorisasi role (non-customer forbidden 403), filter status active, filter stok > 0, filter waktu pengambilan/expiry date, filter kategori, pencarian keyword, detail penawaran, dan respon 404 jika penawaran sudah kedaluwarsa atau habis.
- **Full Suite Regression:**  
  `php artisan test`
  - **153 passed, 776 assertions (100% lulus tanpa ada regresi di seluruh sistem)**.

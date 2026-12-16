# PBI-30 — Memantau Bukti dan Status Penyaluran Donasi (Vendor & Admin)

Owner: Queen Naomi Liklikwatil (PBI-28–30 — Penyelesaian Donasi)  
Sprint: 2 (`queen_SPRINT2`)  
Refinement: Approved `DEC-016`, `DEC-022`, `DEC-023`  

---

## 1. Scope & Flow

- **Actors:** Pengguna dengan role `vendor` dan `admin`.
- **User Story (Sprint 2 Plan):**  
  *"Sebagai Vendor atau Admin, saya ingin melihat bukti dan status penyaluran agar dapat memantau penyelesaian donasi."*
- **Endpoints:**
  - **Vendor (Memperluas PBI-15 Farhan tanpa alur duplikat):**
    - `GET /vendor/donations` (`vendor.donations.index`): Daftar status donasi vendor dengan ringkasan jumlah klaim & klaim terdokumentasi disalurkan, serta tombol menuju detail penyaluran.
    - `GET /vendor/donations/{foodListing}` (`vendor.donations.show`): Detail klaim relawan, timeline (`claimed_at`, `picked_up_at`, `distributed_at`), status penyaluran, catatan, dan foto bukti `proof_photo`.
  - **Admin (Satu sumber monitoring donasi read-only):**
    - `GET /admin/donations` (`admin.donations.index`): Ringkasan status klaim donasi, filter status & pencarian (makanan/vendor/relawan), dan daftar seluruh klaim donasi.
    - `GET /admin/donations/{donationClaim}` (`admin.donations.show`): Halaman detail bukti penyaluran donasi dan histori transaksi terkait.

### Aturan Bisnis & Integrasi (`DEC-022` & `DEC-023`)

1. **Pemisahan Status Stok Listing vs Status Penyaluran (`DEC-022`):**
   - Halaman detail Vendor tetap dapat diakses dan menampilkan bukti penyaluran meskipun stok listing sudah habis (`available_quantity === 0` / `status === 'completed'`).
   - UI membedakan status ketersediaan stok listing dengan status penyaluran masing-masing klaim (`claimed` / `picked_up` / `distributed`).
2. **Konsistensi Status, Anti Double-Count, & Histori Tetap (`DEC-023`):**
   - Seluruh tampilan Vendor dan Admin memakai mapping label tunggal `DonationClaim::statusMeta()`.
   - Ringkasan Admin menghitung langsung dari baris induk `donation_claims` sehingga banyak klaim pada satu listing tidak menggandakan hitungan; klaim berstatus `cancelled` tidak dihitung sebagai distribusi selesai.
   - Tampilan monitoring Admin memprioritaskan field snapshot (`food_name_snapshot`, `vendor_name_snapshot`, `pickup_location_snapshot`, `pickup_time_start_snapshot`, `pickup_time_end_snapshot`) agar histori tidak berubah saat listing diperbarui.
3. **Otorisasi & Read-Only:**
   - Monitoring bersifat baca saja (tidak mengubah status klaim atau stok).
   - Vendor hanya boleh mengakses detail donasi miliknya sendiri (`403` untuk milik vendor lain; `404` untuk `special_discount`).
   - Halaman monitoring Admin dibatasi oleh middleware `['auth', 'role:admin']`.

---

## 2. File Terdampak

- **Baru:**
  - `app/Http/Controllers/Admin/DonationMonitoringController.php`
  - `resources/views/shared/donation-claim-proof-card.blade.php`
  - `resources/views/vendor/donations/show.blade.php`
  - `resources/views/admin/donations/index.blade.php`
  - `resources/views/admin/donations/show.blade.php`
  - `docs/PBI-30.md`
  - `tests/Feature/DonationMonitoringTest.php`
  - `tests/Browser/DonationMonitoringBrowserTest.php`
- **Dimodifikasi:**
  - `routes/web.php`: Menambahkan route `vendor.donations.show`, `admin.donations.index`, dan `admin.donations.show`.
  - `app/Http/Controllers/VendorDonationController.php`: Menambahkan count klaim pada `index()` dan method `show()`.
  - `resources/views/vendor/donations/index.blade.php`: Menambahkan kolom ringkasan penyaluran & tombol `Lihat Penyaluran`.
  - `resources/views/layouts/app.blade.php` & `resources/views/auth/dashboard.blade.php`: Menambahkan tautan `Monitoring Donasi` khusus untuk role `admin`.

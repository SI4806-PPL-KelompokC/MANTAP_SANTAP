# PBI-18 — Melihat Detail, Lokasi, dan Waktu Pengambilan Donasi

Owner: Melita (PBI-16–18 — Donation Claim)  
Sprint: 1  
Refinement: Approved DEC-001, DEC-002, DEC-003, DEC-005, DEC-008, DEC-010, DEC-011  

---

## 1. Scope & Flow

- **Actor:** Pengguna dengan role `relawan`.
- **Precondition:** Pengguna telah login dengan akun ber-role `relawan` (`auth`, `role:relawan`) dan memiliki klaim donasi yang telah dibuat.
- **Deskripsi User Story (Proposal Bab 5.1 Tabel 18/19):**  
  *"Sebagai relawan, saya ingin melihat detail beserta lokasi dan waktu pengambilan agar dapat mengambil makanan dari vendor sesuai ketentuan."*

### Aturan Bisnis & Tampilan Antarmuka

1. **Kode Referensi Bukti Klaim:**
   - Setiap klaim memiliki nomor referensi unik berformat `#CLAIM-XXXXX` (misal `#CLAIM-00001`).
   - Kode ini digunakan oleh relawan sebagai tanda bukti resmi untuk dicocokkan oleh pihak vendor di lokasi pengambilan.
2. **Kelengkapan Rincian Makanan Surplus:**
   - Menampilkan nama makanan, kategori makanan, foto makanan (dengan fallback visual), deskripsi lengkap makanan, dan jumlah porsi yang telah diklaim.
   - Menampilkan batas kelayakan konsumsi (`expiry_date`) yang terformat dalam bahasa Indonesia untuk menjamin standar keamanan pangan.
3. **Informasi Kontak Vendor & Lokasi Pengambilan:**
   - Menampilkan nama vendor penyedia makanan dan nomor kontak/telepon vendor (`phone_number`) untuk koordinasi langsung.
   - Menampilkan alamat lengkap titik temu / lokasi fisik pengambilan (`pickup_location`).
   - Menampilkan jadwal jam pengambilan (`pickup_time_start` s/d `pickup_time_end` WIB).
   - Menampilkan catatan pengambilan khusus dari relawan (`pickup_notes`) jika diisi saat proses klaim.
4. **Instruksi & Ketentuan Pengambilan:**
   - Menyediakan panduan ketentuan pengambilan bagi relawan (waktu kedatangan, pencocokan kode tiket, pemeriksaan kondisi makanan, dan anjuran membawa wadah sendiri).
5. **Otorisasi & Keamanan Kepemilikan (Ownership Check):**
   - Halaman detail hanya dapat diakses oleh relawan pemilik klaim bersangkutan.
   - Akses dari pengguna lain (vendor, customer, atau relawan lain) ditolak dengan HTTP `403 Forbidden`.
   - Permintaan tanpa login dialihkan ke halaman login (`401` / redirect).

---

## 2. Shared Impact & Modifikasi

- **Berkas yang Dimodifikasi:**
  - `resources/views/donation_claims/show.blade.php`:
    - Memperkaya tampilan tanda bukti klaim donasi dengan foto makanan, deskripsi makanan, batas kelayakan konsumsi `expiry_date`, kontak vendor, rincian jadwal dan lokasi pengambilan, serta kartu petunjuk ketentuan pengambilan.
  - `tests/Feature/DonationClaimTest.php`:
    - Menambahkan pengujian automated komprehensif untuk memastikan seluruh atribut rincian pengambilan, format jadwal, nomor kontak vendor, dan isolasi akses berjalan dengan benar.
  - `docs/PBI-18.md`: Dokumentasi spesifikasi dan pengujian fitur PBI-18.

---

## 3. Hasil Pengujian Otomatis

- **Feature Tests:**
  `php artisan test --filter=DonationClaimTest`
  - `test_guest_cannot_access_donations_or_claims` (Passed)
  - `test_non_relawan_roles_cannot_access_donations_or_claims` (Passed)
  - `test_relawan_can_view_available_donations` (Passed)
  - `test_unapproved_or_special_discount_or_empty_stock_listings_are_not_displayed` (Passed)
  - `test_relawan_can_view_donation_detail_page` (Passed)
  - `test_relawan_can_successfully_claim_partial_quantity` (Passed)
  - `test_claiming_entire_available_quantity_updates_food_status_to_completed` (Passed)
  - `test_relawan_cannot_claim_more_than_available_quantity` (Passed)
  - `test_relawan_cannot_claim_zero_or_negative_quantity` (Passed)
  - `test_relawan_can_view_own_claims_history` (Passed)
  - `test_relawan_cannot_view_other_relawan_claim_detail` (Passed)
  - `test_relawan_can_view_their_own_claim_detail` (Passed)
  - `test_relawan_cannot_claim_same_donation_multiple_times_while_pending_claimed` (Passed)
  - `test_relawan_can_claim_again_if_previous_claim_was_cancelled` (Passed)
  - `test_relawan_can_claim_again_if_previous_claim_was_completed` (Passed)
  - `test_donation_show_page_displays_active_claim_warning_when_relawan_already_claimed` (Passed)
  - `test_two_relawan_cannot_oversell_available_quantity` (Passed)
  - `test_relawan_can_view_comprehensive_claim_details_including_location_and_schedule` (Passed)
  - `test_relawan_sees_fallback_when_vendor_phone_is_empty` (Passed)
  - `test_non_relawan_roles_cannot_view_claim_detail` (Passed)

- **Total Hasil:** 20 passed, 96 assertions (100% Passed).


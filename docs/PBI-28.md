# PBI-28 — Konfirmasi Pengambilan Donasi

Owner: Queen Naomi Liklikwatil (PBI-28–30 — Penyelesaian Donasi)  
Sprint: 2 (`queen_SPRINT2`)  
Refinement: Approved `DEC-016`, `DEC-022`  

---

## 1. Scope & Flow

- **Actor:** Pengguna dengan role `relawan`.
- **Precondition:** Pengguna telah login dengan akun ber-role `relawan` (`auth`, `role:relawan`) dan memiliki klaim donasi berstatus `claimed`.
- **User Story (Sprint 2 Plan):**  
  *"Sebagai Relawan, saya ingin mengonfirmasi pengambilan donasi agar status pengambilan tercatat."*
- **Endpoint:**
  - `PATCH /donation-claims/{donationClaim}/confirm-pickup` (`donation-claims.confirm-pickup`)

### Aturan Bisnis & Validasi (`DEC-022`)

1. **Ownership & Role-Based Access Control:**
   - Hanya pengguna terautentikasi dengan role `relawan` yang menjadi pemilik klaim (`$donationClaim->user_id === auth()->id()`) yang dapat mengonfirmasi pengambilan.
   - Akses oleh guest dialihkan ke `/login`; akses oleh role selain `relawan` atau relawan lain ditolak dengan HTTP `403 Forbidden`.
2. **Validasi Transisi Status (`claimed -> picked_up`):**
   - Konfirmasi pengambilan dijalankan secara atomic menggunakan `DB::transaction()` dan `lockForUpdate()` pada baris `donation_claims`.
   - Hanya klaim dengan status `claimed` yang dapat dikonfirmasi menjadi `picked_up` dan mencatat `picked_up_at = now()`.
   - Permintaan berulang atau transisi dari status selain `claimed` (`picked_up`, `distributed`, `completed`, `cancelled`) ditolak secara aman tanpa mengubah status ataupun menimpa `picked_up_at`.
3. **Integritas Stok (`DEC-022`):**
   - Porsi telah dipotong satu kali saat klaim dibuat (`DonationClaimController::store()`). Konfirmasi pengambilan **tidak mengubah** `food_listings.available_quantity` maupun `food_listings.status`.
4. **Antarmuka (FE):**
   - Halaman detail klaim (`resources/views/donation_claims/show.blade.php`) menampilkan tombol **Konfirmasi Pengambilan Makanan** hanya ketika status klaim adalah `claimed`.
   - Setelah dikonfirmasi, status berubah menjadi `Sudah Diambil`, tombol konfirmasi tidak lagi ditampilkan, dan waktu pengambilan (`picked_up_at`) ditampilkan pada detail maupun daftar riwayat klaim (`resources/views/donation_claims/index.blade.php`).

---

## 2. File Terdampak

- **Dimodifikasi:**
  - `routes/web.php`: Menambahkan route `PATCH /donation-claims/{donationClaim}/confirm-pickup`.
  - `app/Http/Controllers/DonationClaimController.php`: Menambahkan method `confirmPickup()`.
  - `app/Models/DonationClaim.php`: Menambahkan konstanta/helper terpusat `STATUS_META`, `statusMeta()`, dan `referenceCode()`.
  - `app/Policies/DonationClaimPolicy.php`: Menambahkan otorisasi `confirmPickup()`.
  - `resources/views/donation_claims/show.blade.php`: Menambahkan bagian status & form konfirmasi pengambilan PBI-28.
  - `resources/views/donation_claims/index.blade.php`: Menggunakan `DonationClaim::statusMeta()` dan menampilkan waktu pengambilan bila tersedia.
- **Baru:**
  - `docs/PBI-28.md`
  - `tests/Feature/DonationPickupConfirmationTest.php`
  - `tests/Browser/DonationPickupConfirmationBrowserTest.php`

---

## 3. Catatan Ketergantungan (`DEC-022` & `INTEGRATION_GUIDE.md`)

- **PBI-29 & PBI-30** ditunda ke tahap berikutnya sesuai prioritas kerja.
- Pengecekan klaim aktif duplikat pada `DonationClaimController::showDonation()` dan `store()` (`PBI-17 Completion` oleh Melita) masih menunggu koordinasi lanjutan agar cakupan status aktif (`claimed`, `picked_up`, `distributed`) disepakati bersama sesuai `DEC-022`.

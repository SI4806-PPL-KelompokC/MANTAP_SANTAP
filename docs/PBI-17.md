# PBI-17 — Pencegahan Klaim Ganda Terhadap Donasi

Owner: Melita (PBI-16–18 — Donation Claim)  
Sprint: 1  
Refinement: Approved DEC-001, DEC-005, DEC-008, DEC-010. Kontrak schema klaim mengacu pada DEC-012 yang masih PROPOSED.

---

## 1. Scope & Flow

- **Actor:** Pengguna dengan role `relawan`.
- **Precondition:** Pengguna telah login dengan akun ber-role `relawan` (`auth`, `role:relawan`).
- **Deskripsi User Story (Proposal Bab 5.1 Tabel 19):**  
  *"Sebagai relawan, saya ingin sistem mencegah klaim ganda terhadap donasi yang telah diklaim agar tidak terjadi konflik pengambilan makanan."*

### Aturan Bisnis & Mekanisme Validasi

1. **Pencegahan Klaim Ganda oleh Relawan yang Sama (*Same-Volunteer Duplicate Claim*):**
   - Seorang relawan dilarang membuat klaim baru untuk makanan donasi yang sama jika relawan tersebut masih memiliki klaim berstatus aktif (`status = 'claimed'`) pada makanan donasi tersebut.
   - Pengecekan dilakukan langsung di dalam transaksi database dengan penguncian baris (`lockForUpdate()`) untuk memastikan tidak ada klaim aktif yang sedang menunggu pengambilan.
   - Jika terdeteksi klaim aktif, proses dibatalkan dan sistem mengembalikan pesan error validasi:
     > *"Anda sudah memiliki klaim aktif untuk makanan donasi ini yang sedang menunggu pengambilan."*
   - Jika klaim sebelumnya telah berstatus `'cancelled'` atau `'completed'`, relawan diizinkan mengklaim kembali porsi donasi selama stok masih tersedia.

2. **Pencegahan Klaim Ganda Antar-Relawan / Concurrency (*Race Condition & Overselling*):**
   - Menghindari terjadinya *overselling* saat dua atau lebih relawan melakukan klaim secara simultan.
   - Seluruh proses evaluasi stok dan pengurangan kuantitas dieksekusi secara **atomic** dalam `DB::transaction()` menggunakan penguncian pesimistik (`FoodListing::lockForUpdate()`).
   - Jika sisa kuantitas pada baris yang terkunci (`available_quantity`) lebih kecil dari kuantitas yang diminta, transaksi di-rollback dan melempar `ValidationException` yang menginformasikan sisa stok aktual.
   - Jika kuantitas habis (`available_quantity == 0`), status makanan donasi otomatis diperbarui menjadi `'completed'`.

3. **Indikator Proteksi pada Antarmuka (UI/UX Feedback):**
   - Pada halaman detail donasi (`/donations/{id}`), sistem mendeteksi apakah relawan yang sedang terautentikasi memiliki klaim berstatus `claimed` untuk makanan tersebut.
   - Jika ada, formulir klaim disembunyikan dan digantikan oleh *alert banner* peringatan bahwa relawan telah memiliki klaim aktif beserta tombol pintas untuk langsung membuka tiket/bukti klaim aktif bersangkutan.

---

## 2. Shared Impact & Modifikasi

- **Berkas yang Dimodifikasi:**
  - `app/Http/Controllers/DonationClaimController.php`:
    - Menambahkan pengecekan klaim aktif relawan yang sama di dalam `showDonation()` dan `store()`.
    - Memperkuat penguncian pesimistik dan pesan kegagalan klaim ganda.
  - `resources/views/donations/show.blade.php`:
    - Menambahkan komponen peringatan klaim aktif (`dusk="active-claim-alert"`) dan tombol `dusk="view-existing-claim-btn"`.
    - Menonaktifkan/menyembunyikan form input klaim jika relawan sudah memiliki klaim berstatus `claimed`.
  - `tests/Feature/DonationClaimTest.php`:
    - Menambahkan 5 skenario automated test untuk verifikasi pencegahan klaim ganda (user yang sama, siklus cancelled/completed, proteksi UI, dan proteksi overselling concurrent).
  - `docs/PBI-17.md`: Berkas dokumentasi fitur dan laporan pengujian.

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

- **Total Hasil:** 17 passed, 79 assertions (100% Passed).


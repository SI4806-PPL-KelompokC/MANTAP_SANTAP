# PBI-16 — Mengklaim Makanan Donasi

Owner: Melita (PBI-16–18 — Donation Claim)  
Sprint: 1  
Refinement: Approved DEC-001, DEC-005, DEC-008, DEC-010, DEC-016 (klaim berbasis porsi). Kontrak schema klaim mengacu pada DEC-012 yang masih PROPOSED.

---

## 1. Scope & Flow

- **Actor:** Pengguna dengan role `relawan`.
- **Precondition:** Pengguna telah login dengan akun ber-role `relawan` (`auth`, `role:relawan`).
- **Endpoints:**
  - `GET /donations` (`donations.index`): Menampilkan daftar makanan surplus donasi yang aktif (`mechanism = 'donation'`, `approval_status = 'approved'`, `status = 'active'`, `available_quantity > 0`, dan belum kedaluwarsa).
  - `GET /donations/{foodListing}` (`donations.show`): Menampilkan detail makanan surplus dan formulir pemilihan jumlah porsi yang akan diklaim serta catatan pengambilan opsional.
  - `POST /donations/{foodListing}/claim` (`donation-claims.store`): Memvalidasi input dan memproses klaim secara atomic.
  - `GET /donation-claims` (`donation-claims.index`): Menampilkan daftar riwayat klaim donasi milik relawan yang sedang masuk.
  - `GET /donation-claims/{donationClaim}` (`donation-claims.show`): Menampilkan rincian tanda bukti klaim donasi relawan bersangkutan.

### Aturan Bisnis & Validasi

1. **Akses Hak Relawan:** Hanya pengguna dengan `role = 'relawan'` yang dapat mengakses halaman dan melakukan klaim. Sesuai DEC-006 (PROPOSED), tidak ada pembatasan verifikasi khusus untuk Sprint 1.
2. **Kriteria Makanan Donasi:** Hanya makanan surplus dengan `mechanism = 'donation'`, `approval_status = 'approved'`, `status = 'active'`, `available_quantity > 0`, dan tanggal konsumsi `expiry_date >= hari ini`.
3. **Porsi Klaim:**
   - Wajib diisi integer minimal 1 porsi.
   - Porsi yang diminta tidak boleh melebihi sisa stok `available_quantity`.
4. **Pencegahan Double Claim / Concurrency:**
   - Eksekusi klaim dijalankan dalam database transaction dengan pessimistic row locking (`lockForUpdate()`) pada tabel `food_listings`.
   - Mengurangi `food_listings.available_quantity` sejumlah porsi yang diklaim.
   - Jika `available_quantity` mencapai 0, status makanan surplus otomatis diperbarui menjadi `'completed'`.
5. **Ownership Check:**
   - Relawan hanya dapat melihat dan mengakses detail klaim donasi miliknya sendiri (dicek via otorisasi backend HTTP 403).

---

## 2. Shared Impact & Modifikasi

- **File Baru:**
  - `database/migrations/2026_11_03_000000_create_donation_claims_table.php`
  - `app/Models/DonationClaim.php`
  - `database/factories/DonationClaimFactory.php`
  - `app/Http/Requests/StoreDonationClaimRequest.php`
  - `app/Policies/DonationClaimPolicy.php`
  - `app/Http/Controllers/DonationClaimController.php`
  - `resources/views/donations/index.blade.php`
  - `resources/views/donations/show.blade.php`
  - `resources/views/donation_claims/index.blade.php`
  - `resources/views/donation_claims/show.blade.php`
  - `tests/Feature/DonationClaimTest.php`
  - `docs/PBI-16.md`
- **Shared Files Diubah (Minimal & Append-Only):**
  - `app/Models/User.php`: Menambahkan relasi `donationClaims(): HasMany`.
  - `app/Models/FoodListing.php`: Menambahkan relasi `donationClaims(): HasMany`.
  - `routes/web.php`: Menambahkan route grup prefix/resource untuk `donations` dan `donation-claims` bagi role `relawan`.
  - `resources/views/layouts/app.blade.php`: Menambahkan tautan navigasi `Donasi Makanan` dan `Klaim Saya` khusus untuk role `relawan`.
  - `docs/TEAM_DECISIONS.md`: Mencatat DEC-012 (Skema Tabel donation_claims) dengan status `PROPOSED`.

---

## 3. Hasil Pengujian

**Catatan historis:** angka dan label Passed di bawah berasal dari laporan implementasi awal, bukan hasil pengujian 30 November 2026. Commit, tanggal run dan artefak asal belum tercantum: **NEEDS CONFIRMATION**. Review dokumentasi ini memakai HEAD `ca93db368ba8f9c2f164e19d04204b52f0447ee5` pada branch `Alil_SPRINT1`; tidak menjalankan test. Status eksekusi snapshot sekarang: **NOT RUN**.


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

- **Total Suite:** Seluruh automated feature tests berjalan normal tanpa regresi.

## Refinement resmi dan batas bukti (review 30 November 2026)

[DEC-016](TEAM_DECISIONS.md#dec-016--klaim-donasi-berbasis-porsi) memperbolehkan beberapa relawan berbeda mengklaim listing yang sama sesuai porsi tersisa. Total alokasi tidak boleh melebihi stok; duplikat aktif user yang sama ditolak. Ini refinement permanen, bukan larangan semua klaim setelah relawan pertama. DEC-012 tetap PROPOSED untuk schema yang lebih luas; DEC-006 tetap PROPOSED dan tidak menjadi gate organisasi.

Implementasi saat ini mengecek duplikat pada status `claimed`. Definisi aktif untuk `picked_up`/`distributed`, re-claim sesudah pembatalan/selesai, dan restock perlu koordinasi lifecycle; perilaku existing tidak otomatis mengesahkan aturan Sprint 2. Status listing `completed` karena stok nol bukan bukti distribusi selesai.

`Tests\Feature\DonationClaimTest::test_two_relawan_cannot_oversell_available_quantity` mengirim request berurutan. `Tests\Browser\DonationClaimTest::test_multiple_relawan_can_claim_partial_portions_until_stock_is_exhausted` juga menjalankan aksi browser berurutan. Keduanya berguna untuk stok terkini dan pembagian porsi, tetapi **bukan bukti simultaneous concurrency**. Transaction/row lock pada kode bukan bukti runtime.

PBI-17 Completion harus membuktikan request overlap melalui proses/koneksi MySQL independen: stok 5 dengan dua user meminta 3+2; stok 5 dengan 4+3; serta dua request user sama sebelum memiliki klaim. Periksa hasil masing-masing, jumlah klaim, stok nonnegatif dan konservasi stok; pemenang request tidak ditentukan. Gunakan koordinasi overlap, bukan sleep arbitrer atau server single-worker yang menserialkan seluruh request. Ini rencana pengujian, belum dijalankan.

Lihat [panduan testing](TESTING_GUIDELINES.md), [rencana Sprint 2](SPRINT2_PLAN.md), dan [koordinasi lifecycle/stok](INTEGRATION_GUIDE.md).

# PBI-17 — Pencegahan Klaim Ganda Terhadap Donasi

Owner: Melita (PBI-16–18 — Donation Claim)  
Sprint: 1  
Refinement: Approved DEC-001, DEC-005, DEC-008, DEC-010, DEC-016 (klaim berbasis porsi). Kontrak schema klaim mengacu pada DEC-012 yang masih PROPOSED.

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

2. **Integritas Stok Antar-Relawan — Tujuan Concurrency (*Race Condition & Overselling*):**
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
    - Menambahkan 5 skenario automated test untuk verifikasi pencegahan klaim ganda (user yang sama, siklus cancelled/completed, proteksi UI, dan proteksi overselling pada request berurutan (bukan pembuktian simultan)).
  - `docs/PBI-17.md`: Berkas dokumentasi fitur dan laporan pengujian.

---

## 3. Hasil Pengujian Otomatis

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
  - `test_relawan_cannot_claim_same_donation_multiple_times_while_pending_claimed` (Passed)
  - `test_relawan_can_claim_again_if_previous_claim_was_cancelled` (Passed)
  - `test_relawan_can_claim_again_if_previous_claim_was_completed` (Passed)
  - `test_donation_show_page_displays_active_claim_warning_when_relawan_already_claimed` (Passed)
  - `test_two_relawan_cannot_oversell_available_quantity` (Passed)

- **Total Hasil:** 17 passed, 79 assertions (100% Passed).

## Refinement resmi dan batas bukti (review 30 November 2026)

[DEC-016](TEAM_DECISIONS.md#dec-016--klaim-donasi-berbasis-porsi) memperbolehkan beberapa relawan berbeda mengklaim listing yang sama sesuai porsi tersisa. Total alokasi tidak boleh melebihi stok; duplikat aktif user yang sama ditolak. Ini refinement permanen, bukan larangan semua klaim setelah relawan pertama. DEC-012 tetap PROPOSED untuk schema yang lebih luas; DEC-006 tetap PROPOSED dan tidak menjadi gate organisasi.

Implementasi saat ini mengecek duplikat pada status `claimed`. Definisi aktif untuk `picked_up`/`distributed`, re-claim sesudah pembatalan/selesai, dan restock perlu koordinasi lifecycle; perilaku existing tidak otomatis mengesahkan aturan Sprint 2. Status listing `completed` karena stok nol bukan bukti distribusi selesai.

`Tests\Feature\DonationClaimTest::test_two_relawan_cannot_oversell_available_quantity` mengirim request berurutan. `Tests\Browser\DonationClaimTest::test_multiple_relawan_can_claim_partial_portions_until_stock_is_exhausted` juga menjalankan aksi browser berurutan. Keduanya berguna untuk stok terkini dan pembagian porsi, tetapi **bukan bukti simultaneous concurrency**. Transaction/row lock pada kode bukan bukti runtime.

PBI-17 Completion harus membuktikan request overlap melalui proses/koneksi MySQL independen: stok 5 dengan dua user meminta 3+2; stok 5 dengan 4+3; serta dua request user sama sebelum memiliki klaim. Periksa hasil masing-masing, jumlah klaim, stok nonnegatif dan konservasi stok; pemenang request tidak ditentukan. Gunakan koordinasi overlap, bukan sleep arbitrer atau server single-worker yang menserialkan seluruh request.

### Hasil Step 1 — MySQL simultaneous concurrency harness

Pada 9 Desember 2026, harness `tests/Support/run_donation_claim_concurrency.php` dijalankan terhadap database terisolasi `santap_dusk` setelah migration diterapkan. Perintah run: `DB_CONNECTION=mysql DB_DATABASE=santap_dusk php tests/Support/run_donation_claim_concurrency.php`. Harness membuat dua proses PHP independen per skenario, menahan keduanya pada file barrier, lalu melepaskannya bersamaan untuk memanggil `DonationClaimController::store()` dengan koneksi MySQL masing-masing. Hasil juga mencatat interval waktu worker dan menyimpan `summary.json` serta output worker di `storage/framework/testing/donation-concurrency/<run-id>/`.

Run `20261209_084917_6ae065`:

- `split_capacity` — PASS: A=3 dan B=2 sama-sama berhasil; 2 klaim; alokasi 5; stok akhir 0; status listing `completed`; interval worker overlap.
- `oversell_attempt` — PASS: A=4 berhasil dan B=3 ditolak berdasarkan stok aktual 1; 1 klaim; alokasi 4; stok akhir 1; konservasi stok terpenuhi; interval worker overlap.
- `same_user_duplicate` — PASS: satu dari dua proses user yang sama berhasil; proses lain ditolak dengan pesan klaim aktif; 1 klaim; stok akhir 3; interval worker overlap.

Kesimpulan Step 1: tiga skenario wajib PBI-17 Completion terbukti pada runtime MySQL dengan proses/koneksi independen. Bukti ini tidak menetapkan definisi klaim aktif untuk status `picked_up`/`distributed`; gap lifecycle tersebut tetap memerlukan keputusan tim.

Lihat [panduan testing](TESTING_GUIDELINES.md), [rencana Sprint 2](SPRINT2_PLAN.md), dan [koordinasi lifecycle/stok](INTEGRATION_GUIDE.md).

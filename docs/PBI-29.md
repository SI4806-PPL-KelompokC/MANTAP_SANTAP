# PBI-29 — Catatan dan Bukti Penyaluran Donasi

Owner: Queen Naomi Liklikwatil (PBI-28–30 — Penyelesaian Donasi)  
Sprint: 2 (`queen_SPRINT2`)  
Refinement: Approved `DEC-016`, `DEC-022`, `DEC-023`  

---

## 1. Scope & Flow

- **Actor:** Pengguna dengan role `relawan`.
- **Precondition:** Pengguna telah login dengan akun ber-role `relawan` (`auth`, `role:relawan`) dan memiliki klaim donasi berstatus `picked_up` (hasil PBI-28).
- **User Story (Sprint 2 Plan):**  
  *"Sebagai Relawan, saya ingin menambahkan catatan dan bukti penyaluran agar distribusi makanan terdokumentasi."*
- **Endpoint:**
  - `POST /donation-claims/{donationClaim}/distribute` (`donation-claims.distribute`)

### Aturan Bisnis & Validasi (`DEC-022`)

1. **Ownership & Role-Based Access Control:**
   - Hanya pengguna terautentikasi dengan role `relawan` yang menjadi pemilik klaim (`$donationClaim->user_id === auth()->id()`) yang dapat menyimpan catatan dan bukti penyaluran.
   - Pemeriksaan ownership dilakukan di `StoreDonationDistributionRequest::authorize()` serta di dalam transaksi `DonationClaimController::distribute()` sehingga request dari guest dialihkan ke `/login` dan request dari role selain `relawan` atau relawan lain ditolak dengan HTTP `403 Forbidden`.
2. **Validasi Input (`StoreDonationDistributionRequest`):**
   - `distribution_notes`: wajib diisi (`required`), string, minimal 5 karakter, maksimal 2000 karakter.
   - `proof_photo`: wajib diunggah (`required`), berkas gambar (`file`, `image`), format `jpg`/`jpeg`/`png`/`webp`, ukuran maksimal `2048` KB (2 MB).
3. **Validasi Transisi Status (`picked_up -> distributed`):**
   - Perubahan status dijalankan secara atomic menggunakan `DB::transaction()` dan `lockForUpdate()` pada baris `donation_claims`.
   - Hanya klaim berstatus `picked_up` yang dapat berpindah menjadi `distributed` (sesuai `DEC-022`, bukan `completed`), mencatat `distribution_notes`, menyimpan foto bukti pada kolom existing `proof_photo` (`storage/app/public/donation-proofs/...`), dan mengisi `distributed_at = now()`.
   - Permintaan dari status selain `picked_up` (`claimed`, `distributed`, `completed`, `cancelled`) ditolak secara aman tanpa mengubah status/catatan/foto dan tanpa meninggalkan file tersimpan di storage.
4. **Integritas Stok & Duplikat Klaim (`DEC-022`):**
   - Dokumentasi penyaluran **tidak mengubah** `food_listings.available_quantity` maupun `food_listings.status`.
   - Status `distributed` tetap tercakup dalam `DonationClaim::ACTIVE_STATUSES` (`PBI-17`).
5. **Antarmuka (FE):**
   - Halaman detail klaim ([`show.blade.php`](../resources/views/donation_claims/show.blade.php)) menampilkan form **Dokumentasi Penyaluran Donasi** hanya ketika `status === 'picked_up'`.
   - Setelah berstatus `distributed`, form disembunyikan dan diganti dengan tampilan ringkasan catatan, foto bukti penyaluran, dan timestamp `distributed_at`.
   - Halaman riwayat klaim ([`index.blade.php`](../resources/views/donation_claims/index.blade.php)) menampilkan status `Didistribusikan` dan waktu `Disalurkan:` bila tersedia.

---

## 2. File Terdampak

- **Baru:**
  - `database/migrations/2026_12_15_000000_add_distribution_notes_to_donation_claims_table.php`
  - `app/Http/Requests/StoreDonationDistributionRequest.php`
  - `docs/PBI-29.md`
  - `tests/Feature/DonationDistributionTest.php`
  - `tests/Browser/DonationDistributionBrowserTest.php`
- **Dimodifikasi:**
  - `routes/web.php`: Menambahkan route `POST /donation-claims/{donationClaim}/distribute`.
  - `app/Models/DonationClaim.php`: Menambahkan `distribution_notes` ke `$fillable`.
  - `app/Policies/DonationClaimPolicy.php`: Menambahkan otorisasi `distribute()`.
  - `app/Http/Controllers/DonationClaimController.php`: Menambahkan method `distribute()`.
  - `database/factories/DonationClaimFactory.php`: Menambahkan default `distribution_notes` dan melengkapi state `distributed()`.
  - `resources/views/donation_claims/show.blade.php`: Menambahkan form & tampilan hasil dokumentasi penyaluran PBI-29.
  - `resources/views/donation_claims/index.blade.php`: Menampilkan waktu penyaluran (`distributed_at`) bila tersedia.

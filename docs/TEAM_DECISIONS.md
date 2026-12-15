# SANTAP — Team Decision Log

Dokumen ini mencatat refinement requirement dan keputusan teknis/bisnis bersama yang telah disetujui setelah proposal awal dibuat.

AI dan developer wajib membaca dokumen ini sebelum mengubah shared schema atau shared behavior.

---

## Status

Setiap keputusan memiliki salah satu status:

- `PROPOSED` — masih berupa usulan, belum boleh dijadikan dasar implementasi.
- `APPROVED` — sudah disetujui dan wajib diikuti.
- `SUPERSEDED` — sudah digantikan keputusan lain.

Hanya keputusan `APPROVED` yang menjadi development contract.

---

# DEC-001 — User Role Model

**Status:** APPROVED  
**Tanggal:** 28 Oktober 2026

## Decision

Setiap akun SANTAP hanya memiliki satu role.

Allowed roles:

- `vendor`
- `customer`
- `relawan`
- `admin`

Role disimpan pada `users.role`.

Admin tidak tersedia pada public registration.

## Alasan

Mencukupi requirement multi-role SANTAP tanpa menambah kompleksitas role/permission system.

## Dampak

PBI terdampak:

PBI-01–21.

Shared resource:

- `users`
- `User`
- authentication
- middleware
- factories/seeders

---

# DEC-002 — Laravel User Naming Convention

**Status:** APPROVED  
**Tanggal:** 28 Oktober 2026

## Decision

Gunakan convention Laravel:

- `users.id`
- `users.name`
- `users.email`
- `users.password`

Jangan mengganti menjadi nama pada ERD lama seperti `user_id`, `full_name`, atau `password_hash`.

Foreign key ke pengguna menggunakan `users.id`.

## Alasan

Codebase Laravel sudah menggunakan convention ini dan perubahan nama tidak memberikan manfaat yang sebanding dengan risiko integrasi.

---

# DEC-003 — Shared Profile Fields

**Status:** APPROVED  
**Tanggal:** 28 Oktober 2026

## Decision

Shared user fields:

- `name`
- `email`
- `role`
- `phone_number`
- `address`

Role tidak dapat diedit melalui profile biasa.

Email untuk Sprint 1 ditampilkan tetapi tidak diubah melalui profile form.

Vendor memiliki extension profile tersendiri jika membutuhkan data usaha.

---

# DEC-004 — Database Baseline

**Status:** APPROVED  
**Tanggal:** 28 Oktober 2026

## Decision

Development utama menggunakan MySQL.

Schema harus dibuat melalui Laravel migrations.

Credential masing-masing developer hanya berada pada `.env` lokal dan tidak boleh di-commit.

SQLite tidak digunakan sebagai acuan perilaku transaksi/concurrency production.

---

# DEC-005 — Food Listing Mechanism

**Status:** APPROVED  
**Tanggal:** 28 Oktober 2026

## Decision

Satu sumber data makanan surplus menggunakan konsep `food_listings`.

Mechanism dibedakan menggunakan:

- `donation`
- `special_discount`

Approval status dipisahkan dari availability/transaction status.

---

# DEC-006 — Volunteer Verification

**Status:** PROPOSED  
**Tanggal:** 28 Oktober 2026

## Proposal

Relawan tidak otomatis mendapatkan hak claim hanya karena memiliki role `relawan`.

Dipertimbangkan mekanisme verification terpisah.

## Current Rule

Belum boleh diimplementasikan.

Tidak boleh mengubah:

- `users`
- donation claim authorization
- verification schema

sampai keputusan ini menjadi `APPROVED`.

---

# DEC-007 — Pengecualian Laravel Boost untuk Authentication Foundation

**Status:** APPROVED
**Tanggal:** 29 Oktober 2026

## Decision

Alil menyetujui opsi 1: tidak memasang Laravel Boost untuk task Shared Authentication & Role Foundation. Instruksi setup Boost pada AGENTS.md dikecualikan untuk task ini. Implementasi menggunakan dependency Laravel yang sudah tersedia.

## Dampak

Tidak ada penambahan package Boost atau perubahan dependency/lockfile untuk Boost. Pengecualian ini tidak mengubah scope PBI maupun DEC-006 yang tetap PROPOSED.

---

# DEC-008 — Shared UI Baseline

**Status:** APPROVED
**Tanggal:** 29 Oktober 2026

## Decision

Disetujui Alil: Bootstrap 5 melalui npm/Vite menjadi baseline UI Sprint 1. Gunakan CSS variables warna SANTAP pada resources/css/app.css dan shared Blade layout layouts.app untuk feature views. Layout hanya memakai route existing. Tailwind starter yang tidak lagi digunakan dihapus setelah inspeksi. Authentication behavior dan schema tidak berubah.

---

# DEC-009 — Browser Testing Baseline

**Status:** APPROVED
**Tanggal:** 29 Oktober 2026

## Decision

Disetujui Alil: Laravel Dusk menjadi baseline browser functional testing. PHPUnit tetap digunakan untuk feature, business dan authorization tests. Browser tests menggunakan database MySQL khusus santap_dusk, terpisah dari development; credential lokal tidak di-commit. Smoke tests hanya mencakup shared authentication flow existing, bukan PBI-01–21.

---

# DEC-010 — Skema Tabel food_listings dan Relasi Pengguna

**Status:** APPROVED  
**Tanggal:** 30 Oktober 2026

## Decision

1. Entitas makanan surplus menggunakan tabel `food_listings` dengan field:
   - `id` (bigint unsigned, PK)
   - `user_id` (bigint unsigned, FK ke `users.id`, onDelete cascade) — mewakili Vendor pemilik
   - `name` (varchar 255)
   - `description` (text)
   - `category` (varchar 100)
   - `initial_quantity` (unsigned integer)
   - `available_quantity` (unsigned integer)
   - `pickup_location` (text)
   - `pickup_time_start` (time)
   - `pickup_time_end` (time)
   - `expiry_date` (date)
   - `price` (decimal 10,2, nullable — wajib diisi jika `mechanism = special_discount`, `null` jika `donation`)
   - `discount_percentage` (unsigned tinyint, nullable)
   - `photo` (varchar 255, nullable)
   - `mechanism` (varchar 20 — 'donation' atau 'special_discount')
   - `approval_status` (varchar 20, default 'pending' — 'pending', 'approved', 'rejected')
   - `status` (varchar 20, default 'pending' — 'pending', 'active', 'completed', 'cancelled')
   - `timestamps` (`created_at`, `updated_at`)
2. Relasi Vendor langsung mengarah ke `users.id` tanpa menunggu implementasi `vendor_profiles`.
3. Akses pembuatan pengajuan makanan surplus dibatasi ketat hanya untuk pengguna dengan role `vendor`.

## Alasan

Menjadi acuan tunggal dan kontrak domain bersama bagi seluruh PBI downstream (Gladys PBI-07–09, Queen PBI-10–12, Farhan PBI-13–15, Melita PBI-16–18, Hafsya PBI-19–21) agar tidak terjadi konflik migrasi/perubahan struktur database bersilang.

## Dampak

PBI terdampak: PBI-04 s/d PBI-21.  
Shared resource terdampak: migration database, model `FoodListing`, model `User`.

---


# DEC-011 — Skema Tabel Pemesanan Special Discount (Orders & Order Items) dan Semantik Stok

**Status:** APPROVED
**Tanggal:** 2026-11-01
**Pemilik Fitur:** Hafsya Khairin Nurwandi (PBI #19, #20, #21)

## Konteks

Fitur pemesanan Special Discount oleh customer memerlukan kontrak skema tabel database yang akan menjadi fondasi transaksi hingga Sprint 2 (pembayaran, pengantaran, pemenuhan vendor, dan laporan).

## Decision

1. Struktur tabel menggunakan dua tabel: `orders` dan `order_items`, sesuai keputusan Hafsya.
2. Pengecekan dan pengurangan stok dilakukan secara atomic menggunakan `DB::transaction()` dan `lockForUpdate()`.
3. Hanya customer yang dapat membuat pesanan dan melihat pesanan miliknya.

---

# DEC-012 — Skema Tabel donation_claims

**Status:** PROPOSED
**Tanggal:** 3 November 2026

## Decision

1. Tabel `donation_claims` menyimpan klaim donasi oleh relawan, dengan field:
   - `id` (bigint unsigned, PK)
   - `food_listing_id` (bigint unsigned, FK ke `food_listings.id`, onDelete cascade)
   - `user_id` (bigint unsigned, FK ke `users.id`, onDelete cascade) — relawan yang mengklaim
   - `quantity` (unsigned integer) — jumlah porsi yang diklaim
   - `status` (varchar 20, default 'claimed' — 'claimed', 'picked_up', 'distributed', 'completed', 'cancelled')
   - `pickup_notes` (text, nullable)
   - `proof_photo` (varchar 255, nullable)
   - `claimed_at` (timestamp, default current)
   - `picked_up_at` (timestamp, nullable)
   - `distributed_at` (timestamp, nullable)
   - `completed_at` (timestamp, nullable)
   - `timestamps` (`created_at`, `updated_at`)
2. Hanya food listing dengan `mechanism = 'donation'`, `approval_status = 'approved'`, dan `status = 'active'` yang boleh diklaim.
3. Klaim hanya boleh dilakukan oleh user dengan `role = 'relawan'`.
4. Quantity yang diklaim tidak boleh melebihi `food_listings.available_quantity`.
5. Klaim harus atomic dan mencegah double claim secara server-side menggunakan database transaction.
6. Migration dibuat oleh Melita di branch `melita_sprint1`.

## Alasan

Menjadi kontrak domain bersama antara PBI-13–15 (Farhan — Donation Management) dan PBI-16–18 (Melita — Donation Claim) agar tidak terjadi konflik migrasi.

## Dampak

PBI terdampak: PBI-13–18.  
Shared resource terdampak: migration database, model `DonationClaim`, model `FoodListing`, model `User`.

---

# DEC-013 — Food Submission Approval Transition

**Status:** APPROVED  
**Tanggal:** 2026-11-06

### Masalah

...

### Opsi

1. ...
2. ...

### Rekomendasi

...

### Decision

Ketika admin menyetujui pengajuan makanan surplus:

1. `approval_status` berubah dari `pending` menjadi approved.
2. `status` berubah dari `pending` menjadi `active`.
3. Persetujuan hanya dapat dilakukan pada pengajuan dengan `approval_status = pending`. 

### PBI Terdampak

PBI 07-09
PBI 10-18

### Shared Resource Terdampak

- FoodListing model
- Food Submission Validation
- Alur publikasi makanan surplus

### Risiko

...

---

# DEC-014 — Profile Completeness

**Status:** APPROVED
**Tanggal:** 17 November 2026
**Persetujuan:** Alil, untuk implementasi PBI-03.

## Decision

Field wajib untuk status profil lengkap:

- Vendor: name, email, phone_number, vendor_name, vendor_address.
- Customer: name, email, phone_number.
- Relawan: name, email, phone_number.
- Admin: name, email.

Role harus valid sesuai DEC-001 dan tidak dapat diedit melalui profil. Email mengikuti aturan read-only DEC-003. users.address tetap opsional.

Completeness dihitung dari data aktual, tanpa boolean tersimpan. Pengosongan field wajib melalui PBI-02 dapat mengembalikan status menjadi belum lengkap. Status kelengkapan digunakan pada halaman profil, tanpa global completion gate atau perubahan status transaksi.

## Dampak

PBI-01–03, User, controller/request/views profil, dan pengujian profil.

---

# DEC-015 — Vendor Profile

**Status:** APPROVED
**Tanggal:** 17 November 2026
**Persetujuan:** Alil, untuk implementasi PBI-03.

## Decision

Gunakan satu tabel vendor_profiles dengan id, user_id (unique FK ke users.id), vendor_name (nullable), vendor_address (nullable), created_at, dan updated_at.

Satu akun Vendor memiliki paling banyak satu Vendor Profile. Gunakan relasi Eloquent satu-ke-satu. Data usaha disimpan pada vendor_profiles. Kontrak dan business logic food listing, special discount, donation, claim, dan order tetap mengikuti keputusan masing-masing.

## Dampak

PBI-03, migration baru vendor_profiles, model VendorProfile, relasi User, form profil Vendor, dan pengujian. Penerapan migration diperlukan sebelum halaman profil Vendor digunakan.


---

# DEC-016 — Klaim Donasi Berbasis Porsi

**Status:** APPROVED
**Tanggal:** 17 November 2026
**Persetujuan:** Alil, Project Manager SANTAP.
**Sifat:** Refinement permanen terhadap proposal, bukan aturan sementara Sprint 1.

## Konteks dan hubungan keputusan

Proposal UC-04 menggambarkan pencegahan klaim terhadap donasi yang sudah diklaim relawan lain. PM menyetujui model berbasis porsi yang digunakan aplikasi: beberapa relawan berbeda dapat menerima alokasi dari listing yang sama selama stok mencukupi. Untuk perilaku tersebut, keputusan ini menjadi acuan refinement resmi.

Nomor DEC-001 sampai DEC-015 dan referensi dokumentasi telah diperiksa sebelum penambahan; DEC-016 belum digunakan. DEC-012 tetap PROPOSED untuk kontrak schema donation_claims yang lebih luas, dan DEC-006 tetap PROPOSED untuk Volunteer Verification. Keputusan ini tidak mengubah status atau mengesahkan seluruh isi keputusan lain.

## Decision

1. Satu listing donasi boleh diklaim oleh beberapa relawan berbeda.
2. Setiap relawan dapat mengklaim sejumlah porsi yang tersedia.
3. Total porsi yang dialokasikan melalui klaim berhasil tidak boleh melebihi stok tersedia. Pengecekan dan pengurangan stok harus menjaga integritas data, termasuk saat permintaan bersamaan.
4. Klaim aktif duplikat dari relawan yang sama untuk listing yang sama harus ditolak tanpa membuat klaim atau mengurangi stok tambahan.
5. Donasi yang tidak memenuhi syarat ketersediaan tidak boleh diklaim. Eligibility pada implementasi saat ini adalah mechanism donation, approval_status approved, status active, available_quantity lebih dari nol, dan expiry_date tidak lampau. Jumlah klaim harus integer positif dan tidak melampaui sisa stok.
6. Verifikasi relawan berdasarkan organisasi merupakan mekanisme terpisah dan belum diimplementasikan sebagai persyaratan klaim. Jangan menambahkan gate organisasi untuk pengujian atau implementasi klaim atas dasar keputusan ini.
7. Refinement ini berlaku sebagai kontrak perilaku seterusnya sampai diganti oleh keputusan resmi, bukan pengecualian sementara Sprint 1.

## Audit kesesuaian dan gap

DonationClaimController menggunakan transaction dan lockForUpdate pada listing, mengurangi quantity per klaim, dan memungkinkan relawan berbeda mengambil porsi tersisa. Backend dan UI menolak duplikat saat status klaim existing adalah claimed. Struktur tersebut selaras dengan model parsial yang disetujui, tetapi audit ini tidak menjalankan pengujian.

Implementasi mendefinisikan duplikat aktif hanya melalui status claimed. Jika picked_up atau distributed juga dimaksudkan sebagai aktif dalam lifecycle berikutnya, pemeriksaan existing belum mencakupnya. Ini gap cakupan/definisi yang harus ditindaklanjuti bersama PM, bukan persetujuan mengubah lifecycle sepihak. Perilaku re-claim setelah cancelled/completed dan aturan restock tidak ditetapkan ulang oleh keputusan ini.

Pengujian dua relawan existing melakukan request berurutan. Keamanan request simultan belum terbukti; transaction/locking yang terlihat pada kode bukan pengganti bukti concurrency MySQL. Perbedaan ekspresi tanggal pada list/detail/store memerlukan BVA kemarin/hari ini/besok. Tidak ada kode atau schema yang diubah untuk menutup gap melalui pencatatan keputusan ini.

## Dampak

PBI-13–18, terutama klaim PBI-16, pencegahan duplikat PBI-17, detail PBI-18, dan monitoring ketersediaan PBI-15.

Resource terkait: DonationClaimController, StoreDonationClaimRequest, DonationClaim/FoodListing, tabel donation_claims dan food_listings, UI donation/klaim, serta Feature/Dusk/integration tests. Tidak ada migration atau persetujuan schema baru yang diterapkan melalui keputusan ini.

Panduan eksekusi dan expected result parsial F18–F21: [TESTING_GUIDELINES.md](TESTING_GUIDELINES.md). Referensi DEC-012 pada dokumentasi PBI-16/17 tetap merujuk schema PROPOSED; perilaku klaim parsial mengikuti DEC-016.

## Risiko dan batasan

PBI-18 masih PENDING menurut PM meskipun sebagian view tersedia. Pembuktian simultan, definisi aktif lintas lifecycle, dan penyelarasan schema tetap harus dilaporkan terpisah. Status listing completed akibat stok habis tidak membuktikan pengambilan atau penyaluran telah selesai.


---

# DEC-017 — Kelayakan Approval, Revisi dan Resubmission Listing

**Status:** APPROVED
**Tanggal:** 30 November 2026
**Persetujuan:** Alil, PM SANTAP, melalui finalisasi aturan bisnis Sprint 2.

## Decision

1. Listing `cancelled` tidak boleh diaktifkan kembali melalui approval biasa. Listing expired, stok habis atau tidak memenuhi ketentuan tidak boleh di-approve; kelayakan diperiksa ketika Admin bertindak.
2. Vendor dapat memperbaiki listing `rejected` miliknya dan mengajukannya ulang menggunakan listing yang sama. Resubmission mengembalikan `approval_status` ke `pending`; riwayat keputusan sebelumnya harus tetap dapat ditelusuri.
3. Perubahan penting pada listing yang telah disetujui harus melalui aturan validasi ulang. Perubahan listing tidak boleh mengubah transaksi historis.

## Hubungan dengan keputusan lama dan konflik

DEC-005/010 tetap menjadi baseline satu `food_listings` dan pemisahan approval/availability. DEC-013 tetap APPROVED untuk transisi pending menjadi approved/active, tetapi pemeriksaan approval pending saja tidak cukup: keputusan ini memperjelas prasyarat kelayakan dan melarang pengaktifan cancelled melalui approval biasa. Ini pengetatan resmi, bukan penghapusan isi/status DEC-013.

Kontrak implementasi edit yang semula hanya pending perlu diperluas secara terarah untuk revisi rejected; bukan izin edit semua status. Reactivation melalui jalur pengelolaan diskon existing perlu ditinjau terpisah; keputusan ini tidak mengesahkan reactivation cancelled secara umum.

## Detail yang masih memerlukan spesifikasi

**NEEDS SPECIFICATION / TEAM DECISION REQUIRED:** daftar perubahan penting, matriks field/state yang editable, pemetaan availability selama revisi/validasi ulang, perlakuan transaksi aktif, penyimpanan riwayat keputusan, batas waktu expiry (tanggal/jam/zona waktu), dan kriteria kelayakan tambahan. Jangan membuat status database atau schema audit baru berdasarkan asumsi. Persetujuan perilaku tidak otomatis menyetujui bentuk migration.

## Dampak dan koordinasi

Michael04 Improvement, Gladys08 Improvement/07–09, Farhan13 Replacement, Queen pengelolaan diskon; FoodListing/controllers/requests/views, `food_listings` dan referensi transaksi. SLA mengikuti DEC-021; integrasi dan regression harus menguji cancelled/expired/stock0, resubmission identitas sama, riwayat serta histori transaksi tetap.

---

# DEC-018 — Pembayaran Eksternal dan Verifikasi Manual Vendor

**Status:** APPROVED
**Tanggal:** 30 November 2026
**Persetujuan:** Alil, PM SANTAP.

## Decision

1. Pembayaran dilakukan di luar aplikasi melalui transfer rekening atau QRIS Vendor. SANTAP menampilkan nama penerima, informasi rekening/QRIS dan total tagihan.
2. Customer melakukan transfer lalu menandai bahwa pembayaran telah dilakukan. Penandaan Customer tidak sama dengan pembayaran terverifikasi.
3. Vendor memeriksa penerimaan dana secara manual dan mengonfirmasi pembayaran.
4. Screenshot bukti transfer tidak wajib; jangan menambahkan kewajiban upload baru. Tidak menggunakan payment gateway atau verifikasi pembayaran otomatis.
5. Pembayaran mengikuti urutan penerimaan pesanan dan guard pemenuhan pada DEC-019. Verifikasi pembayaran bukan peristiwa pengurangan stok kedua.

## Hubungan dan detail yang masih memerlukan spesifikasi

Melengkapi DEC-011; status pembayaran tetap terpisah dari status order sesuai pedoman tim. **NEEDS SPECIFICATION / TEAM DECISION REQUIRED:** nama/nilai status database, field rekening/QRIS dan snapshot tagihan, validasi pilihan/metode, hak akses data pembayaran, penyimpanan penandaan/verifikasi beserta timestamp, penanganan salah bayar/nominal tidak cocok serta refund bila relevan. Tidak ada kontrak gateway, upload wajib, refund otomatis atau migration yang disetujui melalui keputusan ini.

## Dampak dan koordinasi

Michael22–24 pemilik pembayaran; Farhan31–33 untuk penerimaan dan fulfillment, Gladys25–27 untuk biaya/total, Hafsya34–36 untuk stok. Satu jalur perhitungan tagihan dan verifikasi, ownership Vendor/Customer harus tetap diperiksa backend.

---

# DEC-019 — Lifecycle Order, Reservasi Stok dan Target Respons

**Status:** APPROVED
**Tanggal:** 30 November 2026
**Persetujuan:** Alil, PM SANTAP.

## Decision

Alur bisnis: Customer membuat pesanan → Vendor menerima/menolak → Customer membayar → Vendor memverifikasi → Vendor menyiapkan → Pickup/Delivery → Selesai. Cabang penolakan tidak dilanjutkan ke pembayaran/pemenuhan.

1. Stok direservasi/dikurangi **sekali saat pesanan berhasil dibuat**, sesuai integritas atomic DEC-011. Jangan mengurangi ulang saat diterima, dibayar, diverifikasi, disiapkan atau diserahkan.
2. Vendor dapat menolak pesanan sebelum pembayaran terverifikasi. Pesanan ditolak atau dibatalkan mengembalikan stok yang telah direservasi **tepat satu kali**, sesuai eligibility. Restock bukan izin mengaktifkan listing yang tidak layak.
3. Pesanan tidak boleh masuk tahap pemenuhan yang membutuhkan pembayaran sebelum Vendor memverifikasi pembayaran.
4. Target respons Vendor **30 menit**. Target pembayaran Customer setelah diterima Vendor **30 menit**. Jika melewati target, tandai untuk tindak lanjut; jangan menerapkan auto-cancel tanpa keputusan dan acceptance criteria tambahan.
5. Perhatikan kedaluwarsa makanan; pesanan baru untuk listing yang sudah expired tidak boleh dibuat.

## Hubungan dengan keputusan lama dan batasan

Memperjelas DEC-011: pengurangan dasar sudah ada di Sprint 1, sehingga PBI-34 berfokus pada verifikasi/integrasi. Ketentuan DEC-011 tentang Customer melihat order miliknya tidak boleh ditafsirkan melarang fungsi Vendor/Admin Sprint 2 yang disetujui; akses baru tetap dibatasi role, ownership Vendor dan cakupan monitoring Admin, bukan akses semua pengguna.

Urutan bisnis di atas bukan daftar nilai enum/database yang otomatis disetujui. Belum ada persetujuan pembatalan otomatis, refund otomatis, atau kebijakan pembatalan sesudah pembayaran terverifikasi. Target waktu adalah indikator tindak lanjut, bukan batas keras yang mengubah status sendiri.

## Detail yang masih memerlukan spesifikasi

**NEEDS SPECIFICATION / TEAM DECISION REQUIRED:** matriks state/actor/transisi, status payment vs fulfillment, awal pengukuran respons Vendor, timestamp dan zona waktu, perilaku batas tepat30 menit, penanganan expiry setelah order dibuat, eligibility restock tiap kondisi listing, hak Customer/Vendor membatalkan, pembatalan sesudah verifikasi dan penanganan pembayaran yang telanjur dikirim. Jangan mengarang aturan atau status untuk menutup detail tersebut.

Tetapkan satu pemilik transisi atomic cancellation/rejection dan efek stok, urutan locking serta mekanisme idempotensi. Implementasi bebas dari double-restock harus dibuktikan termasuk retry dan request simultan; pilihan teknis/schema memerlukan review bersama.

## Dampak dan koordinasi

Farhan31–33 lifecycle order, Michael22–24 pembayaran, Hafsya34–36 stok, Gladys25–27 metode penerimaan, Melita37–39 dan Alil40–42 histori/laporan. Hard dependency: pemenuhan berbayar memerlukan verifikasi24; restock36 terintegrasi memerlukan cancellation33. Pengembangan UI/fixture dapat berlangsung paralel sesuai [INTEGRATION_GUIDE.md](INTEGRATION_GUIDE.md).

---

# DEC-020 — Delivery Vendor dan Tarif per Kilometer

**Status:** APPROVED
**Tanggal:** 30 November 2026
**Persetujuan:** Alil, PM SANTAP.

## Decision

1. Delivery tersedia hanya jika Vendor mengaktifkan layanan dan mampu mengantarkan pesanan.
2. Vendor mengatur tarif per kilometer. Biaya delivery dihitung dari **jarak × tarif per kilometer**.
3. Vendor bertanggung jawab atas pengantaran di luar platform. SANTAP mencatat alamat, metode penerimaan, biaya dan status pesanan.
4. Tidak mengasumsikan API peta, pelacakan kurir atau integrasi logistik.

## Hubungan dan detail yang masih memerlukan spesifikasi

Melengkapi pilihan pickup baseline Sprint 1 dan DEC-018/019; tidak mengganti lifecycle order. **NEEDS SPECIFICATION / TEAM DECISION REQUIRED:** sumber dan cara menentukan/menyetujui jarak, validasi jarak dan tarif, presisi/pembulatan biaya, batas jangkauan/kemampuan Vendor, field/snapshot alamat-tarif-biaya dan perubahan sesudah submit. Nilai tarif, mekanisme jarak dan layanan eksternal belum disetujui; jangan mengarangnya atau memasang package/API.

## Dampak dan koordinasi

Gladys25–27 pemilik alur delivery/pickup; koordinasi Michael untuk total tagihan, Farhan untuk informasi/pemenuhan Vendor dan pemilik Vendor profile bila menambah konfigurasi usaha. Field atau migration shared harus direview; tidak ada perubahan `users`/`vendor_profiles` yang otomatis disahkan.

---

# DEC-021 — Target Validasi Admin dan Indikator Antrean

**Status:** APPROVED
**Tanggal:** 30 November 2026
**Persetujuan:** Alil, PM SANTAP.

## Decision

1. Target awal validasi Admin adalah **1 jam selama jam operasional yang disepakati**.
2. Antrean menampilkan waktu tunggu dan indikator keterlambatan.
3. Keterlambatan tidak otomatis menyetujui atau menolak pengajuan.
4. Kelayakan dan kedaluwarsa makanan tetap diperiksa saat Admin bertindak sesuai DEC-017; SLA tidak meniadakan guard approval.

## Hubungan dan detail yang masih memerlukan spesifikasi

Melengkapi DEC-013/017 tanpa mengubah status approval secara otomatis. **NEEDS SPECIFICATION / TEAM DECISION REQUIRED:** jadwal operasional, zona waktu, awal waktu tunggu, perhitungan di luar jam operasional/hari libur, waktu antrean resubmission dan batas indikator tepat1 jam. Jangan mengarang jadwal atau menganggap target1 jam berlaku nonstop24 jam.

## Dampak dan koordinasi

Gladys08 Improvement/07–09, Farhan13 untuk resubmission, Alil/Melita bila indikator dipakai pada dashboard/monitoring. Uji waktu tunggu/batas SLA setelah aturan perhitungan disepakati, serta expiry yang berubah selama menunggu.

---

# DEC-022 — Lifecycle Klaim Donasi dan Integritas Stok

**Status:** APPROVED
**Tanggal:** 30 November 2026
**Persetujuan:** Alil, PM SANTAP.

## Decision

1. Alur klaim bisnis: `claimed → picked_up → distributed`. Tahap berikutnya adalah kelanjutan klaim yang sama, bukan klaim baru.
2. Definisi klaim aktif harus konsisten di seluruh alur; jangan menganggap klaim yang sudah diambil atau disalurkan sebagai klaim baru. Pergantian status tidak boleh dipakai untuk melewati proteksi duplikat yang telah disetujui DEC-016.
3. Pengurangan dan pengembalian stok dilakukan tepat sekali untuk peristiwa yang memang berhak mengubah stok. Jangan mengurangi ulang saat pickup/distribusi atas porsi yang sudah dialokasikan pada klaim.
4. Lindungi request bersamaan dengan validasi, transaksi dan penguncian database yang sesuai. Jangan membuat mekanisme stok terpisah yang saling bertentangan.
5. Model alokasi porsi beberapa relawan tetap mengikuti DEC-016. Bukti request berurutan bukan bukti simultaneous concurrency MySQL.

## Konflik dan hubungan dengan keputusan lama

DEC-012 tetap **PROPOSED**; daftar status/kolom schema yang lebih luas di dalamnya tidak otomatis disahkan. Alur bisnis baru secara eksplisit berhenti pada distributed; jangan mengasumsikan harus menambahkan tahap completed dari usulan lama. Pemakaian status completed/cancelled existing dan migrasi kompatibilitas harus dipetakan sebelum implementasi lifecycle, tanpa mengubah histori.

Gap DEC-016 tentang duplikat yang hanya dicek pada claimed belum terselesaikan hanya dengan pencatatan ini. Invarian konsistensi telah disetujui, tetapi himpunan status yang dikategorikan aktif dan kebijakan klaim ulang tetap perlu spesifikasi. Perilaku existing re-claim setelah cancelled/completed bukan persetujuan bisnis baru. DEC-006 tetap PROPOSED; tidak ada gate organisasi/verifikasi baru.

## Detail yang masih memerlukan spesifikasi

**NEEDS SPECIFICATION / TEAM DECISION REQUIRED:** matriks status aktif/terminal dan duplikat/re-claim pada tiap tahap, actor transisi, kompatibilitas completed/cancelled existing, pembatalan klaim dan eligibility restock bila didukung, timestamp serta validasi bukti distribusi. Tentukan satu pemilik efek stok dan mekanisme idempotensi; jangan membuat boolean/kolom/migration tanpa review schema.

## Dampak dan koordinasi

Queen28–30 pemilik penyelesaian donasi, Melita17 Completion untuk klaim simultan, Hafsya35 sinkronisasi stok, Farhan monitoring listing, Melita39/Alil40–42 monitoring/laporan. Pengujian harus membedakan stok listing habis dari distribusi klaim selesai, memeriksa ownership, transisi berulang, duplikat dan request overlap.

---

# DEC-023 — Konsistensi Monitoring, Metrik dan Histori Transaksi

**Status:** APPROVED
**Tanggal:** 30 November 2026
**Persetujuan:** Alil, PM SANTAP.

## Decision

1. Dashboard, monitoring, filter dan ekspor menggunakan definisi status serta metrik yang sama.
2. Pesanan cancelled tidak dihitung sebagai transaksi berhasil.
3. Histori transaksi tidak boleh berubah hanya karena listing diperbarui. Tampilan dan laporan histori harus menjaga data transaksi historis, bukan menggantinya dengan data listing terbaru.

## Hubungan dan detail yang masih memerlukan spesifikasi

Melengkapi DEC-017/019/022 dan tidak menetapkan semua order non-cancelled otomatis berhasil. **NEEDS SPECIFICATION / TEAM DECISION REQUIRED:** status yang dihitung berhasil, unit hitung order/item/porsi/claim/listing, nilai order vs dana terverifikasi/pendapatan, perlakuan rejected/refund, tanggal acuan dan zona waktu, batas periode, format export serta cakupan data pribadi. Pemetaan metrik harus satu kontrak, bukan rumus berbeda tiap anggota.

Strategi snapshot/penyimpanan histori, field yang dipertahankan, sumber data transaksi legacy dan join yang mencegah penghitungan ganda perlu review teknis; jangan mengubah data lama atau menyetujui migration berdasarkan dokumen ini saja.

## Dampak dan koordinasi

Melita37–39 riwayat/monitoring, Alil40–42 dashboard/filter/export, Farhan lifecycle order, Queen lifecycle donasi, Michael pembayaran dan pemilik listing. Checkpoint memakai dataset bersama: cancelled tidak berhasil, banyak item/klaim tidak menggandakan hitungan, dan perubahan listing tidak mengubah histori/export transaksi terdahulu.

## Referensi pelaksanaan

Urutan hard dependency vs integration dependency dan checkpoint tiap owner ada pada [INTEGRATION_GUIDE.md](INTEGRATION_GUIDE.md); ownership/tanggal tetap pada [SPRINT2_PLAN.md](SPRINT2_PLAN.md). Persetujuan DEC-017–023 mencatat aturan bisnis, bukan klaim fitur telah diimplementasikan atau test PASS. Semua status/isi DEC-001–016 dipertahankan sebagai riwayat resmi; penjelasan hubungan/konflik di atas menjadi refinement yang harus dibaca bersama.

---

# DEC-024 — Opsi A untuk Klaim Aktif, Snapshot Histori dan Pemetaan Status

**Status:** APPROVED
**Tanggal:** 9 Desember 2026
**Persetujuan:** Melita, untuk pelaksanaan PBI-17 Completion dan PBI-37–39 berdasarkan instruksi tim.

## Decision

1. Klaim aktif untuk proteksi duplikat relawan pada listing yang sama mencakup `claimed`, `picked_up`, dan `distributed`. Status `completed` dan `cancelled` tidak aktif. Tidak ada klaim baru untuk melewati lifecycle klaim yang sama.
2. Histori transaksi menggunakan snapshot nullable yang diisi ketika transaksi dibuat. Data lama yang belum memiliki snapshot memakai fallback relasi hanya untuk kompatibilitas legacy; transaksi baru tidak bergantung pada perubahan live `food_listings` untuk nama, vendor, lokasi, atau jadwal pickup.
3. Snapshot order menyimpan nama vendor pada `orders` serta nama makanan, lokasi pickup, dan waktu pickup pada `order_items`. Snapshot klaim donasi menyimpan nama vendor, nama makanan, lokasi pickup, dan waktu pickup pada `donation_claims`.
4. Status database existing tidak diubah atau ditambah melalui keputusan ini. UI dan query menggunakan mapping terpusat yang mempertahankan status existing (`pending`, `confirmed`, `completed`, `cancelled` untuk order; `claimed`, `picked_up`, `distributed`, `completed`, `cancelled` untuk claim). `cancelled` tetap ditampilkan sebagai histori, tetapi tidak dihitung sebagai transaksi berhasil sesuai DEC-023.
5. Migration baru wajib backward-compatible dan tidak mengubah migration lama atau memodifikasi data historis secara massal.

## Dampak

PBI-17, PBI-37, PBI-38, PBI-39 dan Alil40–42; `DonationClaimController`, `OrderController`, model terkait, migration snapshot, view histori/monitoring, query status dan tests. Perubahan status aktif klaim harus diuji ulang pada alur pickup/distribusi Queen28–30 sebelum integrasi akhir.

## Batasan implementasi

Keputusan ini tidak mengesahkan payment gateway, perubahan role/authorization, auto-cancel, refund, restock baru, atau status order tambahan. Pemetaan metrik lintas dashboard/monitoring/export tetap harus menggunakan unit hitung yang sama ketika PBI-40–42 diimplementasikan.

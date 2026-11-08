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

# Template Keputusan Baru

## DEC- 012 — Food Submission Approval Transition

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
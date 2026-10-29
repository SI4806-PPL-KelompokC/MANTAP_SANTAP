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

# Template Keputusan Baru

## DEC-XXX — Nama Keputusan

**Status:** PROPOSED  
**Tanggal:** YYYY-MM-DD

### Masalah

...

### Opsi

1. ...
2. ...

### Rekomendasi

...

### Decision

Belum ditentukan.

### PBI Terdampak

...

### Shared Resource Terdampak

...

### Risiko

...
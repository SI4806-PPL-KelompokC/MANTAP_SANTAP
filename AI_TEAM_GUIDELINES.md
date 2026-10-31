# SANTAP — AI Team Development Guidelines

Dokumen ini adalah shared development contract untuk seluruh anggota tim dan AI coding assistant yang digunakan.

Semua AI assistant WAJIB membaca dokumen ini sebelum mengubah code.

---

## 1. Source of Truth

Gunakan sumber berikut dengan fungsi yang berbeda:

1. `FINAL PROPOSAL_SANTAP.pdf`  
   Requirement baseline awal proyek.

2. `AI_TEAM_GUIDELINES.md`  
   Aturan pengembangan dan kolaborasi seluruh tim.

3. `docs/TEAM_DECISIONS.md`  
   Refinement, klarifikasi, dan keputusan teknis/bisnis yang telah disetujui tim setelah proposal dibuat.

4. Current `main` branch  
   Implementasi teknis terbaru yang telah diterima dan di-merge.

5. Sprint Planning / Jira  
   Scope dan tracking pekerjaan.

6. Mockup  
   Referensi UI dan flow, bukan sumber requirement tertinggi jika bertentangan dengan keputusan tim.

Jika terjadi konflik:

- Proposal tetap menjadi baseline requirement.
- `TEAM_DECISIONS.md` boleh memperjelas atau merevisi baseline jika keputusan tersebut telah disetujui.
- Current `main` menunjukkan implementation state terbaru.
- AI tidak boleh diam-diam mengubah code agar kembali sama dengan proposal lama apabila refinement yang sah sudah tercatat.
- AI harus melaporkan konflik dan menjelaskan sumber mana yang sedang digunakan.

---

## 2. Sprint 1 Ownership

### Alil
PBI-01–03 — Profile & Master Data

### Michael
PBI-04–06 — Surplus Food Management

### Gladys
PBI-07–09 — Food Submission Validation

### Queen
PBI-10–12 — Special Discount

### Farhan
PBI-13–15 — Donation Management

### Melita
PBI-16–18 — Donation Claim

### Hafsya
PBI-19–21 — Special Discount Ordering

AI assistant TIDAK BOLEH mengimplementasikan PBI milik anggota lain kecuali secara eksplisit diminta.

---

## 3. Shared Foundation

Gunakan:

- Laravel session authentication
- one role per user
- roles:
  - `vendor`
  - `customer`
  - `relawan`
  - `admin`
- MySQL
- Blade
- Bootstrap 5
- Laravel Dusk
- Eloquent ORM

Admin tidak boleh tersedia pada public registration.

---

## 4. User Contract

Gunakan konvensi Laravel:

`users.id`

`users.name`

`users.email`

`users.password`

Tambahan shared field:

- `role`
- `phone_number`
- `address`

Jangan rename field ini tanpa team decision.

Role tidak boleh diubah melalui profile update biasa.

---

## 5. Database Conventions

- Primary key: `id`
- Foreign key: `<entity>_id`
- snake_case columns
- plural table names
- unsigned bigint FK jika menggunakan Laravel default IDs
- proper foreign keys dan indexes
- gunakan migration baru untuk perubahan schema
- jangan edit migration lama yang sudah dipakai anggota lain

Semua developer menggunakan MySQL.

Jangan commit `.env`.

---

## 6. Shared Domain Naming

### Food Listing

Satu sumber utama:

`food_listings`

Mechanism:

- `donation`
- `special_discount`

Approval status:

- `pending`
- `approved`
- `rejected`

Approval status HARUS terpisah dari availability/status transaksi.

---

## 7. Donations

Donation flow:

approved food listing  
→ donation available  
→ relawan claim  
→ claimed  
→ pickup  
→ distribution  
→ proof  
→ completed

Double claim harus dicegah secara server-side.

Claim harus atomic.

AI assistant tidak boleh membuat struktur claim baru yang bertentangan dengan schema yang telah disepakati tanpa team decision.

---

## 8. Special Discount / Orders

Order status harus terpisah dari payment status.

Customer tidak boleh membuat order di atas available stock.

Stock update harus atomic.

Gunakan decimal untuk monetary values, bukan float.

---

## 9. Authorization

UI hiding saja tidak cukup.

Semua protected action harus dicek di backend.

Gunakan:

- `auth` middleware
- role middleware / policy / gate
- ownership checks

Vendor hanya dapat mengubah listing miliknya.

Customer hanya dapat melihat/mengelola order miliknya.

Relawan hanya dapat mengelola claim miliknya.

Admin memiliki akses sesuai fungsi administrasi.

---

## 10. Shared Files

File berikut dianggap shared/high-conflict:

- `routes/web.php`
- `app/Models/User.php`
- migration `users`
- authentication controllers
- middleware
- shared Blade layout
- `package.json`
- `composer.json`
- lock files
- shared enums/status
- factories/seeders

Jika perubahan menyentuh file tersebut:

1. jelaskan dulu perubahan;
2. tandai sebagai shared change;
3. jangan melakukan refactor besar tanpa alasan;
4. minimalkan scope perubahan.

---

## 11. AI Coding Rules

Sebelum coding, AI harus:

1. inspect current branch;
2. inspect relevant files;
3. identify PBI owner;
4. identify dependencies;
5. list files yang akan diubah;
6. identify shared files yang terdampak;
7. membaca `docs/TEAM_DECISIONS.md`.

AI tidak boleh:

- rewrite architecture tanpa alasan;
- mengubah fitur anggota lain;
- menambah package tanpa menjelaskan;
- membuat schema berdasarkan asumsi;
- mengubah nama shared fields sepihak;
- melakukan `composer update` tanpa alasan;
- menghapus migration/data existing tanpa izin;
- menjalankan destructive command tanpa memberi tahu.

---

## 12. Implementation Style

Prefer:

- simple Laravel MVC
- Eloquent relationships
- Form Requests untuk validation
- Policies/Gates/middleware untuk authorization
- transactions untuk operasi atomic
- small focused controllers
- service class hanya jika business logic memang kompleks

Avoid unnecessary abstraction.

Ini proyek PPL, bukan enterprise platform.

---

## 13. Testing

Setiap PBI minimal memiliki:

- manual test steps
- relevant feature test
- Dusk test jika termasuk user-facing functional flow

Race condition seperti double claim dan overselling tidak cukup diuji hanya dari UI.

---

## 14. Before Commit

AI harus memberikan:

- files changed
- database impact
- dependency impact
- tests run
- known limitations

Developer kemudian menjalankan:

`git status`

`git diff`

`php artisan test`

dan test lain yang relevan.

---

## 15. Git Rules

Jangan coding di `main`.

Gunakan branch:

`namapendek_SPRINT1`

Commit berdasarkan cohesive change/PBI.

Contoh:

`Implement PBI-04 surplus food creation`

Jangan merge shared changes tanpa review.

---

## 16. Team Decision Required

AI harus berhenti dan meminta keputusan jika menyangkut:

- perubahan schema shared
- perubahan `users`
- role model
- shared status
- table ownership
- rename field/table
- package baru
- perubahan auth
- stock semantics
- donation claim semantics
- perubahan requirement proposal

Gunakan label:

`TEAM DECISION REQUIRED`

AI hanya boleh MENGUSULKAN keputusan.

AI TIDAK BOLEH menganggap proposal teknisnya otomatis disetujui.

Keputusan baru dianggap resmi jika sudah dicatat di `docs/TEAM_DECISIONS.md` dengan status `APPROVED`.

---

## 17. Volunteer Verification

Volunteer Verification adalah refinement requirement.

Untuk saat ini:

- boleh dianalisis;
- jangan diimplementasikan tanpa approval tim;
- jangan mengubah schema `users` atau donation claim untuk fitur ini secara sepihak.

---

## 18. Rule of Minimum Change

Jika satu PBI dapat diselesaikan dengan mengubah 4 file, jangan mengubah 15 file tanpa alasan jelas.

AI harus memilih perubahan paling kecil yang:

- memenuhi requirement;
- aman;
- maintainable;
- tidak merusak pekerjaan anggota lain.

---

## 19. Decision Log Rule

Jika AI menemukan kebutuhan keputusan lintas modul:

1. Jangan implementasikan keputusan tersebut.
2. Buat proposal dengan format:
   - masalah;
   - opsi;
   - rekomendasi;
   - PBI terdampak;
   - schema/file terdampak;
   - risiko.
3. Tunggu keputusan PM/tim.
4. Setelah disetujui, tambahkan keputusan ke `docs/TEAM_DECISIONS.md`.
5. Baru implementasikan.

AI pada branch lain wajib mengikuti keputusan `APPROVED` tersebut.
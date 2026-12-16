# PBI-13 Replacement — Revisi & Resubmission Listing Ditolak

Owner: Farhan (PBI-13 Replacement — Pengelolaan Makanan Surplus / Donasi)  
Sprint: 2 (menggantikan/melengkapi kelanjutan PBI-13 Sprint 1)  
Acuan Resmi: `DEC-005`, `DEC-010`, `DEC-013`, `DEC-017`  
Koordinasi: Michael (PBI-04/05), Gladys (PBI-08/09)

---

## 1. Scope & Alur

- **Actor:** Pengguna dengan role `vendor` (pemilik `food_listings.user_id`).
- **Alur Bisnis:** `Admin reject → Vendor revisi → Vendor resubmit → approval_status kembali pending → Admin validasi ulang`.
- **Endpoints Khusus PBI-13 (terpisah dari `edit`/`update` `pending` milik Michael PBI-05):**
  - `GET /food-listings/{foodListing}/revise` (`food-listings.revise`): Menampilkan catatan penolakan Admin, riwayat keputusan kronologis, dan form revisi prefilled.
  - `PUT /food-listings/{foodListing}/resubmit` (`food-listings.resubmit`): Memvalidasi data perbaikan, menyimpan pembaruan pada `food_listings` dengan `id` yang sama, mengembalikan `approval_status` menjadi `'pending'` (`status = 'pending'`), serta mencatat histori keputusan dalam satu `DB::transaction()`.

### Aturan Bisnis & Validasi

1. **Kelayakan Revisi (`rejected` saja):**
   - Hanya listing berstatus `approval_status === 'rejected'` dan `status === 'pending'` yang dapat direvisi & diajukan ulang.
   - Listing berstatus `pending`, `approved`, `cancelled`, atau sudah melewati batas waktu konsumsi (`expiry_date < hari ini` atau `expiry_date === hari ini && pickup_time_end < waktu sekarang`) ditolak.
   - Revisi listing yang sudah `approved` berada di luar scope PBI-13.
2. **Ownership & Role:**
   - Middleware `auth` + `role:vendor` dan pemeriksaan `foodListing.user_id === auth()->id()` (`403` untuk Vendor lain/non-vendor).
3. **Pelestarian Data & Mekanisme:**
   - Resubmission menggunakan baris `food_listings` yang sama (`id` tidak berubah), memperbarui `available_quantity = initial_quantity`, dan mengunci `mechanism` (`donation` tidak menerima `price`, `special_discount` wajib `price >= 0`).
   - Catatan penolakan lama (`food_listings.revision_notes`) tidak dihapus/ditimpa saat resubmit.

---

## 2. Skema Histori Keputusan (`food_listing_decision_histories`)

- **Migrasi:** `database/migrations/2026_12_09_000000_create_food_listing_decision_histories_table.php`
- **Kolom:** `id`, `food_listing_id` (`restrictOnDelete()` agar histori tidak ikut terhapus apabila listing dihapus), `actor_id` (`nullOnDelete()`), `action` (`rejected` | `resubmitted` | `approved`), `approval_status_from`, `approval_status_to`, `notes`, `timestamps()` (`created_at` untuk urutan kronologis), dan index `['food_listing_id', 'created_at', 'id']`.
- **Integrasi Pencatatan (PBI-13):**
  - `VendorFoodRevisionController::resubmit()` mencatat aksi `resubmitted` (dan fallback snapshot `rejected` hanya jika belum tercatat sebelumnya) dalam satu `DB::transaction()`.
  - `App\Http\Controllers\Admin\FoodSubmissionValidationController` (`approve()` dan `reject()`) mencatat aksi `approved` dan `rejected` dalam `DB::transaction()` yang sama dengan perubahan status `food_listings`, tanpa mengubah validasi/eligibility/authorization PBI-08/09.

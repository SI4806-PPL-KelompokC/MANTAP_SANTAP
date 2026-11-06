# PBI-05 — Mengubah Informasi Makanan Surplus

**Owner:** Michael William Setiawan Wee (102022400122)  
**Sprint:** 1  
**Refinement:** Approved DEC-005, DEC-010. Tidak ada keputusan baru yang dianggap APPROVED.

## 1. Scope & Flow (Versi Aman)

- **Actor:** `vendor` (`auth`, `role:vendor`) pada listing miliknya sendiri.
- **Endpoint:**
  - `GET /food-listings` (`food-listings.index`): daftar listing milik vendor.
  - `GET /food-listings/{foodListing}/edit` (`food-listings.edit`): halaman untuk mengubah informasi listing.
  - `PUT /food-listings/{foodListing}` (`food-listings.update`): menyimpan perubahan informasi listing.

### Aturan

1. **Ownership** dicek di backend: listing milik vendor lain menghasilkan HTTP 403.
2. Hanya listing dengan `approval_status = pending` dan `status = pending` yang dapat diubah. Selain itu, pengguna diarahkan kembali dengan pesan error. Status diperiksa ulang di dalam database transaction menggunakan `lockForUpdate()`.
3. Field `mechanism`, `approval_status`, `status`, dan `user_id` tidak dapat diubah melalui request.
4. Karena listing belum pernah aktif, `initial_quantity` dan `available_quantity` disamakan.
5. `price` wajib untuk mekanisme `special_discount` dan dilarang untuk mekanisme donasi. Validasi lainnya mengikuti PBI-04.
6. Foto baru menggantikan foto lama; file lama dihapus setelah penyimpanan berhasil.

## 2. Batasan Implementasi

Implementasi PBI-05 mengikuti scope dan aturan bisnis yang telah ditetapkan dalam dokumen requirement serta keputusan tim yang berstatus APPROVED.

PBI-05 tidak mencakup perubahan fitur atau perilaku di luar scope yang telah disetujui.

## 3. Dampak

- **File baru:**
  - `app/Http/Requests/UpdateFoodListingRequest.php`
  - `resources/views/food_listings/index.blade.php`
  - `resources/views/food_listings/edit.blade.php`
  - `tests/Feature/FoodListingUpdateTest.php`
  - `docs/PBI-05.md`
- **File Michael:** `app/Http/Controllers/FoodListingController.php` (method `index`, `edit`, dan `update`).
- **Shared (append-only):**
  - `routes/web.php` (3 route di grup `food-listings`).
  - `resources/views/layouts/app.blade.php` (tautan navigasi "Makanan Saya").
- **Database:** tidak ada migration atau perubahan schema.
- **Dependensi:** tidak ada dependensi tambahan selain PBI 04.

## 4. Pengujian

**Automated testing:**

```bash
php artisan test --filter=FoodListingUpdateTest
php artisan test
```

**Manual testing:**

1. Login sebagai vendor.
2. Buka menu **Makanan Saya**.
3. Pilih listing yang masih berstatus pending.
4. Pilih **Ubah**, lakukan perubahan informasi, lalu simpan.
5. Pastikan perubahan berhasil disimpan.
6. Coba akses listing milik vendor lain melalui URL secara langsung; sistem harus menolak akses dengan HTTP 403.
7. Coba mengubah listing yang sudah diproses; sistem harus menolak perubahan dan menampilkan pesan error.

## 5. Suggested Commit

`Implement PBI-05 vendor edit surplus food listing`

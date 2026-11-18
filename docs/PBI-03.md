# PBI-03 — Melengkapi Informasi Profil Sesuai Peran

Owner Alil. Sprint 1. Requirement FR-02, UC-02 dan PBI-03. Kontrak resmi DEC-001–004, DEC-008–010, DEC-014 dan DEC-015.

## Keputusan dan audit

Pada 17 November 2026, branch Alil_SPRINT1 bersih sebelum implementasi dan sejajar dengan ref origin/main lokal. Audit seluruh nomor menemukan dua DEC-012. Kontrak donation_claims mempertahankan DEC-012 dengan status PROPOSED. Food Submission Approval Transition menggunakan DEC-013 dengan status APPROVED dan isi yang dipertahankan. Referensi schema klaim dalam PBI-16/PBI-17 disesuaikan ke DEC-012 PROPOSED. DEC-011 tetap menjadi kontrak order dan stok.

Approval Alil untuk PBI-03 dicatat sebagai DEC-014 Profile Completeness dan DEC-015 Vendor Profile.

## Completeness rules

| Role | Field untuk profil lengkap |
| --- | --- |
| Vendor | name, email, phone_number, vendor_name, vendor_address |
| Customer | name, email, phone_number |
| Relawan | name, email, phone_number |
| Admin | name, email |

Role harus salah satu vendor/customer/relawan/admin. users.address tetap opsional. Nilai null, string kosong dan whitespace dihitung sebagai belum diisi. User::missingProfileFields() menghasilkan field yang kurang, dan User::isProfileComplete() menghitung hasilnya dari atribut pengguna serta relasi Vendor Profile. Status dihitung saat dibaca. Field wajib yang dikosongkan melalui PBI-02 mengembalikan status menjadi belum lengkap.

## Flow dan UI

GET /profile dan GET /profile/edit menampilkan badge kelengkapan serta daftar data yang masih diperlukan. Tombol Lengkapi profil membuka form edit existing. Vendor melihat tambahan Nama usaha dan Alamat usaha. Vendor lama tanpa row profil usaha ditampilkan sebagai belum lengkap dan dapat mengisi form yang sama.

PATCH /profile tetap menjadi endpoint penyimpanan. Pengisian sebagian diperbolehkan agar PBI-02 tetap dapat menyimpan dan mengosongkan field opsional. Status Profil lengkap baru muncul setelah seluruh field sesuai role terisi. Nama tetap required pada update. Telepon tetap nullable dan maksimal 30 karakter. Nama usaha nullable maksimal 255 karakter, alamat usaha nullable maksimal 2000 karakter, mengikuti batas form profil yang tersedia. Input tidak valid menampilkan error server dan mempertahankan input lama yang aman.

UI memakai layouts.app, Bootstrap dan token warna existing. Partial profile._completeness dipakai ulang pada halaman lihat/edit.

## Database dan deployment

Migration baru 2026_11_17_000000_create_vendor_profiles_table menambahkan tabel dengan id, user_id unique FK ke users.id, vendor_name nullable, vendor_address nullable dan timestamps. FK menggunakan cascade delete. User memiliki relasi hasOne VendorProfile dan VendorProfile memiliki belongsTo User.

Jalankan `php artisan migrate` pada environment development/deployment sebelum membuka halaman profil Vendor. Migration menambahkan tabel dan tidak melakukan backfill, reset atau perubahan tabel users. Record Vendor Profile dibuat ketika pengguna Vendor mengirim field usaha. Membaca profil atau mengubah field dasar saja tidak membuat row usaha.

Rollback migration akan menghapus tabel beserta data profil usaha, sehingga perlu review data sebelum menjalankannya. Tidak ada rollback atau migrate:fresh yang dijalankan dalam pekerjaan ini.

## Authorization, transaksi dan integrasi

Seluruh endpoint memakai auth middleware existing. Target update selalu akun dari session. Data usaha hanya diterima untuk Vendor. Role lain yang mengirim data usaha nonkosong ditolak melalui validation. user_id, id, role, email, password dan field lain di luar whitelist tidak dapat mengubah ownership atau akun melalui request profil.

Penyimpanan mengunci row pengguna dengan lockForUpdate di dalam database transaction. Update akun dan profil usaha menjadi satu operasi atomic. Unique user_id di database memastikan paling banyak satu Vendor Profile, termasuk saat request berulang. Kegagalan penyimpanan profil usaha membatalkan perubahan akun. Objek pengguna pada session request disegarkan setelah transaksi berhasil agar tampilan berikutnya memakai nilai terbaru.

Kelengkapan hanya digunakan pada halaman profil. Authentication, role permissions dan akses modul lain tetap mengikuti kontrak masing-masing. Data usaha berada pada vendor_profiles. users.address tetap alamat pribadi, sedangkan lokasi pickup tetap milik listing.

## Perubahan file

- User, VendorProfile dan migration baru.
- ProfileController dan UpdateProfileRequest untuk penyimpanan akun/profil usaha.
- profile/show.blade.php, profile/edit.blade.php dan partial _completeness.blade.php.
- Feature/Browser ProfileCompletenessTest.
- TEAM_DECISIONS.md serta referensi terkait di PBI-16.md/PBI-17.md.

## Pengujian aktual

Baseline PHPUnit dengan GD bawaan aktif khusus proses test lulus 142 test dan 735 assertions. Setelah implementasi suite lengkap lulus 166 test dan 870 assertions. Regresi profil PBI-01/02 dan PBI-03 lulus 61 test dan 413 assertions.

Feature tests mencakup matriks semua role, role invalid, field wajib kosong, Vendor lama tanpa profil usaha, update berulang, pengosongan field, larangan data usaha untuk non-Vendor, manipulasi pemilik/role/email, validasi panjang/tipe, rollback dan unique constraint.

Dusk terarah PBI-02/PBI-03 lulus 7 test dan 41 assertions dengan Chrome/ChromeDriver 157 dan MySQL 8.4.3 pada instance sementara yang terisolasi. Database test dimigrasikan dengan migrate biasa. Database development tidak dimigrasikan. .env utama diverifikasi melalui hash dan tetap identik. Proses, konfigurasi dan data test sementara telah dibersihkan.

Perintah utama untuk pengujian ulang:

```powershell
php artisan test --filter=Profile
php -d extension=gd vendor/phpunit/phpunit/phpunit
php artisan dusk --without-tty --filter='Profile(Update|Completeness)Test'
```

Setup Dusk mengikuti UI_TESTING_FOUNDATION.md dan database santap_dusk khusus. ChromeDriver harus sesuai versi Chrome aktual. GD diperlukan untuk test upload foto pada suite existing.

## Manual testing

1. Jalankan migration biasa dan siapkan frontend sesuai panduan foundation. Login sebagai Vendor lama yang belum punya data usaha.
2. Buka Profil saya. Periksa status belum lengkap dan daftar field yang kurang, kemudian pilih Lengkapi profil.
3. Isi telepon, nama usaha dan alamat usaha. Simpan dan periksa status lengkap serta detail usaha pada halaman profil.
4. Ubah nama usaha beberapa kali. Periksa hanya ada satu row vendor_profiles untuk akun tersebut.
5. Kosongkan alamat usaha atau telepon. Simpan dan periksa status kembali belum lengkap.
6. Sebagai Customer/Relawan, lengkapi telepon dan periksa status lengkap walaupun alamat pribadi kosong. Sebagai Admin, nama dan email cukup.
7. Coba input array/terlalu panjang melalui request. Periksa pesan validation serta data yang tersimpan.
8. Sebagai non-Vendor, kirim vendor_name/vendor_address melalui request. Periksa penolakan validation.
9. Coba id/user_id akun lain serta role/email melalui request Vendor. Pastikan ownership dan identitas akun tetap sesuai session.
10. Logout dan buka profil/edit langsung. Authentication harus diminta. Periksa juga tampilan mobile dan navigasi existing setelah login.

## Risiko integrasi dan batasan

Migration harus diterapkan sebelum view Vendor atau completeness dipakai. Batas panjang field usaha adalah keputusan implementasi form yang mengikuti konvensi PBI-02. Pengujian unik dilakukan di database dan flow browser di MySQL, sedangkan stress test multi-request simultan belum dijalankan.

Volunteer Verification tetap mengikuti DEC-006 PROPOSED. Status lengkap menyatakan kelengkapan data profil.

## Commit yang disarankan

`Implement PBI-03 role-based profile completeness and vendor profile`

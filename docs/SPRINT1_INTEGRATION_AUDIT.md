# Audit dan Perbaikan Integrasi Sprint 1 — 18 November 2026

Branch: Alil_SPRINT1. Working tree bersih sebelum pekerjaan. Scope: diagnosis pengajuan Admin, navigasi dan UI kecil, tanpa perubahan kontrak, schema, authentication atau business logic controller. Tidak ada commit/push/merge atau migration development.

## Diagnosis pengajuan Admin

PM mengonfirmasi halaman yang diperiksa adalah /dashboard. Dashboard hanya menampilkan pesan login dan tidak menyediakan entry point validasi; navbar juga belum memiliki menu Admin. Ini masalah discoverability/navigasi, bukan bukti query pengajuan gagal.

Inspeksi read-only konfigurasi efektif menunjukkan APP_ENV local, MySQL santap_dev, configuration tidak cached. SELECT menemukan satu akun Admin, satu Vendor dan satu listing donation dengan approval_status pending dan status pending. Query Admin berdasarkan approval_status pending menemukan satu baris. Data development tidak diubah.

Penelusuran: FoodListingController::store dan SpecialDiscountController::store menggunakan FoodListing pada koneksi default yang sama, owner dari session, initial/available quantity sama dan status awal pending/pending sesuai DEC-010. Admin route dilindungi auth + role:admin. Controller mengambil semua pending dari semua Vendor tanpa filter mekanisme/owner; Blade mengiterasi foodListings yang diterima. Tidak ditemukan kesalahan pengiriman variabel, filter tersembunyi atau penyimpanan terpisah pada alur tersebut.

Perbaikan: tautan Validasi Pengajuan khusus Admin pada navbar dan tombol Lihat pengajuan makanan pada dashboard. Tujuan tetap route existing /admin/food-submissions. Query, controller, route dan middleware tidak diubah. Tidak menambah count/query dashboard atau mengubah redirect login.

## Dua jalur Special Discount

| Aspek | Tambah Makanan | Kelola Diskon -> Buat Penawaran |
| --- | --- | --- |
| POST | /food-listings | /vendor/special-discounts |
| Controller | FoodListingController::store | SpecialDiscountController::store |
| Mekanisme | Dipilih; special_discount atau donation | Selalu special_discount |
| Penyimpanan | food_listings | food_listings |
| Owner/status awal | Session Vendor, pending/pending | Session Vendor, pending/pending |
| Harga/persen/stok | Discount: harga wajib >=0, persen opsional 1–100, stok awal >=1 | Sama |
| Data umum | Nama255, kategori100, lokasi500, jadwal H:i/end sesudah start, expiry>=today, foto opsional image<=2048KB | Sama |
| Setelah sukses | Dashboard | Daftar Kelola Diskon |

Kedua jalur membuat jenis record yang sama; keduanya tidak otomatis menulis dua record untuk satu submit. Submit ulang di dua form memang membuat dua penawaran baru. Ada duplikasi mapping fields/validasi yang berisiko drift, tetapi penyatuan controller/route ditunda. Tambahkan penjelasan kecil di Kelola Diskon bahwa makanan special_discount dari Tambah Makanan juga muncul di daftar ini. Tidak ada route dihapus, redirect diganti atau mekanisme baru.

Perbedaan kebijakan edit existing tetap ada: PBI-05 mengizinkan edit pending/pending, sedangkan PBI-11 mempunyai aturan pengelolaan special discount sendiri. Ini tidak disatukan diam-diam karena memengaruhi modul Michael dan Queen.

## Perbaikan visual minimal

1. Tombol Buat Penawaran Diskon semula memuat SVG plus dan teks + sekaligus. SVG plus dihapus, satu tanda + pada teks dipertahankan. Target dan dusk selector tidak berubah.
2. Halaman Admin menampilkan flash success/error sendiri padahal layouts.app sudah menampilkannya. Blok duplikat di halaman Admin dihapus; shared layout tetap menampilkan pesan sekali.
3. Tidak ada redesign CSS, perubahan warna, package atau component baru. UI sederhana bukan otomatis bug fungsional; polish menyeluruh ditunda setelah stabilitas integrasi.

## Vendor Verification — TEAM DECISION REQUIRED

Kondisi existing: public registration menerima vendor/customer/relawan; form listing memakai auth dan role vendor. Tidak ada pemeriksaan kredibilitas usaha, dokumen usaha, atau verification gate. Perilaku ini konsisten dengan authorization existing; bukan bug yang boleh diubah sepihak.

Bedakan:
- PBI-03 completeness: menghitung apakah field identitas/kontak/usaha terisi. DEC-014 menyatakan tanpa global completion gate. Data terisi bukan bukti usaha sah.
- Verifikasi usaha: menilai kredibilitas/kepemilikan usaha; belum ada keputusan APPROVED untuk mekanisme ini.
- PBI-07–09: Admin memvalidasi pengajuan makanan sebelum publikasi. Itu tidak otomatis memverifikasi Vendor.

Risiko: pihak tak terpercaya dapat mengaku Vendor dan mengirim pengajuan spam atau informasi palsu. Approval makanan membantu moderasi publikasi, tetapi tidak membuktikan legalitas/kredibilitas usaha. Pembatasan registrasi existing bukan pengganti verifikasi.

Opsi PM: (A) mempertahankan kontrak existing selama penutupan Sprint 1 dan menyiapkan refinement verifikasi terpisah; (B) menyetujui verifikasi Vendor dengan bukti, reviewer, status dan hak akses yang eksplisit sebelum implementasi. Rekomendasi menjelang deadline: A, tanpa mengklaim Vendor sudah terverifikasi. Jika B dipilih, buat keputusan resmi baru setelah menentukan batasan bisnis.

PBI terdampak: 01–03,04–06,07–09,10–15 dan akses downstream16–21. Resource yang mungkin terdampak setelah approval: authentication/registration, User/vendor profile, middleware/authorization, schema verifikasi yang belum dirancang, UI Admin/Vendor dan tests. Tidak ada field/tabel verification atau gate dibuat dalam pekerjaan ini; TEAM_DECISIONS.md tidak diubah.

## Verifikasi aktual

Regresi baru: tests/Feature/Admin/VendorSubmissionIntegrationTest.php, 10 kasus termasuk data provider.
- Sebelum perbaikan: 7 lulus, 3 gagal (entry point Admin, flash ganda, plus ganda).
- Sesudah perbaikan: 10 lulus, 59 assertions.
- Suite penuh: 204 lulus, 1054 assertions.
- Pint untuk file test baru lulus; git diff --check bersih.

Test memproses POST Vendor nyata untuk general donation, general discount dan dedicated discount, memeriksa owner/status/stok/harga, lalu berganti Admin dan memastikan record diterima controller serta tampil pada Blade. Memeriksa pending lintas Vendor, exclusion approved/rejected, entry point khusus Admin, pesan sekali dan tombol diskon.

Pengujian memakai phpunit.xml dengan APP_ENV testing, DB_CONNECTION sqlite, DB_DATABASE :memory:, DB_URL kosong. GD diaktifkan hanya proses test karena beberapa test gambar existing memerlukannya. RefreshDatabase hanya memengaruhi SQLite in-memory. Tidak menjalankan Dusk atau uji visual browser; hasil di atas adalah PHPUnit Feature/regresi, bukan browser acceptance.

Perintah yang dijalankan di proses PowerShell testing terpisah:

~~~powershell
$env:APP_ENV='testing'
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:DB_URL=''
php -d extension=gd vendor/phpunit/phpunit/phpunit -c phpunit.xml tests/Feature/Admin/VendorSubmissionIntegrationTest.php --no-progress
php -d extension=gd vendor/phpunit/phpunit/phpunit -c phpunit.xml --no-progress
~~~

Jangan memakai env proses ini untuk server development. Tidak mengubah .env utama dan tidak mereset/memigrasikan database development.

## Manual retest setelah perubahan

1. Refresh /dashboard sebagai Admin; pilih Lihat pengajuan makanan atau menu Validasi Pengajuan. Listing pending existing harus tampil di /admin/food-submissions.
2. Dengan session/browser berbeda, Vendor membuat donation dan special_discount; pastikan flash sukses, kemudian refresh antrean Admin.
3. Buat discount dari Kelola Diskon; periksa record yang sama terlihat di Makanan Saya/Kelola Diskon dan antrean Admin. Dua form tetap berarti dua cara membuat listing, bukan dua jenis tabel.
4. Periksa hanya satu tanda +, dan setelah approval/rejection pesan success/error muncul sekali.
5. Sebagai Vendor/Customer/Relawan, menu Admin tidak muncul; direct URL tetap ditolak server.
6. Periksa navbar mobile; tidak ada perubahan breakpoint atau CSS pada patch ini. Tidak perlu restart database atau migration.

## Batasan dan risiko integrasi

Perubahan layout/dashboard shared sangat kecil dan role-scoped. Views Admin milik Gladys dan discount milik Queen disentuh hanya untuk navigasi/presentasi; perubahan ini perlu mereka review saat integrasi. Controllers/status/stock/auth tetap sama.

Ditunda: verifikasi Vendor, penyatuan jalur/aturan edit discount, redesign UI, cancellation-vs-approval dan transaksi existing, timezone UTC vs label WIB, serta pembuktian concurrency MySQL. Patch tidak mengesahkan atau memperbaiki risiko bisnis tersebut. Jika halaman validasi langsung masih kosong di browser sesudah patch, periksa URL/host/port dan instance server: database CLI/read-only dan Feature tests bukan bukti bahwa browser lain memakai instance identik.

Commit yang disarankan: Fix admin validation navigation and Sprint 1 UI regressions.

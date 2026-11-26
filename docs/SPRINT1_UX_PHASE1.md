# Sprint 1 UX & Integration Improvements — Phase 1

Tanggal: 18 November 2026. Branch: Alil_SPRINT1.

## Scope dan kondisi awal

Working tree sudah berisi perbaikan navigasi/flash Admin dan tombol diskon dari task sebelumnya, dokumen SPRINT1_INTEGRATION_AUDIT.md, serta VendorSubmissionIntegrationTest. Semua dipertahankan. Tidak melakukan checkout, commit, merge, push atau rebase.

Scope Phase 1: navigasi/dashboard Admin dan Vendor, bukti review pengajuan, daftar listing milik Vendor, dan akun dropdown shared. Tidak ada perubahan schema, DEC, business logic transaksi, verifikasi Vendor, dependency atau redesign Customer/Relawan.

## Perubahan

- DashboardController baru membaca ringkasan berdasarkan session. Admin melihat jumlah dan lima pengajuan pending terbaru lintas Vendor. Vendor melihat total, pending approval, status aktif dan rejected serta lima listing terbaru miliknya. Angka tidak mengubah status dan bukan transaksi/analitik baru. Customer/Relawan tetap memakai konten dashboard existing tanpa ringkasan lintas user.
- GET /dashboard tetap bernama dashboard dan memakai auth; implementasi Route::view menjadi controller read-only. Login/logout/redirect dan role contract tetap sama.
- Navbar Vendor: Dashboard, Makanan Saya, Tambah Makanan, lalu dropdown username. Profil Saya dan POST Keluar berada di dropdown; badge role dipindahkan dari navbar ke konteks dashboard/profil. Admin memiliki Dashboard dan Validasi Pengajuan. Customer/Relawan tetap memiliki tautan fitur existing; hanya kontrol akun shared yang memakai dropdown.
- Makanan Saya memuat kedua mekanisme, thumbnail/fallback dan filter mechanism/status/approval_status tervalidasi. Semua query dimulai dari user_id session; parameter user_id tidak mengubah scope. Pagination mempertahankan query. Empty result menjelaskan filter.
- Edit pending, pembatalan/modal dan revision notes dipertahankan. Special discount non-completed yang sudah melewati form pending mempunyai tautan edit ke backend Queen; cancelled discount dapat diaktifkan melalui toggle-status existing. Aturan edit/cancel/reactivate tidak disatukan atau diubah. Completed tetap tanpa aksi. Seluruh vendor.special-discounts.* routes/controller/form tetap berfungsi, tetapi bukan entry point navbar utama.
- Admin eager-load user.vendorProfile dan menampilkan nama akun, email, telepon, nama/alamat usaha serta foto pengajuan. Tidak menampilkan alamat pribadi, password atau remember_token. Missing user/profile/field menggunakan fallback. Usaha terisi tidak diberi label verified; ada penjelasan bahwa data bukan bukti legalitas.
- Partial thumbnail memakai disk public existing, file path food-listings, pemeriksaan keberadaan file, serta fallback saat file null/hilang atau gambar gagal dimuat browser. Tidak ada package/CSS framework baru.
- Approve/reject/revision notes dan auth+role:admin tetap server-side existing.

## File Phase 1

Baru:
- app/Http/Controllers/DashboardController.php
- resources/views/shared/food-thumbnail.blade.php
- tests/Feature/SprintOneUxTest.php
- docs/SPRINT1_UX_PHASE1.md

Diubah:
- routes/auth.php (binding dashboard saja)
- app/Http/Controllers/FoodListingController.php (query index/filter saja; format Pint minor)
- app/Http/Controllers/Admin/FoodSubmissionValidationController.php (eager loading; format Pint minor)
- resources/views/layouts/app.blade.php
- resources/views/auth/dashboard.blade.php
- resources/views/food_listings/index.blade.php
- resources/views/admin/food-submissions/index.blade.php
- tests/Browser/AuthenticationSmokeTest.php
- tests/Browser/ProfileTest.php

Perubahan file vendor/special_discounts/index, dokumen audit dan regression test task sebelumnya tetap ada di working tree; bukan dihapus atau ditulis ulang oleh Phase 1.

## Pengujian aktual

- SprintOneUxTest: 24 test, 113 assertions lulus.
- Suite PHPUnit lengkap setelah format: 228 test, 1167 assertions lulus.
- npm run build lulus (Bootstrap/Vite assets).
- Pint untuk PHP terkait dan git diff --check lulus.

PHPUnit dijalankan dengan APP_ENV testing, DB_CONNECTION sqlite, DB_DATABASE :memory:, DB_URL kosong. GD diaktifkan hanya pada proses test. Migration fixture RefreshDatabase hanya mengenai SQLite in-memory; tidak memigrasikan/reset santap_dev atau database development lain. Tidak mengubah .env.

Cakupan: dashboard scope/empty states, role navbar/dropdown markup, ownership/filter/pagination/invalid input, kedua mekanisme, route Queen tetap terdaftar, aksi/revision notes, thumbnail/file hilang, data usaha escaped, field sensitif tidak tampil, pembatasan Admin serta approve/reject dan stok tetap. VendorSubmissionIntegrationTest existing tetap membuktikan kedua jalur create dan pending queue.

Browser tests existing disesuaikan agar membuka dropdown sebelum Profil/Keluar. Dusk belum dieksekusi pada pekerjaan ini; tidak ada klaim browser acceptance atau verifikasi pixel/layout selesai. Build/Feature tests bukan pengganti klik nyata mobile.

## Manual browser testing yang masih diperlukan

1. Sebagai Admin, buka Dashboard dan Validasi Pengajuan. Bandingkan hitungan pending dengan antrean; periksa foto aktual, usaha/kontak, dan fallback tanpa profil/foto. Coba approve dan reject dengan revision notes, lalu pastikan pesan sekali dan pending berkurang setelah refresh.
2. Sebagai Vendor, pastikan menu hanya Dashboard, Makanan Saya, Tambah Makanan dan username. Buka dropdown, Profil Saya, dan logout. Uji dengan nama panjang dan keyboard.
3. Buat donation dan special discount melalui Tambah Makanan. Periksa owner, pending/pending, jumlah dan harga; kedua mekanisme muncul di Makanan Saya. Uji filter gabungan, empty state, reset dan pagination.
4. Periksa edit pending, edit diskon melalui endpoint existing, pembatalan/modal dan reaktivasi diskon cancelled. Catatan revisi tetap terlihat. Direct URL Queen seperti /vendor/special-discounts dan /vendor/special-discounts/create harus tetap berfungsi.
5. Login Vendor lain; dashboard/daftar tidak menampilkan listing sebelumnya. Non-Admin tetap 403 pada antrean Admin.
6. Uji navbar collapse pada 390/500px, dropdown tidak terpotong, logout POST bekerja, tabel scroll di container, foto/placeholder dan form reject tidak menyebabkan overflow halaman. Periksa juga 1440px.
7. Customer/Relawan tetap mempunyai menu fitur dan kontrol akun, tanpa perubahan desain halamannya.

## Risiko integrasi dan batasan

Shared layout dan route dashboard perlu direview tim; caller masih menggunakan route name/method/auth yang sama. Test browser custom lain yang mengeklik Profil/Keluar langsung perlu membuka dropdown dahulu. Query counter menambah beban baca sederhana; tidak ada cache atau count tersimpan. Antrean Admin masih mengikuti approval_status pending existing, termasuk perilaku cancellation-vs-approval yang belum diubah.

Foto memerlukan public/storage dan file public disk yang benar. Jika symlink/HTTP file gagal, browser memakai fallback; view tests hanya membuktikan render, bukan akses HTTP foto pada mesin tiap developer.

Pemisahan kebijakan edit PBI-05/PBI-11 dan toggle-status tetap existing; patch ini bukan keputusan baru mengenai pembatalan final atau stok/transaksi yang sudah berjalan. Vendor Verification, timezone UTC/WIB, concurrency dan visual overhaul tetap di luar scope. Tidak ada TEAM DECISION REQUIRED baru untuk perubahan presentasi/read-only ini; bila tim ingin mengubah kontrak bisnis tersebut, keputusan terpisah tetap diperlukan.

Commit yang disarankan untuk Phase 1: Improve Admin and Vendor dashboards and listing navigation.

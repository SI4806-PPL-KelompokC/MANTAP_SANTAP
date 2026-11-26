# Final UI Upgrade — Sprint 1

Tanggal: 18 November 2026. Branch: `Alil_SPRINT1`. Base HEAD: `571ecebdb364df5994e36457286d9f3dd42434c4`; working tree mengandung perubahan lokal yang belum di-commit.

## Cakupan dan desain

Polish incremental Bootstrap 5 + Blade, tanpa dependency baru. Warna existing dipertahankan: primary #07875F, dark #06694D, mint #E8F7F1, background #F8F9F8, surface #FFFFFF, text #202522, secondary #6B746F, border #E4E9E6, accent #C87500. CSS bersama menyediakan hierarchy, spacing, card ringan, tombol/form konsisten, focus outline, tabel scrollable, modal mobile, gambar/fallback, serta reduced-motion. Navbar menggunakan breakpoint 992px dan menu akun dengan Profil/Keluar. Link hanya menggunakan route existing.

### Phase A — Shared, dashboard, auth, profil

Navbar role-based dan footer sederhana; auth intro; indikator kelengkapan profil konsisten. Dashboard Admin mempertahankan ringkasan pending. Vendor menambahkan akses dan jumlah listing donasi. Customer menampilkan maksimal tiga pesanan miliknya; Relawan maksimal tiga klaim miliknya. Query tambahan hanya read-only dan dibatasi user session; bukan halaman riwayat transaksi baru.

### Phase B — Admin dan Vendor

Card pengajuan, thumbnail, badge, informasi usaha, dan modal menggunakan baseline bersama. Tombol catatan revisi menggunakan `btn-outline-danger` dan chevron, dengan target collapse listing yang sama. Tabel makanan/diskon dapat digulir di dalam container; kolom nama memiliki minimum lebar agar tidak terpecah. Status Donasi dari implementasi anggota tetap tersedia.

### Phase C — Customer dan Relawan

Hero katalog lebih sederhana, warna harga/badge konsisten, card/detail dan form pickup rapi. Label pencarian, header tabel, dan region scroll diberi informasi aksesibilitas. Gambar rusak memperoleh placeholder tanpa mengganti data. Feedback submit memakai aria-busy tanpa mengubah validasi atau payload. Pickup-only serta klaim parsial DEC-016 tetap berlaku.

### Phase D — Verifikasi

Test browser memeriksa viewport CSS sebenarnya melalui Chrome CDP pada 360, 390, 768, 1280, dan 1440px; menguji empat role, login/register, serta menu akun/keyboard. Screenshot diambil pada halaman representatif. Tidak semua skenario berhasil selesai; lihat hasil aktual berikut.

## File pekerjaan ini

- `app/Http/Controllers/DashboardController.php`
- `resources/css/app.css`, `resources/js/app.js`
- `resources/views/layouts/app.blade.php`
- `resources/views/auth/{dashboard,login,register}.blade.php`
- `resources/views/profile/_completeness.blade.php`
- `resources/views/admin/food-submissions/index.blade.php`
- `resources/views/food_listings/{index,create,edit}.blade.php`
- `resources/views/vendor/donations/index.blade.php`
- `resources/views/vendor/special_discounts/{index,create,edit}.blade.php`
- `resources/views/special_discounts/{index,show}.blade.php`
- `resources/views/orders/{catalog,create,show}.blade.php`
- `resources/views/donations/{index,show}.blade.php`
- `resources/views/donation_claims/{index,show}.blade.php`
- `resources/views/welcome.blade.php`
- `tests/Feature/ProfessionalUiTest.php` (baru)
- `tests/Browser/ProfessionalUiTest.php` (baru)
- `tests/Browser/FinalSprintUxTest.php` (sinkronisasi submit: scroll/wait sebelum klik; assertion tetap)
- `docs/FINAL_UI_UPGRADE.md` (baru)

Perubahan sebelumnya dipertahankan, termasuk StoreOrderRequest, rejection modal, pickup-only, tests/Feature/FinalSprintUxTest.php, tests/Browser/FinalSprintUxTest.php, dan docs/FINAL_SPRINT1_UX_REGRESSION.md. Beberapa views/JS memiliki perubahan gabungan dari pekerjaan sebelumnya; review diff sebelum membuat commit.

## Hasil aktual

| Pemeriksaan | Hasil |
| --- | --- |
| PHPUnit lengkap, SQLite in-memory | PASS: 240 test, 1.263 assertion |
| PHPUnit Phase A | PASS: 118 test, 715 assertion |
| PHPUnit Phase B | PASS: 99 test, 481 assertion |
| PHPUnit Phase C | PASS: 76 test, 377 assertion |
| Feature test UI baru | PASS: 3 test, 16 assertion; termasuk isolasi data dashboard |
| Production build | PASS; Vite 8.3.5, 61 modules |
| Pint file PHP yang disentuh | PASS |
| git diff --check | PASS |
| Dusk terakhir, dua class relevan | BELUM PASS: 8 test, 5 berhasil, 3 error, 558 assertion |

Angka subset saling overlap dan tidak boleh dijumlahkan dengan suite lengkap.

Dusk menggunakan MySQL 8.4.3 instance temporer sendiri di loopback:33077, database santap_dusk, server PHP di 8011, Chrome/ChromeDriver 157.0.8103.79/.78. Tidak menggunakan database development, tidak menukar atau menulis .env utama. Setiap run dihentikan dan hash .env diverifikasi tetap. Migration normal hanya dijalankan pada database temporer baru.

Run terakhir `.ui-dusk-de5e6923c9f043bbb0c944860624d13b` memiliki error:
1. Panel revisi tidak mencapai selector `.show` setelah klik pada FinalSprintUxTest.
2. Viewport 768: input klik native navbar tidak terdeteksi oleh listener diagnostik.
3. Viewport 1280: input keyboard native menu akun tidak terdeteksi.

Run sebelumnya juga menghasilkan error interaksi. Diagnostik menunjukkan beberapa perintah ChromeDriver selesai tanpa event DOM diterima. Ini mengindikasikan kendala input runner, tetapi belum membuktikan seluruh interaksi aplikasi bebas bug. Helper baru hanya mengulang input yang belum diterima; tidak memanggil klik sintetis, tidak membuka komponen secara paksa, dan tidak melemahkan assertion. Jangan menandai regresi browser PASS sebelum retest berhasil. Assertion layout yang sempat dieksekusi dan screenshot bukan bukti seluruh alur/ukuran sudah lolos.

Bukti di luar repository: `C:\Users\Alil Ghizra\Documents\ChatGPT\PPL\output\final-ui-upgrade-20261118` berisi phpunit.xml, enam XML run Dusk termasuk run gagal/diagnostik, dan screenshot. Screenshot merupakan gabungan run, bukan bukti satu run menyeluruh yang sukses. XML terakhir diidentifikasi dengan nama run di atas. Tidak ada credential lokal yang perlu dimasukkan ke repository.

## Safety dan risiko integrasi

Tidak ada perubahan schema, routes, role, validation, DEC, atau dependency pada pekerjaan ini. Fingerprint 59 file PHP app/routes/database/config (kecuali DashboardController), .env dan TEAM_DECISIONS sama dengan awal pekerjaan: `5905c2cbc3e1f8cdf33981bf6259fc85ac437044d23e1fde77dd7ff19cc3f43e`. Ini membandingkan kondisi awal task, bukan HEAD, sehingga perubahan pickup-only sebelumnya tetap dipertahankan.

Risiko utama adalah CSS global terhadap views anggota dan tambahan query dashboard. Lakukan review bersama serta smoke test data nyata. Build harus dijalankan saat deployment agar styling/JS terbaru tersedia. Tidak ada commit/push/merge/reset/rebase otomatis.

## Manual smoke dan keterbatasan

1. Jalankan aplikasi dengan setup development existing. Uji login/register/logout dan menu role pada kelima lebar di atas.
2. Admin: periksa dashboard, pengajuan, modal tolak (batal dan submit), serta approve pada data testing yang disepakati.
3. Vendor: periksa daftar/form, tabel scroll, catatan revisi tepat listing, Status Donasi, dua entry point diskon, profil dan validasinya.
4. Customer: katalog/filter, gambar valid dan hilang, detail, quantity, order pickup, ringkasan pesanan.
5. Relawan: donasi/detail, klaim parsial, daftar/detail klaim dan pickup.
6. Gunakan Tab/Shift+Tab, Enter, ArrowDown/Escape pada menu akun; uji focus, modal mobile, nama/alamat panjang, field kosong, pesan error dan empty state.

Inspeksi visual screenshot menunjukkan katalog mobile tetap di dalam viewport dan fallback gambar terbaca; tabel Vendor desktop juga diperiksa. Browser lain, perangkat sentuh fisik, screen reader, audit kontras formal, dan seluruh variasi data panjang belum disertifikasi. Regresi browser wajib diulang pada Chrome/ChromeDriver yang cocok dan sesi input stabil sebelum sign-off. Periksa khusus collapse revisi, hamburger dan keyboard menu akun; jangan menganggap error runner otomatis berarti aplikasi benar.

Fitur yang tidak ditambahkan: pembayaran, delivery management, riwayat transaksi lengkap Sprint 2, Vendor/Volunteer Verification, organisasi dan schema verifikasi. Tidak ada perubahan logika stok/klaim/approval.

Rekomendasi commit setelah review dan penyelesaian regresi browser: `Polish Sprint 1 UI across all roles`.

# PBI-40 — Ringkasan Aktivitas Dashboard Admin

Owner: Alil Ghizra Jaisyu Muhammad. Branch: `Alil_SPRINT2`.
Periode: **30 November–9 Desember 2026 (Week 11–12)**.
Baseline implementasi: `c3c0ac7c84493976437cc56fddf936a960aeed99` + working diff PBI-40.

## User story dan sumber

Sebagai Admin, saya ingin melihat ringkasan transaksi dan donasi agar dapat mengetahui aktivitas SANTAP.

Scope empat metrik disetujui langsung PM Alil pada sesi implementasi PBI-40, 8 Desember 2026. Referensi: proposal FR-15/UC-12, [Sprint 2 Plan](SPRINT2_PLAN.md), [DEC-023](TEAM_DECISIONS.md#dec-023--konsistensi-monitoring-metrik-dan-histori-transaksi), [Integration Guide](INTEGRATION_GUIDE.md), serta [Testing Guidelines](TESTING_GUIDELINES.md). Persetujuan ini tidak mengubah keputusan APPROVED, lifecycle, atau schema.

## Definisi metrik

Semua metrik mencakup **seluruh periode** dan dihitung dari catatan database yang masih tersimpan. Angka menunjukkan aktivitas, bukan transaksi berhasil, pendapatan, jumlah porsi, atau distribusi selesai.

| Label | Unit dan sumber | Filter |
| --- | --- | --- |
| Total Pesanan | Satu baris `orders` | Semua status order/payment, termasuk cancelled; tanpa filter tanggal |
| Total Klaim Donasi | Satu baris `donation_claims` | Semua status, termasuk cancelled dan completed legacy; tanpa filter tanggal |
| Pengajuan Menunggu Validasi | Satu baris `food_listings` | Hanya `approval_status = pending`; **bukan eligibility approval**, tetap termasuk cancelled/expired/stok nol jika approval pending |
| Total Makanan Terdaftar | Satu baris `food_listings` | Semua mechanism, approval dan availability status; tanpa filter tanggal |

Satu order dengan beberapa item tetap satu pesanan. Dua klaim sah pada listing yang sama dihitung dua klaim; perubahan status klaim tidak membuat hitungan baru. Listing completed karena stok habis tidak diartikan sebagai distribusi selesai. Cancelled termasuk total aktivitas dan tidak disebut transaksi berhasil.

## Acceptance criteria

| ID | Kriteria |
| --- | --- |
| AC-01 | Admin membuka `/dashboard` dan melihat empat label serta angka sesuai definisi di atas dari database nyata. |
| AC-02 | Semua tanggal/status/mekanisme tercakup; pending hanya memakai approval_status, tanpa eligibility tambahan. |
| AC-03 | Multi-item tidak menggandakan order; multi-claim tidak menggandakan listing; satu baris induk dihitung sekali. |
| AC-04 | Data benar-benar kosong menghasilkan empat angka 0 dan pesan belum ada aktivitas. Sebagian metrik kosong tetap 0 tanpa menyebut seluruh database kosong. |
| AC-05 | QueryException agregasi dilaporkan ke logger dan UI menampilkan pesan gagal memuat + Coba lagi; kartu angka tidak ditampilkan sebagai 0. Kegagalan antrean/database keseluruhan tetap mengikuti error handler Laravel, bukan angka palsu. |
| AC-06 | Guest dialihkan ke login. Query agregasi hanya dijalankan pada cabang Admin server-side. Vendor/Customer/Relawan tetap mengakses dashboard existing tanpa angka global, termasuk bila mengirim query role=admin. |
| AC-07 | Ringkasan pending, lima pengajuan terbaru dan tautan validasi Admin dipertahankan; dashboard role lain tetap menampilkan data pemiliknya. |
| AC-08 | Grid Bootstrap terbaca di desktop/mobile, tanpa overflow horizontal; refresh membaca data terkini. |
| AC-09 | Feature Test dan Dusk relevan dijalankan pada database terisolasi; hasil aktual dan keterbatasan dicatat. |

## Implementasi dan batas scope

- Route `/dashboard` dengan middleware auth existing dipertahankan. Tidak ada endpoint publik/JSON baru.
- `app/Queries/AdminActivitySummary.php`: empat COUNT pada tabel induk, tanpa join, cache, loading seluruh record, atau duplikasi aturan lifecycle.
- `DashboardController`: hanya Admin memanggil query. `summary['pending']` dipertahankan agar kompatibel dengan konsumen/test existing. QueryException agregasi dilaporkan, tanpa fallback nol; antrean existing masih dicoba bila bisa dibaca.
- `auth/dashboard.blade.php`: empat kartu, penjelasan cakupan/unit, empty state dan error state dengan tautan coba lagi. Render Blade sinkron memakai navigasi browser; tidak menambah AJAX atau loading timer buatan.
- Tidak mengubah model, migration, schema, route, auth, lifecycle, stok, dependency, atau konfigurasi test. Tidak menerapkan filter PBI-41 maupun ekspor PBI-42. Parameter filter URL tidak diterapkan pada PBI-40.
- Kelas query kecil menjadi titik penggunaan ulang untuk PBI-41/42. Pengembangan filter/tanggal/export kelak memerlukan kontrak bersama, bukan rumus terpisah pada Blade/export.

## Dependensi dan risiko integrasi

| Owner | Klasifikasi untuk empat metrik | Koordinasi |
| --- | --- | --- |
| Melita PBI-39 | INTEGRATION | Monitoring harus memakai unit dan cakupan yang sama; tidak perlu menunggu halaman39 untuk PBI40. |
| Farhan PBI-31–33 | INTEGRATION | Perubahan status tidak mengecualikan order dari total. Lifecycle tetap owner Farhan. |
| Queen PBI-28–30 | INTEGRATION | Pickup/distribusi tetap klaim yang sama; semua nilai status termasuk legacy dihitung tanpa menafsirkan sukses. PBI28 sudah ada pada baseline ini. |
| Michael PBI-22–24 | NONE langsung | Tidak menghitung nominal/payment success; perubahan payment_status tidak mengubah jumlah order. |
| Hafsya PBI-34–36 | NONE langsung | Tidak membaca selisih stok atau menulis stok. Regresi integritas bersama tetap diperlukan saat integrasi. |
| Gladys PBI-25–27 | NONE langsung | Tidak menghitung metode/biaya delivery. |

Tidak ada HARD dependency lintas anggota untuk empat hitungan ini. Model/status baru tidak diperlukan. Query menghitung data yang masih tersimpan; cascade delete existing dapat menghilangkan histori dan memerlukan review owner/schema terpisah. Empat COUNT terpisah bukan snapshot atomik lintas tabel saat ada aktivitas bersamaan; refresh memperbarui data. Tidak mengklaim konsistensi snapshot atau keamanan concurrency lifecycle dari test dashboard.

Shared impact dibatasi pada controller dashboard dan Blade dashboard lintas role. Kontrak summary existing dipertahankan. Definisi/angka sukses, distributed vs completed, timestamp periode, dan nilai uang berada di luar PBI-40 ini.

## Pengujian dan prosedur manual

Automation baru:
- `tests/Feature/Pbi40AdminDashboardTest.php`: seluruh status order/payment/claim dan tanggal lama, semua kombinasi mechanism/approval/availability, pending tidak eligible, kosong, anti-duplikasi, edit listing, refresh, QueryException, guest dan tiga role lain. Fixture status terminal tidak membuktikan transisi domain sudah terintegrasi.
- `tests/Browser/Pbi40AdminDashboardTest.php`: login Admin melalui form, baca empat angka, multi-item/multi-claim, cancelled/tanggal lama, refresh, desktop/mobile, tautan validasi, kosong, guest, serta regresi tiga role dengan data sendiri/akun lain.

Manual:
1. Pada database testing, siapkan dataset dengan expected terhitung: order multi-item + order cancelled, dua klaim pada listing sama, pending expired/stok0, dan listing approved/rejected.
2. Login Admin, buka `/dashboard`, cocokkan empat angka dengan baris tabel induk; pastikan cakupan seluruh periode dan aktivitas terbaca.
3. Tambah satu order lalu refresh; hanya total pesanan bertambah satu. Ubah nama/harga listing tanpa menambah record; hitungan tetap.
4. Periksa desktop1440/mobile390, navigasi validasi, dan empty state pada dataset kosong.
5. Login Vendor/Customer/Relawan; pastikan data sendiri dan navigasi existing tetap tersedia, angka global tidak muncul. Guest menuju login.
6. Error agregasi diuji lewat exception terkontrol pada Feature Test; jangan merusak database/environment development untuk simulasi.

Feature memakai SQLite `:memory:` pada phpunit.xml existing. Dusk memakai MySQL khusus `santap_dusk`, loopback33077, akun test terbatas; guard DuskTestCase aktif. Class Dusk baru menggunakan DatabaseMigrations, sehingga reset internal hanya boleh pada database testing disposable terverifikasi. Runner memuat `.env.dusk.local` ke proses tanpa menukar `.env`; tidak menjalankan artisan dusk. Bukti disimpan di luar repo. Tidak menjalankan test terhadap dev/demo.

## Hasil aktual

8 Desember 2026, baseline HEAD di atas + diff PBI-40:
- Feature + regresi terkait: **PASS — 53 test, 284 assertion**, exit0; PHP8.5.6/PHPUnit12.5.42, SQLite in-memory. Filter: Pbi40AdminDashboardTest, SprintOneUxTest, ProfessionalUiTest, FinalSprintUxTest, RoleAuthorizationTest.
- Dusk: **PASS — 6 test, 40 assertion**, exit0; MySQL8.4.3 `santap_dusk:33077`, Chrome/ChromeDriver158.0.8127.36. File baru dijalankan melalui runner langsung PHPUnit; enam skenario mencakup dataset tiga role lain. Screenshot Admin desktop/mobile diperiksa visual dan assertion overflow lulus.
- Preflight database awal timeout saat MySQL berjalan dalam sandbox; startup ulang instance testing di luar sandbox memulihkan koneksi. Tidak ada test Dusk dijalankan sebelum koneksi/privilege terverifikasi. Tidak mengubah konfigurasi/credential atau assertion untuk mengatasi hambatan ini.
- Syntax lint kelas query, controller dan kedua file test: PASS.
- Bukti: `C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/pbi40-evidence-20261208/` (JUnit Feature/Dusk, output Dusk, snapshot diff/file baru, screenshot dan verifikasi environment).
- AC-01–09 terpenuhi pada cakupan pengujian di atas; manual end-user acceptance di luar automation belum dilakukan oleh PM.
- Tidak ada klaim full-suite PASS atau validasi lifecycle/payment/distribution baru.

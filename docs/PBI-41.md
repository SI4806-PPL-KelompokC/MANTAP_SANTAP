# PBI-41 — Filter Dashboard Admin

Owner: Alil Ghizra Jaisyu Muhammad. Branch: `Alil_SPRINT2`.
Periode pekerjaan: **10–17 Desember 2026** (tidak diubah).
Baseline: `4e304b1640f8783b6c962d00f5329cb8cdbb1ae4` + working diff PBI-41.
Scope dan kontrak kompatibilitas timezone disetujui PM Alil dalam sesi implementasi 16 Desember 2026.

## Tujuan dan acuan

Sebagai Admin, saya ingin memfilter laporan berdasarkan periode, jenis, dan status agar informasi lebih mudah dianalisis.

Acuan: [Sprint 2 Plan](SPRINT2_PLAN.md), [Integration Guide](INTEGRATION_GUIDE.md), [TEAM_DECISIONS](TEAM_DECISIONS.md) terutama DEC-023/024, [Testing Guidelines](TESTING_GUIDELINES.md), [UI Foundation](UI_TESTING_FOUNDATION.md), serta [PBI-40](PBI-40.md).
Acceptance criteria tambahan Jira belum terverifikasi karena koneksi Atlassian belum tersedia saat audit. Spesifikasi ini mengikuti sumber lokal dan keputusan eksplisit PM dalam chat; tidak mengklaim tiket Jira telah diubah atau diperiksa.

## Cakupan filter dan makna metrik

| Bagian | Filter |
| --- | --- |
| Empat kartu ringkasan PBI-40 | Periode saja; jenis/status tidak menolkan kartu kategori lain |
| Daftar Laporan Aktivitas | Periode + jenis + status |
| Antrean validasi terbaru | Global, lima listing terbaru approval pending; tidak mengikuti filter laporan |

| Metrik | Unit, kondisi, tanggal acuan |
| --- | --- |
| Total Pesanan | Satu `orders`, semua status order/payment termasuk cancelled; `orders.created_at` |
| Total Klaim Donasi | Satu `donation_claims`, semua status termasuk completed legacy/cancelled; `donation_claims.claimed_at` |
| Pengajuan Menunggu Validasi | Satu `food_listings` yang dibuat dalam periode dan **masih approval_status=pending saat ini**; `food_listings.created_at` |
| Total Makanan Terdaftar | Satu `food_listings`, semua mechanism/status; `food_listings.created_at` |

Jumlah adalah catatan aktivitas, bukan transaksi berhasil, uang, porsi, atau makanan unik. Pending tidak memeriksa eligibility approval: cancelled/expired/stok0 tetap dihitung bila approval_status pending. Pending bukan snapshot status di akhir periode. Resubmission memakai listing sama, tidak mengubah tanggal pembuatan awal dan tidak menambah baris laporan. Banyak order_items dan histori keputusan tidak menggandakan parent. Listing completed bukan bukti distribusi klaim selesai.

## Kontrak parameter GET

Endpoint existing: `/dashboard` (`auth`). Hanya cabang Admin memvalidasi dan menggunakan filter; role lain tetap memakai dashboard miliknya dan tidak menjalankan query global.

Contoh: `/dashboard?start_date=2026-12-10&end_date=2026-12-16&type=claims&status=distributed`.

| Parameter | Aturan |
| --- | --- |
| start_date / end_date | Keduanya kosong untuk seluruh periode, atau berpasangan dengan tanggal valid format YYYY-MM-DD; mulai <= akhir; tanggal sama berarti satu hari WIB penuh |
| type | all (default), orders, claims, submissions |
| status | Kosong berarti semua status jenis terpilih; allowlist pada matriks berikut |
| page | Integer >=1; hanya pagination tampilan, 10 baris per halaman |

| Jenis | Kolom status | Allowlist |
| --- | --- | --- |
| all | Tidak ada | Status harus kosong |
| orders | orders.order_status | pending, confirmed, completed, cancelled |
| claims | donation_claims.status | claimed, picked_up, distributed, completed, cancelled |
| submissions | food_listings.approval_status | pending, approved, rejected |

Payment status dan availability food listing tidak dipakai sebagai filter status. Status dibaca dari konstanta/mapping model; kolom query dipilih kode, tidak dari input pengguna. Unknown type/status, array, tanggal mustahil/salah format, rentang terbalik dan parameter page invalid ditolak di backend. Error GET diarahkan ke `/dashboard` tanpa URL invalid, dengan pesan dan old input yang aman. Perubahan jenis mengosongkan pilihan status di UI; tanpa JavaScript, Admin dapat menerapkan jenis dengan status kosong terlebih dahulu. Query string pagination hanya membawa filter tervalidasi.

## Kontrak timezone kompatibilitas

Keputusan PM untuk PBI-41: Laravel/PHP tetap UTC, sesi MySQL existing tetap SYSTEM. Tidak SET time_zone, tidak mengubah konfigurasi permanen, tidak melakukan koreksi +/-7 jam/backfill, tidak mengubah schema atau data historis.

Input dan label periode memakai Asia/Jakarta. Batas dihitung dari awal hari WIB dan awal hari sesudah tanggal akhir, lalu dikonversi **sekali** menjadi string UTC. Query menggunakan `>= start` dan `< end` pada kolom asli, tanpa DATE()/CONVERT_TZ() pada kolom.

Contoh 16 Desember 2026 WIB: `>= 2026-12-15 17:00:00` dan `< 2026-12-16 17:00:00` dalam konvensi string UTC aplikasi existing. Laporan menginterpretasikan string hasil sesuai konvensi UTC aplikasi, kemudian mengubahnya satu kali ke WIB. Tidak mengganti timezone global aplikasi atau sesi reader/writer.

**Batas bukti penting:** eksperimen timezone sebelumnya memakai tabel sementara pada santap_dusk, bukan audit seluruh data historis. Model saat ini menulis created_at/claimed_at secara eksplisit melalui waktu UTC Laravel, tetapi ini tidak membuktikan semua legacy berasal dari writer tersebut. Default MySQL CURRENT_TIMESTAMP, import eksternal atau writer dengan timezone lain dapat menghasilkan semantik berbeda. Tidak ada deteksi/koreksi per-row otomatis; ketidaksesuaian yang terkonfirmasi harus dilaporkan dan ditangani terpisah. Jangan mengganti sesi menjadi UTC sebagai perbaikan lokal dashboard.

Tanggal timestamp NULL tampil sebagai Tidak tercatat saat tanpa filter dan tidak cocok dengan rentang tanggal aktif; tidak ditebak atau diperbaiki. Database testing awal tidak berisi tabel domain/legacy; Dusk membuat schema disposable melalui mekanisme test existing, bukan pada development.

## Arsitektur, daftar, dan PBI-42

- `AdminActivityFilter`: nilai tervalidasi, mapping jenis/status, batas periode, dan parameter query normalisasi.
- `AdminDashboardFilterRequest`: validasi query khusus Admin; role lainnya tidak kehilangan akses dashboard existing.
- `AdminActivitySummary`: query dasar orders/claims/submissions dengan batas periode yang sama serta empat COUNT pada parent.
- `AdminActivityReport::query($filter)`: query **tanpa pagination** yang memakai query dasar tersebut. Jenis/status menyaring daftar. UNION ALL menggabungkan tiga jenis; join hanya ke primary key Vendor/listing untuk fallback, tanpa join item/histori.
- Controller memanggil query hanya untuk Admin dan menerapkan paginate(10); tidak mengulang rumus di Blade.
- Partial Blade menggunakan Bootstrap existing, form GET, status sesuai jenis, reset, periode aktif, empty/error state, tabel responsif dan pagination Bootstrap.

Satu baris per order/klaim/listing dengan tanggal WIB, jenis, referensi, Vendor dan status saat ini. Order menggunakan order_code; klaim memakai format #CLAIM existing; listing memakai Pengajuan #ID. Vendor order/klaim mendahulukan vendor_name_snapshot sesuai DEC-024, lalu nama Vendor live untuk legacy tanpa snapshot; fallback netral jika tidak tersedia. Pengajuan menampilkan Vendor saat ini. Tidak menampilkan kontak, alamat, bukti donasi, atau aksi lifecycle baru.

Urutan deterministik: event_at DESC, activity_type ASC, id DESC. Tanggal NULL mengikuti urutan database setelah tanggal valid. Jumlah hasil seluruh jenis = orders + claims + listings; pending adalah subset listings dan tidak dijumlahkan lagi.

PBI-42 harus memvalidasi parameter dengan kontrak yang sama dan membaca query laporan tanpa pagination. Parameter page bukan bagian dataset ekspor; rumus tanggal, kategori, status, snapshot dan unit hitung tidak boleh disalin ke implementasi lain. PBI-41 tidak menghasilkan file ekspor.

## Acceptance criteria

| ID | Kriteria |
| --- | --- |
| AC-01 | Admin melihat form periode/jenis/status pada dashboard; guest tidak mendapat data Admin dan role lain tetap memakai dashboard existing |
| AC-02 | Validasi pasangan tanggal, format, urutan, jenis/status dan page berjalan server-side; error dan old input terbaca |
| AC-03 | Tanpa periode, angka PBI-40 tetap seluruh data; tanpa filter jenis/status, daftar mencakup tiga jenis |
| AC-04 | Periode membatasi keempat kartu pada tanggal acuan yang disetujui; jenis/status hanya membatasi daftar |
| AC-05 | Tanggal awal masuk, awal hari setelah akhir tidak masuk; WIB-UTC dikonversi sekali dan sesi MySQL SYSTEM tetap |
| AC-06 | Allowlist status dipisah per jenis; all hanya menerima status kosong; tidak mencampur status pembayaran/availability |
| AC-07 | Pagination 10 baris, urutan stabil dan parameter tetap; refresh menjaga nilai input dan reset mengembalikan baseline |
| AC-08 | Snapshot Vendor diutamakan, fallback legacy aman, multi-item/multi-claim tidak menggandakan parent, teks di-escape |
| AC-09 | Antrean lima pengajuan terbaru tetap global dan dilabeli; tautan dashboard Vendor/Customer terbaru dipertahankan |
| AC-10 | Data kosong menampilkan nol/pesan kosong sesuai cakupan; error query menampilkan pesan gagal dengan retry berfilter, tidak menyamar sebagai nol |
| AC-11 | Desktop/mobile dapat digunakan, tidak ada overflow halaman; test terisolasi dan hasil aktual terdokumentasi |

## Pengujian dan manual test

Feature baru: matriks 32 kombinasi periode/jenis/status; semua titik sebelum/pada/setelah batas WIB; pemilihan claimed_at dibanding created_at; parameter invalid dan old input; pagination/reuse query; snapshot/fallback/escaping; empty/report error; guest/non-Admin.
Dusk baru: login dan form GET nyata, perubahan kartu/daftar, dropdown jenis/status, reset/refresh, error validasi server, kosong, pagination, dan boundary MySQL SYSTEM; desktop1440/mobile390. Date input ISO diisi melalui script kontrol tanggal seperti pola test existing, lalu tombol form nyata diklik.
Regresi: PBI-40 serta dashboard/authorization existing. Test PBI-40 yang dahulu mengirim filter invalid yang diabaikan kini memakai URL tanpa filter; assertion hitungan/status tetap. Mock error agregasi menjadi partial mock agar query dasar laporan tetap bekerja.

Isolasi: Feature memakai SQLite :memory: sesuai phpunit.xml; Dusk MySQL8.4.3 santap_dusk loopback33077 dengan akun terbatas, runner langsung PHPUnit memuat dotenv ke proses tanpa pertukaran .env. DatabaseMigrations pada class Dusk hanya mereset database testing disposable yang diverifikasi. Tidak ada migration manual/destruktif pada development. Hash .env/.env.dusk.local/config dicatat sebelum/sesudah.

Manual PM: login Admin; pilih periode dan klaim distributed; cocokkan baris dan empat kartu; refresh, ganti jenis/status, pindah halaman, reset; uji kosong/rentang terbalik; periksa desktop/mobile dan antrean global. Cocokkan snapshot Vendor setelah nama live berubah pada fixture testing. Jangan memakai database development untuk simulasi error.

## Hasil aktual sesi 16 Desember 2026

- Feature + regresi terkait: **PASS — 104 test, 715 assertion**, exit0 pada baseline + diff ini. Filter: Pbi40AdminDashboardTest, Pbi41AdminDashboardFilterTest, SprintOneUxTest, ProfessionalUiTest, RoleAuthorizationTest.
- Run Feature awal: 20 failure (mock penuh PBI40 tidak mengizinkan query dasar baru; simulasi redirect Feature tanpa cookie session). Keduanya diperbaiki tanpa mengubah expected hitungan atau menghapus assertion. Retest final di atas PASS.
- Dusk + regresi PBI-40: **PASS — 10 test, 131 assertion**, exit0 pada snapshot akhir sesudah formatter. MySQL8.4.3, Chrome/ChromeDriver158.0.8127.36, santap_dusk:33077, sesi SYSTEM (+07:00) tetap sebelum/sesudah.
- Run Dusk awal: 9 test lulus, satu error selector pagination memilih link mobile tersembunyi di desktop. Selector diperbaiki sesuai viewport, pagination mobile ikut diuji; expected/filter tidak diubah. Retest final di atas PASS.
- Pint pada delapan file PHP yang disentuh: PASS; syntax lint: PASS; git diff --check: PASS.
- Hash .env, .env.dusk.local, config/app.php, config/database.php tetap identik sebelum/sesudah Dusk. Screenshot desktop/mobile termasuk tabel/pagination diperiksa visual.
- AC-01–11 terpenuhi pada scope automation di atas. Full suite, penerimaan manual PM, dan audit konsistensi legacy nyata belum dijalankan. Tidak ada test wajib terarah yang tersisa NOT RUN.
- Bukan klaim full-suite PASS, konsistensi seluruh data legacy, atau acceptance manual PM.
- Bukti run: C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/pbi41-evidence-20261216/.

## Dependensi dan risiko

PBI-40 adalah fondasi tersedia. Melita PBI-39 dan Alil PBI-42 perlu kontrak metrik/query yang sama. Domain status, pembayaran, klaim, approval dan stok tetap ownership anggota masing-masing; dashboard tidak menulis transisi.

Empat COUNT dan daftar dibaca melalui query terpisah; aktivitas bersamaan dapat mengubah angka antara query/halaman. Pagination stabil untuk dataset tidak berubah, bukan snapshot transaksi lintas halaman. Cascade delete existing tetap dapat menghilangkan histori. Fallback legacy memakai nama Vendor terkini bila snapshot tidak tersedia. Semua ini tidak diperbaiki dengan migration atau lifecycle baru dalam PBI-41.

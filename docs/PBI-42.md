# PBI-42 — Export Laporan Aktivitas Admin

Owner: Alil Ghizra Jaisyu Muhammad. Branch: `Alil_SPRINT2`.
Periode pekerjaan: **18–30 Desember 2026**.
Baseline implementasi: `e0c61c0a1a4daa3094b5e377b046fe924805b12b` + working diff PBI-42; perubahan lokal `tests/Browser/Pbi40AdminDashboardTest.php` dipertahankan byte-for-byte.

## Tujuan, sumber, dan keputusan scope

Sebagai Admin, saya ingin mengekspor laporan aktivitas sesuai filter agar data dapat digunakan untuk pelaporan.

Acuan: proposal FR-15/UC-12, Sprint2_Planning_SI4806_MANTAP.docx, [Sprint 2 Plan](SPRINT2_PLAN.md), [DEC-023/024](TEAM_DECISIONS.md), [Integration Guide](INTEGRATION_GUIDE.md), [PBI-40](PBI-40.md), [PBI-41](PBI-41.md), [Testing Guidelines](TESTING_GUIDELINES.md), dan [UI Foundation](UI_TESTING_FOUNDATION.md). AC tambahan Jira belum terverifikasi; dokumen ini tidak mengklaim akses/perubahan Jira.

PM menyetujui CSV lima kolom, mencakup orders, donation claims, dan food submissions sesuai PBI-41. Proposal menyebut ekspor transaksi special discount/donasi dan entitas konseptual `reports_exports` (halaman 49). Refinement PM untuk implementasi ini: menyertakan pengajuan makanan, **tanpa migration/tabel reports_exports**, tanpa arsip atau histori ekspor. CSV disiapkan sebagai file sementara lalu diunduh. Sumber yang diperiksa tidak mewajibkan PDF/XLSX. Tidak mengubah keputusan APPROVED, jadwal, atau lifecycle domain.

## Penggunaan

1. Login sebagai Admin dan buka `/dashboard`.
2. Opsional: pilih kedua tanggal WIB, jenis, dan status; klik **Terapkan Filter**.
3. Klik **Export CSV** pada Laporan Aktivitas. Tombol menggunakan filter yang sudah diterapkan di halaman; perubahan form yang belum disubmit tidak ikut.
4. CSV memuat semua baris sesuai filter, termasuk baris di halaman pagination lain. Reset Filter mengembalikan ekspor seluruh periode/jenis/status.

Route: `GET /admin/reports/export`, nama `admin.reports.export`, middleware `auth` + `role:admin`. Guest diarahkan ke login; Vendor/Customer/Relawan mendapat 403 dan tidak melihat tombol. Query hanya membaca laporan, tidak menulis lifecycle/database.

Contoh: `/admin/reports/export?start_date=2026-12-16&end_date=2026-12-16&type=claims&status=distributed`.

## Kontrak filter dan data

`AdminReportExportRequest` menggunakan aturan `AdminDashboardFilterRequest`; hanya aturan `page` dikeluarkan. Filter divalidasi dari query GET, lalu menjadi `AdminActivityFilter`. `page` dalam bentuk apa pun dan parameter di luar kontrak tidak memengaruhi dataset. Kombinasi invalid diarahkan ke dashboard dengan pesan validasi dan old input; permintaan JSON mengikuti validasi Laravel (422).

| Parameter | Aturan |
| --- | --- |
| start_date / end_date | Kosong keduanya atau berpasangan, tanggal valid YYYY-MM-DD, mulai <= akhir |
| type | all (default), orders, claims, submissions |
| status | Kosong untuk semua status jenis terpilih; all hanya menerima status kosong |

| Jenis | Tanggal acuan | Kolom status / allowlist |
| --- | --- | --- |
| orders | orders.created_at | order_status: pending, confirmed, completed, cancelled |
| claims | donation_claims.claimed_at | status: claimed, picked_up, distributed, completed, cancelled |
| submissions | food_listings.created_at | approval_status: pending, approved, rejected |

Payment status dan availability listing tidak dicampur ke status laporan. Status adalah **status saat ini**, bukan snapshot status di akhir periode. Cancelled tetap menjadi aktivitas, tidak disebut transaksi berhasil. Satu order/klaim/listing = satu baris; pending merupakan subset listing dan tidak diekspor sebagai baris tambahan. Resubmission listing tidak menciptakan baris baru.

Keempat kartu mengikuti periode saja; pending berarti listing dibuat dalam periode dan masih approval pending saat ini. Kartu total bukan ukuran keberhasilan/uang/porsi. Antrean lima pengajuan terbaru tetap global. PBI-42 tidak mengubah keduanya.

## CSV, snapshot, dan keamanan

Header tepat lima kolom:

```csv
Tanggal/Waktu (WIB),Jenis,Referensi,Vendor,Status
```

CSV memakai UTF-8 BOM, delimiter koma, enclosure kutip ganda, line ending CRLF, dan `fputcsv` dengan escape kosong agar koma, kutip, serta newline dapat dibaca ulang dengan benar. Nama file `santap-laporan-aktivitas-YYYY-MM-DD.csv` berdasarkan tanggal pembuatan WIB. Respons attachment `text/csv; charset=UTF-8`, cache private/no-store. Spreadsheet dengan pengaturan regional pemisah selain koma dapat memerlukan menu import CSV UTF-8.

- Waktu: d/m/Y H:i:s WIB; NULL menjadi **Tidak tercatat** (hanya cocok tanpa filter periode).
- Jenis: label terpusat PBI-41.
- Referensi: order_code; #CLAIM- diikuti ID minimal lima digit; Pengajuan #ID.
- Vendor: snapshot nama Vendor order/klaim didahulukan, NULL/string kosong memakai relasi live legacy, lalu Vendor tidak tersedia. Pengajuan memakai Vendor saat ini.
- Status: label model/PBI-41, fallback nilai existing untuk status legacy yang tidak dikenal.

Nama makanan, item, nilai uang, nama/email/kontak Customer/Relawan, alamat, bukti, password, dan token tidak diekspor. Snapshot nama makanan tetap berada pada domain transaksi, tidak ditambahkan ke CSV lima kolom yang disetujui.

Semua kolom teks melewati satu sanitasi: jika karakter pertama setelah whitespace, Unicode separator, atau control/format character adalah `=`, `+`, `-`, atau `@`, tambahkan apostrof di awal **sebelum** quoting CSV. Quoting CSV sendiri bukan pencegahan formula. Sanitasi juga berlaku pada referensi dan fallback status dari database. Apostrof dapat terlihat pada pembaca CSV mentah; nilai sengaja dinetralkan sebagai teks.

## Query, batching, dan file sementara

`AdminActivityCsv` memakai `AdminActivityReport::query()` existing tanpa pagination. Query sumber PBI-41 tidak diubah. Urutan tetap `event_at DESC, activity_type ASC, id DESC`. Join hanya parent/PK fallback; tidak join item/histori keputusan.

Batch maksimal 500 baris memakai keyset berdasarkan tiga kunci tersebut, dengan penanganan NULL event_at di akhir sesuai MySQL/SQLite. Tidak memakai OFFSET, cursor buffering seluruh hasil, get seluruh database, atau lazyById yang tidak sesuai ID lintas jenis. Batch selanjutnya mengambil tanggal lebih lama, atau jenis sesudah pada waktu sama, atau ID lebih kecil pada jenis/waktu sama; setelah tanggal NULL hanya meneruskan kelompok NULL.

Pembacaan dilakukan dalam transaksi memakai koneksi/isolation existing, tanpa SET timezone/isolation. Pada MySQL REPEATABLE READ, consistent read transaksi menjaga snapshot pembacaan antarbatch. Ini bukan klaim uji concurrency simultan, tidak mengunci lifecycle, dan tidak menjamin snapshot lintas request dashboard/ekspor atau pada isolation lain. Perubahan tanggal/jenis/ID di luar kontrak immutable dan writer eksternal tetap merupakan risiko integrasi. Status aktual dapat berbeda dari layar jika berubah sebelum ekspor dimulai.

CSV lengkap dibuat melalui `tmpfile()` sebelum header HTTP unduhan dikirim. Data dibaca bertahap dan ditulis ke disk temporary sistem; penggunaan disk sebanding ukuran CSV. File ditutup/dihapus saat persiapan gagal atau setelah callback respons selesai (finally). Resource juga dikelola runtime PHP saat request berakhir. Tidak ada file laporan permanen/public atau path temporary yang dikirim ke pengguna.

Jika persiapan/query/penulisan gagal, detail dilaporkan ke logger internal, sementara UI mendapat pesan aman **Ekspor laporan gagal. Silakan coba lagi melalui tombol Export CSV.** Redirect mempertahankan filter tervalidasi dan tombol retry tersedia. Tidak menghasilkan header-only palsu sebagai pengganti error. Jika koneksi browser putus saat pengiriman, unduhan dapat tidak lengkap; backend tidak dapat mengganti respons yang sudah terkirim menjadi halaman error. Proses yang dihentikan paksa/crash OS juga berada di luar jaminan finally dan mengikuti pembersihan temporary OS.

## Timezone kompatibilitas dan legacy

Laravel/PHP tetap UTC; sesi MySQL existing tetap SYSTEM. Input/tampilan Asia/Jakarta. Batas awal WIB inklusif dan awal hari setelah tanggal akhir eksklusif dikonversi sekali menjadi string UTC oleh filter PBI-41; query memakai >= awal dan < akhir pada kolom asli. Contoh 16 Desember WIB: >= 2026-12-15 17:00:00 dan < 2026-12-16 17:00:00. Tidak mengubah sesi, konfigurasi, schema, atau melakukan backfill/koreksi +/-7 jam.

Migration menggunakan timestamp Laravel; claimed_at memiliki default CURRENT_TIMESTAMP dan writer aplikasi mengisi now(). Eksperimen terdahulu hanya membuktikan perilaku pada database testing sementara, **bukan konsistensi semua data historis**. Legacy/import dengan konvensi waktu berbeda dapat ditafsirkan berbeda; tidak ada deteksi/koreksi otomatis. Fallback Vendor legacy juga memakai nama live bila snapshot tidak tersedia.

## Acceptance criteria

| ID | Kriteria |
| --- | --- |
| AC-01 | Hanya Admin mengakses endpoint/tombol; guest redirect, role lain 403 |
| AC-02 | Filter PBI-41 identik, validasi kombinasi invalid berjalan, page diabaikan |
| AC-03 | Semua hasil diekspor satu parent satu baris, urutan stabil tanpa OFFSET |
| AC-04 | Tanggal WIB-UTC inklusif/eksklusif dan claimed_at diterapkan sesuai kontrak |
| AC-05 | CSV lima kolom, BOM, attachment, filename WIB, empty header-only |
| AC-06 | Snapshot Vendor didahulukan; fallback legacy aman, tidak memuat PII tambahan |
| AC-07 | Formula injection dinetralkan; koma/kutip/newline/Unicode dapat dibaca ulang |
| AC-08 | File temporary dibersihkan; kegagalan persiapan aman dan dapat dicoba ulang |
| AC-09 | Tombol memakai filter diterapkan, responsif desktop/mobile, dashboard lain tetap |
| AC-10 | Feature/Dusk/regresi terisolasi dijalankan dan hasil sebenarnya dicatat |

## Pengujian aktual

Hasil final pada baseline + working diff di atas (PHP 8.5.6, PHPUnit 12.5.42):

| Suite | Test | Assertion | Hasil |
| --- | --- | --- | --- |
| Feature PBI-42 | 63 | 603 | PASS |
| Feature regresi PBI-40 | 10 | 67 | PASS |
| Feature regresi PBI-41 | 60 | 511 | PASS |
| **Total Feature** | **133** | **1181** | **PASS** |
| Dusk PBI-42 | 5 | 30 | PASS |
| Dusk regresi PBI-40 | 6 | 40 | PASS |
| Dusk regresi PBI-41 | 4 | 91 | PASS |
| **Total Dusk** | **15** | **161** | **PASS** |

Tidak ada failure/error/skipped pada kedua run final. Run Feature awal: 132/133 test lulus; satu assertion redirect membandingkan urutan query parameter, lalu diperbaiki agar menggunakan normalisasi parameter filter yang sama. Tidak mengubah expected data atau mengurangi assertion. Dusk awal 14 test/153 assertion PASS; run final menambahkan pembuktian keyset 1.013 record pada MySQL SYSTEM/REPEATABLE-READ dan screenshot mobile yang menggulir ke tombol.

Route diperiksa: satu GET|HEAD admin/reports/export dengan web/auth/role:admin. Syntax enam file PHP (termasuk route), Pint lima file PHP baru, dan git diff --check: PASS. Screenshot desktop1440/mobile390 diperiksa; pemeriksaan overflow halaman lulus. Browser menggunakan Chrome/ChromeDriver existing melalui runner tim.

Verifikasi hash sebelum/sesudah: .env, .env.dusk.local, .env.backup, kedua lockfile, AdminActivityFilter, AdminActivityReport, AdminActivitySummary, AdminDashboardFilterRequest, dan file test lokal PBI-40 tidak berubah. Database guard memverifikasi santap_dusk port33077 serta datadir testing terpisah sebelum Dusk; tidak ada akses database demo/development untuk pengujian.

Bukti lokal: `C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/pbi42-evidence/` berisi feature.xml, dusk.xml, output final/awal, test-summary.json, checks.json, hash verification, dan screenshot pbi42-export-desktop/mobile.png. Hasil historis dokumen PBI lain tidak digunakan sebagai bukti run ini.

Reproduksi setelah memverifikasi environment terisolasi sesuai panduan tim (PowerShell dari root repository):

```powershell
php artisan test --filter="(Pbi42AdminReportExportTest|Pbi40AdminDashboardTest|Pbi41AdminDashboardFilterTest)"
& "C:\Users\Alil Ghizra\Documents\ChatGPT\PPL\output\start-santap-dusk.ps1"
php "C:\Users\Alil Ghizra\Documents\ChatGPT\PPL\output\run-dusk-local.php" -c phpunit.dusk.xml --filter="(Pbi42AdminReportExportTest|Pbi40AdminDashboardTest|Pbi41AdminDashboardFilterTest)" --testdox
```

Helper dan runner di atas adalah file lokal existing di luar Git. Dusk memakai database disposable dengan trait DatabaseMigrations; jangan mengganti target ke demo/development atau menjalankannya paralel pada database/port yang sama. Tidak menggunakan artisan dusk yang menukar .env.

Full suite, uji beban, concurrency simultan, audit semua data legacy, dan penerimaan manual PM: **NOT RUN**. Tidak menjalankan npm build ulang karena tidak mengubah CSS/JS/dependency; Dusk memakai aset build existing dan memverifikasi layout nyata. Lokasi/isi file Downloads browser di filesystem tidak diinspeksi: Dusk membuktikan link nyata diklik, filter tetap, endpoint authenticated 200/attachment dan respons CSV lengkap; Feature membuktikan byte CSV/escaping/cleanup.

Feature memakai SQLite :memory:; Dusk hanya MySQL santap_dusk:33077/datadir terpisah dan runner existing tanpa pertukaran .env. Tidak menggunakan database dev/demo. Test mencakup matriks jenis/status/periode, enam titik batas WIB, pagination, 1.013 record lintas batch termasuk NULL/ties, snapshot/fallback, formula injection, karakter CSV, cleanup/error, dan role. Dusk memeriksa UI desktop/mobile, URL filter, akses endpoint authenticated dan respons CSV browser; pemeriksaan byte/escaping lengkap melalui Feature. Klik link nyata tidak membuktikan lokasi file Downloads pengguna.

## Dependensi dan risiko integrasi

- PBI-40/41: HARD secara kode, fondasi sudah tersedia; kontrak filter/query dipakai ulang tanpa perubahan.
- Melita39: INTEGRATION; monitoring order/donasi memakai label status domain sama, tetapi kontrak type berbeda dan tidak mencakup submissions. Tidak mengganti query monitoring.
- Pemilik order/payment/claim/approval/stok: INTEGRATION untuk perkembangan status/snapshot; tidak mengubah lifecycle mereka. Pembayaran/stock/delivery tidak menambah kolom CSV atau rumus sukses.
- routes/web.php adalah shared file: perubahan hanya import dan satu route; merge main tetap harus direview.
- origin/main memiliki dua commit PBI-24 yang belum dimasukkan sesuai instruksi PM. Hasil test hanya untuk baseline + diff ini, bukan bukti versi main sesudah integrasi.
- Tidak ada audit semua legacy, uji beban produksi, concurrency simultan ekspor, atau jaminan unduhan transport tidak terputus. Query UNION dan long read transaction dapat membebani DB untuk dataset besar; jangan menambah indeks/schema tanpa review.

Tidak melakukan commit, push, merge, PR, update dependency, perubahan .env/timezone, atau data demo.

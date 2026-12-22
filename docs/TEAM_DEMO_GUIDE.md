# SANTAP Team Demo Kit

Kit ini untuk rekaman lokal tujuh anggota. Bukan seeder production, data asli, atau pengganti database Dusk. Tidak terhubung ke `DatabaseSeeder`.

## Persiapan sekali pada setiap laptop

- Windows PowerShell 5.1 atau PowerShell 7, PHP yang memenuhi `composer.lock` (dependency pada snapshot kit memerlukan >=8.4.1), Composer 2, Node 24 LTS dan npm, MySQL 8.4/InnoDB melalui Laragon.
- Gunakan commit aplikasi dan lockfile yang sama. Jalankan `composer install` dan `npm ci`, bukan update dependency. Aktifkan ekstensi PHP yang diminta Composer, termasuk `pdo_mysql`.
- Jika belum ada `.env`: salin `.env.example`, pastikan `APP_ENV=local`, lalu `php artisan key:generate`. Jangan menyalin `.env`, APP_KEY, manifest, atau kredensial milik anggota lain. Jangan menimpa `.env` existing.
- Konfigurasi tidak boleh cached, DB_URL dan DB_SOCKET harus kosong. Kit menolak konfigurasi yang tidak jelas; periksa sendiri sebelum menghapus cache konfigurasi lokal.
- Aktifkan MySQL Laragon pada `127.0.0.1:3306`. Akun MySQL memerlukan izin membuat database baru dan migration hanya untuk target kit. Jika memakai akun administrator lokal untuk bootstrap, jangan pakai akun tersebut pada server bersama/production; gunakan akun terbatas bila sudah tersedia.
- Hentikan Vite. Jika `public/hot` tertinggal, pastikan proses Vite berhenti dan periksa/hapus file lokal tersebut sendiri. Kit tidak menghapusnya otomatis.
- Jika kebijakan Windows memblokir script, tinjau script kemudian izinkan hanya sesi PowerShell ini sesuai kebijakan laptop, bukan perubahan machine-wide.

## Setup pertama

Dari root repository:

```powershell
.\scripts\demo-setup.ps1
```

Masukkan username/password MySQL lokal, lalu password akun demo dua kali. Untuk keseragaman rekaman tim gunakan **12345678**; hanya untuk development lokal. Password diminta tersembunyi, tidak menjadi argumen CLI, tidak disimpan di source/manifest/log. Empat akun memakai password input yang sama dan hash Laravel.

Script membangun aset memakai `npm run build`, membuat **database baru `santap_team_demo`**, menjalankan migration existing, mengisi dan memverifikasi baseline. Database existing ditolak, termasuk database kosong; setup ulang tidak menggandakan stok/transaksi.

Setelah berhasil, ketik `USE santap_team_demo` jika menyetujui perubahan enam key DB pada `.env`. APP_KEY dan setting lain dipertahankan; `.env.dusk.local` tidak diubah. Enter mempertahankan `.env`; atur koneksi manual sebelum menjalankan aplikasi. Password MySQL memang disimpan pada `.env` lokal jika aktivasi disetujui; file tersebut harus tetap di-ignore dan tidak dibagikan. Password akun demo tidak disimpan di sana.

Untuk penggunaan harian cukup nyalakan MySQL dan jalankan:

```powershell
php artisan serve
```

Buka http://127.0.0.1:8000. Tidak perlu Vite dev server atau Dusk; build production sudah dibuat saat setup. Jangan menjalankan aplikasi dengan override environment yang menunjuk database lain.

| Role / nama | Email |
|---|---|
| Admin | admin@santap.test |
| Vendor | vendor@santap.test |
| Customer | customer@santap.test |
| Relawan | relawan@santap.test |

## Baseline setiap rekaman

| Listing | Mekanisme | Approval / availability | Stok awal / tersedia |
|---|---|---|---:|
| Roti Sarapan Demo | special_discount | pending / pending | 6 / 6 |
| Paket Nasi Demo | donation | pending / pending | 8 / 8 |
| Nasi Ayam Hemat Demo | special_discount | approved / active | 10 / 8 |
| Paket Sayur Demo | donation | approved / active | 10 / 7 |
| Roti Sore Revisi Demo | special_discount | rejected / pending | 5 / 5 |

Ada satu profil Vendor lengkap (`Dapur Demo SANTAP`, delivery nonaktif), satu metode transfer simulasi, dan tiga histori keputusan Admin. Informasi rekening seluruhnya simulasi; jangan transfer uang nyata. Tidak ada QRIS nyata/otomatis.

Order `ORD-DEMO-BASELINE`: Customer memesan dua Nasi Ayam, harga unit Rp15.000, total Rp30.000, pickup, pending/unpaid. Harga transaksi mengikuti kolom `price` existing, tidak dipotong diskon lagi oleh kit. Satu klaim Relawan atas tiga Paket Sayur berstatus claimed. Reservasi stok sudah tercermin pada baseline; pembayaran atau verifikasi tidak mengurangi stok kedua kali.

Snapshot Vendor, nama makanan, lokasi dan jam pickup terisi. Tidak ada pembayaran atau distribusi completed fiktif. Timestamp baru memakai konvensi UTC aplikasi existing; expiry tanggal WIB saat setup +7 hari. Jam pickup 08:00–20:00 mengikuti field UI existing. Tidak mengubah timezone aplikasi/koneksi atau data historis. Tanggal relatif dan ID setelah reset bisa berbeda; nama, jumlah dan status baseline tetap sama.

Dashboard Admin tanpa filter menunjukkan **1 pesanan, 1 klaim, 2 pengajuan pending, 5 makanan**. Tiga listing dibuat sehari sebelumnya; dua pending dan transaksi dibuat beberapa menit sebelum setup. Untuk merekam filter periode, gunakan tanggal yang meliputi baseline. Angka ini bukan jumlah transaksi sukses.

## Reset sebelum rekaman

Hentikan artisan serve, worker, scheduler, dan semua proses yang menulis database kit. Simpan bukti rekaman yang masih diperlukan. Jalankan:

```powershell
.\scripts\demo-reset.ps1
```

Script menampilkan target/jumlah record dan memeriksa identitasnya. Ketik tepat **`RESET santap_team_demo`**, kemudian masukkan ulang password demo yang disepakati. Input lain membatalkan tanpa perubahan data. Tidak ada opsi Force.

Reset menghapus data rekaman dan sesi login pada database kit, lalu membuat baseline dalam satu transaksi. Tidak menjalankan migrate:fresh, DROP, TRUNCATE, mematikan FK, atau menghapus upload. Migration/schema dan database lain dipertahankan. ID auto-increment tidak diulang dari 1. Jalankan serve kembali dan login ulang.

## Pengaman dan batasan

- Dua lapis guard di helper dan seeder: environment local, koneksi MySQL loopback port3306, nama database allowlist, transaksi, dan tabel kosong sebelum seed. Pemanggilan langsung `db:seed --class=SantapDemoSeeder` ditolak.
- Hostname server harus cocok dengan laptop Windows ini. Kit menolak tabel non-InnoDB, FK checks nonaktif, serta trigger/routine/event tambahan. Container, tunnel, dan server remote bukan target kit ini.
- Manifest lokal `storage/app/private/demo-kit/<database>.json` di-ignore, tidak mengandung password. Dipasangkan dengan penanda pada tabel cache existing, identitas server UUID/database, schema dan migration fingerprint, akun/ID baseline serta ownership relasi.
- Reset menolak akun asing, baseline hilang, ownership asing, orphan relasi, schema/migration berubah, atau data queue. Aktivitas tambahan dari empat akun demo boleh di-reset. Guard tidak dapat membedakan data yang dimasukkan manual tetapi memakai seluruh identitas akun demo yang sama; jangan gunakan database kit untuk data penting.
- Jangan menghapus manifest atau menjalankan cache:clear pada database kit: hilangnya penanda membuat reset ditolak. Tidak ada adopsi otomatis database PM atau database hasil salinan. Perlu review manual untuk pemulihan.
- Kit hanya memakai `santap_team_demo` atau nama verifikasi `santap_demo_kit_verify_` diikuti 14 digit. `santap_demo`, `santap_dev`, `santap_dusk`, host remote, port33077 dan database lain ditolak. Tidak mengubah konfigurasi Dusk.
- Migration MySQL bukan transaksi atomik. Jika setup gagal, database parsial tetap ada dan setup ulang ditolak; jangan menghapusnya otomatis. Laporkan untuk review. Jika penyimpanan manifest gagal setelah commit, guard juga berhenti dan memerlukan review manual.
- Transaksi reset melindungi data, tetapi ID auto-increment dapat maju meskipun transaksi dibatalkan. Hentikan aplikasi agar tidak ada penulisan/DDL bersamaan.
- Upload sisa rekaman sengaja dipertahankan. Jangan membagikan folder upload pribadi atau backup database.

## Urutan segmen tim

Setiap anggota mulai dari baseline pada laptop sendiri. Reset lagi sebelum cabang alur lain; tidak perlu mengirim database yang telah diubah antaranggota.

| Anggota | Segmen dan kondisi awal |
|---|---|
| Alil | Admin: ringkasan 1/1/2/5, filter periode/jenis/status, ekspor laporan |
| Michael | Vendor metode pembayaran; terima order terlebih dahulu, Customer menandai bayar, Vendor memverifikasi |
| Farhan | Order pending: penerimaan, penyelesaian setelah paid; cabang pembatalan direkam setelah reset |
| Gladys | Profil Vendor: aktifkan delivery/tarif melalui UI, Customer membuat order delivery baru dan menyetujui ongkir |
| Queen | Relawan: klaim baseline claimed, pickup dan distribusi sesuai lifecycle UI |
| Hafsya | Stok: baseline Nasi 8/Paket Sayur 7, buat/cancel transaksi yang memenuhi guard dan buktikan reservasi/restock sekali |
| Melita | Monitoring/histori lintas role, status sebelum/sesudah aktivitas dan snapshot sesuai kontrak |

Nama ownership/alur mengikuti integrasi saat kit dibuat; koordinasikan detail narasi dan panjang segmen sebelum merekam. Jangan berpura-pura pembayaran simulasi sebagai transaksi dana nyata.

## Error umum

| Pesan/kondisi | Tindakan |
|---|---|
| EXISTS | Database/manifest sudah ada. Untuk kit yang dikenali gunakan reset; database lain tidak boleh dihapus otomatis |
| IDENTITY / RECORDS / SCHEMA | Hentikan; kirim pesan error tanpa credential ke PM. Jangan melewati guard |
| BLOCKED | Periksa MySQL3306, PHP extension, versi, dan hak akun. Pesan internal SQL disembunyikan untuk mencegah bocornya data |
| ENVIRONMENT | Periksa local, config cache, DB_URL/socket, dan APP_KEY lokal; jangan menukar .env Dusk |
| Build gagal / CSS tidak tampil | Periksa npm ci, versi Node, public/hot dan hasil public/build/manifest.json; jangan update dependency |
| Login gagal setelah reset | Gunakan password yang baru dimasukkan saat reset; sesi lama telah dihapus |
| Listing expired | Reset kit yang dikenali untuk membuat waktu relatif baru |

## Verifikasi developer

Target disposable boleh diberikan dengan `-Database santap_demo_kit_verify_<14-digit timestamp>` pada kedua script. Target ini tidak boleh diaktifkan ke `.env` lewat kit. Konfirmasi reset mengikuti nama disposable tersebut. Tidak ada penghapusan database otomatis setelah test.

### Hasil aktual, 22 Desember 2026

Snapshot: `Alil_SPRINT2`, HEAD `77084b7` ditambah perubahan kit yang belum di-commit. PHP8.5.6, Node24.16.0, MySQL lokal3306. Tidak menjalankan kit pada `santap_team_demo` utama.

| Pemeriksaan | Hasil |
|---|---|
| Full Feature suite, SQLite :memory: | **619 test / 4.063 assertion PASS**, termasuk 13 test guard kit |
| Guard kit terpisah | **13 test / 30 assertion PASS**; target terlarang, environment, direct seeder, BOM, aktivasi .env pada file temporary |
| Setup/reset end-to-end Windows PowerShell5.1 | **19/19 pemeriksaan PASS** pada `santap_demo_kit_verify_20261222184758` |
| Empat login HTTP dan dashboard | Admin, Vendor, Customer, Relawan PASS; Admin 1/1/2/5 |
| Baseline | 4 akun, 1 VendorProfile, 1 metode simulasi, 5 listing, 1 order/item, 1 claim, 3 histori; hash/profile/stock/snapshot/lifecycle PASS |
| Guard negatif | Setup ulang, database existing tanpa manifest, konfirmasi kosong/batal, fingerprint schema berbeda, identitas server berbeda, akun asing, marker hilang: ditolak |
| Reset sesudah aktivitas tambahan | Listing tambahan milik Vendor dihapus dan baseline pulih |
| Rollback fault injection | Kegagalan seeder setelah DELETE membuat seluruh record dan manifest tetap identik |
| PowerShell7 | Reset dan verifikasi dengan password Unicode PASS pada target disposable yang sama |
| Frontend | npm run build PASS memakai dependency existing |
| PHP, PowerShell parser, Pint dan git diff --check | PASS |
| Dusk | **NOT RUN**; bukan bagian eksekusi kit, konfigurasi/database Dusk tidak diakses |

Uji awal menemukan API `StandardInputEncoding` tidak tersedia pada PowerShell5.1 dan BOM dari pipe .NET. Keduanya diperbaiki, ditambah test regresi; final end-to-end PASS. Kesalahan working directory server pada harness verifikasi juga diperbaiki tanpa perubahan aplikasi.

File environment, dependency/lockfile, model, controller, dan migration dibandingkan hash sebelum/sesudah dan tidak berubah. Seluruh koneksi aplikasi pengujian menunjuk target disposable; tidak membuat koneksi ke database PM/dev/Dusk. Isi database tersebut sengaja tidak dibaca untuk membuat checksum. Database verifikasi dari percobaan tetap dipertahankan; tidak ada penghapusan database otomatis.

Evidence lokal PM: `C:\Users\Alil Ghizra\Documents\ChatGPT\PPL\team-demo-kit\evidence` (`results.json`, `rollback.json`, `powershell7-reset.json`). Path ini bukan prasyarat anggota. Jangan membagikan file environment, manifest, atau log pribadi. Kit tidak memasang/menjalankan Dusk, menukar .env utama untuk testing, atau mengubah dependency.

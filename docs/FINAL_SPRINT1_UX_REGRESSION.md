# Final Sprint 1 UX Fixes dan Regression Testing

Tanggal: 18 November 2026. Branch: Alil_SPRINT1. Working tree bersih saat memulai. Tidak ada commit/push/merge/rebase/reset, perubahan schema, perubahan TEAM_DECISIONS.md atau transaksi development.

## Scope dan kontrak

Instruksi PM menjadi scope perbaikan: konfirmasi reject Admin, collapse revision notes Vendor dan pickup-only untuk order baru. DEC-011 mengatur schema, customer ownership dan atomic stock, bukan kewajiban mengaktifkan delivery pada Sprint 1. Pembatasan input baru ini tidak bertentangan dengan keputusan APPROVED yang dibaca. Model Order::PICKUP_METHODS, enum database dan rendering historical delivery order tetap dipertahankan. Tidak ada keputusan baru atau perubahan status DEC.

## Implementasi

### A. Admin

Setiap reject form existing memiliki modal Bootstrap dengan ID listing unik. Nama makanan dirender escaped; preview revision_notes memakai textContent, bukan innerHTML. Submit awal memvalidasi textarea required/max2000 lalu membuka modal tanpa mengirim POST. Kembali/Tutup hanya menutup modal. Konfirmasi menggunakan requestSubmit ke form reject yang sama, dengan CSRF existing.

Guard JavaScript mencegah submit ulang pada form yang sedang dikirim dan menonaktifkan tombol konfirmasi/submit. Pemeriksaan pending server existing tetap melindungi request reject berulang; tidak ada business logic baru. Tidak ada konfirmasi token atau idempotency schema baru. Modal reject tidak memakai animasi fade agar klik Kembali tidak diabaikan saat transisi pembukaan. Modal pembatalan Vendor existing dipertahankan. Konfirmasi approve existing tidak diubah oleh task ini.

### B. Vendor

Rejected listing dengan revision_notes terisi memiliki tombol Lihat catatan revisi dan collapse unik revision-notes-ID. Default tertutup, isi menampilkan nama makanan serta catatan escaped dan menjaga baris baru. Null/kosong/whitespace tidak membuat panel. Setiap tombol hanya menargetkan panel listing sendiri, tanpa parent accordion global. Query ownership dan penyimpanan catatan tetap sama; aksi edit/cancel/reactivate dan catatan listing lain tidak diubah.

### C. Customer

Form hanya menawarkan pickup, disertai Delivery belum tersedia. Opsi/kartu dan fungsi JavaScript pemilih delivery dihapus; fungsi quantity dan updateEstimatedTotal existing dipertahankan. StoreOrderRequest menerima pickup atau nilai null/tidak dikirim yang memakai default pickup existing; delivery melalui request manual ditolak sebelum controller membuat order/mengurangi stok. Schema dan data existing tidak dimigrasikan; historical delivery order tetap dapat ditampilkan kepada pemiliknya.

## File berubah

- app/Http/Requests/StoreOrderRequest.php
- resources/js/app.js
- resources/views/admin/food-submissions/index.blade.php
- resources/views/food_listings/index.blade.php
- resources/views/orders/create.blade.php
- tests/Feature/FinalSprintUxTest.php (baru)
- tests/Browser/FinalSprintUxTest.php (baru)
- docs/FINAL_SPRINT1_UX_REGRESSION.md (dokumen ini)

Tidak mengubah controller transaksi, routes, migrations, model Order, dependency atau DEC.

## Hasil aktual

| Pemeriksaan | Hasil |
| --- | --- |
| Feature baru final | 9 test,80 assertions PASS |
| PHPUnit penuh final | 237 test,1247 assertions PASS |
| Dusk terarah final | 3 test,27 assertions PASS |
| npm run build | PASS |
| Pint file PHP terkait / diff whitespace | PASS |

PHPUnit: SQLite :memory:, APP_ENV testing, DB_URL kosong. Suite penuh mencakup existing edit/cancel listing, approve/reject, profile/auth/ownership dan order. GD sudah aktif pada proses PHP saat pekerjaan ini; instruksi lama yang menambahkan extension=gd memunculkan warning module already loaded pada run awal, lalu perintah berikut memakai PHP biasa.

Dusk memakai Chrome157.0.8103.79 dan ChromeDriver157.0.8103.78, dengan instance MySQL8.4.3 sementara pada loopback33077, database baru santap_dusk, dan PHP server8011. Environment hanya diberikan kepada proses child; tidak menukar/mengubah .env. Class test menggunakan migrate biasa pada database baru serta cleanup fixture, tanpa DatabaseMigrations atau reset schema. santap_dev tidak dipakai. Hash .env sebelum/sesudah identik pada setiap run. Server/driver/MySQL dihentikan, port diperiksa bebas, dan direktori data sementara dihapus setelah menyalin JUnit.

Browser scenarios:
1. Admin500px: buka catatan A,batalkan tanpa perubahan,review B,preview B,double click konfirmasi,hanya B rejected dan catatan tersimpan.
2. Vendor1440px: dua catatan rejected tertutup,open/close A tidak membuka B,lalu B menampilkan catatannya sendiri.
3. Customer1440px: delivery tidak ada;inject opsi delivery melalui DOM dan submit ditolak backend tanpa order/stock change;pickup qty2 berhasil,estimated total benar,status/detail awal dan sisa stok benar.

Riwayat kegagalan tidak disembunyikan: run Dusk1 menghasilkan 1/3 PASS,dua error (race fade modal dan assertion assertNotVisible yang tidak tersedia). Run2 menghasilkan 2/3 PASS,satu assertion membaca revision_notes pada model fixture stale. Animasi reject dihapus,assertion memakai API assertMissing yang didukung dan model dibaca fresh dari DB. Run3 seluruhnya PASS; expected bisnis tidak diganti. Pengujian terakhir Feature juga memastikan whitespace tidak membuat panel kosong.

## Bukti

Bukti berada di folder workspace,di luar repository:
C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/output/final-sprint1-testing-20261118/

- phpunit-final.xml
- dusk-run-1.xml (failure awal)
- dusk-run-2.xml (failure assertion stale fixture)
- dusk-run-3.xml (final PASS)
- final-admin-rejection-mobile.png
- final-vendor-revision-collapse.png
- final-pickup-order.png

Screenshot Admin mobile dan order pickup telah diperiksa. JUnit adalah bukti assertion; screenshot bukan bukti PASS tersendiri.

## Risiko integrasi dan retest manual

JavaScript app.js adalah shared asset; semua developer perlu memakai hasil build terbaru atau Vite aktif dan refresh halaman. Bootstrap tetap dependency existing,tidak ada package baru. Binding modal dijalankan pada dokumen server-rendered saat module dimuat; tidak ada SPA.

Perubahan tampilan menyentuh Gladys/Michael dan validasi order Hafsya secara terarah sesuai instruksi PM. Historical delivery data tetap valid; client lama yang mengirim delivery untuk order baru sekarang mendapat validation error yang disengaja. Tidak ada perubahan stock/price/cancel transaction semantics.

Manual tambahan: uji390px/layar lebih kecil,catatan2000karakter dan banyak baris,keyboard Escape/tab/focus,network lambat dan double tap pada perangkat nyata. Uji form invalid secara native dan pastikan tombol Kembali tidak mengirim request. Dusk terarah bukan pengujian seluruh Browser suite,semua perangkat atau concurrency transaksi.

## Ditunda

Vendor Verification,Volunteer Verification/organisasi,identitas pengklaim bagi Vendor,payment/verification gateway,delivery management,biaya pengantaran,riwayat order lengkap,redesign besar dan fitur Sprint2. Timezone/cancellation cross-module/concurrency existing tidak diubah.

Tidak perlu migration setelah patch. Commit yang disarankan: Fix rejection confirmation, revision notes and pickup-only ordering.

# Koreksi Integrasi PBI-24 — Struktur Dusk Test

Koreksi integrasi incoming Michael, **bukan bagian implementasi PBI-42**. Diizinkan PM setelah audit duplikasi class. Baseline merge: `7e0d4b7908ffe1b171866da1a2d290a8279f721d` (Alil_SPRINT2 menggabungkan origin/main `5ff2c46`). Koreksi ini belum di-commit untuk review PM.

## Masalah dan perubahan minimum

Incoming PBI-24 membawa dua test PBI-22/23 di tests/Feature yang mewarisi DuskTestCase dan memakai namespace Tests\Browser. Nama class sama dengan test existing dalam tests/Browser. Full Feature discovery dapat menjalankan Dusk dengan environment salah; suite Dusk normal tidak menemukan tambahan di folder Feature.

| Sumber incoming | Tujuan | Nama class baru | Jumlah method test dipertahankan |
| --- | --- | --- | --- |
| tests/Feature/OrderPaymentBrowserTest.php | tests/Browser/OrderPaymentAdditionalBrowserTest.php | OrderPaymentAdditionalBrowserTest | 7 |
| tests/Feature/PaymentMethodBrowserTest.php | tests/Browser/PaymentMethodAdditionalBrowserTest.php | PaymentMethodAdditionalBrowserTest | 5 |

Pada koreksi perpindahan awal, file Browser existing OrderPaymentBrowserTest (4 method test) dan PaymentMethodBrowserTest (3 method test) tetap utuh. Pada verifikasi lanjutan yang disetujui PM, OrderPaymentBrowserTest mendapat satu baris wait berbasis DOM sebagaimana dijelaskan di bawah; PaymentMethodBrowserTest tetap utuh. Kedua versi tidak identik, sehingga tidak dipilih salah satu atau dihapus coverage-nya.

Isi file incoming dipertahankan byte-for-byte kecuali deklarasi nama class; semua helper, skenario, assertion, namespace Tests\Browser, dan trait DatabaseMigrations tetap. Tidak memformat ulang file, mengubah expected value, atau menyesuaikan perilaku aplikasi. Perpindahan berarti path sumber hilang dan target baru muncul; bukan penghapusan skenario. Git belum di-stage untuk review.

## Autoload dan testing

Composer existing memetakan Tests\ ke tests/ melalui PSR-4; namespace dan nama file/class baru sesuai path. Tidak ada dependency, dump-autoload, konfigurasi PHPUnit, atau environment yang diubah. phpunit.xml menemukan Feature tanpa dua class Dusk yang salah tempat; phpunit.dusk.xml menemukan dua class Additional baru di Browser.

Verifikasi direncanakan: audit duplicate class dan discovery, syntax/route/diff, Feature PBI-40/41/42 dan pembayaran, lalu Dusk dashboard/ekspor/pembayaran via runner existing pada santap_dusk:33077. Target, datadir dan hash environment harus diverifikasi; tidak memakai database demo. Hasil run aktual disimpan di `C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/pbi42-merged-verification/` dan dilaporkan kepada PM. Run integrasi awal dihentikan pada kegagalan pertama sesuai instruksi saat itu. PM kemudian mengizinkan diagnosis ulang, koreksi timing minimal jika terbukti, dan full Dusk suite. Kegagalan lain dilaporkan tanpa mengubah assertion/aplikasi untuk memaksakan PASS.

Tidak merge ke main, push, PR, atau commit koreksi test. Merge ke Alil_SPRINT2 telah disetujui secara terpisah. File kosong tests/PaymentMethodBrowserTest.php di incoming tidak disentuh karena di luar koreksi dua class ini.


## Diagnosis timing test pembayaran existing

Test `OrderPaymentBrowserTest::test_customer_can_select_payment_method_on_confirmed_order` semula langsung assertSee setelah press tombol. Reproduksi tanpa perubahan: run pertama PASS (1 test/4 assertion), run kedua FAIL (1 test/3 assertion) pada pesan sukses yang sama. Screenshot kegagalan sudah menampilkan pesan "Pembayaran berhasil ditandai" dan marker Menunggu Verifikasi Vendor. Log server memperlihatkan request /orders/1/payment lalu halaman /orders/1; tidak ada error aplikasi baru pada log Laravel saat reproduksi. Source Dusk press() melakukan click, sedangkan assertSee membaca DOM tanpa polling. Controller memakai redirect ke halaman order yang sama dengan flash success, sehingga wait URL saja tidak cukup sebagai penanda selesai.

Koreksi minimal yang disetujui PM: tambahkan `waitFor('[dusk="payment-marked-info"]')` sesudah press dan sebelum assertion. Marker ini hanya dirender ketika payment_marked_at terisi pada halaman hasil. Kedua assertion keberhasilan tetap, tanpa sleep/pause statis, perubahan selector, fixture, controller, lifecycle/status pembayaran, view, atau konfigurasi. Test sesudah koreksi PASS lima run berturut-turut, masing-masing 1 test/4 assertion (total 5/20). Ini bukti kestabilan terarah lima run, bukan jaminan tidak pernah flaky.

Full Dusk suite kemudian dijalankan tanpa filter melalui runner existing pada santap_dusk:33077; discovery menemukan 208 kasus dan kedua class Additional. Hasil final, XML dan bukti diagnosis tersimpan di `C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/pbi42-dusk-final/` dan dilaporkan kepada PM. Tidak membuat commit/push/merge/PR pada verifikasi lanjutan ini.


## Hasil full Dusk verifikasi lanjutan

Snapshot: baseline merge di atas + working diff perpindahan dua class, satu DOM wait, dan dokumen ini. Tidak ada commit koreksi.

| Pemeriksaan | Hasil aktual |
| --- | --- |
| Reproduksi sebelum wait | 1 PASS/4 assertion, lalu 1 FAIL/3 assertion |
| Stabilitas sesudah wait | 5 run berturut-turut PASS, total 5 test/20 assertion |
| Full Dusk tanpa filter | 208 test/1834 assertion; 191 PASS, 6 failure, 11 error, 0 skipped; exit 2 |
| PBI-40/41/42 di full suite | 15 test/161 assertion PASS |
| OrderPaymentBrowserTest di full suite | 4 test/8 assertion PASS, termasuk kasus yang semula flaky |
| OrderPaymentAdditionalBrowserTest | 7 test/17 assertion; 6 PASS, 1 error |
| PaymentMethodAdditionalBrowserTest | 5 test/6 assertion; 1 PASS, 2 failure, 2 error |
| 22 kasus sebelumnya NOT RUN | Seluruhnya dieksekusi: 14 PASS, 4 failure, 4 error, 0 skipped |
| Duplicate class / discovery | 0 duplicate; 208 kasus ditemukan; kedua class Additional termuat |
| Syntax tiga file terkait / git diff --check | PASS |

Temuan lain belum diperbaiki: AuthenticationSmokeTest memakai teks dashboard Vendor lama; FinalSprintUxTest memiliki FK cleanup dan timeout delivery; test Additional memiliki script form tidak terdefinisi, selector form/QRIS yang tidak ditemukan, serta ekspektasi redirect/pesan berbeda. Kegagalan lain muncul pada PaymentMethodBrowserTest, Pbi08AdminValidationTest, ProfileCompletenessTest, VendorDonationStatusTest, VendorDonationTest, VendorOrderTest, dan VendorPaymentVerificationBrowserTest. Detail 17 hasil gagal/error ada pada XML dan laporan evidence. Tidak menyimpulkan semua temuan sebagai timing atau mengubah ekspektasi agar PASS.

Hasil Feature 200 test/1572 assertion berasal dari tahap integrasi sebelumnya; tidak dijalankan ulang pada sesi diagnosis/full Dusk ini. Full suite sekarang sudah dijalankan seluruhnya, tetapi belum PASS. Koreksi struktur dan satu wait siap direview sebagai diff terpisah; kesiapan integrasi keseluruhan masih tertahan oleh temuan lain.

Verifikasi hash: .env, .env.dusk.local, .env.backup, composer.lock, package-lock.json, config/app.php, config/database.php, OrderPaymentController, dan view order tidak berubah. Dua file Additional tetap identik dengan source incoming kecuali nama class; seluruh 12 skenario/assertion dipertahankan. Hanya OrderPaymentBrowserTest mendapat satu wait yang diizinkan. Tidak mengubah database demo, dependency, konfigurasi timezone, atau lifecycle pembayaran.

Bukti final: `C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/pbi42-dusk-final/REPORT.md`, verification-summary.json, full-dusk.xml, full-dusk-output-plain.txt, previously-not-run-coverage.json, diagnosis/stable XML, dan screenshot. Tidak melakukan commit, stage, push, merge, atau PR pada verifikasi lanjutan ini.

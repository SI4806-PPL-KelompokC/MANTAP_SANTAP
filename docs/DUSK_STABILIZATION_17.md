# Stabilisasi Dusk SANTAP — 17 temuan integrasi

Branch: Alil_SPRINT2. Baseline HEAD: 97422295fe7190a3ac4068185fad16827dd3d973 + working diff sesi verifikasi. Pada sesi pengujian yang direkam di sini, tidak dilakukan commit, push, merge, rebase, atau PR.

## Scope dan persetujuan

PM menyetujui perbaikan test Batch A–D dengan seluruh skenario/assertion fungsional tetap. Perubahan aplikasi #10 mendapat persetujuan terpisah: gunakan PaymentMethodRequest::messages pada validator aktif store/update dan lengkapi pesan string/min/max. Rules controller, Form Request rules, ownership, role, schema/FK, lifecycle, stok, dependency, environment dan timezone tidak diubah. Tidak ada perubahan kode aplikasi lain.

Root #10: controller memakai Request::validate(rules) tanpa pesan Indonesia, sehingga kamus Form Request tidak dipakai. Koreksi hanya argumen messages dan dictionary. Kedua jalur tetap memakai rules semula; tidak memindahkan atau menyederhanakan aturan validasi.

## Hasil aktual per batch dan regresi akhir

Semua run memakai snapshot di atas + perubahan yang sudah diterapkan pada saat masing-masing run. Hasil final hanya berlaku pada working diff akhir ini, bukan otomatis pada merge berikutnya.

| Run | Test | Assertion | PASS | Failure | Error | Skipped |
| --- | --- | --- | --- | --- | --- | --- |
| Batch A regresi | 22 | 65 | 22 | 0 | 0 | 0 |
| Batch B regresi | 26 | 174 | 26 | 0 | 0 | 0 |
| Batch C regresi | 28 | 89 | 28 | 0 | 0 | 0 |
| Batch D regresi | 11 | 75 | 11 | 0 | 0 | 0 |
| Feature regresi terkait | 388 | 2867 | 388 | 0 | 0 | 0 |
| Full Dusk tanpa filter | 209 | 1897 | 209 | 0 | 0 | 0 |

Setiap koreksi juga diuji terarah sebelum regresi batch. Batch C regresi memilih seluruh auth/validasi serta full-claim test; partial claim diuji dalam Batch D. Angka per batch dapat tumpang tindih dan tidak dijumlahkan sebagai jumlah kasus unik.

Discovery: 208 kasus lama tetap ditemukan, tidak ada yang dihapus/skip. Jumlah menjadi **209** karena satu test positif baru ProfileCompletenessTest::test_vendor_delivery_settings_create_business_profile_when_explicitly_submitted. Test omission lama tetap membuktikan row=0; test baru membuktikan pengiriman setting delivery valid memang membuat profil. Tidak ada duplicate class.

Probe teknis di luar repository (tidak masuk discovery full suite): urutan WebDriver lama menghasilkan input time start kosong, end 16:00, tipe time, bahasa en-US. Test kemudian mengisi value ISO 10:00/16:00, dispatch input/change, dan assert kedua value sebelum submit; validator aplikasi tetap. Bukti JSON/screenshot tersimpan bersama evidence.

## Status 17 temuan pada full suite

| ID | Class / method | Koreksi | Status |
| --- | --- | --- | --- |
| 1 | `AuthenticationSmokeTest::test_public_user_can_register_access_authenticated_page_and_logout with data set #0` | Heading Vendor sesuai role; login/logout tetap | PASS |
| 2 | `FinalSprintUxTest::test_admin_reviews_cancels_then_confirms_only_selected_rejection_on_mobile` | DatabaseMigrations disposable menggantikan cleanup account yang melanggar FK | PASS |
| 3 | `FinalSprintUxTest::test_customer_cannot_submit_forged_delivery_but_can_order_pickup` | Payload forged membawa alamat valid agar mencapai guard offers_delivery | PASS |
| 4 | `OrderPaymentAdditionalBrowserTest::test_customer_cannot_select_another_vendors_payment_method` | Satu JavaScript scope; wait terpisah dari hasil array script() | PASS |
| 5 | `PaymentMethodAdditionalBrowserTest::test_vendor_can_add_transfer_method` | Navigasi create dan radio jenis metode | PASS |
| 6 | `PaymentMethodAdditionalBrowserTest::test_vendor_can_edit_payment_method` | Wait hasil update sebelum assertion | PASS |
| 7 | `PaymentMethodAdditionalBrowserTest::test_vendor_sees_validation_errors_and_qris_section_toggles` | Panel QRIS di form create; pesan validasi Indonesia | PASS |
| 8 | `PaymentMethodAdditionalBrowserTest::test_customer_cannot_access_payment_method_pages` | Assert 403 dan form tidak tersedia | PASS |
| 9 | `PaymentMethodBrowserTest::test_vendor_can_add_edit_and_deactivate_transfer_method` | Pesan toggle kanonik; status Nonaktif dan DB tetap diperiksa | PASS |
| 10 | `PaymentMethodBrowserTest::test_vendor_sees_validation_errors_and_qris_section_toggles` | Kamus pesan Indonesia existing dipakai validator aktif, ditambah pesan string/min/max; disetujui terpisah | PASS |
| 11 | `Pbi08AdminValidationTest::test_admin_rejects_with_notes_and_vendor_sees_them` | Bootstrap modal dengan preview dan konfirmasi row tertentu | PASS |
| 12 | `ProfileCompletenessTest::test_basic_vendor_update_without_business_controls_does_not_create_business_row` | Omission seluruh field usaha/delivery + satu positive case setting delivery | PASS |
| 13 | `VendorDonationStatusTest::test_vendor_sees_remaining_stock_after_partial_donation_claim` | Wait claim-reference sebelum assertion/switch role | PASS |
| 14 | `VendorDonationStatusTest::test_vendor_sees_out_of_stock_status_after_entire_donation_is_claimed` | Buka dropdown dan wait expanded sebelum logout | PASS |
| 15 | `VendorDonationTest::test_vendor_can_create_a_donation_listing` | Probe type=time mereproduksi start kosong; isi ISO + input/change + assert value | PASS |
| 16 | `VendorOrderTest::test_vendor_can_filter_orders_and_see_payment_marking_and_snapshot_in_browser` | Wait query filter, hilangnya row pending, dan row confirmed | PASS |
| 17 | `VendorPaymentVerificationBrowserTest::test_vendor_can_verify_marked_payment` | Wait hasil verifikasi, tetap assert paid dan tombol completion | PASS |

## Batas keamanan dan reproduksi

Dusk dijalankan hanya melalui runner lokal existing `C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/output/run-dusk-local.php` dengan `-c phpunit.dusk.xml`, tanpa filter untuk run full. Guard sebelum run memverifikasi database santap_dusk, port33077, dan datadir testing terpisah. DatabaseMigrations hanya mereset schema disposable testing melalui guard DuskTestCase. Tidak mengakses database demo atau menukar .env.

Hash .env, .env.dusk.local, .env.backup, composer.lock, package-lock.json, config/app.php dan config/database.php identik sebelum/sesudah. Syntax file PHP berubah, discovery, duplicate-class audit dan git diff --check diverifikasi. Tidak menambah sleep/pause statis, menaikkan timeout global, menghapus test, atau skip test. Aset build existing dipakai; tidak ada perubahan CSS/JS/dependency.

Feature regresi terkait mencakup PBI-40/41/42, payment methods/order payment/vendor verification, Vendor orders/monitoring, profile, authentication/authorization, delivery UX, approval/rejection, donation claims dan PBI-34/35/36 stock. Ini bukan klaim seluruh Feature suite atau uji concurrency baru; jangan menyamakan test sequential dengan bukti simultan.

Bukti: `C:/Users/Alil Ghizra/Documents/ChatGPT/PPL/dusk-stabilization/`: A/B/C/D target/regression XML+output, final-feature.xml, full-dusk.xml, full-dusk.txt, final-summary.json, discovery-comparison.json, time-input-probe.json, proposal-10-validation-messages.diff dan final.diff. Approval #10 diberikan PM sebelum file aplikasi diubah.

## Pengelompokan lima commit — final review PM

1. Pembayaran PBI-22–24: dua file pesan aplikasi dan empat browser tests pembayaran/QRIS/ownership/verification.
2. Fixture, profil, dan delivery: FinalSprintUxTest dan ProfileCompletenessTest; FK aplikasi tetap.
3. Authentication dan validasi Admin: AuthenticationSmokeTest dan Pbi08AdminValidationTest.
4. Donasi, stok, dan sinkronisasi pesanan Vendor: VendorDonationStatusTest, VendorDonationTest, dan VendorOrderTest.
5. Dokumentasi stabilisasi Dusk ini.

Pengelompokan lima commit disetujui PM setelah review hasil verifikasi. Source PHP pada review final diverifikasi identik dengan hash snapshot pengujian di evidence. Tidak menjalankan ulang test atau mengubah database pada review/commit ini; hasil PASS berasal dari run yang tercatat di atas.

Satu full run yang lulus menunjukkan snapshot ini lolos skenario yang dijalankan; bukan jaminan tidak pernah flaky, uji beban, audit seluruh legacy, atau perubahan ownership tim. Publikasi branch melalui push/PR tetap memerlukan izin terpisah. Hasil verifikasi harus tetap dikaitkan dengan snapshot yang tercatat.

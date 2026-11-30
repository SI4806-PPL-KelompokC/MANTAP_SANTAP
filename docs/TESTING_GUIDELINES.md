# SANTAP — Panduan Resmi Pengujian Sprint 1

Status: panduan operasional disetujui PM Alil. Tanggal: 17 November 2026.
Deadline: **18 November 2026, pukul 17.00 WIB**.
Cakupan: PBI-01–21 dan 24 flow logis F00–F23.

Dokumen ini adalah rencana/prosedur, bukan laporan test lulus. Seluruh hasil awal **NOT RUN**. Readiness READY bukan PASS. Snapshot kode: Alil_SPRINT1; periksa ulang versi integrasi sesudah merge terbaru sebelum eksekusi, khususnya PBI-06, 09, 15, 18. Penyusunan panduan tidak menjalankan automated tests, installation, migration, server, atau perubahan kode aplikasi.

## Status pemeliharaan — 30 November 2026

Review dokumentasi memakai branch `Alil_SPRINT1`, HEAD `ca93db368ba8f9c2f164e19d04204b52f0447ee5`, dengan cleanup lokal dan perubahan Markdown yang belum di-commit. **Tidak ada test yang dijalankan pada review ini; hasil runtime versi ini NOT RUN.** HEAD saja tidak merepresentasikan working tree dirty; saat run catat commit, diff nonrahasia, waktu WIB, tester, environment, filter, output dan JUnit.

Deadline18 November, readiness/PENDING PBI-06/09/15/18, register F00–F23, inventaris jumlah method/dataset dan risiko pada bagian4–7/11 adalah **snapshot rencana Sprint 1 tanggal17 November**, bukan keadaan HEAD sekarang. Commit asal rencana dan artefak run tidak tercantum: **NEEDS CONFIRMATION**. Pertahankan untuk riwayat; jangan menggunakannya untuk menyatakan fitur sekarang belum ada atau sudah PASS. Bagian8–10 tetap menjadi prosedur; periksa kode/env aktual sebelum eksekusi.

Pemeriksaan file saat review menemukan FoodListingCancelBrowserTest, FoodListingCreateBrowserTest, FoodListingUpdateBrowserTest, SpecialDiscountBrowserTest, SpecialDiscountCustomerBrowserTest, VendorDonationTest/StatusTest serta DonationClaimTest dan test akses/visibilitas/detail donasi. Maka pernyataan lama “Dusk belum tersedia PBI04–18” tidak berlaku sebagai inventaris saat ini. Keberadaan file bukan audit penuh coverage atau PASS. Empat class Authentication/Profile tetap tersedia; jumlah PASS/dataset harus diambil dari run pada snapshot yang dicatat, bukan tabel historis18 kasus.

Bukti simultan belum ditemukan pada skenario dua relawan yang ditelaah: Feature `test_two_relawan_cannot_oversell_available_quantity` dan Browser `test_multiple_relawan_can_claim_partial_portions_until_stock_is_exhausted` berurutan. PBI-17 Completion perlu pembuktian overlap MySQL. Definisi aktif lintas lifecycle tetap perlu keputusan; DEC-012 dan DEC-006 tetap PROPOSED.

Untuk pekerjaan dan jadwal baru gunakan [SPRINT2_PLAN.md](SPRINT2_PLAN.md) dan [INTEGRATION_GUIDE.md](INTEGRATION_GUIDE.md). Panduan ini tidak menyetujui ulang deadline lama atau kontrak Sprint 2.

## 1. Sumber dan prinsip pengujian

Sumber: [AI_TEAM_GUIDELINES.md](../AI_TEAM_GUIDELINES.md), [TEAM_DECISIONS.md](TEAM_DECISIONS.md), [UI_TESTING_FOUNDATION.md](UI_TESTING_FOUNDATION.md), proposal FINAL PROPOSAL_SANTAP.pdf Bab 5.1/Tabel 18, seluruh dokumentasi PBI tersedia (01, 02, 03, 04, 05, 10, 11, 16, 17), serta implementasi/test aktual. Angka PASS historis pada dokumentasi bukan hasil run versi terbaru.

Menurut informasi dosen yang disampaikan melalui tim dan diteruskan PM:
- Testing boleh per PBI maupun per fitur/kelompok PBI.
- Harus mencakup happy path dan positive case dengan teknik pengujian yang tepat.
- Tambahkan negative case dan authorization testing sesuai risiko.

**Happy path adalah salah satu bentuk positive testing**, yaitu perjalanan utama berhasil dengan data normal. Setiap fitur/kelompok PBI wajib mempunyai happy path, variasi valid/positif yang relevan, dan skenario negatif sesuai kebutuhan. Halaman bisa dibuka belum membuktikan fungsi selesai. Negative flow tidak harus menduplikasi happy path jika positive case fitur sudah terlacak pada flow lain.

Teknik:
- **EP:** partisi data/role/kondisi valid dan invalid.
- **BVA:** nilai tepat di bawah/pada/di atas batas, termasuk stok dan tanggal relatif terhadap run.
- **Decision Table:** kombinasi role, owner, approval, status, stok, eligibility.
- **State Transition:** perpindahan status dan penolakan transisi ilegal/berulang.
- **Concurrency integration:** request benar-benar overlap melalui proses/koneksi MySQL independen; bukan dua POST berurutan.

Dusk membuktikan perjalanan UI/form nyata. PHPUnit mendukung business rules, boundary, authorization, ownership, integritas database dan rollback. Manual verification melengkapi tampilan/navigasi; manual PASS tidak boleh dilabeli Dusk PASS. SQLite :memory: bukan bukti concurrency MySQL.

Tidak mencakup payment, delivery lengkap, konfirmasi pickup, bukti distribusi, Volunteer Verification atau PBI Sprint 2. Pilih pickup pada order baseline. Jangan memperluas scope hanya karena field/status Sprint 2 sudah tersedia.

## 2. Klaim parsial resmi dan audit kesesuaian

**DEC-016 APPROVED** adalah refinement permanen terhadap proposal, bukan aturan sementara Sprint 1:
- Satu listing donation boleh diklaim beberapa relawan berbeda.
- Masing-masing memilih porsi tersedia; jumlah integer positif, tidak melebihi sisa stok.
- Total alokasi klaim berhasil tidak melampaui stok tersedia.
- Klaim aktif duplikat relawan sama pada listing sama ditolak tanpa pemotongan stok tambahan.
- Listing tidak eligible tidak boleh diklaim.
- Verifikasi organisasi merupakan mekanisme terpisah dan belum menjadi syarat klaim.

Untuk fixture tanpa replenishment/cancellation: jumlah porsi klaim berhasil + sisa stok = stok awal. Listing completed karena stok habis tidak membuktikan distribusi selesai.

DEC-012 tetap PROPOSED untuk kontrak schema yang lebih luas; DEC-006 tetap PROPOSED. Persetujuan DEC-016 tidak otomatis mengesahkan semua kolom, lifecycle, cancellation/restock atau verifikasi pada keputusan lain. Referensi DEC-012 pada PBI-16/17 tetap benar sebagai schema PROPOSED; gunakan DEC-016 untuk expected perilaku klaim.

| Aturan | Implementasi aktual yang dibaca | Kesesuaian/gap |
| --- | --- | --- |
| Beberapa relawan berbagi porsi | Store membuat klaim per user/quantity dan mengurangi stok; tidak melarang user berbeda | Selaras secara struktur. Bukti positif dua user sama-sama berhasil masih perlu |
| Batas stok | Transaction dan lockForUpdate pada listing sebelum cek/pengurangan | Selaras secara struktur; request simultan belum dibuktikan |
| Duplikat aktif | Backend/UI hanya mencari status claimed | Terlindungi untuk claimed. Jika picked_up/distributed termasuk aktif, kode belum melindungi: gap definisi/lifecycle, perlu PM, bukan otomatis dianggap PASS |
| Eligibility | donation + approved + active + stok>0 + expiry tidak lampau; auth/role:relawan | Selaras secara struktur. BVA kemarin/hari ini/besok perlu; ekspresi tanggal store berbeda dari list/detail |
| Tanpa gate organisasi | Tidak ditemukan syarat verifikasi organisasi pada route/request klaim | Selaras; jangan menambahkan fixture/requirement organisasi |
| Detail klaim | View lokasi/jadwal dan route sudah ada | PBI-18 tetap PENDING menurut PM; view bukan bukti acceptance |
| Concurrency | Test two_relawan_cannot_oversell_available_quantity mengirim POST berurutan | Bukti sequential stale-stock saja, bukan race condition |
| Lifecycle | Kode membolehkan re-claim setelah cancelled/completed; saat stok habis listing menjadi completed | Catat perilaku existing; bukan persetujuan lifecycle/restock Sprint 2 |

Audit statis bukan runtime verification. Tidak ada kode yang diubah. Perilaku tidak sesuai expected resmi menjadi FAIL setelah dibuktikan; expected belum jelas menjadi BLOCKED, bukan disesuaikan agar cocok aplikasi.

## 3. Pembagian tujuh anggota

| Anggota | Ownership | Flow utama | Kolaborasi |
| --- | --- | --- | --- |
| Alil | 01–03 | F00–F03; koordinasi F23/laporan | Versi integrasi, bukti, defect dan regresi |
| Michael | 04–06 | F04–F06 | Fixture pending/cancelled untuk integrasi |
| Gladys | 07–09 | F07–F09 | Approval pada F12/F16, tanpa happy path duplikat |
| Queen | 10–12 | F10–F11; assertion12 pada F12 | Hafsya runner utama F12 |
| Farhan | 13–15 | F16–F17, F22 | Review data donation dengan Melita |
| Melita | 16–18 | F18–F21 | Concurrency MySQL bersama Hafsya |
| Hafsya | 19–21 | F12–F15 | Queen review katalog; berbagi pendekatan concurrency |

Grouped flow mempunyai satu owner runner dan assertion terpisah tiap PBI. Jangan masing-masing membuat flow identik. Factory/fixture dipakai untuk pengujian terisolasi; hanya flow integrasi terpilih mengulang perjalanan lintas role lengkap. Masing-masing developer memakai database/server lokal sendiri; jangan dua Dusk bersamaan pada checkout/database/port sama.

## 4. Matriks seluruh PBI

Tersedia berarti kode ditemukan, bukan Done/PASS. Readiness PBI-06, 09, 15, 18 wajib diperiksa kembali setelah merge terbaru. Ownership tetap mengikuti PM meskipun controller/view bersama.

| PBI | Owner | Fungsi | Status implementasi snapshot | Strategi target | Digabung dengan | Flow |
| --- | --- | --- | --- | --- | --- | --- |
| 01 | Alil | Melihat profil | Tersedia; Feature/Dusk ada | GROUPED | 02 | F01, F03 |
| 02 | Alil | Memperbarui profil | Tersedia; Feature/Dusk ada | GROUPED | 01 | F01, F03 |
| 03 | Alil | Kelengkapan sesuai role | Tersedia; Feature/Dusk ada | INDIVIDUAL | — | F02, F03 |
| 04 | Michael | Menambah makanan | Tersedia; Feature ada | GROUPED | 05 | F04, F05 |
| 05 | Michael | Mengubah makanan | Tersedia; Feature ada | GROUPED | 04 | F04, F05 |
| 06 | Michael | Membatalkan makanan | PENDING; endpoint belum ditemukan | INDIVIDUAL | — | F06 |
| 07 | Gladys | Daftar pengajuan pending | Tersedia; Feature daftar/akses | GROUPED | 08 | F07, F08 |
| 08 | Gladys | Menyetujui pengajuan | Route/controller ada; test transisi belum ada | GROUPED | 07 | F07, F08 |
| 09 | Gladys | Tolak dengan catatan revisi | PENDING; endpoint/penyimpanan catatan belum ditemukan | INDIVIDUAL | — | F09 |
| 10 | Queen | Membuat diskon | Tersedia; Feature ada | GROUPED | 11 | F10, F11 |
| 11 | Queen | Edit/nonaktifkan diskon | Tersedia; Feature ada | GROUPED | 10 | F10, F11 |
| 12 | Queen | Daftar/detail diskon | Tersedia via OrderController; Dusk katalog belum ada | GROUPED | 19, 21 | F12 |
| 13 | Farhan | Menyediakan donation | Tersedia via form FoodListing bersama | GROUPED | 14; integrasi07/08 | F16 |
| 14 | Farhan | Daftar/detail donation | Tersedia via controller klaim; Feature ada | GROUPED | 13 | F16, F17 |
| 15 | Farhan | Vendor melihat ketersediaan | PENDING; daftar umum punya sebagian status/porsi | INDIVIDUAL | — | F22 |
| 16 | Melita | Klaim per porsi | Kode/Feature ada; perilaku DEC-016 APPROVED | GROUPED | 18 | F18, F20 |
| 17 | Melita | Cegah duplikat/overselling | Kode/Feature untuk claimed; simultan belum terbukti | INDIVIDUAL | — | F19–F21 |
| 18 | Melita | Detail klaim/lokasi/jadwal | PENDING menurut PM; sebagian view ada | GROUPED | 16 | F18 |
| 19 | Hafsya | Memilih jumlah/membuat order | Tersedia; Feature/Dusk ada | GROUPED | 12, 21 | F12 |
| 20 | Hafsya | Memeriksa stok order | Tersedia; overstock Feature/Dusk ada | INDIVIDUAL | — | F13, F15; assertion suksesF12 |
| 21 | Hafsya | Detail/status awal order | Tersedia; Feature/Dusk ada | GROUPED | 12, 19 | F12, F14 |

GROUPED tetap memerlukan negative/authorization terarah. INDIVIDUAL dapat memperoleh assertion tambahan dalam integrasi tanpa membuat happy path duplikat.

## 5. Register 24 flow F00–F23

READY: test/prosedur tersedia untuk dijadwalkan setelah environment diperiksa. PENDING: implementasi/automation/assertion belum siap. BLOCKED: sarana penting atau expected belum jelas. NOT RUN/PASS/FAIL/BLOCKED adalah hasil case, terpisah dari readiness flow.

Precondition umum: versi integrasi tercatat, MySQL santap_dusk terisolasi, aset build, Chrome/driver cocok, aplikasi loopback8011. Akun fixture VendorA/B, CustomerA/B, RelawanA/B, Admin dan guest. Gunakan data unik dan tanggal relatif terhadap run.

Jenis: P positive, N negative, A authorization, I integration. Semua hasil awal NOT RUN.

| ID/nama | PBI / owner | Precondition dan langkah inti | Expected result yang dapat ditelusuri | Jenis | Dusk / readiness |
| --- | --- | --- | --- | --- | --- |
| F00 Authentication | Shared / Alil | Register role publik, login/dashboard/logout, kunjungi protected page | Role valid; admin tak ditawarkan publik; akses session/redirect benar | P, A | AuthenticationSmokeTest; READY |
| F01 Lihat/edit profil | 01/02 / Alil | Data awal; lihat-edit-simpan-buka ulang; manipulasi query user | 01:data sendiri. 02:update persisten; akun lain tidak berubah | P, A | ProfileTest+ProfileUpdateTest; READY |
| F02 Completeness | 03 / Alil | Role matrix; Vendor lengkapi lalu kosongkan field | Field wajib sesuai role; dinamis; satu vendor profile; address pribadi opsional | P, N | ProfileCompletenessTest; READY |
| F03 Validasi/akses profil | 01–03 / Alil | Guest; user kirim nama kosong/invalid dan field sensitif | Guest ditolak; error/old input benar; role/email/ownership tidak berubah | N, A | Dusk sebagian+Feature tampering; READY cakupan existing |
| F04 Buat/edit listing | 04/05 / Michael | Vendor buat donation/discount lalu edit pending | 04:owner, stok, mekanisme, pending benar. 05:update persisten | P | Belum ada; Feature ada; PENDING automation |
| F05 Proteksi listing | 04/05 / Michael | Invalid data, VendorB, listing processed | Invalid ditolak; non-owner403; processed tidak editable; data tetap | N, A | Belum ada; Feature ada; PENDING automation |
| F06 Cancel listing | 06 / Michael | Fitur selesai; cancel eligible lalu coba proses | Cancel persisten; tidak diproses lanjut; ownership ditegakkan | P, N, A, I | Belum ada; PENDING implementasi |
| F07 Antrean/approve | 07/08 / Gladys | Pending/approved/rejected; Admin lihat dan approve | 07:hanya pending. 08:approved+active, keluar antrean, stok tetap | P, I | Belum ada; Feature transisi belum ada; PENDING |
| F08 Approval ilegal/ulang | 07/08 / Gladys | Guest/non-admin; listing sudah diproses | Redirect/403; reapproval ditolak tanpa perubahan stok/status transaksi | N, A | Belum ada; Feature akses saja; PENDING |
| F09 Reject/catatan | 09 / Gladys | Fitur selesai; Admin reject, Vendor baca; catatan invalid | Rejected+catatan persisten/terlihat owner; tak dipublikasikan; invalid tak memproses | P, N, A, I | Belum ada; PENDING implementasi/field catatan |
| F10 Kelola diskon | 10/11 / Queen | Create-update-toggle; varian pending/approved | 10:discount/harga/stok/pending. 11:update, cancel, reactivate sesuai approval | P | Belum ada; Feature ada; PENDING automation |
| F11 Proteksi diskon | 10/11 / Queen | Harga/porsi invalid, non-owner, donation, completed | Validasi/ownership benar; completed terlindungi; invalid tidak tersimpan | N, A | Belum ada; Feature ada; PENDING automation |
| F12 Katalog sampai order | 12/19/20/21 / Hafsya+Queen | Customer pilih katalog approved/active, detail, jumlah, submit | 12:harga, porsi, lokasi, jadwal benar. 19:order/item. 20:stok tepat. 21:kode, total, pending/unpaid | P, I | Order happy path ada tetapi langsung form; PENDING assertion katalog/integrasi |
| F13 Order overstock | 20 / Hafsya | Stok3, pesan5 | Error; order/item tidak tercipta; stok3 | N | SpecialDiscountOrderTest; READY |
| F14 Ownership order | 21 / Hafsya | OrderA; CustomerB buka URL | 403; kode/detail A tidak bocor | A | SpecialDiscountOrderTest; READY |
| F15 Order simultan | 20 / Hafsya | Dua customer, stok terbatas, proses/koneksi MySQL independen | Total berhasil<=stok; stok>=0; tidak ada record parsial | N, I | Harness simultan belum ada; BLOCKED |
| F16 Publikasi donation | 13/14+07/08 / Farhan | Vendor create; Relawan cek sebelum/sesudah Admin approve | 13:donation tanpa harga. 14:hanya setelah approval, detail/lokasi/jadwal benar | P, I | Belum ada; Feature sebagian; PENDING automation |
| F17 Filter donation | 14 / Farhan | Pending/rejected/cancelled/habis/expired/discount; list+directURL | Hanya eligible; directURL invalid dan role salah ditolak | N, A | Belum ada; Feature sebagian; PENDING automation |
| F18 Klaim parsial/detail | 16/18 / Melita | PBI18 siap; stok10; A klaim3, B klaim2; buka ulang tiket | 16:dua klaim owner/jumlah benar, stok5. 18:lokasi/jadwal persisten, akses terlindungi | P, A, I | Belum ada; Feature sebagian; PENDING18+automation |
| F19 Duplikat aktif | 17 / Melita | A punya claimed, sisa cukup; A ulangi, B klaim valid | A ditolak tanpa potong/record tambahan; B boleh; UI alert/link tiket benar | P, N, A | Belum ada; Feature duplikat ada; PENDING automation; status aktif lain lihat gap |
| F20 Klaim invalid | 16/17 / Melita | Eligibility/quantity matrix; directPOST; role salah | Invalid ditolak tanpa perubahan; valid boundary boleh; tanpa syarat organisasi | P, N, A | Belum ada; Feature sebagian; PENDING automation |
| F21 Klaim simultan | 17 / Melita | Request overlap: user berbeda dan user sama | Berbeda boleh bila total cukup; overstock ditolak; user sama maksimal satu claimed; stok konsisten | P, N, I | Harness simultan belum ada; BLOCKED |
| F22 Monitor donation | 15 / Farhan | PBI15 siap; sebelum/sesudah klaim sebagian/habis | Stok/status sesuai transaksi, hanya listing owner; tidak mencampur status tiket/listing | P, A, I | Belum ada; PENDING implementasi |
| F23 Navigasi/mobile | Halaman tersedia / Alil+owner | Empat role; entrypoint, form, hasil desktop/mobile | Fungsi bisa ditemukan; navbar/form/error terbaca; tak overflow/link salah | P, A, I | Dusk mobile sebagian+manual; READY halaman tersedia saja |

Setelah DEC-016, blocker aturan exclusive-vs-parsial F18–F21 dicabut. F18 masih menunggu implementasi18, F19/F20 automation, F21 concurrency. Snapshot: **7 READY, 15 PENDING, 2 BLOCKED**. Ini bukan jumlah PASS atau jumlah method. F23 tidak mengesahkan halaman PENDING.

### Automation existing untuk dipakai ulang

| Class pada tests/Browser | Kasus termasuk provider | Cakupan |
| --- | --- | --- |
| AuthenticationSmokeTest | 5 | Register3role, login/logout, guest, mobile |
| ProfileTest | 3 | Data sendiri/query, nullable/mobile, guest |
| ProfileUpdateTest | 3 | Edit/simpan/clear, validation mobile, guest |
| ProfileCompletenessTest | 4 | Vendor lengkap/kosong, Customer/Relawan, Admin |
| SpecialDiscountOrderTest | 3 | Order/detail/stok, overstock, ownership |
| Total | 18 (15 method) | Bukan 18 PBI atau 24 flow penuh |

Feature pendukung: AuthenticationTest, RoleAuthorizationTest, AdminSeederTest, SharedUserMigrationTest; ProfileTest/Update/Completeness; FoodListingTest/Update; Admin/FoodSubmissionValidationTest; SpecialDiscountTest; DonationClaimTest; SpecialDiscountOrderTest. Periksa assertion, bukan nama test saja. Dusk belum tersedia untuk PBI04–18 pada snapshot ini (profil03 tersedia).

## 6. Kasus konkret dan teknik

ID: Fxx-HP01 happy path, Fxx-P01 variasi valid, Fxx-N01 negative, Fxx-A01 authorization, Fxx-C01 concurrency. Dataset berbeda expected/actual dicatat terpisah. Tabel adalah rekomendasi/pemetaan existing, bukan klaim semua case sudah otomatis tersedia.

| Flow | Happy path/variasi positif | Negative/authorization/batas | Teknik |
| --- | --- | --- | --- |
| F00 | HP:register Customer-dashboard-logout; P:Vendor/Relawan, login existing/Admin internal | PublicPOST admin ditolak; credential salah; guest protected; relawan tanpa organisasi boleh | EP role/credential; State Transition |
| F01 | HP:lihat-edit-baca ulang; P:phone internasional, address kosong, empat role via Feature | Query ID lain tidak mengganti target; akun lain tak tampil/berubah | EP role/nullable; persistence |
| F02 | HP:Vendor phone+usaha; P:Customer/Relawan phone, Admin nama/email, address pribadi kosong | Vendor hilang1field; clear kembali incomplete; non-Vendor business fields ditolak | Decision Table role/field; State Transition |
| F03 | HP fitur F01/F02; P:nama1/255, phone30, address2000 | Nama kosong/256, phone31, address2001, business name256/address2001, array, forged role/email/owner | BVA panjang; EP tipe/role; Feature forgedPOST |
| F04 | HP:donation5 lalu edit7; P:discount harga0/>0, persen kosong/1/100, foto valid | Invalid pada F05; setiap mechanism assert price/stock | EP mechanism; BVA price/persen |
| F05 | HP fitur F04; P:expiry hariini/besok, jumlah1, end sesudah start | Qty0/-1/pecahan, expiry kemarin, end sama/sebelum start, foto invalid/>2048KB, non-owner, processed | BVA qty/date/time/file; Decision Table |
| F06 | HP:cancel listing eligible; P:fixture owner lain sesuai kontrak final | Guest/non-owner, cancel ulang, proses cancelled ditolak; processed mengikuti aturan resmi | State Transition; Decision Table; tanpa asumsi restock |
| F07 | HP:approve pending donation; P:pending discount, emptyqueue | Approved/rejected tak masuk antrean; assert kedua status+stockDB | EP mechanism; State Transition |
| F08 | HP fitur F07; P:approve pending sah | Guest/non-admin, reapprove approved/rejected, cancel-vs-approve | Decision Table role/approval/availability; State Transition |
| F09 | HP:reject+catatan lalu Vendor baca; P:catatan valid lain | Catatan kosong, limit±1 jika max resmi sudah ada, non-admin, keputusan ulang, owner visibility | EP; State Transition; BVA setelah field resmi |
| F10 | HP:create-edit-cancel; P:reaktivasi approved->active, pending->pending, persen kosong | Negative F11; cancelled tidak orderable | State Transition; EP approval |
| F11 | HP fitur F10; P:price0, stock0/1, persen1/100 | Price-1, stock-1/pecahan, persen0/101, non-owner/non-vendor, completed/donation | BVA; Decision Table |
| F12 | HP:katalog stok8, price25000, pesan3 ->total75000/sisa5; P:qty1/exact stock, kategori valid, katalog kosong | Pending/rejected/cancelled/zero/donation tidak tampil; directdetail invalid; expiry sebagai gap; decimal valid via Feature | EP eligibility; BVA; Decision Table; integrasi |
| F13 | HP di F12; P:qty1, stock-1, stock pada fixture baru | Qty stock+1/0/-1/pecahan; stok berubah sebelum submit; order/item tak parsial | BVA; EP integer; State Transition |
| F14 | P:owner buka order sendiri pada F12/case valid | B akses A, guest/non-customer; kode/data tak bocor | Decision Table auth/role/owner |
| F15 | P:dua customer simultan2+3 dari5 boleh sama-sama sukses | 4+3 dari5 hanya yang muat; stok1 dua qty1 satu berhasil; assert semua record+stock | Concurrency MySQL; BVA kapasitas |
| F16 | HP:create donation10-approve-Relawan detail; P:foto kosong/valid, stok sebagian tetap terlihat | Sebelum approve tak tampil; mechanism/role salah tak bocor | State Transition; EP; integrasi |
| F17 | P:approved/active/stock1/expiry hariini dan besok tampil | Satu kondisi invalid per fixture:pending/rejected/cancelled/completed/stock0/expired/discount; directURL/role | Decision Table eligibility; BVA stock/date |
| F18 | HP:A3+B2 dari10 ->sisa5 dan tiket masing-masing; P:B ambil sisa5 ->0 | Owner tetap bisa baca tiket saat listing habis; relawan lain ditolak; lokasi/jadwal listing benar | EP relawan berbeda; BVA; State Transition; integrasi |
| F19 | P:B boleh setelah A selama cukup; klaim pertama HP F18 | A claimed lalu POST kedua:stok/record tetap; UI alert/link; picked_up/distributed dicatat gap | Decision Table same-user/active/stock; State Transition |
| F20 | P:qty1/exact remaining, notes kosong/1000, relawan tanpa organisasi | Qty0/-1/pecahan/remaining+1, notes1001, expiry kemarin, listing tidak eligible/role salah | BVA qty/notes/date; EP; Decision Table |
| F21 | P:A3+B2 simultan dari5 ->dua sukses/sisa0 | A4+B3 dari5 sebagian ditolak; A dua request simultan saat belum claimed ->satu saja; conservation | Concurrency MySQL overlap; BVA kapasitas |
| F22 | HP:Vendor donation10-klaim3-sisa7-habis0; P:dua listing sendiri beda kondisi | Vendor lain tidak bocor; claimed tiket bukan availability listing; refresh aktual | State Transition; Decision Table; integrasi |
| F23 | HP:menu role menuju fitur; P:desktop1440, mobile390/500, teks panjang, empty/error | Overflow, link mati, menu salah, foto missing; admin/customer entrypoint saat audit belum di navbar | EP viewport/role; exploratory manual+Dusk |

Tiap case harus punya data, langkah dan expected spesifik. Negative yang tertahan HTML browser bukan bukti validasi server: gunakan Dusk server-validation scenario yang sesuai atau PHPUnit request langsung.

### Decision table minimum klaim

| Relawan login | Listing eligible | Qty valid<=sisa | Claimed user sama | Expected |
| --- | --- | --- | --- | --- |
| Ya | Ya | Ya | Tidak | Terima; user berbeda boleh mengambil sisa |
| Ya | Ya | Ya | Ya | Tolak duplikat; stock/record tetap |
| Ya | Ya | Tidak | Apa pun | Tolak; stock/record tetap |
| Ya | Tidak | Apa pun | Apa pun | Tolak; stock/record tetap |
| Tidak/guest | Apa pun | Apa pun | Apa pun | Guest redirect/401 sesuai request; role salah403 |

Eligible: donation, approved, active, stok>0, expiry>=hariini. Tabel tidak menetapkan prioritas pesan untuk beberapa kondisi invalid sekaligus.

### Keterbatasan simultan

F15/F21 BLOCKED sampai tersedia sarana overlap terkontrol: dua proses/koneksi independen, start barrier/koordinasi, timestamp overlap, hasil kedua request, snapshot final database. Dua browser atau request satu per satu bukan bukti. Server single-worker dapat menserialkan request sebelum database; jangan mengklaim row-lock concurrency dari kondisi itu. Dua request terkontrol cukup untuk skenario dasar, bukan bukti semua interleaving.

Jika belum tersedia sebelum deadline, laporkan BLOCKED concurrency dan batas bukti sequential; jangan mengubah status menjadi PASS karena sequential berhasil.

## 7. Cara mengisi Test Case Template.xlsx

**Keterbatasan:** workbook Test Case Template.xlsx tidak ditemukan pada repository maupun folder kerja audit. Sheet, header, dropdown, formula dan koordinat sel belum diverifikasi. Pemetaan di bawah adalah makna isian, bukan salinan kolom aktual. Saat file tersedia, gunakan kolom ekuivalen template dosen, pertahankan struktur/formula, dan minta PM memvalidasi pemetaan sebelum pengumpulan. Jangan membuat workbook pengganti tanpa instruksi.

| Makna kolom | Isi |
| --- | --- |
| Test Case ID | F18-P01; unik per case/dataset |
| Feature/PBI/Flow | Donation Claim; PBI16 dan18; F18 |
| Scenario/Objective | Relawan berbeda dapat mengambil porsi tersisa |
| Technique/Type | EP relawan berbeda; positive/integration |
| Preconditions | Versi, role, fixture, stock10, approved/active, expiry besok |
| Test Data | A qty3, B qty2; data fixture tanpa rahasia |
| Steps | Bernomor, reproducible, termasuk pergantian session |
| Expected | Pisahkan assertion tiap PBI dan integritas stock |
| Actual | Observasi setelah run; sebelumnya: Belum dijalankan |
| Status | NOT RUN/PASS/FAIL/BLOCKED; map dropdown ekuivalen |
| Tester/Date | Nama, tanggal/jam, WIB |
| Evidence/Remarks | Folder run, output/XML/screenshot, commit, dirty flag, bug/blocker |

Contoh rencana pengisian (bukan hasil nyata):
- ID F18-P01; Feature Donation Claim; PBI16:parsial dan18:detail.
- Teknik EP relawan berbeda; positive integration.
- Precondition: A/B relawan, listing stock10 approved/active, expiry besok, PBI18 siap.
- Langkah: 1.LoginA klaim3. 2.Buka tiketA, cek lokasi/jadwal. 3.Logout/loginB, klaim2 listing sama. 4.Buka tiketB. 5.Periksa stock.
- Expected16:dua tiket owner/jumlah benar, stock5. Expected18:lokasi/jadwal benar setelah refresh.
- Actual:Belum dijalankan; Status:NOT RUN; flow masih PENDING18 pada snapshot.
- Tester/tanggal/bukti diisi saat eksekusi, tidak diisi dengan hasil rekaan.

Contoh negative F19-N01: A punya claimed3 dari stock10, POST lagi2. Expected validation error, claim tetap1, stock tetap7. Teknik Decision Table+State Transition. Actual Belum dijalankan.

Satu grouped run boleh menjadi bukti beberapa PBI, tetapi expected/actual harus terpisah. Jika16 berhasil dan18 gagal, 18 tetap FAIL. Jangan merata-ratakan case gagal menjadi PASS fitur. Simpan hasil perowner, misalnya SANTAP_S1_Melita_TestCases.xlsx sesuai penamaan final PM; jangan menimpa template asli.

## 8. Setup dependency dan database

Semua command berikut adalah instruksi untuk developer saat eksekusi nanti; tidak dijalankan dalam penyusunan panduan.

### Software

| Komponen | Baseline |
| --- | --- |
| PHP | Minimal8.4.1 untuk composer.lock aktual/Symfony; composer.json ^8.3 bukan minimum efektif |
| Composer | 2; install dari lock |
| Laravel/Dusk/PHPUnit | 13.39.0/8.7.2/12.5.42 terkunci |
| PHP extensions | composer check-platform-reqs; curl, zip, mbstring, XML/DOM, pdo_mysql, pdo_sqlite; GD untuk test gambar |
| Node | Engine Vite ^20.19.0 atau >=22.12.0; Node24 kompatibel untuk konsistensi |
| UI | Bootstrap5.3.8, Vite8 |
| MySQL | Lokal, disarankan8.4/InnoDB; database santap_dusk |
| Chrome/driver | Chrome aktual dengan ChromeDriver kompatibel; major cocok dan build driver sesuai |

Dusk sudah dev dependency. Tidak perlu composer require laravel/dusk, dusk:install, composer update atau memasang Boost. Hindari composer run setup karena mengandung key generation/migration environment utama.

Windows PowerShell dari root clone masing-masing:

~~~powershell
Set-Location 'D:\Alile\Kulu-Ya-Ku\Sem 5\PPL\santap'
php -v
composer -V
node -v
npm -v
composer install
composer check-platform-reqs
npm ci
npm run build
~~~

Sertakan dev dependencies; jangan --no-dev atau bypass platform requirements. Install dilakukan pertama kali/saat lock berubah, bukan setiap run.

### Database lokal khusus Dusk

Setiap anggota memakai instance lokal sendiri. Login MySQL interaktif:

~~~powershell
mysql -h 127.0.0.1 -P 3306 -u root -p
~~~

Untuk database/user baru yang benar-benar khusus testing:

~~~sql
CREATE DATABASE santap_dusk
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'santap_dusk_user'@'127.0.0.1'
  IDENTIFIED BY '<BUAT_PASSWORD_LOKAL_SENDIRI>';
GRANT ALL PRIVILEGES ON santap_dusk.*
  TO 'santap_dusk_user'@'127.0.0.1';
~~~

Ganti placeholder lokal. Jika database/user sudah ada, periksa dahulu; jangan DROP/recreate. Akun hanya berhak santap_dusk, bukan semua database. Jangan root untuk akun aplikasi test, server bersama, atau data development. Guard memeriksa nama database, bukan host; host lokal dan privilege terbatas tetap wajib.

### Environment Dusk tanpa mengubah .env utama

~~~powershell
if (-not (Test-Path '.env.dusk.local')) {
    if (Test-Path '.env.dusk.example') {
        Copy-Item '.env.dusk.example' '.env.dusk.local'
    } else {
        Write-Host 'Template tidak tersedia: buat .env.dusk.local dari contoh di bawah, hanya untuk database testing.'
    }
}
~~~

Pada snapshot review `.env.dusk.example` tidak ditemukan; jangan menganggap file template disertakan pada clone. Pertahankan `.env.dusk.local` existing. Isi hanya file lokal tersebut:

~~~dotenv
APP_NAME=SANTAP
APP_ENV=dusk
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8011
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=33077
DB_DATABASE=santap_dusk
DB_USERNAME=santap_dusk_user
DB_PASSWORD="<PASSWORD_LOKAL>"
DB_URL=
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false
SESSION_DOMAIN=null
CACHE_STORE=array
QUEUE_CONNECTION=sync
MAIL_MAILER=array
BCRYPT_ROUNDS=4
~~~

Port33077 adalah instance testing terisolasi pada workstation Alil; port3306 pada contoh pembuatan database di atas hanya alternatif instance lokal dengan user khusus. Server dan runner wajib memakai instance/port yang sama dan diverifikasi. Nama santap_dusk saja tidak membuktikan server aman.

APP_ENV harus dusk walau suffix file dusk.local. Jangan commit/share password atau APP_KEY. File lokal sudah di-ignore.

~~~powershell
php artisan key:generate --env=dusk.local
php artisan config:clear --env=dusk.local
php artisan dusk:chrome-driver --detect
& '.\vendor\laravel\dusk\bin\chromedriver-win.exe' --version
~~~

Key generation hanya saat setup pertama jika key test belum tersedia; jangan mengganti key setiap run atau saat server masih berjalan. Jangan key generation tanpa --env=dusk.local. Jika registry Windows keliru, pilih driver sesuai executable Chrome aktual, misalnya php artisan dusk:chrome-driver 157 hanya untuk Chrome157. DUSK_CHROME_BINARY dapat memilih executable nonstandar. Error TLS diselesaikan lewat CA bundle PHP; jangan matikan verification.

Tidak ada command manual reset schema pada panduan ini. Test profile update/completeness memanggil migrate biasa; class lain reset internal (lihat bagian9). Database baru harus kosong sebelum migration awal; migration role menolak users lama berisi data. Jangan hapus data untuk bypass guard.

## 9. Menjalankan server, PHPUnit dan Dusk dengan aman

### Sebelum run

- Port8011/9515 tersedia, hanya loopback; tidak ada runner ganda.
- Config tidak cached, APP_ENV=dusk, DB mysql/santap_dusk, DB_URL kosong.
- Server dan runner memakai file environment/key/database sama.
- Terminal baru tanpa override APP_ENV/DB_* global yang tidak diketahui.
- Aset build tersedia; public/hot tidak menunjuk Vite mati.
- Simpan hash .env untuk verifikasi; tidak mencetak isinya.

Terminal A:

~~~powershell
php artisan serve --env=dusk.local --host=127.0.0.1 --port=8011 --no-reload
~~~

UI development biasa boleh npm run dev pada terminal terpisah. Dusk reproducible gunakan npm run build; Vite dev server tidak diperlukan. Jika server Windows hang, laporkan environment blocker; jangan mengubah shared setup diam-diam.

### PHPUnit Unit/Feature

Di terminal bersih terpisah:

~~~powershell
php artisan test
# Alternatif:
php vendor/phpunit/phpunit/phpunit -c phpunit.xml
# Terarah:
php artisan test --filter=Profile
~~~

phpunit.xml memakai SQLite :memory:. tests/TestCase.php menonaktifkan Vite untuk HTTP tests. Aktifkan GD pada PHP CLI untuk test gambar. Jangan menjalankan Feature dengan environment DB Dusk yang bocor dari terminal lain.

### Dusk tanpa pertukaran .env

artisan dusk standar menukar .env sementara. Untuk aturan .env utama tetap tidak disentuh, gunakan PHPUnit langsung, memuat dotenv lokal ke proses, dan tetap memakai phpunit.dusk.xml serta DuskTestCase existing.

**Runner lokal existing (pilihan workstation Alil):** `C:\Users\Alil Ghizra\Documents\ChatGPT\PPL\output\run-dusk-local.php` dibaca saat review; file di luar repository sehingga tidak tersedia otomatis pada clone. Runner memuat `.env.dusk.local` ke proses, memeriksa mysql/santap_dusk/loopback dan path Chrome/driver, lalu PHPUnit. Ia tidak menukar `.env`; DuskTestCase tetap menjalankan guard. Tidak ada runner baru dibuat oleh dokumentasi ini.

Tiga terminal existing: (1) instance MySQL testing33077 tetap terbuka; (2) server Laravel8011 dengan `--env=dusk.local` tetap terbuka; (3) runner berikut. Command start MySQL bergantung path instalasi/datadir lokal yang sudah diverifikasi; jangan memakai datadir dev/demo atau menebaknya. Sebelum run, verifikasi koneksi ke port33077 memakai database santap_dusk, user terbatas, dan `.env.dusk.local` server/runner sama. Config runner memeriksa nama/host tetapi tidak mengunci port; port33077 tetap harus diverifikasi pengguna.

Contoh **Windows CMD** Terminal3 setelah pemeriksaan tersebut:

~~~bat
set "SANTAP_RUNNER=C:\Users\Alil Ghizra\Documents\ChatGPT\PPL\output\run-dusk-local.php"
php "%SANTAP_RUNNER%" -c phpunit.dusk.xml --filter="(AuthenticationSmokeTest|ProfileTest|ProfileUpdateTest|ProfileCompletenessTest)" --testdox
~~~

`phpunit.dusk.xml` hanya memuat Browser, sehingga nama Feature serupa tidak ikut. `--group=TC-PBI02-04` hanya jika atribut Group ID itu tersedia pada kode aktual. Jangan menebak jumlah case Excel dari jumlah PASS; DataProvider memperluas dataset. Mode Chrome mengikuti runtime existing; dokumentasi ini tidak mengubah headless/visible. Instance dan server dihentikan setelah runner selesai, dengan prosedur shutdown instalasi lokal, tanpa menghapus data.

**Alternatif PowerShell dalam proses** bila runner lokal tidak tersedia: gunakan contoh di bawah; periksa driver/browser dan target server sebelum run. Ini bukan instruksi memasang ulang Dusk atau membuat runner shared baru.

Terminal B, root repository; ini variabel proses, bukan file baru:

~~~powershell
$duskRunner = @'
require 'vendor/autoload.php';
if (!is_file('.env.dusk.local')) {
    throw new RuntimeException('Missing .env.dusk.local');
}
Dotenv\Dotenv::createMutable(getcwd(), '.env.dusk.local')->load();
foreach (['APP_ENV'=>'dusk', 'DB_CONNECTION'=>'mysql', 'DB_DATABASE'=>'santap_dusk', 'DB_HOST'=>'127.0.0.1'] as $key=>$expected) {
    if (($_ENV[$key] ?? '') !== $expected) {
        throw new RuntimeException('Unsafe Dusk setting: '.$key);
    }
}
if (!empty($_ENV['DB_URL'])) {
    throw new RuntimeException('DB_URL must be empty.');
}
if ($driver = ($_ENV['DUSK_CHROME_DRIVER_BINARY'] ?? '')) {
    if (!is_file($driver)) { throw new RuntimeException('Missing configured ChromeDriver.'); }
    Tests\DuskTestCase::useChromedriver($driver);
}
require 'vendor/phpunit/phpunit/phpunit';
'@

$mainEnvHash = if (Test-Path '.env') {
    (Get-FileHash -LiteralPath '.env' -Algorithm SHA256).Hash
} else { $null }

php -r $duskRunner -- -c phpunit.dusk.xml --filter='Profile(Update|Completeness)Test'
$duskExitCode = $LASTEXITCODE

$afterHash = if (Test-Path '.env') {
    (Get-FileHash -LiteralPath '.env' -Algorithm SHA256).Hash
} else { $null }
if ($mainEnvHash -ne $afterHash) {
    throw '.env utama berubah; hentikan aktivitas dan investigasi.'
}
"Exit code: $duskExitCode"
~~~

Dotenv mengisi environment proses PHP saja; tidak membuat .env.dusk atau menukar .env. Driver9515 dimulai otomatis oleh DuskTestCase; jangan menjalankan driver manual pada port sama. Jika PowerShell gagal meneruskan quoting php -r, laporkan error; jangan mengganti ke artisan dusk tanpa memahami pertukaran file.

Setelah variabel runner tersedia:

~~~powershell
# Berdasarkan file/class/method:
php -r $duskRunner -- -c phpunit.dusk.xml tests/Browser/ProfileUpdateTest.php
php -r $duskRunner -- -c phpunit.dusk.xml --filter=ProfileCompletenessTest
php -r $duskRunner -- -c phpunit.dusk.xml --filter=test_admin_basic_profile_is_complete

# Full suite hanya pada database disposable yang diperiksa:
php -r $duskRunner -- -c phpunit.dusk.xml
~~~

**Reset internal:** AuthenticationSmokeTest, ProfileTest, SpecialDiscountOrderTest menggunakan DatabaseMigrations, yang menjalankan migrate:fresh dan rollback internal. Jangan menjalankan reset manual; full suite tetap mereset santap_dusk. Hanya database disposable yang disetujui. Jika reset internal tidak diperbolehkan, jangan jalankan class tersebut; laporkan BLOCKED, jangan bypass guard.

ProfileUpdateTest/ProfileCompletenessTest menggunakan migrate biasa dan fixture cleanup; tetap menulis/menghapus data test. Jangan --parallel pada suite shared ini.

Konvensi test baru saat kelak ditugaskan: PbiNNFeatureNameTest.php; method test_role_action_expected_result; selector dusk stabil; screenshot pbiNN-role-scenario-viewport. Group PHPUnit memakai atribut Group yang sudah tersedia pada sejumlah test, terutama ID Excel Alil; periksa atribut aktual tiap class sebelum memakai --group karena cakupannya belum seragam seluruh tim. Tidak ada rename/test baru dibuat oleh panduan ini.

## 10. Bukti, FAIL/BLOCKED, bug dan retest

### Penyimpanan bukti

Folder per run di luar repository, lalu salin ke penyimpanan laporan tim. Jalankan setelah $duskRunner tersedia dan sebelum test:

~~~powershell
$tester = 'Alil' # ganti nama masing-masing
$runStamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$evidenceDir = Join-Path $env:TEMP ("santap-S1-$tester-$runStamp")
New-Item -ItemType Directory -Path $evidenceDir | Out-Null

git rev-parse HEAD | Set-Content "$evidenceDir\commit.txt"
git status --short | Set-Content "$evidenceDir\working-tree.txt"
Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz' | Set-Content "$evidenceDir\execution-time.txt"
$tester | Set-Content "$evidenceDir\tester.txt"

php -r $duskRunner -- -c phpunit.dusk.xml --filter='Profile(Update|Completeness)Test' --log-junit "$evidenceDir\dusk.xml" --testdox 2>&1 | Tee-Object -FilePath "$evidenceDir\dusk-output.txt"
$testExitCode = $LASTEXITCODE
"Exit code: $testExitCode" | Set-Content "$evidenceDir\exit-code.txt"

Copy-Item 'tests/Browser/screenshots' "$evidenceDir\screenshots" -Recurse
Copy-Item 'tests/Browser/console' "$evidenceDir\console" -Recurse
Copy-Item 'tests/Browser/source' "$evidenceDir\source" -Recurse
~~~

Git commands di contoh read-only untuk eksekusi nanti, bukan commit/perubahan Git. Catat PHP/Node/MySQL/Chrome/driver, filter, class, APP_URL nonrahasia, teknik dan fixture. Tanggal gunakan WIB(+07:00); jika zona laptop berbeda, konversi/catat eksplisit.

Bukti PHPUnit: gunakan php vendor/phpunit/phpunit/phpunit -c phpunit.xml --log-junit <PATH_XML> --testdox pada terminal bersih; lalu output/exit code seperti pola di atas. Coverage/Xdebug tidak diperlukan untuk bukti fungsional.

Screenshot eksplisit tidak ada pada setiap case. Failure screenshots, console/source tersedia sesuai kondisi Dusk. Runner langsung tidak mempurge debug lama seperti artisan dusk; cek timestamp, hanya lampirkan file run ini. Salinan folder dapat mengandung file stale:filter/beri label sebelum menyerahkan. Catatan lama tentang screenshot pbi03-contact-complete-mobile tertimpa adalah historis; kode saat review menambahkan suffix role. Tetap periksa nama/timestamp dan kaitkan output/JUnit dataset dengan screenshot yang tepat.

Screenshot bukan bukti PASS sendiri. Sertakan expected/actual, output/XML dan exit code. JUnit XML bukan otomatis Excel. Commit hash saja tidak cukup jika working tree dirty:sertakan daftar perubahan dan snapshot/diff nonrahasia yang disetujui, atau tandai bukti belum reproducible. Jangan commit otomatis demi tree bersih.

### Status dan tindak lanjut

| Status | Arti |
| --- | --- |
| NOT RUN | Belum dijalankan; dilarang menyalin PASS historis |
| PASS | Semua expected/assertion case terpenuhi pada versi/run tercatat; ada bukti |
| FAIL | Fitur siap diuji tetapi actual melanggar expected resmi |
| BLOCKED | Tidak bisa dijalankan/diputuskan karena implementation/environment/dependency/requirement |

PENDING adalah readiness, bukan hasil FAIL. Skipped/incomplete bukan PASS. Bedakan assertion failure, error test dan environment error. Jangan menghapus assertion, mengubah expected, skip tanpa alasan atau mengulang sampai kebetulan hijau.

Prosedur:
1. Simpan case/PBI, severity, expected/actual, input, role, versi, langkah dan bukti tanpa password/key.
2. Assign owner fitur; shared schema/status/role atau active lifecycle ambigu dinaikkan ke PM:TEAM DECISION REQUIRED.
3. Perbaikan di tugas/branch owner dengan review tim; panduan ini bukan izin mengubah modul orang lain.
4. Retest case gagal pada versi baru, simpan run baru, pertahankan bukti gagal.
5. Regresi terkait:create/edit/approve memengaruhi katalog/transaksi; User/profil memengaruhi auth/profil; claim/order memengaruhi stock/availability.
6. Tutup defect setelah expected terbukti; pecah hasil grouped per PBI.
7. Concurrency masih BLOCKED dilaporkan beserta batas sequential; tidak boleh diklaim race-safe.

## 11. Prioritas, tenggat dan checklist pengumpulan

Prioritas1:auth/ownership, approval dua status, klaim/order/stok/duplikat, perjalanan inti. Prioritas2:boundary, eligibility, persistensi. Prioritas3:visual/mobile polish tanpa mengabaikan akses fungsi.

Usulan checkpoint 18 November 2026: sebelum 09.00 readiness empat PBI dan environment; 09.00–12.00 existing tests+flow inti; 12.00–15.00 integrasi/fix/retest; 15.00–16.00 regresi+bukti; 16.00–17.00 konsolidasi Excel/risiko/keputusan PM. Sesuaikan waktu aktual tanpa mengesahkan yang belum dijalankan.

Risiko statis untuk diverifikasi, bukan hasil test gagal:
- Feature admin hanya daftar/akses, belum approval transition.
- Katalog/create/store order belum memfilter expiry seperti donation.
- Approval hanya mengecek approval_status pending; interaksi cancelled perlu diuji.
- Navbar belum mempunyai entrypoint khusus Admin/katalog Customer; directURL belum membuktikan discoverability.
- Order menghitung harga lewat float walau kolom decimal; valid decimal case perlu dibandingkan UI/server.
- ResetDB tidak otomatis membersihkan file foto; fixture/file/session perlu isolasi.
- Chrome update, GD hilang, public/hot stale, config cache, port konflik, server/runner beda environment dapat memblokir run.

Checklist:
- [ ] Periksa ulang PBI-06/09/15/18 sesudah merge terbaru pada versi integrasi yang sama.
- [ ] DEC-016 menjadi expected parsial; tidak ada syarat organisasi baru.
- [ ] Seluruh21 PBI terpetakan ke24 flow, owner dan case; assertion grouped terpisah.
- [ ] Happy path, variasi valid, teknik dan negative/authorization relevan tercatat.
- [ ] Existing Dusk dipakai ulang; automation/manual dibedakan jujur.
- [ ] DB/env/driver/build diperiksa;.env utama identik sebelum/sesudah.
- [ ] Actual/status hanya dari run nyata; skip/incomplete/blocker dicatat.
- [ ] Concurrency terbukti atau keterbatasan dinyatakan eksplisit.
- [ ] FAIL punya defect/owner; retest+regresi versi baru terdokumentasi.
- [ ] Excel memakai template dosen aktual setelah pemetaan kolom diverifikasi PM.
- [ ] Output, JUnit, screenshot tepat waktu, tester, tanggal WIB, versi, dirty flag tersedia.
- [ ] Tidak ada credential, key, data pribadi nyata/environment pada bukti publik.
- [ ] PM review hasil tiap PBI, defect terbuka dan risiko; PENDING bukan selesai.
- [ ] Tujuh anggota menyerahkan workbook/bukti sebelum 18 November 2026, 17.00 WIB.

Pemeliharaan: readiness diperbarui sebelum eksekusi, bukan mengganti hasil historis. Source of truth perilaku adalah keputusan APPROVED:DEC-016 klaim, DEC-013 approval, DEC-014/015 profil. UI_TESTING_FOUNDATION mendeskripsikan baseline historis, gunakan inventory aktual. Panduan ini tidak mengesahkan schema DEC-012, lifecycle Sprint 2 atau PBI PENDING.

Catatan pemeriksaan saat penyusunan awal (bukan klaim audit penuh ulang pada review30 November): routes; controller/request/model/migration/view terkait; tests/DuskTestCase.php, seluruh class Browser/Feature; phpunit.xml/phpunit.dusk.xml; composer/package lock; referensi .env.dusk.example dan ignore rules (template tidak ditemukan pada review30 November). Test Case Template.xlsx belum tersedia untuk verifikasi struktur.

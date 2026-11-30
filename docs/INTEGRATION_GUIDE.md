# SANTAP — Koordinasi Integrasi Sprint 2

Review: 30 November 2026, HEAD `ca93db368ba8f9c2f164e19d04204b52f0447ee5`. Dokumen ini adalah panduan koordinasi/rencana, **bukan keputusan bisnis/schema baru**. Owner mengikuti [SPRINT2_PLAN.md](SPRINT2_PLAN.md). Hanya keputusan APPROVED dalam [TEAM_DECISIONS.md](TEAM_DECISIONS.md) menjadi kontrak resmi; aturan bisnis Sprint 2 telah disetujui PM dan dicatat sebagai DEC-017–023. Detail yang belum ditentukan tetap **NEEDS SPECIFICATION / TEAM DECISION REQUIRED**; persetujuan perilaku bukan persetujuan otomatis schema atau nilai status database.

**Hard dependency:** perilaku end-to-end tidak dapat diintegrasikan atau dinyatakan selesai tanpa hasil prasyarat. **Integration dependency:** owner dapat mengerjakan UI, validasi, query atau test secara independen dengan kontrak/fixture yang disepakati; hasil akhir tetap perlu diuji bersama. Fixture bukan bukti bahwa modul prasyarat sudah tersedia.

## 1. Pembayaran ↔ pemenuhan — Michael22–24 / Farhan32–33

- **Owner utama:** Michael untuk metode/seleksi/verifikasi pembayaran; Farhan untuk fulfillment dan terminal order.
- **Independen:** Michael membangun pengaturan Vendor, pilihan Customer, feedback validasi; Farhan membangun UI status dan ownership order Vendor pada fixture. Sepakati interface terlebih dahulu.
- **Dependensi:** integration dependency untuk pengembangan; sesuai DEC-018/019, penerimaan/penolakan Vendor mendahului pembayaran dan pemenuhan yang memerlukan pembayaran mempunyai hard dependency pada verifikasi24. PBI-32 berakhir23 Des sementara24 berakhir24 Des: development paralel boleh, tetapi acceptance end-to-end berbayar menunggu24; sepakati checkpoint tanpa mengubah tanggal sepihak.
- **Kontrak APPROVED:** [DEC-018](TEAM_DECISIONS.md#dec-018--pembayaran-eksternal-dan-verifikasi-manual-vendor) dan [DEC-019](TEAM_DECISIONS.md#dec-019--lifecycle-order-reservasi-stok-dan-target-respons). Pembayaran transfer/QRIS di luar platform; Customer menandai sudah membayar, Vendor memeriksa dana manual. Tidak ada upload bukti wajib, gateway atau verifikasi otomatis. **NEEDS SPECIFICATION:** field/status database, total/snapshot tagihan, idempotensi, salah bayar/refund dan matriks transisi teknis; jangan membuat alur pembayaran kedua.
- **Checkpoint/test:** buat order → Vendor terima → Customer bayar/tandai → Vendor verifikasi → siapkan → pickup/delivery → selesai; uji penolakan sebelum verifikasi, pembayaran invalid, belum diverifikasi, klik ulang, non-owner dan request bersamaan. Target respons/pembayaran masing-masing30 menit memberi indikator tindak lanjut, bukan auto-cancel. Pastikan payment/status terpisah dan stok dipotong sekali saat order dibuat.
- **Konflik:** `orders`, `order_items`, OrderController/model/request, routes dan detail order. Review migration bersama; jangan membuat dua handler verifikasi atau kalkulasi total berbeda.

## 2. Pembatalan → restock — Farhan33 / Hafsya36

- **Owner utama:** Farhan untuk pembatalan sah; Hafsya untuk efek stok. Koordinasi Michael bila terkait pembayaran.
- **Independen:** Hafsya dapat menyiapkan aturan/test konservasi stok dan fixture pembatalan yang disepakati; Farhan UI dan backend transisi/ownership.
- **Hard dependency:** integrasi restock36 membutuhkan cancellation33 yang benar-benar tersedia. Kontrak bisa disepakati lebih awal; tidak perlu menunggu25 Des untuk mendesain bersama.
- **Kontrak APPROVED:** DEC-019 mewajibkan restock reservasi tepat sekali pada penolakan/pembatalan yang eligible; tidak ada auto-cancel. **NEEDS SPECIFICATION:** state/actor pembatalan, eligibility listing, quantity restock, pembayaran yang telanjur dikirim, dan mekanisme atomic/idempotensi. Penolakan Vendor sebelum verifikasi juga harus dihubungkan ke efek stok, bukan hanya cancellation33. Farhan/Hafsya menentukan satu pemilik efek stok; jangan dua handler menambah stok masing-masing.
- **Checkpoint/test:** cancel sekali → jumlah benar; ulang/refresh/retry tidak menambah lagi; cancel vs fulfillment dan dua cancel overlap; non-owner ditolak. Listing tidak layak tidak otomatis aktif kembali meski stok bertambah.
- **Konflik:** `orders`, `order_items`, `food_listings`, transaksi/locking dan status. Jadwal33 tanggal25–26 Des dan36 tanggal27–30 Des memberi sedikit waktu regresi; eskalasi gap segera.

## 3. Pickup/delivery ↔ order Vendor — Gladys25–27 / Farhan31–33

- **Owner utama:** Gladys untuk pilihan, alamat/biaya dan informasi penerimaan; Farhan untuk daftar/pemenuhan order Vendor.
- **Independen:** form pilihan, conditional validation, daftar order dan komponen detail dapat dikerjakan pada kontrak fixture yang sama.
- **Dependensi:** integration dependency; tampilan informasi nyata dan pemenuhan berdasarkan pilihan Customer membutuhkan hasil25/26 tersimpan. Pembuktian27 tidak cukup dengan data fixture saja pada pengujian integrasi.
- **Kontrak APPROVED:** [DEC-020](TEAM_DECISIONS.md#dec-020--delivery-vendor-dan-tarif-per-kilometer): delivery hanya untuk Vendor yang mengaktifkan dan mampu mengantar; biaya jarak × tarif/km Vendor; pengantaran di luar platform. **NEEDS SPECIFICATION:** sumber/validasi jarak, nilai/validasi tarif, pembulatan, jangkauan, field/migration, alamat/biaya snapshot dan perubahan setelah submit. Tidak ada asumsi API peta, tracking atau logistik. Integrasi total dengan Michael harus memakai biaya yang sama.
- **Checkpoint/test:** order pickup tanpa alamat delivery; order delivery valid/invalid, biaya dan total konsisten, Vendor owner melihat detail benar, Vendor lain ditolak; status pemenuhan tidak menghilangkan rincian.
- **Konflik:** form/store/detail order, shared routes, `orders` dan kalkulasi total dengan Michael. Jangan menyimpan biaya pada dua sumber atau membuat lifecycle terpisah untuk tampilan Vendor.

## 4. Penyelesaian donasi ↔ concurrency/stok — Queen28–30 / Melita17 / Hafsya35

- **Owner utama:** Queen untuk pickup/distribusi/bukti; Melita untuk integritas klaim17; Hafsya untuk sinkronisasi availability35.
- **Independen:** UI bukti, ownership, tampilan status, dan harness concurrency dapat dikembangkan pada matriks transisi yang disepakati.
- **Dependensi:** integration dependency untuk pekerjaan awal; perubahan lifecycle riil diperlukan sebelum mengesahkan sinkronisasi seluruh status. Completion17 membutuhkan request overlap nyata dan MySQL; dua klaim berurutan bukan bukti.
- **Kontrak APPROVED:** DEC-016 dan [DEC-022](TEAM_DECISIONS.md#dec-022--lifecycle-klaim-donasi-dan-integritas-stok): alokasi porsi, alur claimed → picked_up → distributed pada klaim yang sama, efek stok tepat sekali dan proteksi simultan. **NEEDS SPECIFICATION:** himpunan aktif/terminal dan duplikat/re-claim per tahap, actor, kompatibilitas completed/cancelled, bukti dan restock klaim bila didukung. DEC-012 tetap PROPOSED dan tidak otomatis mengesahkan schema; DEC-006 bukan gate organisasi.
- **Checkpoint/test:** A3+B2 dari5 bersamaan → konservasi stok; A4+B3 dari5 → tidak oversell; dua request user sama → satu klaim aktif; pickup/distribusi ulang dan non-owner ditolak; view bukti sesudah stok listing0 tetap sesuai izin.
- **Konflik:** DonationClaimController, DonationClaim/FoodListing, `donation_claims`, `food_listings`, routes/view/test. Stok sudah dipotong saat klaim; jangan memotong ulang saat pickup/distributed. Lock yang tampak pada kode tidak menggantikan bukti simultan.

## 5. Status akhir → monitoring — Melita39 / Queen30 / Farhan33

- **Owner utama:** Melita untuk monitoring; Queen/Farhan menetapkan implementasi lifecycle domain masing-masing bersama PM.
- **Independen:** filter, tabel, pagination, dan otorisasi monitoring dengan fixture kontrak.
- **Dependensi:** integration dependency; akurasi status final end-to-end bergantung pada transisi30/33 tersedia. Monitoring dapat mulai sebelum keduanya selesai, tetapi belum boleh dinyatakan tervalidasi dengan data nyata.
- **Kontrak APPROVED:** DEC-019/022 untuk lifecycle dan [DEC-023](TEAM_DECISIONS.md#dec-023--konsistensi-monitoring-metrik-dan-histori-transaksi) untuk definisi bersama, pengecualian cancelled dari transaksi berhasil dan histori tetap. **NEEDS SPECIFICATION:** pemetaan status terminal database, tanggal/cakupan query, akses bukti dan pencegahan duplikasi join. Monitoring membaca status tanpa efek transisi.
- **Checkpoint/test:** buat → selesai/cancel atau klaim → pickup → distribusi; refresh monitoring memperlihatkan status final yang sama; fixture listing habis tetapi distribusi belum selesai tidak dihitung keliru. Guest/non-admin ditolak sesuai kontrak akses.
- **Konflik:** query join `orders`/`order_items`/`donation_claims`/`food_listings`; jangan menggandakan order karena banyak item atau banyak klaim.

## 6. Monitoring ↔ dashboard/filter/export — Alil40–42 / Melita39

- **Owner utama:** Alil untuk dashboard/filter/export; Melita untuk monitoring/detail transaksi. Koordinasi pemilik domain untuk arti status/uang.
- **Independen:** layout ringkasan, kontrol filter, format export, dan query fixture pada definisi metrik bersama. Tidak wajib menunggu39 untuk mulai40.
- **Dependensi:** integration dependency; konsistensi angka akhir perlu dataset dan lifecycle yang sama dengan39 serta owner domain.
- **Kontrak APPROVED:** DEC-023 mengharuskan satu definisi status/metrik dashboard–monitoring–filter–export, cancelled bukan transaksi berhasil, dan histori tidak berubah karena edit listing. **NEEDS SPECIFICATION:** unit hitung, status sukses selain pengecualian cancelled, nilai order vs dana terverifikasi, tanggal/zona waktu, periode, format export, privasi dan sumber snapshot historis. Alil/Melita menyepakati satu pemetaan bersama owner domain sebelum menghitung angka produksi.
- **Checkpoint/test:** dataset kecil dengan total terhitung; filter periode/jenis/status termasuk kosong dan batas tanggal; hasil dashboard, tabel, dan export sama untuk filter setara; multi-item/multi-claim tidak double count; akses Admin server-side.
- **Konflik:** query/reporting, shared Admin routes/navbar, pemetaan status dan format uang. Query reusable boleh diusulkan bila dibutuhkan; dokumen ini tidak mewajibkan arsitektur/service baru.

## 7. Create → approval → rejected/resubmit — Michael04 / Gladys08 / Farhan13

- **Owner utama:** Michael untuk form/create bersama; Gladys untuk keputusan Admin; Farhan untuk revisi/resubmission owner. Libatkan Queen pada jalur special discount existing.
- **Independen:** form field kondisional, UI alasan penolakan, guard approval dan validasi kepemilikan dapat dikerjakan berdasarkan kontrak transisi yang disepakati.
- **Dependensi:** integration dependency untuk pengembangan. Pengajuan ulang end-to-end perlu create/approval/rejection existing serta handler resubmit13; approval baru harus diuji pada hasil revisi nyata.
- **Kontrak APPROVED:** DEC-005/010/013 bersama [DEC-017](TEAM_DECISIONS.md#dec-017--kelayakan-approval-revisi-dan-resubmission-listing) dan [DEC-021](TEAM_DECISIONS.md#dec-021--target-validasi-admin-dan-indikator-antrean). Approval tidak mengaktifkan cancelled/expired/stock0/tidak layak. Rejected direvisi/resubmit pada listing yang sama ke approval pending dengan riwayat keputusan terlacak. Perubahan penting approved perlu validasi ulang tanpa mengubah histori transaksi. Target Admin1 jam selama jam operasional yang disepakati, tampilkan tunggu/terlambat tanpa auto-approve/reject. **NEEDS SPECIFICATION:** perubahan penting, availability saat revisi, penyimpanan audit, batas expiry, jadwal/zona waktu serta perhitungan SLA/resubmission; jangan mengarang jadwal operasional.
- **Checkpoint/test:** create donation/discount → pending → approve; create → reject dengan catatan → owner revisi → resubmit → validasi ulang; cancelled/expired/stock0 ditolak sesuai kontrak final; stale request, keputusan ulang, cancel-vs-approve dan non-owner. Pastikan dua jalur create existing tidak mengirim aturan/status berbeda.
- **Konflik:** FoodListingController, SpecialDiscountController, Admin/FoodSubmissionValidationController, form Blade/request, `food_listings`, routes dan tests. Perubahan form tidak boleh menghapus route atau merusak lifecycle tanpa review.

## Checkpoint bersama sebelum coding dan merge

1. Baca [AI_TEAM_GUIDELINES.md](../AI_TEAM_GUIDELINES.md), keputusan APPROVED dan spesifikasi PBI; periksa branch/HEAD/working tree. Pertahankan perubahan lokal dan sepakati siapa menyentuh file shared.
2. Ikuti DEC-017–023 untuk aturan bisnis yang sudah resmi. Untuk tiap detail/kontrak teknis belum resmi, ajukan masalah, opsi, rekomendasi, PBI/file/schema terdampak dan risiko. PM/tim memutuskan; dokumentasi rencana ini tidak mengubah status PROPOSED.
3. Sepakati satu writer/transisi atomik per efek stok/pembayaran; tidak ada double-decrement/double-restock, logika pembayaran ganda, atau lifecycle berbeda antaranggota.
4. Gunakan auth, role dan ownership backend; jangan memperluas akses hanya agar integrasi lolos. Jangan membuat migration bertentangan atau mengedit migration lama yang telah dipakai tim.
5. Tiap owner membuktikan FE+BE+Dusk dan Feature sesuai risiko. Setelah prasyarat tersedia, jalankan integrasi dan regresi pada database terisolasi sesuai [panduan testing](TESTING_GUIDELINES.md). Simpan snapshot/actual; dokumen ini tidak menjalankan test atau mengklaim PASS.

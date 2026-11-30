# SANTAP — Koordinasi Integrasi Sprint 2

Review: 30 November 2026, HEAD `ca93db368ba8f9c2f164e19d04204b52f0447ee5`. Dokumen ini adalah panduan koordinasi/rencana, **bukan keputusan bisnis/schema baru**. Owner mengikuti [SPRINT2_PLAN.md](SPRINT2_PLAN.md). Hanya keputusan APPROVED dalam [TEAM_DECISIONS.md](TEAM_DECISIONS.md) menjadi kontrak resmi; hal yang belum diputuskan ditandai **TEAM DECISION REQUIRED**.

**Hard dependency:** perilaku end-to-end tidak dapat diintegrasikan atau dinyatakan selesai tanpa hasil prasyarat. **Integration dependency:** owner dapat mengerjakan UI, validasi, query atau test secara independen dengan kontrak/fixture yang disepakati; hasil akhir tetap perlu diuji bersama. Fixture bukan bukti bahwa modul prasyarat sudah tersedia.

## 1. Pembayaran ↔ pemenuhan — Michael22–24 / Farhan32–33

- **Owner utama:** Michael untuk metode/seleksi/verifikasi pembayaran; Farhan untuk fulfillment dan terminal order.
- **Independen:** Michael membangun pengaturan Vendor, pilihan Customer, feedback validasi; Farhan membangun UI status dan ownership order Vendor pada fixture. Sepakati interface terlebih dahulu.
- **Dependensi:** integration dependency untuk pengembangan; aturan pemenuhan yang mensyaratkan pembayaran menjadi hard dependency pada verifikasi24 sebelum alur tersebut dinyatakan selesai. Jangan menganggap semua status harus menunggu pembayaran bila belum disepakati.
- **TEAM DECISION REQUIRED:** metode/field pembayaran, sumber total, siapa boleh memverifikasi, matriks payment_status vs order.status, prasyarat memproses/menyelesaikan/membatalkan, serta idempotensi. Konfirmasi pembayaran bukan pengurangan stok baru; belum ada aturan refund resmi di sini.
- **Checkpoint/test:** pilih metode → verifikasi owner → update fulfillment → selesai/cancel; pembayaran invalid, belum dibayar, klik ulang, non-owner dan transaksi bersamaan. Pastikan payment/status tidak tertukar dan stok tidak terpotong dua kali.
- **Konflik:** `orders`, `order_items`, OrderController/model/request, routes dan detail order. Review migration bersama; jangan membuat dua handler verifikasi atau kalkulasi total berbeda.

## 2. Pembatalan → restock — Farhan33 / Hafsya36

- **Owner utama:** Farhan untuk pembatalan sah; Hafsya untuk efek stok. Koordinasi Michael bila terkait pembayaran.
- **Independen:** Hafsya dapat menyiapkan aturan/test konservasi stok dan fixture pembatalan yang disepakati; Farhan UI dan backend transisi/ownership.
- **Hard dependency:** integrasi restock36 membutuhkan cancellation33 yang benar-benar tersedia. Kontrak bisa disepakati lebih awal; tidak perlu menunggu25 Des untuk mendesain bersama.
- **TEAM DECISION REQUIRED:** status asal yang boleh dibatalkan, actor, quantity yang dikembalikan, listing expired/cancelled/completed, rollback pembayaran dan jaminan tepat satu restock. Tentukan satu pemilik atomic transition; jangan dua controller melakukan penambahan stok sendiri-sendiri.
- **Checkpoint/test:** cancel sekali → jumlah benar; ulang/refresh/retry tidak menambah lagi; cancel vs fulfillment dan dua cancel overlap; non-owner ditolak. Listing tidak layak tidak otomatis aktif kembali meski stok bertambah.
- **Konflik:** `orders`, `order_items`, `food_listings`, transaksi/locking dan status. Jadwal33 tanggal25–26 Des dan36 tanggal27–30 Des memberi sedikit waktu regresi; eskalasi gap segera.

## 3. Pickup/delivery ↔ order Vendor — Gladys25–27 / Farhan31–33

- **Owner utama:** Gladys untuk pilihan, alamat/biaya dan informasi penerimaan; Farhan untuk daftar/pemenuhan order Vendor.
- **Independen:** form pilihan, conditional validation, daftar order dan komponen detail dapat dikerjakan pada kontrak fixture yang sama.
- **Dependensi:** integration dependency; tampilan informasi nyata dan pemenuhan berdasarkan pilihan Customer membutuhkan hasil25/26 tersimpan. Pembuktian27 tidak cukup dengan data fixture saja pada pengujian integrasi.
- **TEAM DECISION REQUIRED:** field/migration tunggal, nilai metode, alamat wajib hanya delivery, sumber biaya, total pesanan, snapshot alamat/metode, izin perubahan setelah submit, dan status serah terima. Pickup existing adalah baseline, bukan alasan mengarang delivery siap.
- **Checkpoint/test:** order pickup tanpa alamat delivery; order delivery valid/invalid, biaya dan total konsisten, Vendor owner melihat detail benar, Vendor lain ditolak; status pemenuhan tidak menghilangkan rincian.
- **Konflik:** form/store/detail order, shared routes, `orders` dan kalkulasi total dengan Michael. Jangan menyimpan biaya pada dua sumber atau membuat lifecycle terpisah untuk tampilan Vendor.

## 4. Penyelesaian donasi ↔ concurrency/stok — Queen28–30 / Melita17 / Hafsya35

- **Owner utama:** Queen untuk pickup/distribusi/bukti; Melita untuk integritas klaim17; Hafsya untuk sinkronisasi availability35.
- **Independen:** UI bukti, ownership, tampilan status, dan harness concurrency dapat dikembangkan pada matriks transisi yang disepakati.
- **Dependensi:** integration dependency untuk pekerjaan awal; perubahan lifecycle riil diperlukan sebelum mengesahkan sinkronisasi seluruh status. Completion17 membutuhkan request overlap nyata dan MySQL; dua klaim berurutan bukan bukti.
- **Kontrak APPROVED:** DEC-016 mengizinkan alokasi porsi beberapa relawan dan menolak duplikat aktif. **TEAM DECISION REQUIRED:** definisi aktif lintas `claimed`/`picked_up`/`distributed`, transisi sah/actor, arti completed listing vs claim, cancellation/re-claim/restock, bukti dan validasi upload. DEC-012 schema tetap PROPOSED; DEC-006 bukan gate organisasi.
- **Checkpoint/test:** A3+B2 dari5 bersamaan → konservasi stok; A4+B3 dari5 → tidak oversell; dua request user sama → satu klaim aktif; pickup/distribusi ulang dan non-owner ditolak; view bukti sesudah stok listing0 tetap sesuai izin.
- **Konflik:** DonationClaimController, DonationClaim/FoodListing, `donation_claims`, `food_listings`, routes/view/test. Stok sudah dipotong saat klaim; jangan memotong ulang saat pickup/distributed. Lock yang tampak pada kode tidak menggantikan bukti simultan.

## 5. Status akhir → monitoring — Melita39 / Queen30 / Farhan33

- **Owner utama:** Melita untuk monitoring; Queen/Farhan menetapkan implementasi lifecycle domain masing-masing bersama PM.
- **Independen:** filter, tabel, pagination, dan otorisasi monitoring dengan fixture kontrak.
- **Dependensi:** integration dependency; akurasi status final end-to-end bergantung pada transisi30/33 tersedia. Monitoring dapat mulai sebelum keduanya selesai, tetapi belum boleh dinyatakan tervalidasi dengan data nyata.
- **TEAM DECISION REQUIRED:** status terminal tiap entitas, pembeda habis stok vs donasi selesai, tanggal acuan, cakupan order/claim, duplikat join dan akses bukti. Monitoring membaca status, tidak mengubahnya sebagai efek membuka halaman.
- **Checkpoint/test:** buat → selesai/cancel atau klaim → pickup → distribusi; refresh monitoring memperlihatkan status final yang sama; fixture listing habis tetapi distribusi belum selesai tidak dihitung keliru. Guest/non-admin ditolak sesuai kontrak akses.
- **Konflik:** query join `orders`/`order_items`/`donation_claims`/`food_listings`; jangan menggandakan order karena banyak item atau banyak klaim.

## 6. Monitoring ↔ dashboard/filter/export — Alil40–42 / Melita39

- **Owner utama:** Alil untuk dashboard/filter/export; Melita untuk monitoring/detail transaksi. Koordinasi pemilik domain untuk arti status/uang.
- **Independen:** layout ringkasan, kontrol filter, format export, dan query fixture pada definisi metrik bersama. Tidak wajib menunggu39 untuk mulai40.
- **Dependensi:** integration dependency; konsistensi angka akhir perlu dataset dan lifecycle yang sama dengan39 serta owner domain.
- **TEAM DECISION REQUIRED:** unit hitung (order/item/porsi/claim/listing), pendapatan vs nilai order/unpaid, status yang disertakan, tanggal acuan dan zona waktu, batas periode inklusif, format export, serta data pribadi yang boleh ditampilkan. Jangan membuat definisi metrik berbeda per halaman.
- **Checkpoint/test:** dataset kecil dengan total terhitung; filter periode/jenis/status termasuk kosong dan batas tanggal; hasil dashboard, tabel, dan export sama untuk filter setara; multi-item/multi-claim tidak double count; akses Admin server-side.
- **Konflik:** query/reporting, shared Admin routes/navbar, pemetaan status dan format uang. Query reusable boleh diusulkan bila dibutuhkan; dokumen ini tidak mewajibkan arsitektur/service baru.

## 7. Create → approval → rejected/resubmit — Michael04 / Gladys08 / Farhan13

- **Owner utama:** Michael untuk form/create bersama; Gladys untuk keputusan Admin; Farhan untuk revisi/resubmission owner. Libatkan Queen pada jalur special discount existing.
- **Independen:** form field kondisional, UI alasan penolakan, guard approval dan validasi kepemilikan dapat dikerjakan berdasarkan kontrak transisi yang disepakati.
- **Dependensi:** integration dependency untuk pengembangan. Pengajuan ulang end-to-end perlu create/approval/rejection existing serta handler resubmit13; approval baru harus diuji pada hasil revisi nyata.
- **Kontrak APPROVED:** DEC-005/010 satu `food_listings`, mekanisme terpisah; DEC-013 approval pending menjadi approved/active. **TEAM DECISION REQUIRED:** kondisi edit tiap state, data revisi, status sesudah resubmit, nasib catatan/riwayat keputusan, definisi layak (tanggal/jadwal/stok), SLA Admin dan harga/field kondisional diskon. Jangan menetapkan durasi SLA sendiri atau menganggap approval_status saja cukup untuk cancelled/expired.
- **Checkpoint/test:** create donation/discount → pending → approve; create → reject dengan catatan → owner revisi → resubmit → validasi ulang; cancelled/expired/stock0 ditolak sesuai kontrak final; stale request, keputusan ulang, cancel-vs-approve dan non-owner. Pastikan dua jalur create existing tidak mengirim aturan/status berbeda.
- **Konflik:** FoodListingController, SpecialDiscountController, Admin/FoodSubmissionValidationController, form Blade/request, `food_listings`, routes dan tests. Perubahan form tidak boleh menghapus route atau merusak lifecycle tanpa review.

## Checkpoint bersama sebelum coding dan merge

1. Baca [AI_TEAM_GUIDELINES.md](../AI_TEAM_GUIDELINES.md), keputusan APPROVED dan spesifikasi PBI; periksa branch/HEAD/working tree. Pertahankan perubahan lokal dan sepakati siapa menyentuh file shared.
2. Untuk tiap kontrak belum resmi, ajukan masalah, opsi, rekomendasi, PBI/file/schema terdampak dan risiko. PM/tim memutuskan; dokumentasi rencana ini tidak mengubah status PROPOSED.
3. Sepakati satu writer/transisi atomik per efek stok/pembayaran; tidak ada double-decrement/double-restock, logika pembayaran ganda, atau lifecycle berbeda antaranggota.
4. Gunakan auth, role dan ownership backend; jangan memperluas akses hanya agar integrasi lolos. Jangan membuat migration bertentangan atau mengedit migration lama yang telah dipakai tim.
5. Tiap owner membuktikan FE+BE+Dusk dan Feature sesuai risiko. Setelah prasyarat tersedia, jalankan integrasi dan regresi pada database terisolasi sesuai [panduan testing](TESTING_GUIDELINES.md). Simpan snapshot/actual; dokumen ini tidak menjalankan test atau mengklaim PASS.

# SANTAP — Indeks Rencana Sprint 2

Review dokumentasi: 30 November 2026. Baseline kode: `Alil_SPRINT1`, HEAD `ca93db368ba8f9c2f164e19d04204b52f0447ee5`; working tree memuat cleanup yang dipertahankan dan perubahan dokumentasi. Tidak ada test atau perubahan backlog/Jira pada penyusunan ini.

## Sumber dan objektif

Sumber jadwal terbaru yang ditemukan: **Sprint2_Planning_SI4806_MANTAP.docx**, folder kerja tim `D:\Alile\Kulu-Ya-Ku\Sem 5\PPL`, modifikasi 30 November 2026. Dokumen eksternal ini tidak berada dalam clone repository. Proposal **FINAL PROPOSAL_SANTAP.pdf** menjadi baseline requirement; refinement resmi hanya [TEAM_DECISIONS.md](TEAM_DECISIONS.md) berstatus APPROVED. Tabel berikut adalah indeks, bukan pengganti user story/AC lengkap dan Jira.

Objektif: menutup perbaikan Sprint 1, lalu mengintegrasikan pembayaran, pickup/delivery, penyelesaian donasi, pemenuhan pesanan, sinkronisasi stok, histori, monitoring dan pelaporan Admin. Tiap fungsi memerlukan FE, BE, Dusk, serta Feature/integration test sesuai risiko.

## Empat pekerjaan Sprint 1 yang dibawa kembali

| Item / owner | Hasil yang dituju | Tanggal sumber planning 2026 | Koordinasi |
| --- | --- | --- | --- |
| PBI-04 Improvement / Michael | Satu alur form donasi dan special discount, field kondisional tanpa kehilangan aturan masing-masing | 30 Nov–3 Des | Gladys08, Farhan13; Queen pemilik special discount Sprint 1 |
| PBI-08 Improvement / Gladys | Approval menolak cancelled, expired atau tidak layak; tidak mengaktifkan ulang listing invalid | 30 Nov–5 Des | Michael04, Farhan13; eligibility/SLA belum boleh diasumsikan |
| PBI-13 Replacement / Farhan | Vendor memperbaiki listing rejected dan mengajukan ulang untuk validasi Admin | 6–11 Des | Michael04, Gladys08; pertahankan riwayat spesifikasi13 Sprint 1 |
| PBI-17 Completion / Melita | Bukti klaim simultan nyata dan integritas alokasi porsi | 30 Nov–5 Des | Queen28–30, Hafsya35; jangan samakan sequential dengan simultaneous |

Judul di atas mengikuti arahan PM dan planning terbaru. Aturan bisnis Sprint 2 telah disetujui sebagai [DEC-017–023](TEAM_DECISIONS.md#dec-017--kelayakan-approval-revisi-dan-resubmission-listing); detail schema/status teknis yang belum ditetapkan tetap memerlukan spesifikasi dan review. Tidak ada hasil PASS yang dinyatakan di sini.

## PBI-22–42 dan ownership

Seluruh tanggal berikut disalin dari kolom pengerjaan dokumen planning terbaru (tahun 2026), bukan kalender proposal lama.

| Owner | PBI | Fokus singkat | Tanggal sumber |
| --- | --- | --- | --- |
| Michael | 22 | Vendor mengatur metode pembayaran | 4–9 Des |
| Michael | 23 | Customer memilih metode pembayaran | 10–16 Des |
| Michael | 24 | Vendor memverifikasi pembayaran | 17–24 Des |
| Gladys | 25 | Customer memilih pickup/delivery | 6–9 Des |
| Gladys | 26 | Alamat dan biaya delivery | 10–17 Des |
| Gladys | 27 | Vendor melihat detail pickup/delivery | 18–27 Des |
| Queen | 28 | Relawan mengonfirmasi pengambilan | 30 Nov–7 Des |
| Queen | 29 | Catatan dan bukti distribusi | 8–16 Des |
| Queen | 30 | Vendor/Admin melihat penyelesaian donasi | 17–27 Des |
| Farhan | 31 | Daftar order masuk Vendor | 30 Nov–5 Des |
| Farhan | 32 | Perbarui status pemenuhan | 12–23 Des |
| Farhan | 33 | Selesaikan/batalkan order | 25–26 Des |
| Hafsya | 34 | Integritas pengurangan stok saat order | 30 Nov–7 Des |
| Hafsya | 35 | Sinkronisasi ketersediaan transaksi | 8–23 Des |
| Hafsya | 36 | Restock pembatalan | 27–30 Des |
| Melita | 37 | Riwayat dan detail order Customer | 6–12 Des |
| Melita | 38 | Riwayat transaksi Vendor | 13–19 Des |
| Melita | 39 | Monitoring transaksi/donasi Admin | 20–30 Des |
| Alil | 40 | Ringkasan transaksi dan donasi Admin | 30 Nov–9 Des |
| Alil | 41 | Filter periode, jenis, status | 10–17 Des |
| Alil | 42 | Export laporan | 18–30 Des |

**PBI-34:** pengurangan stok dasar sudah dilakukan pada `OrderController::store()` di Sprint 1 melalui transaksi dan row lock. Sprint 2 berfokus pada verifikasi, regression dan integrasi; jangan menambahkan pemotongan kedua saat bayar atau fulfillment tanpa kontrak resmi.

## Kalender Week 11–15 dan deadline pengumpulan

Pekan tim harus **Kamis–Rabu**, dan **setiap anggota minimal mempunyai satu PBI aktif pada setiap pekan**, termasuk pekerjaan improvement/completion. PBI aktif berarti ada pekerjaan FE/BE/test/integrasi yang ditelusuri, bukan sekadar tiket tetap terbuka. Catat progres/push mingguan sesuai ketentuan dosen; review PM sebelum pemindahan jadwal ke Jira.

| Pekan | Rentang resmi Kamis–Rabu |
| --- | --- |
| Week 11 | 26 Nov–2 Des 2026 |
| Week 12 | 3–9 Des 2026 |
| Week 13 | 10–16 Des 2026 |
| Week 14 | 17–23 Des 2026 |
| Week 15 | 24–30 Des 2026 |

Kalender akademik Kamis–Rabu di atas telah dikonfirmasi PM. Seluruh 25 rentang tanggal PBI tetap mengikuti Sprint Planning terbaru. Berdasarkan irisan tanggal pengerjaan dengan kalender ini, setiap anggota memiliki minimal satu PBI terjadwal pada setiap pekan; progres aktual tetap perlu dibuktikan setiap pekan.

**Deadline pengumpulan resmi: NEEDS CONFIRMATION.** Belum ada bukti deadline dosen yang terverifikasi dalam sumber yang diperiksa. Akhir Week 15 pada 30 Desember 2026 bukan otomatis deadline pengumpulan. Catatan template planning yang masih menyebut batas **18 November 2026** bertentangan dengan tabel Desember dan tidak digunakan sebagai aturan aktif Sprint 2; koreksi sumber planning memerlukan konfirmasi PM/tim. Dependensi Farhan33 (25–26 Des) → Hafsya36 (27–30 Des) sangat rapat: sepakati kontrak lebih awal, integrasikan setelah cancellation tersedia. Jangan menggeser jadwal sepihak.

## Checkpoint

1. Ikuti aturan bisnis APPROVED DEC-017–023 dan dependency notes pada [INTEGRATION_GUIDE.md](INTEGRATION_GUIDE.md). Spesifikasikan detail teknis lintas owner yang masih terbuka; perubahan bisnis/schema baru tetap diusulkan sampai disetujui.
2. Kerjakan improvement dan unit fitur secara paralel pada kontrak yang disepakati; integrasi tidak berarti semua pekerjaan harus menunggu seluruh modul selesai.
3. Review setiap pekan: progres tiap anggota, FE/BE/Dusk, perubahan shared files, dan PR/dependency yang belum siap.
4. Integrasi alur payment–fulfillment–cancel–restock dan claim–pickup–distribution–monitoring; uji transisi berulang, ownership, expiry, stok, dan concurrency.
5. Jalankan regresi sesuai [TESTING_GUIDELINES.md](TESTING_GUIDELINES.md), simpan commit + dirty diff + output/XML/bukti. Hasil historis tidak berlaku otomatis pada Sprint 2.

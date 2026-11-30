# SANTAP — Tim MANTAP

SANTAP adalah aplikasi web pengelolaan makanan surplus melalui donasi dan special discount. Vendor mengajukan makanan, Admin memvalidasi pengajuan, Relawan mengklaim porsi donasi, dan Customer memesan makanan diskon.

Baseline: Laravel 13, MySQL, Blade, Bootstrap 5 melalui Vite, Laravel Dusk dan PHPUnit. Implementasi Sprint 1 tersedia; Sprint 2 melanjutkan pembayaran, pickup/delivery, penyelesaian donasi, pemenuhan pesanan, stok, histori, dan pelaporan. Adanya kolom atau status tidak berarti suatu fitur telah selesai.

## Mulai dari sini

- [Aturan pengembangan dan ownership](AI_TEAM_GUIDELINES.md).
- [Keputusan resmi tim](docs/TEAM_DECISIONS.md): hanya APPROVED menjadi kontrak; proposal tetap baseline requirement.
- [Rencana Sprint 2](docs/SPRINT2_PLAN.md): owner, jadwal sumber terbaru dan pekerjaan Sprint 1 yang dibawa kembali.
- [Panduan integrasi](docs/INTEGRATION_GUIDE.md): dependensi dan kontrak yang perlu dikoordinasikan.
- [Authentication foundation](docs/AUTH_FOUNDATION.md).
- [UI dan setup browser testing](docs/UI_TESTING_FOUNDATION.md).
- [Panduan utama pengujian](docs/TESTING_GUIDELINES.md): isolasi database, runner tanpa pertukaran `.env`, bukti dan retest.
- [AGENTS.md](AGENTS.md) dan [CLAUDE.md](CLAUDE.md): entry point masing-masing tool AI.

## Spesifikasi dan riwayat

Dokumentasi PBI yang tersedia: [01](docs/PBI-01.md), [02](docs/PBI-02.md), [03](docs/PBI-03.md), [04](docs/PBI-04.md), [05](docs/PBI-05.md), [06](docs/PBI-06.md), [10](docs/PBI-10.md), [11](docs/PBI-11.md), [12](docs/PBI-12.md), [16](docs/PBI-16.md), [17](docs/PBI-17.md), [18](docs/PBI-18.md). Tidak semua PBI sudah mempunyai berkas spesifikasi tersendiri.

Riwayat Sprint 1 dipertahankan: [audit integrasi](docs/SPRINT1_INTEGRATION_AUDIT.md), [UX Phase 1](docs/SPRINT1_UX_PHASE1.md), [regresi UX](docs/FINAL_SPRINT1_UX_REGRESSION.md), dan [pembaruan UI](docs/FINAL_UI_UPGRADE.md). Hasil historis hanya berlaku pada snapshot/run asalnya; bukan bukti PASS HEAD terbaru.

Proposal dan dokumen Sprint Planning disimpan pada folder kerja tim/Jira; lihat referensi sumber dalam rencana Sprint 2. Tautan lokal eksternal repository tidak dijamin tersedia pada clone anggota lain.

## Setup dan keselamatan

Gunakan dependency dari `composer.lock` dan `package-lock.json`; ikuti prasyarat serta langkah setup pada panduan testing/UI sebelum menjalankan aplikasi. Jangan memasang ulang Dusk atau menjalankan script setup yang mengubah database tanpa memeriksa isinya.

Credential berada di environment lokal yang tidak di-commit. Database development, demo, dan `santap_dusk` harus terpisah. Sejumlah test mereset schema internal: jalankan hanya pada database testing disposable yang sudah diverifikasi. Jangan memakai hasil test lama sebagai hasil run saat ini.

Sebelum perubahan, periksa branch dan working tree, pertahankan perubahan lokal, tentukan owner serta shared impact. Perubahan bisnis/schema lintas modul memerlukan keputusan tim; dokumentasi rencana bukan persetujuan implementasi kontrak baru.

# SANTAP — Claude entry point

Baca [AI_TEAM_GUIDELINES.md](AI_TEAM_GUIDELINES.md) sebelum bekerja. Berkas ini dan entry point tool lain (`AGENTS.md` / `CLAUDE.md`) harus konsisten; keduanya dipertahankan.

## Konteks wajib

- [TEAM_DECISIONS.md](docs/TEAM_DECISIONS.md): hanya APPROVED resmi; PROPOSED tidak boleh dianggap disetujui. Proposal adalah baseline; laporkan konflik sumber.
- [SPRINT2_PLAN.md](docs/SPRINT2_PLAN.md): ownership, empat pekerjaan Sprint 1 kembali dan jadwal sumber terbaru. Jangan mengganti tanggal NEEDS CONFIRMATION dengan asumsi.
- [INTEGRATION_GUIDE.md](docs/INTEGRATION_GUIDE.md): hard dependency vs integration dependency, kontrak status, pembayaran, stok dan monitoring.
- Spesifikasi `docs/PBI-*.md` yang relevan dan implementasi aktual. Indeks tersedia pada [README.md](README.md). Jangan menganggap semua PBI memiliki dokumen atau semua field sudah memiliki fitur.
- [TESTING_GUIDELINES.md](docs/TESTING_GUIDELINES.md) sebagai prosedur pengujian utama; [UI_TESTING_FOUNDATION.md](docs/UI_TESTING_FOUNDATION.md) untuk baseline Bootstrap/Vite/Dusk. Riwayat PASS harus terikat snapshot/run, bukan disalin ke HEAD baru.

## Sebelum dan selama perubahan

1. Periksa branch, HEAD dan `git status`; baca diff relevan. Pertahankan perubahan lokal/staged/untracked; jangan stage ulang atau membatalkannya. Jangan coding di main; jangan checkout/commit/push/merge/reset tanpa instruksi.
2. Identifikasi owner, PBI, dependensi, shared files/schema dan daftar perubahan minimum. Jangan mengubah modul anggota lain tanpa koordinasi dan izin scope. Periksa implementasi terbaru pada branch yang tersedia; jangan menganggap sudah sinkron main tanpa bukti.
3. Sesuaikan scope pengguna: audit read-only tidak menulis; documentation-only hanya Markdown dan tidak menjalankan test/migration/install. Jangan mengubah database/environment demi menyelesaikan dokumentasi.
4. Implementasi fitur yang ditugaskan harus mencakup FE dan BE, validasi/authorization/ownership server-side, Dusk untuk functional user-facing flow, serta Feature/integration tests sesuai risiko dan ketentuan TUBES. Jangan mengklaim request sequential membuktikan concurrency simultan.
5. Gunakan layout Blade shared dan Bootstrap 5/token existing. Pertahankan role/auth/user contract; satu sumber data dan lifecycle yang disepakati. Jangan double-decrement/double-restock atau menambah handler pembayaran ganda.
6. Keputusan bisnis/schema/status/dependency baru: tandai **TEAM DECISION REQUIRED**, jelaskan masalah, opsi, rekomendasi, PBI/file/schema dan risiko; tunggu PM/tim sebelum implementasi bagian itu. Jangan menaikkan PROPOSED menjadi APPROVED sendiri.
7. Database test wajib terisolasi (`santap_dusk` untuk Dusk); ikuti guard dan runner tanpa pertukaran `.env` utama. Jangan menyentuh dev/demo, menghapus evidence, mereset data atau memasang package tanpa otorisasi yang sesuai. Dependency memakai lockfile; bootstrap di bawah bukan izin install otomatis.
8. Laporkan files changed, dampak shared/database/dependency, test yang benar-benar dijalankan, hasil aktual dan keterbatasan. Jangan mengganti expected/assertion untuk memaksakan PASS.

## Bootstrap tool yang dipertahankan (bersyarat)

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. The bootstrap instructions below apply only to an explicitly authorized setup task. They are not prerequisites for read-only audits or documentation work; do not install software or change dependencies automatically.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system, report the missing prerequisite, and obtain authorization for installation before using the appropriate command below:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Only if a reviewed setup task explicitly authorizes adding Laravel Boost, install it from the application root. Otherwise continue using the existing project dependencies. DEC-007 is an APPROVED exception specifically for the authentication foundation; do not treat that exception as a new general business decision:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# PBI-02 — Memperbarui Informasi Profil

Owner Alil. Requirement FR-02 dan UC-02. Kontrak resmi DEC-001, DEC-002, DEC-003, DEC-004, DEC-008 dan DEC-009.

## Audit 7 November 2026

Branch Alil_SPRINT1 memiliki working tree bersih dan sama dengan ref origin/main yang tersimpan lokal sebelum implementasi. Audit mencakup proposal, seluruh dokumen docs, schema, authentication/session, middleware, routes dan relasi domain terkini.

Merge menambah food_listings, orders/order_items dan donation_claims. Vendor langsung direferensikan melalui users.id sesuai DEC-010. vendor_profiles belum tersedia. PBI-16.md menyebut kontrak klaim APPROVED, sedangkan DEC-012 pada decision log masih PROPOSED. Status resmi mengikuti decision log.

Baseline PHPUnit sebelum perubahan memiliki 104 test, 101 lulus dan tiga masalah pada SpecialDiscountTest. Dua test memanggil route index yang menunjuk method index, sedangkan controller menyediakan vendorIndex. Satu test upload foto memerlukan ekstensi GD PHP. Hasil akhir dibandingkan dengan baseline ini.

## Flow

Pengguna login membuka Profil saya, memilih Ubah profil, lalu menyimpan melalui PATCH /profile. GET /profile/edit dan PATCH /profile memakai middleware auth. Target berasal dari session. Hasil tersimpan ditampilkan kembali melalui halaman PBI-01 dan flash success.

Form menampilkan email dan role sebagai read-only. Server menyimpan whitelist name, phone_number dan address melalui data tervalidasi. Input identitas, email, role, password serta field lain di luar whitelist diabaikan. Validasi nama wajib berupa teks maksimal 255 karakter, telepon opsional berupa teks maksimal 30 karakter. Batas alamat 2000 karakter dipilih sebagai validasi panjang form yang aman untuk kolom text. Format telepon mengikuti string yang tersedia pada kontrak, termasuk prefix internasional dan pemisah.

Field opsional kosong dinormalisasi Laravel menjadi null. Field opsional yang tidak dikirim dalam PATCH mempertahankan nilai existing. Penyimpanan dilakukan dengan satu update Eloquent pada akun login. Jika penyimpanan gagal, form menampilkan pesan error dan mempertahankan input yang diizinkan.

## Dampak integrasi

Tambahan route berada pada blok profil existing. Controller profil memakai Form Request baru dan whitelist eksplisit, sehingga fillable global User tetap berlaku bagi caller lain. Relasi pengguna tetap berdasarkan id. Nama/kontak yang dibaca langsung dari master user akan menampilkan nilai terbaru. Record transaksi menyimpan ownership/status masing-masing.

## Pengujian

Jalankan php artisan test --filter=Profile, lalu suite PHPUnit keseluruhan. Jalankan Dusk dengan filter ProfileUpdateTest pada MySQL terpisah sesuai UI_TESTING_FOUNDATION.md. Test ini memakai migrate biasa dan membersihkan akun yang dibuatnya sendiri. ProfileUpdateTest mencakup penyimpanan, pengosongan field, validasi server, input lama, email/role read-only, mobile dan guest. Feature tests mencakup empat role, manipulasi target/field sensitif, validasi, tampilan PBI-01 dan integritas record domain terkait.

Hasil 7 November 2026. PHPUnit profil lulus 37 test dan 278 assertions. Suite PHPUnit lengkap lulus 127 dari 129 test dengan GD aktif khusus proses test. Dua kegagalan yang tersisa sama dengan baseline route index Special Discount. Dusk PBI-02 lulus 3 test dan 19 assertions pada MySQL sementara yang terisolasi. Pengujian browser menjalankan migrate biasa tanpa mereset database atau menukar .env utama.

## Manual testing

1. Login dengan masing-masing role dan buka Profil saya lalu Ubah profil.
2. Perbarui nama, telepon dan alamat, lalu simpan. Periksa flash success dan data terbaru pada profil.
3. Kosongkan telepon/alamat, lalu simpan. Halaman profil menampilkan Belum diisi.
4. Coba nama kosong, nama melebihi 255 karakter, telepon melebihi 30 karakter dan alamat melebihi 2000 karakter melalui request. Periksa error server dan database.
5. Tambahkan id/user_id pengguna lain pada query atau request. Perubahan hanya boleh mengenai akun login.
6. Kirim role, email, password atau remember_token melalui request bersama field valid. Periksa identitas/credential tersimpan dan profil pengguna lain.
7. Logout kemudian akses form dan endpoint update. Server harus meminta authentication.
8. Periksa tampilan mobile, navigasi Batal dan tampilan data pada PBI-01 setelah update.

## Commit yang disarankan

`Implement PBI-02 own profile updates`

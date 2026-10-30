@extends('layouts.app')

@section('title', 'Validasi Pengajuan Makanan')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold">Validasi Pengajuan Makanan</h1>
        <p class="text-body-secondary mb-0">
            Periksa pengajuan makanan surplus yang menunggu validasi.
        </p>
    </div>

    <div class="card rounded-4 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between
                align-items-md-center gap-2 mb-4">
                <div>
                    <h2 class="h5 fw-semibold mb-1">Daftar Pengajuan</h2>
                    <p class="text-body-secondary small mb-0">
                        Pengajuan makanan yang perlu diperiksa oleh admin.
                    </p>
                </div>

                <span class="badge bg-warning-subtle text-warning-emphasis">
                    Menunggu Validasi
                </span>
            </div>

            <div class="text-center py-5">
                <h3 class="h6 fw-semibold">Belum ada data pengajuan</h3>
                <p class="text-body-secondary mb-0">
                    Daftar pengajuan makanan akan ditampilkan di sini.
                </p>
            </div>
        </div>
    </div>
@endsection
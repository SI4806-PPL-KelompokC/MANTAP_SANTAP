
@extends('layouts.app')

@section('title', 'Validasi Pengajuan Makanan')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold">Validasi Pengajuan Makanan</h1>
        <p class="text-body-secondary mb-0">
            Periksa dan setujui pengajuan makanan surplus dari vendor.
        </p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="card rounded-4 shadow-sm">
        <div class="card-body p-4">
            <div class="mb-4">
                <h2 class="h5 fw-semibold mb-1">Daftar Pengajuan</h2>
                <p class="text-body-secondary small mb-0">
                    Pengajuan makanan yang menunggu validasi admin.
                </p>
            </div>

            @forelse ($foodListings as $foodListing)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                        <div>
                            <h3 class="h6 fw-bold mb-1">
                                {{ $foodListing->name }}
                            </h3>

                            <p class="text-body-secondary small mb-2">
                                Vendor: {{ $foodListing->user->name ?? 'Tidak diketahui' }}
                            </p>

                            <p class="mb-1">
                                <strong>Kategori:</strong> {{ $foodListing->category }}
                            </p>

                            <p class="mb-1">
                                <strong>Jumlah:</strong> {{ $foodListing->initial_quantity }}
                            </p>

                            <p class="mb-1">
                                <strong>Mekanisme:</strong>
                                {{ $foodListing->mechanism === 'donation' ? 'Donasi' : 'Diskon Spesial' }}
                            </p>

                            <p class="mb-1">
                                <strong>Lokasi Pickup:</strong> {{ $foodListing->pickup_location }}
                            </p>

                            <p class="mb-1">
                                <strong>Waktu Pickup:</strong>
                                {{ $foodListing->pickup_time_start }} - {{ $foodListing->pickup_time_end }}
                            </p>

                            <p class="mb-1">
                                <strong>Expired:</strong>
                                {{ $foodListing->expiry_date->format('d-m-Y') }}
                            </p>

                            <p class="mb-0">
                                <strong>Deskripsi:</strong> {{ $foodListing->description }}
                            </p>
                        </div>

                        <div class="d-flex flex-column align-items-md-end gap-2">
                            <span class="badge bg-warning-subtle text-warning-emphasis">
                                Menunggu Validasi
                            </span>

                            <form
                                action="{{ route('admin.food-submissions.approve', $foodListing) }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menyetujui pengajuan makanan ini?')"
                            >
                                @csrf

                                <button type="submit" class="btn btn-success btn-sm">
                                    Setujui
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <h3 class="h6 fw-semibold">Belum ada data pengajuan</h3>
                    <p class="text-body-secondary mb-0">
                        Belum ada pengajuan makanan yang menunggu validasi.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
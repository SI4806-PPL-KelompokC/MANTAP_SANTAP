
@extends('layouts.app')

@section('title', 'Pengajuan Makanan Saya')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold">Pengajuan Makanan Saya</h1>
        <p class="text-body-secondary mb-0">
            Pantau status pengajuan makanan surplus dan catatan revisi dari admin.
        </p>
    </div>

    @forelse ($foodListings as $foodListing)
        <div class="card rounded-4 shadow-sm mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                    <div>
                        <h2 class="h5 fw-bold">{{ $foodListing->name }}</h2>

                        <p class="mb-2">
                            <strong>Kategori:</strong> {{ $foodListing->category }}
                        </p>

                        <p class="mb-2">
                            <strong>Jumlah:</strong> {{ $foodListing->initial_quantity }}
                        </p>

                        <p class="mb-2">
                            <strong>Tanggal Kedaluwarsa:</strong>
                            {{ $foodListing->expiry_date->format('d-m-Y') }}
                        </p>
                    </div>

                    <div>
                        @if ($foodListing->approval_status === 'pending')
                            <span class="badge bg-warning-subtle text-warning-emphasis">
                                Menunggu Validasi
                            </span>
                        @elseif ($foodListing->approval_status === 'approved')
                            <span class="badge bg-success-subtle text-success-emphasis">
                                Disetujui
                            </span>
                        @elseif ($foodListing->approval_status === 'rejected')
                            <span class="badge bg-danger-subtle text-danger-emphasis">
                                Ditolak
                            </span>
                        @endif
                    </div>
                </div>

                @if ($foodListing->approval_status === 'rejected' && $foodListing->revision_notes)
                    <div class="alert alert-danger mt-3 mb-0">
                        <strong>Catatan Revisi dari Admin:</strong>
                        <p class="mb-0 mt-1">{{ $foodListing->revision_notes }}</p>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="card rounded-4 shadow-sm">
            <div class="card-body text-center py-5">
                <h2 class="h5 fw-semibold">Belum Ada Pengajuan</h2>
                <p class="text-body-secondary mb-3">
                    Kamu belum mengajukan makanan surplus.
                </p>

                <a href="{{ route('food-listings.create') }}" class="btn btn-primary">
                    Buat Pengajuan
                </a>
            </div>
        </div>
    @endforelse
@endsection
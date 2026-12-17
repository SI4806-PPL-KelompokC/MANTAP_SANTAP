@extends('layouts.app')

@section('title', 'Status Donasi Saya')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">Status Donasi Saya</h1>
            <p class="text-secondary mb-0">
                Pantau persetujuan dan sisa porsi donasi yang Anda sediakan.
            </p>
        </div>
        <a class="btn btn-primary" href="{{ route('food-listings.create') }}">
            + Tambah Makanan
        </a>
    </div>

    @if ($donations->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body py-5 text-center">
                <h2 class="h5">Belum ada makanan donasi</h2>
                <p class="text-secondary mb-3">
                    Makanan yang Anda daftarkan sebagai donasi akan muncul di sini.
                </p>
                <a class="btn btn-primary" href="{{ route('food-listings.create') }}">
                    Daftarkan Donasi
                </a>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel informasi makanan dan transaksi">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Makanan</th>
                            <th scope="col">Persetujuan</th>
                            <th scope="col">Ketersediaan</th>
                            <th scope="col">Batas konsumsi</th>
                            <th scope="col">Penyaluran</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($donations as $donation)
                            @php
                                $availability = match (true) {
                                    $donation->status === 'cancelled' => 'Dibatalkan',
                                    $donation->available_quantity <= 0
                                        || $donation->status === 'completed' => 'Stok habis',
                                    $donation->status === 'pending' => 'Belum aktif',
                                    default => 'Tersedia',
                                };

                                $availabilityClass = match ($availability) {
                                    'Tersedia' => 'text-bg-success',
                                    'Stok habis' => 'text-bg-secondary',
                                    'Dibatalkan' => 'text-bg-danger',
                                    default => 'text-bg-warning',
                                };

                                $approvalClass = match ($donation->approval_status) {
                                    'approved' => 'text-bg-success',
                                    'rejected' => 'text-bg-danger',
                                    default => 'text-bg-warning',
                                };
                            @endphp

                            <tr>
                                <th scope="row" class="fw-semibold">
                                    {{ $donation->name }}
                                </th>
                                <td>
                                    <span class="badge {{ $approvalClass }}">
                                        {{ match ($donation->approval_status) {
                                            'approved' => 'Disetujui',
                                            'rejected' => 'Ditolak',
                                            default => 'Menunggu validasi',
                                        } }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $availabilityClass }}">
                                        {{ $availability }}
                                    </span>
                                    <div class="small text-secondary mt-1">
                                        {{ $donation->available_quantity }}
                                        dari
                                        {{ $donation->initial_quantity }} porsi
                                    </div>
                                </td>
                                <td>{{ $donation->expiry_date?->format('d M Y') ?? '—' }}</td>
                                <td>
                                    @if(($donation->total_claims_count ?? 0) > 0)
                                        <span class="fw-semibold text-dark small">{{ $donation->total_claims_count }} klaim</span>
                                        <div class="small text-secondary">{{ $donation->distributed_claims_count ?? 0 }} didistribusikan</div>
                                    @else
                                        <span class="small text-secondary">Belum ada klaim</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('vendor.donations.show', $donation) }}" class="btn btn-sm btn-outline-primary" dusk="view-donation-claims-{{ $donation->id }}">
                                        Lihat Penyaluran
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($donations->hasPages())
                <div class="card-footer bg-white">
                    {{ $donations->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    @endif
@endsection
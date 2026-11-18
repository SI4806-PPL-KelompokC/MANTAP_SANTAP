@extends('layouts.app')
@section('title', 'Riwayat Klaim Donasi Saya')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-8">
        <h1 class="h3 fw-bold mb-1">Riwayat Klaim Donasi</h1>
        <p class="text-secondary mb-0">Kelola dan pantau seluruh makanan surplus donasi yang telah Anda klaim.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="{{ route('donations.index') }}" class="btn btn-primary" dusk="browse-donations-btn">
            + Cari Donasi Lainnya
        </a>
    </div>
</div>

@if($claims->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 text-center py-5">
        <div class="card-body">
            <div class="mb-3">
                <span class="badge bg-secondary-subtle text-secondary-emphasis fs-4 px-3 py-2 rounded-circle">📋</span>
            </div>
            <h2 class="h5 fw-bold mb-2">Belum Ada Riwayat Klaim</h2>
            <p class="text-secondary mb-3">Anda belum pernah mengklaim donasi makanan surplus.</p>
            <a href="{{ route('donations.index') }}" class="btn btn-primary">
                Lihat Donasi Tersedia
            </a>
        </div>
    </div>
@else
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel informasi makanan dan transaksi">
            <table class="table align-middle mb-0">
                <thead class="table-light text-secondary small">
                    <tr>
                        <th scope="col" class="ps-4">Makanan</th>
                        <th scope="col">Vendor</th>
                        <th scope="col">Jumlah Porsi</th>
                        <th scope="col">Waktu Pengambilan</th>
                        <th scope="col">Status Klaim</th>
                        <th scope="col" class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($claims as $claim)
                        <tr dusk="claim-row-{{ $claim->id }}">
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $claim->foodListing->name ?? '-' }}</div>
                                <div class="small text-secondary">Diklaim: {{ $claim->claimed_at ? \Carbon\Carbon::parse($claim->claimed_at)->translatedFormat('d M Y, H:i') : '-' }}</div>
                            </td>
                            <td>{{ $claim->foodListing->user->name ?? '-' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $claim->quantity }} Porsi</span></td>
                            <td>
                                @if($claim->foodListing)
                                    <div class="small fw-semibold">{{ substr($claim->foodListing->pickup_time_start, 0, 5) }} - {{ substr($claim->foodListing->pickup_time_end, 0, 5) }}</div>
                                    <div class="small text-secondary text-truncate" style="max-width: 200px;" title="{{ $claim->foodListing->pickup_location }}">{{ $claim->foodListing->pickup_location }}</div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @php
                                    $statusMap = [
                                        'claimed' => ['class' => 'bg-info-subtle text-info-emphasis border-info-subtle', 'label' => 'Menunggu Pengambilan'],
                                        'picked_up' => ['class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle', 'label' => 'Sudah Diambil'],
                                        'distributed' => ['class' => 'bg-primary-subtle text-primary-emphasis border-primary-subtle', 'label' => 'Didistribusikan'],
                                        'completed' => ['class' => 'bg-success-subtle text-success-emphasis border-success-subtle', 'label' => 'Selesai'],
                                        'cancelled' => ['class' => 'bg-danger-subtle text-danger-emphasis border-danger-subtle', 'label' => 'Dibatalkan'],
                                    ];
                                    $statusInfo = $statusMap[$claim->status] ?? ['class' => 'bg-secondary-subtle text-secondary-emphasis', 'label' => ucfirst($claim->status)];
                                @endphp
                                <span class="badge border {{ $statusInfo['class'] }}" dusk="claim-status-{{ $claim->id }}">{{ $statusInfo['label'] }}</span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('donation-claims.show', $claim) }}" class="btn btn-sm btn-outline-primary" dusk="view-claim-{{ $claim->id }}">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $claims->links() }}
    </div>
@endif
@endsection


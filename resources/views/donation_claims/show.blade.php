@extends('layouts.app')
@section('title', 'Detail Klaim #' . $donationClaim->id)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('donation-claims.index') }}">Riwayat Klaim</a></li>
                <li class="breadcrumb-item active" aria-current="page">Klaim #{{ $donationClaim->id }}</li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1 class="h4 fw-bold mb-0">Tanda Bukti Klaim Donasi</h1>
                    <span class="text-secondary small">Kode Referensi: <strong>#CLAIM-{{ str_pad($donationClaim->id, 5, '0', STR_PAD_LEFT) }}</strong></span>
                </div>
                <div>
                    @php
                        $statusMap = [
                            'claimed' => ['class' => 'bg-info-subtle text-info-emphasis border-info-subtle', 'label' => 'Menunggu Pengambilan'],
                            'picked_up' => ['class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle', 'label' => 'Sudah Diambil'],
                            'distributed' => ['class' => 'bg-primary-subtle text-primary-emphasis border-primary-subtle', 'label' => 'Didistribusikan'],
                            'completed' => ['class' => 'bg-success-subtle text-success-emphasis border-success-subtle', 'label' => 'Selesai'],
                            'cancelled' => ['class' => 'bg-danger-subtle text-danger-emphasis border-danger-subtle', 'label' => 'Dibatalkan'],
                        ];
                        $statusInfo = $statusMap[$donationClaim->status] ?? ['class' => 'bg-secondary-subtle text-secondary-emphasis', 'label' => ucfirst($donationClaim->status)];
                    @endphp
                    <span class="badge border px-3 py-2 fs-6 {{ $statusInfo['class'] }}" dusk="claim-detail-status">
                        {{ $statusInfo['label'] }}
                    </span>
                </div>
            </div>

            <div class="card-body p-4 p-md-5">
                <div class="alert alert-info border-info-subtle d-flex align-items-center gap-2" role="alert">
                    <span class="fs-5">ℹ️</span>
                    <div>Tunjukkan bukti klaim ini kepada Vendor saat mengambil makanan di lokasi pengambilan.</div>
                </div>

                <div class="mb-4">
                    <h2 class="h5 fw-bold mb-3 border-bottom pb-2">Informasi Makanan</h2>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Nama Makanan:</span>
                            <span class="fw-bold fs-6 text-dark" dusk="food-name">{{ $donationClaim->foodListing->name ?? '-' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Kategori:</span>
                            <span class="fw-semibold text-dark">{{ $donationClaim->foodListing->category ?? '-' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Jumlah Porsi Diklaim:</span>
                            <span class="badge bg-primary fs-6 px-3 py-2" dusk="claim-quantity">{{ $donationClaim->quantity }} Porsi</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Waktu Klaim Dibuat:</span>
                            <span class="fw-semibold text-dark">{{ $donationClaim->claimed_at ? \Carbon\Carbon::parse($donationClaim->claimed_at)->translatedFormat('d F Y, H:i') : '-' }}</span>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <h2 class="h5 fw-bold mb-3 border-bottom pb-2">Informasi Pengambilan</h2>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Penyedia Makanan (Vendor):</span>
                            <strong class="text-dark">{{ $donationClaim->foodListing->user->name ?? 'Vendor' }}</strong>
                            @if(!empty($donationClaim->foodListing->user->phone_number))
                                <div class="small text-secondary">Telp: {{ $donationClaim->foodListing->user->phone_number }}</div>
                            @endif
                        </div>
                        <div class="col-sm-6">
                            <span class="text-secondary small d-block">Jadwal Jam Pengambilan:</span>
                            <strong class="text-dark">
                                {{ substr($donationClaim->foodListing->pickup_time_start, 0, 5) }} - {{ substr($donationClaim->foodListing->pickup_time_end, 0, 5) }}
                            </strong>
                        </div>
                        <div class="col-12">
                            <span class="text-secondary small d-block">Lokasi Pengambilan:</span>
                            <div class="p-3 bg-light rounded-3 mt-1 fw-semibold text-dark" dusk="pickup-location">
                                {{ $donationClaim->foodListing->pickup_location ?? '-' }}
                            </div>
                        </div>
                        @if($donationClaim->pickup_notes)
                            <div class="col-12">
                                <span class="text-secondary small d-block">Catatan Pengambilan Anda:</span>
                                <div class="p-3 bg-light rounded-3 mt-1 text-secondary" dusk="pickup-notes">
                                    {{ $donationClaim->pickup_notes }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                    <a href="{{ route('donation-claims.index') }}" class="btn btn-outline-secondary px-4">
                        ← Kembali ke Riwayat
                    </a>
                    <a href="{{ route('donations.index') }}" class="btn btn-primary px-4 ms-auto">
                        Cari Donasi Lainnya
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


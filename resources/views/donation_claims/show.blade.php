@extends('layouts.app')
@section('title', 'Detail & Jadwal Pengambilan Klaim #' . $donationClaim->id)

@section('content')
@php
    $foodListing = $donationClaim->foodListing;
    $foodName = $donationClaim->food_name_snapshot ?: ($foodListing?->name ?? '-');
    $vendorName = $donationClaim->vendor_name_snapshot ?: ($foodListing?->user?->name ?? 'Vendor');
    $pickupLocation = $donationClaim->pickup_location_snapshot ?: ($foodListing?->pickup_location ?? '-');
    $pickupStart = $donationClaim->pickup_time_start_snapshot ?: $foodListing?->pickup_time_start;
    $pickupEnd = $donationClaim->pickup_time_end_snapshot ?: $foodListing?->pickup_time_end;
@endphp
<div class="row justify-content-center">
    <div class="col-lg-9">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('donation-claims.index') }}">Riwayat Klaim</a></li>
                <li class="breadcrumb-item active" aria-current="page">Klaim #{{ str_pad($donationClaim->id, 5, '0', STR_PAD_LEFT) }}</li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1 class="h4 fw-bold mb-1">Tanda Bukti Klaim Donasi</h1>
                    <span class="text-secondary small">Kode Referensi: <strong class="text-primary fs-6" dusk="claim-reference">#CLAIM-{{ str_pad($donationClaim->id, 5, '0', STR_PAD_LEFT) }}</strong></span>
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
                <div class="alert alert-info border-info-subtle d-flex align-items-center gap-2 mb-4" role="alert">
                    <span class="fs-4">ℹ️</span>
                    <div>
                        <strong>Petunjuk:</strong> Tunjukkan kode referensi bukti klaim ini kepada pihak Vendor saat mengambil makanan di lokasi pengambilan.
                    </div>
                </div>

                {{-- Informasi Makanan Donasi --}}
                <div class="mb-4">
                    <h2 class="h5 fw-bold mb-3 border-bottom pb-2">Informasi Makanan Donasi</h2>
                    <div class="row g-4 align-items-center mb-3">
                        @if($donationClaim->foodListing && $donationClaim->foodListing->photo)
                            <div class="col-md-4">
                                <img data-food-image loading="lazy" src="{{ asset('storage/' . $donationClaim->foodListing->photo) }}"
                                     alt="{{ $foodName }}"
                                     class="img-fluid rounded-3 object-fit-cover w-100"
                                     style="max-height: 180px;"
                                     dusk="claim-food-photo">
                            </div>
                        @else
                            <div class="col-md-3">
                                <div class="bg-light rounded-3 d-flex align-items-center justify-content-center text-muted p-4 text-center" style="height: 140px;">
                                    <span class="fs-1">🍲</span>
                                </div>
                            </div>
                        @endif

                        <div class="{{ ($donationClaim->foodListing && $donationClaim->foodListing->photo) ? 'col-md-8' : 'col-md-9' }}">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-success-subtle text-success-emphasis fw-semibold">Donasi Gratis</span>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis" dusk="food-category">{{ $donationClaim->foodListing->category ?? '-' }}</span>
                            </div>
                            <h3 class="h5 fw-bold text-dark mb-1" dusk="food-name">{{ $foodName }}</h3>
                            <p class="text-secondary small mb-2" dusk="food-description">{{ $donationClaim->foodListing->description ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="row g-3 bg-light p-3 rounded-3">
                        <div class="col-sm-4">
                            <span class="text-secondary small d-block">Jumlah Porsi Diklaim:</span>
                            <span class="badge bg-primary fs-6 px-3 py-2 mt-1" dusk="claim-quantity">{{ $donationClaim->quantity }} Porsi</span>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-secondary small d-block">Batas Kelayakan Konsumsi:</span>
                            <strong class="text-dark fs-6 mt-1 d-block" dusk="food-expiry-date">
                                {{ $donationClaim->foodListing && $donationClaim->foodListing->expiry_date ? \Carbon\Carbon::parse($donationClaim->foodListing->expiry_date)->translatedFormat('d F Y') : '-' }}
                            </strong>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-secondary small d-block">Waktu Klaim Dibuat:</span>
                            <strong class="text-dark fs-6 mt-1 d-block" dusk="claim-timestamp">
                                {{ $donationClaim->claimed_at ? \Carbon\Carbon::parse($donationClaim->claimed_at)->translatedFormat('d F Y, H:i') : '-' }}
                            </strong>
                        </div>
                    </div>
                </div>

                {{-- Informasi Lokasi & Waktu Pengambilan --}}
                <div class="mb-4">
                    <h2 class="h5 fw-bold mb-3 border-bottom pb-2">Informasi & Lokasi Pengambilan</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card food-card h-100 border border-light-subtle rounded-3 p-3">
                                <span class="text-secondary small d-block mb-1">Penyedia Makanan (Vendor):</span>
                                <strong class="fs-6 text-dark mb-1 d-block" dusk="vendor-name">{{ $vendorName }}</strong>
                                <div class="small text-secondary" dusk="vendor-phone">
                                    <strong>No. Telepon / WhatsApp:</strong>
                                    @if(!empty($donationClaim->foodListing->user->phone_number))
                                        <span class="text-dark">{{ $donationClaim->foodListing->user->phone_number }}</span>
                                    @else
                                        <span class="text-muted font-italic">Belum dicantumkan</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card food-card h-100 border border-light-subtle rounded-3 p-3">
                                <span class="text-secondary small d-block mb-1">Jadwal Jam Pengambilan:</span>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-4">⏰</span>
                                    <div>
                                        <strong class="fs-6 text-dark d-block" dusk="pickup-schedule">
                                            {{ substr((string) $pickupStart, 0, 5) }} - {{ substr((string) $pickupEnd, 0, 5) }} WIB
                                        </strong>
                                        <span class="small text-secondary">Harap mengambil tepat pada rentang waktu ini</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card border border-light-subtle rounded-3 p-3">
                                <span class="text-secondary small d-block mb-1">Alamat Titik Temu / Lokasi Pengambilan:</span>
                                <div class="d-flex align-items-start gap-2">
                                    <span class="fs-4 text-primary">📍</span>
                                    <div class="fw-semibold text-dark fs-6" dusk="pickup-location">
                                        {{ $pickupLocation }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($donationClaim->pickup_notes)
                            <div class="col-12">
                                <div class="p-3 bg-light rounded-3 border-start border-primary border-3">
                                    <span class="text-secondary small d-block fw-semibold">Catatan Pengambilan Anda:</span>
                                    <div class="text-dark small mt-1" dusk="pickup-notes">
                                        {{ $donationClaim->pickup_notes }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Ketentuan Pengambilan --}}
                <div class="card bg-light border-0 rounded-3 p-4 mb-4" dusk="pickup-guidelines">
                    <h3 class="h6 fw-bold mb-2">Ketentuan Pengambilan Makanan:</h3>
                    <ul class="small text-secondary mb-0 ps-3">
                        <li>Pastikan tiba di lokasi vendor sesuai rentang jadwal pengambilan (<strong>{{ substr($donationClaim->foodListing->pickup_time_start, 0, 5) }} - {{ substr($donationClaim->foodListing->pickup_time_end, 0, 5) }} WIB</strong>).</li>
                        <li>Tunjukkan kode referensi klaim <strong>#CLAIM-{{ str_pad($donationClaim->id, 5, '0', STR_PAD_LEFT) }}</strong> kepada vendor untuk verifikasi data.</li>
                        <li>Periksa kondisi dan kemasan makanan sebelum meninggalkan lokasi. Batas konsumsi makanan: <strong>{{ \Carbon\Carbon::parse($donationClaim->foodListing->expiry_date)->translatedFormat('d F Y') }}</strong>.</li>
                        <li>Bawalah tas atau kontainer makanan sendiri guna mempermudah proses mobilisasi dan distribusi.</li>
                    </ul>
                </div>

                <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                    <a href="{{ route('donation-claims.index') }}" class="btn btn-outline-secondary px-4" dusk="back-to-claims-btn">
                        ← Kembali ke Riwayat
                    </a>
                    <a href="{{ route('donations.index') }}" class="btn btn-primary px-4 ms-auto" dusk="browse-more-donations-btn">
                        Cari Donasi Lainnya
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

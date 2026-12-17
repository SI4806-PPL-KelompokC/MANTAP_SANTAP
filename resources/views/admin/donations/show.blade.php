@extends('layouts.app')

@section('title', 'Detail Penyaluran ' . $donationClaim->referenceCode())

@section('content')
    @php
        $foodListing = $donationClaim->foodListing;
        $foodName = $donationClaim->food_name_snapshot ?: ($foodListing?->name ?? '-');
        $vendorName = $donationClaim->vendor_name_snapshot ?: ($foodListing?->user?->name ?? 'Vendor');
        $pickupLocation = $donationClaim->pickup_location_snapshot ?: ($foodListing?->pickup_location ?? '-');
        $pickupStart = $donationClaim->pickup_time_start_snapshot ?: $foodListing?->pickup_time_start;
        $pickupEnd = $donationClaim->pickup_time_end_snapshot ?: $foodListing?->pickup_time_end;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.donations.index') }}">Monitoring Donasi</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $donationClaim->referenceCode() }}</li>
        </ol>
    </nav>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Detail Penyaluran Donasi</h1>
            <p class="text-secondary mb-0">
                Rincian klaim, timeline pengambilan, dan dokumentasi bukti penyaluran untuk pengawasan Admin.
            </p>
        </div>
        <a href="{{ route('admin.donations.index') }}" class="btn btn-outline-secondary align-self-start" dusk="back-to-admin-donations">
            ← Kembali ke Monitoring
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4" dusk="admin-donation-listing-info">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <span class="text-secondary small d-block">Makanan Donasi:</span>
                    <strong class="text-dark fs-6">{{ $foodName }}</strong>
                </div>
                <div class="col-md-4">
                    <span class="text-secondary small d-block">Penyedia (Vendor):</span>
                    <strong class="text-dark">{{ $vendorName }}</strong>
                </div>
                <div class="col-md-4">
                    <span class="text-secondary small d-block">Jadwal Pengambilan:</span>
                    <strong class="text-dark">
                        {{ $pickupStart ? substr((string) $pickupStart, 0, 5) : '-' }} - {{ $pickupEnd ? substr((string) $pickupEnd, 0, 5) : '-' }} WIB
                    </strong>
                </div>
                <div class="col-12">
                    <span class="text-secondary small d-block">Lokasi Pengambilan:</span>
                    <span class="text-dark fw-semibold">{{ $pickupLocation }}</span>
                </div>
            </div>
        </div>
    </div>

    @include('shared.donation-claim-proof-card', ['claim' => $donationClaim, 'showFoodTitle' => true])
@endsection

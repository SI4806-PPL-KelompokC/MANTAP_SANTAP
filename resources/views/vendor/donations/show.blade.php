@extends('layouts.app')

@section('title', 'Detail Penyaluran Donasi: ' . $foodListing->name)

@section('content')
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('vendor.donations.index') }}">Status Donasi</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $foodListing->name }}</li>
        </ol>
    </nav>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Detail Penyaluran Donasi</h1>
            <p class="text-secondary mb-0">
                Pantau status pengambilan dan dokumentasi bukti penyaluran untuk makanan donasi Anda.
            </p>
        </div>
        <a href="{{ route('vendor.donations.index') }}" class="btn btn-outline-secondary align-self-start" dusk="back-to-vendor-donations">
            ← Kembali ke Status Donasi
        </a>
    </div>

    @php
        $availability = match (true) {
            $foodListing->status === 'cancelled' => 'Dibatalkan',
            $foodListing->available_quantity <= 0 || $foodListing->status === 'completed' => 'Stok habis',
            $foodListing->status === 'pending' => 'Belum aktif',
            default => 'Tersedia',
        };
        $distributedCount = $claims->where('status', 'distributed')->count();
        $pickedUpCount = $claims->where('status', 'picked_up')->count();
        $claimedCount = $claims->where('status', 'claimed')->count();
    @endphp

    <div class="card border-0 shadow-sm rounded-4 mb-4" dusk="vendor-donation-summary">
        <div class="card-body p-4">
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <span class="badge bg-success-subtle text-success-emphasis mb-2">Donasi</span>
                    <h2 class="h5 fw-bold mb-1">{{ $foodListing->name }}</h2>
                    <p class="small text-secondary mb-0">{{ $foodListing->pickup_location }}</p>
                </div>
                <div class="col-6 col-md-2">
                    <span class="text-secondary small d-block">Ketersediaan Stok</span>
                    <strong class="text-dark d-block">{{ $availability }}</strong>
                    <span class="small text-secondary">{{ $foodListing->available_quantity }} / {{ $foodListing->initial_quantity }} porsi</span>
                </div>
                <div class="col-6 col-md-2">
                    <span class="text-secondary small d-block">Menunggu / Diambil</span>
                    <strong class="text-dark">{{ $claimedCount + $pickedUpCount }} klaim</strong>
                </div>
                <div class="col-12 col-md-3">
                    <span class="text-secondary small d-block">Terdokumentasi Disalurkan</span>
                    <strong class="text-primary">{{ $distributedCount }} dari {{ $claims->count() }} klaim</strong>
                </div>
            </div>
        </div>
    </div>

    @if($claims->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 text-center py-5" dusk="vendor-donation-claims-empty">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-2">Belum Ada Klaim Relawan</h2>
                <p class="text-secondary mb-0">
                    Saat relawan mengklaim dan menyalurkan donasi ini, status serta bukti penyalurannya akan tampil di sini.
                </p>
            </div>
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach($claims as $claim)
                @include('shared.donation-claim-proof-card', ['claim' => $claim, 'showFoodTitle' => false])
            @endforeach
        </div>
    @endif
@endsection

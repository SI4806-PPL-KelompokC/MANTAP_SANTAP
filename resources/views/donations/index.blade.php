@extends('layouts.app')
@section('title', 'Donasi Makanan Tersedia')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-8">
        <h1 class="h3 fw-bold mb-1">Daftar Donasi Makanan</h1>
        <p class="text-secondary mb-0">Pilih makanan surplus donasi yang tersedia untuk disalurkan kepada mereka yang membutuhkan.</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="{{ route('donation-claims.index') }}" class="btn btn-outline-primary" dusk="my-claims-btn">
            Riwayat Klaim Saya
        </a>
    </div>
</div>

@if($foodListings->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 text-center py-5">
        <div class="card-body">
            <div class="mb-3">
                <span class="badge bg-secondary-subtle text-secondary-emphasis fs-4 px-3 py-2 rounded-circle">🍱</span>
            </div>
            <h2 class="h5 fw-bold mb-2">Belum Ada Donasi Tersedia</h2>
            <p class="text-secondary mb-0">Saat ini belum ada makanan surplus untuk donasi yang aktif atau stok sedang kosong. Silakan periksa kembali nanti.</p>
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($foodListings as $listing)
            <div class="col-md-6 col-lg-4">
                <div class="card food-card h-100 border-0 shadow-sm rounded-4 overflow-hidden d-flex flex-column" dusk="food-card-{{ $listing->id }}">
                    @if($listing->photo)
                        <img data-food-image loading="lazy" src="{{ asset('storage/' . $listing->photo) }}" class="card-img-top food-cover object-fit-cover" alt="{{ $listing->name }}" style="height: 180px;">
                    @else
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center text-muted" style="height: 180px;">
                            <span class="fs-1">🍲</span>
                        </div>
                    @endif

                    <div class="card-body d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-success-subtle text-success-emphasis fw-semibold">Donasi Gratis</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $listing->category }}</span>
                        </div>

                        <h2 class="h5 card-title fw-bold text-truncate mb-1" title="{{ $listing->name }}">{{ $listing->name }}</h2>
                        <p class="text-secondary small mb-2">Oleh: <strong>{{ $listing->user->name ?? 'Vendor' }}</strong></p>

                        <p class="card-text text-secondary small text-truncate-2 mb-3" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            {{ $listing->description }}
                        </p>

                        <div class="mt-auto border-top pt-3">
                            <div class="d-flex justify-content-between align-items-center small text-secondary mb-1">
                                <span>Tersedia:</span>
                                <span class="fw-bold text-dark"><span dusk="stock-quantity">{{ $listing->available_quantity }}</span> porsi</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small text-secondary mb-1">
                                <span>Waktu Ambil:</span>
                                <span class="fw-semibold text-dark">{{ substr($listing->pickup_time_start, 0, 5) }} - {{ substr($listing->pickup_time_end, 0, 5) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small text-secondary mb-3">
                                <span>Batas Konsumsi:</span>
                                <span class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($listing->expiry_date)->translatedFormat('d M Y') }}</span>
                            </div>

                            <a href="{{ route('donations.show', $listing) }}" class="btn btn-primary w-100" dusk="claim-btn-{{ $listing->id }}">
                                Klaim Donasi
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $foodListings->links() }}
    </div>
@endif
@endsection


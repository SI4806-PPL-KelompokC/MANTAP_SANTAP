@extends('layouts.app')
@section('title', $foodListing->name . ' — Special Discount')

@section('content')
@php
    $price = (float) $foodListing->price;
    $disc = (int) ($foodListing->discount_percentage ?? 0);
    $origPrice = ($disc > 0 && $disc < 100) ? round($price / (1 - ($disc / 100))) : null;
@endphp

<div class="mb-3">
    <a href="{{ route('special-discounts.index') }}" class="btn btn-link text-decoration-none ps-0 text-secondary d-inline-flex align-items-center gap-1" dusk="back-to-catalog">
        <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
            <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
        </svg>
        Kembali ke Katalog Special Discount
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="row g-0">
        <!-- Kolom Foto & Visual -->
        <div class="col-lg-5 bg-light d-flex flex-column align-items-center justify-content-center p-4 position-relative">
            @if($disc > 0)
                <div class="position-absolute top-0 start-0 m-3 z-2">
                    <span class="badge bg-danger text-white fs-6 px-3 py-2 shadow-sm rounded-pill fw-bold">
                        {{ $disc }}% OFF
                    </span>
                </div>
            @endif

            @if($foodListing->photo)
                <img data-food-image loading="lazy" src="{{ asset('storage/' . $foodListing->photo) }}" class="img-fluid rounded-4 shadow-sm w-100 object-fit-cover" style="max-height: 380px;" alt="{{ $foodListing->name }}">
            @else
                <div class="py-5 text-center text-secondary opacity-50">
                    <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="96" height="96" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3z"/>
                        <path d="M2 13h12a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1H2a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1z"/>
                    </svg>
                    <p class="mt-2 mb-0 small">Foto Makanan Tidak Tersedia</p>
                </div>
            @endif
        </div>

        <!-- Kolom Informasi Detail -->
        <div class="col-lg-7 p-4 p-md-5 d-flex flex-column">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-primary-subtle text-primary fw-semibold px-3 py-1 rounded-pill">
                    {{ $foodListing->category }}
                </span>
                <span class="badge bg-success-subtle text-success-emphasis fw-semibold px-3 py-1 rounded-pill">
                    Makanan Layak Konsumsi
                </span>
            </div>

            <!-- Nama Makanan -->
            <h1 class="h2 fw-bold text-dark mb-2" dusk="listing-detail-name">{{ $foodListing->name }}</h1>

            <div class="d-flex align-items-center gap-2 mb-3 text-secondary">
                <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M3 2.5a2.5 2.5 0 0 1 5 0 2.5 2.5 0 0 1 5 0v.006c0 .07 0 .27-.038.494H3.038c-.037-.224-.038-.424-.038-.494V2.5zM2 4.5v7A2.5 2.5 0 0 0 4.5 14h7a2.5 2.5 0 0 0 2.5-2.5v-7H2zm3 2a.5.5 0 0 1 .5.5v3a.5.5 0 0 1-1 0v-3a.5.5 0 0 1 .5-.5zm3 0a.5.5 0 0 1 .5.5v3a.5.5 0 0 1-1 0v-3a.5.5 0 0 1 .5-.5zm3 0a.5.5 0 0 1 .5.5v3a.5.5 0 0 1-1 0v-3a.5.5 0 0 1 .5-.5z"/>
                </svg>
                <span>Disediakan oleh: <strong>{{ $foodListing->user->name ?? 'Mitra Vendor' }}</strong></span>
            </div>

            <!-- Harga Normal (Coret), Harga Diskon, & Sisa Stok -->
            <div class="bg-light p-3 p-md-4 rounded-4 mb-4">
                <div class="row align-items-center">
                    <div class="col-sm-6 mb-3 mb-sm-0">
                        <small class="text-secondary d-block mb-1">Harga Special Discount</small>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="display-6 fw-bold text-primary" dusk="listing-detail-price">
                                Rp {{ number_format($price, 0, ',', '.') }}
                            </span>
                            @if($origPrice && $origPrice > $price)
                                <del class="text-secondary fs-6 text-decoration-line-through">
                                    Rp {{ number_format($origPrice, 0, ',', '.') }}
                                </del>
                            @endif
                        </div>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <small class="text-secondary d-block mb-1">Ketersediaan Stok</small>
                        <span class="fs-5 fw-bold text-dark" dusk="listing-detail-quantity">
                            {{ $foodListing->available_quantity }} porsi tersedia
                        </span>
                        <small class="text-muted d-block">dari total kuota {{ $foodListing->initial_quantity }} porsi</small>
                    </div>
                </div>
            </div>

            <!-- Deskripsi Makanan -->
            <div class="mb-4">
                <h6 class="fw-bold text-dark mb-2">Deskripsi Makanan</h6>
                <p class="text-secondary mb-0" style="white-space: pre-line;" dusk="listing-detail-description">
                    {{ $foodListing->description }}
                </p>
            </div>

            <!-- Jadwal & Lokasi Pengambilan -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="p-3 border rounded-3 h-100">
                        <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                            <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="text-primary" viewBox="0 0 16 16">
                                <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
                                <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
                            </svg>
                            Waktu Pengambilan
                        </h6>
                        <p class="mb-1 fw-semibold text-dark">
                            {{ substr($foodListing->pickup_time_start, 0, 5) }} - {{ substr($foodListing->pickup_time_end, 0, 5) }} WIB
                        </p>
                        <small class="text-secondary">Batas Kelayakan: {{ $foodListing->expiry_date->format('d M Y') }}</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 border rounded-3 h-100">
                        <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                            <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="text-primary" viewBox="0 0 16 16">
                                <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10zm0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/>
                            </svg>
                            Lokasi Pengambilan
                        </h6>
                        <p class="mb-0 text-secondary small" dusk="listing-detail-location">
                            {{ $foodListing->pickup_location }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi Pesan (Menghubungkan ke PBI-19 Hafsya) -->
            <div class="mt-auto pt-3 border-top d-flex flex-column flex-sm-row gap-3">
                <a href="{{ route('orders.create', $foodListing) }}" class="btn btn-primary btn-lg flex-grow-1 fw-bold py-3 shadow-sm" dusk="order-now-button">
                    Pesan Makanan Ini Sekarang
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

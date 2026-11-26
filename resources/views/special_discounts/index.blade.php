@extends('layouts.app')
@section('title', 'Katalog Special Discount')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="p-4 p-md-5 rounded-4 text-white catalog-hero">
            <span class="badge bg-white text-success fw-bold px-3 py-2 mb-3">SDG 2 — Zero Hunger</span>
            <h1 class="display-6 fw-bold mb-2">Makanan Berkualitas, Diskon Spesial</h1>
            <p class="lead mb-0 text-white-50" style="max-width: 680px;">
                Selamatkan makanan surplus layak konsumsi dari mitra kuliner dengan harga ramah kantong.
            </p>
        </div>
    </div>
</div>

<!-- Search & Filter Bar (Mockup PG-03) -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('special-discounts.index') }}" class="row g-3 align-items-center">
            <div class="col-lg-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="search" aria-label="Cari makanan atau lokasi" class="form-control bg-light border-start-0" placeholder="Cari nama makanan, menu, atau lokasi toko..." value="{{ request('search') }}" dusk="search-input">
                </div>
            </div>
            <div class="col-md-4 col-lg-4">
                <select name="category" aria-label="Filter kategori makanan" class="form-select bg-light" dusk="category-filter" onchange="this.form.submit()">
                    <option value="all">Semua Kategori</option>
                    @foreach(['Makanan Berat', 'Roti & Kue', 'Kudapan / Snack', 'Minuman', 'Bahan Segar', 'Lainnya'] as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>
                            {{ $cat }} {{ isset($categories[$cat]) ? "({$categories[$cat]})" : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-lg-2 d-grid">
                <button type="submit" class="btn btn-primary fw-semibold" dusk="search-submit">Cari</button>
            </div>
        </form>

        <!-- Kategori Pills -->
        <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
            <a href="{{ route('special-discounts.index') }}" class="btn btn-sm {{ !request('category') || request('category') === 'all' ? 'btn-primary' : 'btn-outline-secondary' }} rounded-pill px-3">
                Semua
            </a>
            @foreach(['Makanan Berat', 'Roti & Kue', 'Kudapan / Snack', 'Minuman', 'Bahan Segar', 'Lainnya'] as $cat)
                @if(isset($categories[$cat]) && $categories[$cat] > 0)
                    <a href="{{ route('special-discounts.index', ['category' => $cat, 'search' => request('search')]) }}" class="btn btn-sm {{ request('category') === $cat ? 'btn-primary' : 'btn-outline-secondary' }} rounded-pill px-3">
                        {{ $cat }} <span class="badge bg-white text-dark ms-1">{{ $categories[$cat] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</div>

<!-- Daftar Makanan Grid (Mockup PG-03) -->
@if($listings->isEmpty())
    <!-- Empty State -->
    <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-3">
        <div class="mb-3 text-secondary opacity-50">
            <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/>
                <path d="M4.285 12.433a.5.5 0 0 0 .683-.183A3.498 3.498 0 0 1 8 10.5c1.295 0 2.426.703 3.032 1.75a.5.5 0 0 0 .866-.5A4.498 4.498 0 0 0 8 9.5a4.5 4.5 0 0 0-3.898 2.25.5.5 0 0 0 .183.683zM7 6.5C7 7.328 6.552 8 6 8s-1-.672-1-1.5S5.448 5 6 5s1 .672 1 1.5zm4 0c0 .828-.448 1.5-1 1.5s-1-.672-1-1.5S9.448 5 10 5s1 .672 1 1.5z"/>
            </svg>
        </div>
        <h5 class="fw-bold mb-2">Belum Ada Promo Special Discount yang Aktif</h5>
        <p class="text-secondary mb-3">Saat ini tidak ada makanan surplus diskon yang memenuhi kriteria pencarian atau jam penjemputan telah selesai.</p>
        <div>
            <a href="{{ route('special-discounts.index') }}" class="btn btn-outline-primary fw-semibold px-4">
                Lihat Semua Makanan
            </a>
        </div>
    </div>
@else
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" dusk="discount-grid">
        @foreach($listings as $item)
            @php
                $price = (float) $item->price;
                $disc = (int) ($item->discount_percentage ?? 0);
                $origPrice = ($disc > 0 && $disc < 100) ? round($price / (1 - ($disc / 100))) : null;
            @endphp
            <div class="col">
                <div class="card food-card h-100 border-0 shadow-sm rounded-4 overflow-hidden position-relative">
                    @if($disc > 0)
                        <div class="position-absolute top-0 end-0 m-3 z-2">
                            <span class="badge bg-danger text-white fs-6 px-3 py-2 shadow-sm rounded-pill fw-bold">
                                {{ $disc }}% OFF
                            </span>
                        </div>
                    @endif

                    <div class="position-relative bg-light" style="height: 190px;">
                        @if($item->photo)
                            <img data-food-image loading="lazy" src="{{ asset('storage/' . $item->photo) }}" class="card-img-top w-100 h-100 object-fit-cover" alt="{{ $item->name }}">
                        @else
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary bg-secondary-subtle">
                                <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3z"/>
                                    <path d="M2 13h12a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1H2a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1z"/>
                                </svg>
                            </div>
                        @endif
                        <span class="position-absolute bottom-0 start-0 m-2 badge bg-dark bg-opacity-75 text-white px-2 py-1">
                            Sisa {{ $item->available_quantity }} porsi
                        </span>
                    </div>

                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-light text-secondary border small">{{ $item->category }}</span>
                            <span class="text-muted small">•</span>
                            <span class="text-secondary small fw-medium text-truncate" style="max-width: 160px;">
                                {{ $item->user->name ?? 'Vendor' }}
                            </span>
                        </div>

                        <h5 class="card-title fw-bold text-dark mb-1 text-truncate" title="{{ $item->name }}">{{ $item->name }}</h5>
                        <p class="card-text text-secondary small mb-3 text-truncate-2" style="min-height: 38px;">
                            {{ $item->description }}
                        </p>

                        <!-- Lokasi dan Waktu Pengambilan -->
                        <div class="bg-light p-2 rounded-3 mb-3 small text-secondary">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="text-primary" viewBox="0 0 16 16">
                                    <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
                                    <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
                                </svg>
                                <span>Waktu Ambil: <strong>{{ substr($item->pickup_time_start, 0, 5) }} - {{ substr($item->pickup_time_end, 0, 5) }} WIB</strong></span>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-truncate">
                                <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="text-primary" viewBox="0 0 16 16">
                                    <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10zm0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/>
                                </svg>
                                <span class="text-truncate">{{ $item->pickup_location }}</span>
                            </div>
                        </div>

                        <!-- Harga Normal (Coret) & Harga Diskon -->
                        <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between">
                            <div>
                                @if($origPrice && $origPrice > $price)
                                    <small class="text-muted d-block text-decoration-line-through" style="font-size: 0.8rem;">
                                        Rp {{ number_format($origPrice, 0, ',', '.') }}
                                    </small>
                                @endif
                                <span class="fs-5 fw-bold text-primary">Rp {{ number_format($price, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('special-discounts.show', $item) }}" class="btn btn-outline-primary btn-sm px-3 fw-semibold" dusk="detail-button-{{ $item->id }}">
                                    Detail
                                </a>
                                <a href="{{ route('orders.create', $item) }}" class="btn btn-primary btn-sm px-3 fw-semibold" dusk="order-button-{{ $item->id }}">
                                    Pesan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($listings->hasPages())
        <div class="mt-4 pt-3 d-flex justify-content-center">
            {{ $listings->links() }}
        </div>
    @endif
@endif
@endsection

@extends('layouts.app')
@section('title', 'Beli Murah & Selamatkan Makanan')

@section('content')
@php
    $listingItems = $listings ?? \App\Models\FoodListing::with('user')
        ->where('mechanism', 'special_discount')
        ->where('approval_status', 'approved')
        ->where('status', 'active')
        ->where('available_quantity', '>', 0)
        ->latest()
        ->get();

    $categoryCounts = $categories ?? $listingItems->groupBy('category')->map->count();
    $totalActiveCount = $categoryCounts->sum();
    $activeCategory = $selectedCategory ?? request('category');
@endphp

<!-- Modern Organic Hero Banner (PG-03) -->
<section class="rounded-4 overflow-hidden p-4 p-lg-5 mb-4 text-white position-relative shadow-sm" style="background: linear-gradient(135deg, #006948 0%, #00855d 60%, #07875f 100%);">
    <div class="row align-items-center g-4 position-relative">
        <div class="col-xl-8">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3 small fw-semibold" style="background-color: rgba(255, 255, 255, 0.15);">
                <span class="d-inline-block rounded-circle" style="width: 8px; height: 8px; background-color: #6ffbbe;"></span>
                <span>Program Penyelamatan Pangan Surplus SANTAP &bull; SDG 2 Zero Hunger</span>
            </div>

            <h1 class="display-6 fw-bold mb-3" dusk="catalog-heading">
                Makanan Berkualitas, Diskon Spesial hingga 70%, Selamatkan Bumi
            </h1>
            <p class="lead mb-4" style="color: rgba(255, 255, 255, 0.9); font-size: 1.05rem;">
                Setiap hidangan lezat yang Anda pesan hari ini mencegah terbuangnya pangan bernutrisi dari restoran, kafe, &amp; toko roti terbaik di kota Anda.
            </p>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="px-3 py-1 rounded-pill small fw-medium" style="background-color: rgba(255, 255, 255, 0.14);">
                    &#x1F6E1; Tervalidasi Admin SANTAP
                </span>
                <span class="px-3 py-1 rounded-pill small fw-medium" style="background-color: rgba(255, 255, 255, 0.14);">
                    &#x26A1; Ambil Hari Ini Langsung
                </span>
                <span class="px-3 py-1 rounded-pill small fw-medium" style="background-color: rgba(255, 255, 255, 0.14);">
                    &#x1F4B8; Harga Terjangkau
                </span>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="p-4 rounded-4 shadow-sm" style="background-color: rgba(255, 255, 255, 0.14); backdrop-filter: blur(8px);">
                <div class="d-flex align-items-center justify-content-between small text-uppercase fw-bold mb-1" style="color: rgba(255, 255, 255, 0.85);">
                    <span>Target Penyelamatan Kota</span>
                    <span>&#x1F33F;</span>
                </div>
                <div class="fs-2 fw-bold mb-2">
                    {{ number_format(max(1, $totalActiveCount) * 0.8, 1, ',', '.') }}
                    <span class="fs-6 fw-normal">kg CO₂e</span>
                </div>
                <div class="progress mb-2" style="height: 8px; background-color: rgba(255, 255, 255, 0.25);">
                    <div class="progress-bar" role="progressbar" style="width: 78%; background-color: #6ffbbe;" aria-valuenow="78" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="d-flex justify-content-between small" style="color: rgba(255, 255, 255, 0.9);">
                    <span>Penawaran Aktif: {{ $totalActiveCount }} menu</span>
                    <span>Siap Dipesan</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Category Filter Pills Bar -->
<div class="card rounded-4 border-0 shadow-sm mb-4">
    <div class="card-body p-3 d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2 overflow-auto pb-1 pb-lg-0" dusk="category-filter-pills">
            <a
                href="{{ route('orders.catalog') }}"
                class="btn btn-sm rounded-pill px-3 py-2 fw-semibold flex-shrink-0 {{ empty($activeCategory) ? 'btn-primary' : 'btn-light text-dark' }}"
            >
                Semua Kategori ({{ $totalActiveCount }})
            </a>
            @foreach ($categoryCounts as $catName => $catTotal)
                <a
                    href="{{ route('orders.catalog', ['category' => $catName]) }}"
                    class="btn btn-sm rounded-pill px-3 py-2 fw-semibold flex-shrink-0 {{ $activeCategory === $catName ? 'btn-primary' : 'btn-light text-dark' }}"
                >
                    {{ $catName }} ({{ $catTotal }})
                </a>
            @endforeach
        </div>

        <div class="d-flex align-items-center gap-2 justify-content-between justify-content-lg-end small text-secondary">
            <span>&#x1F552; Menampilkan makanan Special Discount berstatus aktif &amp; stok tersedia</span>
        </div>
    </div>
</div>

<!-- Active Result Heading -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <h2 class="h5 fw-bold mb-0">Surplus Segar Siap Diambil</h2>
        <span class="badge bg-success-subtle text-success-emphasis rounded-pill px-3 py-1">
            {{ $listingItems->count() }} item
        </span>
    </div>
    <div class="small text-secondary">
        Pilih makanan dan klik <strong>Pesan Sekarang</strong> untuk menentukan jumlah porsi
    </div>
</div>

<!-- 4-Column Responsive Card Grid -->
@if ($listingItems->isEmpty())
    <div class="card rounded-4 border-0 shadow-sm p-5 text-center my-3" dusk="empty-catalog-state">
        <div class="fs-1 mb-2">&#x1F371;</div>
        <h3 class="h5 fw-bold mb-1">Belum Ada Penawaran Special Discount Tersedia</h3>
        <p class="text-secondary mb-0">
            Saat ini belum ada makanan diskon spesial yang aktif atau stok sedang habis. Silakan periksa kembali beberapa saat lagi.
        </p>
    </div>
@else
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4" dusk="special-discount-grid">
        @foreach ($listingItems as $listing)
            @php
                $price = (float) $listing->price;
                $disc = (int) ($listing->discount_percentage ?? 0);
                $origPrice = ($disc > 0 && $disc < 100) ? round($price / (1 - ($disc / 100))) : null;
                $start = \Illuminate\Support\Str::substr($listing->pickup_time_start, 0, 5);
                $end = \Illuminate\Support\Str::substr($listing->pickup_time_end, 0, 5);
            @endphp
            <div class="col">
                <article class="card h-100 rounded-4 border-0 shadow-sm overflow-hidden d-flex flex-column" dusk="catalog-card-{{ $listing->id }}">
                    <!-- Card Image & Badges -->
                    <div class="position-relative bg-light" style="aspect-ratio: 4/3;">
                        @if ($listing->photo)
                            <img
                                src="{{ asset('storage/' . $listing->photo) }}"
                                alt="{{ $listing->name }}"
                                class="w-100 h-100"
                                style="object-fit: cover;"
                            >
                        @else
                            <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-success-subtle text-success-emphasis p-3 text-center">
                                <span class="fs-1">&#x1F950;</span>
                                <span class="small fw-semibold mt-1">{{ $listing->category }}</span>
                            </div>
                        @endif

                        @if ($disc > 0)
                            <div class="position-absolute top-0 start-0 m-2">
                                <span class="badge rounded-pill text-white fw-bold px-2 py-1 shadow-sm" style="background-color: #904d00;">
                                    Hemat {{ $disc }}%
                                </span>
                            </div>
                        @endif

                        <div class="position-absolute top-0 end-0 m-2">
                            <span class="badge rounded-pill {{ $listing->available_quantity <= 3 ? 'bg-danger text-white' : 'bg-warning text-dark' }} fw-semibold px-2 py-1 shadow-sm">
                                Sisa {{ $listing->available_quantity }} porsi
                            </span>
                        </div>

                        <div class="position-absolute bottom-0 start-0 end-0 m-2 px-3 py-1 rounded-3 text-white d-flex align-items-center justify-content-between small" style="background-color: rgba(27, 27, 30, 0.82); backdrop-filter: blur(4px);">
                            <span>&#x23F0; {{ $start }} - {{ $end }}</span>
                            <span class="fw-semibold" style="color: #6ffbbe;">{{ $listing->expiry_date->format('d/m/Y') }}</span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body p-3 d-flex flex-column justify-content-between flex-grow-1">
                        <div>
                            <div class="d-flex align-items-center justify-content-between small text-secondary mb-1">
                                <span class="fw-semibold text-dark text-truncate">
                                    &#x1F3EA; {{ $listing->user->name ?? 'Mitra Vendor' }}
                                </span>
                                <span class="badge bg-light text-secondary border">{{ $listing->category }}</span>
                            </div>

                            <h3 class="h6 fw-bold mb-1 text-dark">{{ $listing->name }}</h3>
                            <p class="small text-secondary mb-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                {{ $listing->description }}
                            </p>
                            <div class="small text-secondary mb-3 text-truncate" title="{{ $listing->pickup_location }}">
                                &#x1F4CD; {{ $listing->pickup_location }}
                            </div>
                        </div>

                        <div class="pt-2 border-top d-flex align-items-end justify-content-between gap-2">
                            <div>
                                @if ($origPrice && $origPrice > $price)
                                    <div class="small text-secondary text-decoration-line-through">
                                        Rp {{ number_format($origPrice, 0, ',', '.') }}
                                    </div>
                                @endif
                                <div class="fs-5 fw-bold" style="color: #904d00;">
                                    Rp {{ number_format($price, 0, ',', '.') }}
                                </div>
                            </div>

                            <a
                                href="{{ route('orders.create', $listing) }}"
                                class="btn btn-primary btn-sm rounded-3 px-3 py-2 fw-semibold shadow-sm"
                                dusk="order-now-{{ $listing->id }}"
                            >
                                + Pesan Sekarang
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
@endif

<!-- Impact Banner -->
<div class="card rounded-4 border-0 bg-light shadow-sm mt-4">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-success-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0 fw-bold fs-4" style="width: 48px; height: 48px;">
                &#x1F331;
            </div>
            <div>
                <h4 class="h6 fw-bold mb-1">Kalkulasi Kebaikan Penyelamatan Anda</h4>
                <p class="small text-secondary mb-0">
                    Dengan membeli makanan surplus melalui Special Discount SANTAP, Anda menghemat pengeluaran harian sekaligus mengurangi sekitar <strong>0.8 kg emisi CO₂e</strong> per porsi makanan yang terselamatkan.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection


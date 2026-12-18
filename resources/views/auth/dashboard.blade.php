@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @if(in_array(auth()->user()->role, ['admin', 'vendor'], true))
        <div class="dashboard-hero d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
            <div>
                <p class="text-primary fw-semibold mb-1">{{ auth()->user()->role === 'admin' ? 'Admin' : 'Vendor' }}</p>
                <h1 class="h3 fw-bold mb-2">Dashboard</h1>
                <p class="text-secondary mb-0" dusk="authenticated-heading">Anda berhasil masuk. {{ auth()->user()->role === 'admin' ? 'Pantau ringkasan aktivitas dan pengajuan makanan yang menunggu validasi.' : 'Pantau dan kelola seluruh pengajuan makanan Anda.' }}</p>
            </div>
            <div class="d-flex flex-wrap align-items-start gap-2">
                @if(auth()->user()->role === 'admin')
                    <a class="btn btn-primary" href="{{ route('admin.food-submissions.index') }}" dusk="admin-submissions-dashboard-link">Lihat pengajuan makanan</a>
                    <a class="btn btn-secondary" href="{{ route('admin.transactions.index') }}" dusk="admin-transactions-dashboard-link">Monitoring transaksi</a>
                @else
                    <a class="btn btn-secondary" href="{{ route('food-listings.index') }}">Makanan Saya</a>
                    <a class="btn btn-primary" href="{{ route('food-listings.create') }}">Tambah Makanan</a>
                    <a class="btn btn-secondary" href="{{ route('vendor.donations.index') }}">Status Donasi</a>
                    <a class="btn btn-secondary" href="{{ route('vendor.transactions.index') }}">Riwayat Transaksi</a>
                    <a class="btn btn-secondary" href="{{ route('vendor.orders.index') }}" dusk="vendor-orders-dashboard-link">Pesanan Masuk</a>
                @endif
            </div>
        </div>
        @if(auth()->user()->role === 'admin')
            <section class="mb-4" aria-labelledby="admin-activity-heading" dusk="admin-activity">
                <h2 class="h5 fw-bold" id="admin-activity-heading">Ringkasan aktivitas</h2>
                <p class="small text-secondary">Seluruh periode. Total mencakup semua status, termasuk dibatalkan. Angka menunjukkan jumlah catatan, bukan transaksi berhasil atau jumlah porsi.</p>
                @if($adminActivity === null)
                    <div class="alert alert-danger" role="alert" dusk="admin-activity-error">
                        Ringkasan aktivitas gagal dimuat. Silakan coba lagi.
                        <a class="alert-link" href="{{ route('dashboard') }}">Coba lagi</a>
                    </div>
                @else
                    <div class="row g-3" dusk="admin-activity-metrics">
                        @foreach(['orders' => 'Total Pesanan', 'claims' => 'Total Klaim Donasi', 'pending' => 'Pengajuan Menunggu Validasi', 'listings' => 'Total Makanan Terdaftar'] as $key => $label)
                            <div class="col-12 col-sm-6 col-lg-3">
                                <div class="card dashboard-stat h-100"><div class="card-body">
                                    <h3 class="small text-secondary mb-2">{{ $label }}</h3>
                                    <p class="h3 fw-bold mb-0" dusk="dashboard-count-{{ $key }}">{{ $adminActivity[$key] }}</p>
                                </div></div>
                            </div>
                        @endforeach
                    </div>
                    @if($adminActivity['orders'] === 0 && $adminActivity['claims'] === 0 && $adminActivity['listings'] === 0)
                        <p class="text-secondary mt-3 mb-0" dusk="admin-activity-empty">Belum ada aktivitas pesanan, klaim donasi, atau makanan terdaftar.</p>
                    @endif
                @endif
            </section>
        @else
        <div class="row g-3 mb-4">
            @foreach(['total' => 'Seluruh makanan', 'pending' => 'Menunggu validasi', 'active' => 'Status aktif', 'rejected' => 'Ditolak Admin'] as $key => $label)
                <div class="col-6 col-lg-3">
                    <div class="card dashboard-stat h-100"><div class="card-body">
                        <p class="small text-secondary mb-2">{{ $label }}</p>
                        <p class="h3 fw-bold mb-0" dusk="dashboard-count-{{ $key }}">{{ $summary[$key] }}</p>
                    </div></div>
                </div>
            @endforeach
        </div>
        @endif
        @if(auth()->user()->role === 'vendor')
            <div class="card mb-4"><div class="card-body d-flex flex-column flex-sm-row justify-content-between gap-3">
                <div><h2 class="h5 fw-bold">Status donasi Anda</h2><p class="text-secondary mb-0">{{ $donationCount }} listing donasi. Periksa sisa porsi dan status ketersediaan terbaru.</p></div>
                <a class="btn btn-secondary align-self-start" href="{{ route('vendor.donations.index') }}">Lihat status donasi</a>
            </div></div>
        @endif
        <div class="card">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">{{ auth()->user()->role === 'admin' ? 'Pengajuan terbaru yang menunggu validasi' : 'Makanan terbaru Anda' }}</h2>
                @forelse($recentListings as $listing)
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 py-3 @unless($loop->last) border-bottom @endunless" dusk="dashboard-food-{{ $listing->id }}">
                        <div>
                            <p class="fw-semibold mb-1 text-break">{{ $listing->name }}</p>
                            <p class="small text-secondary mb-0">{{ $listing->mechanism === 'donation' ? 'Donasi' : 'Special Discount' }} · {{ $listing->available_quantity }} porsi
                                @if(auth()->user()->role === 'admin') · {{ $listing->user?->name ?? 'Vendor tidak tersedia' }} @endif
                            </p>
                        </div>
                        <a class="align-self-start" href="{{ auth()->user()->role === 'admin' ? route('admin.food-submissions.index') : route('food-listings.index') }}">{{ auth()->user()->role === 'admin' ? 'Periksa pengajuan' : 'Kelola makanan' }}</a>
                    </div>
                @empty
                    <p class="text-secondary mb-0">{{ auth()->user()->role === 'admin' ? 'Tidak ada pengajuan yang menunggu validasi.' : 'Belum ada makanan. Mulai dengan menambahkan pengajuan pertama Anda.' }}</p>
                @endforelse
            </div>
        </div>
    @else
        <div class="dashboard-hero mb-4">
            <p class="page-eyebrow mb-2">{{ auth()->user()->role === 'customer' ? 'Customer' : 'Relawan' }}</p>
            <h1 class="h3 fw-bold mb-2">{{ auth()->user()->role === 'customer' ? 'Makanan baik, pilihan lebih hemat.' : 'Bagikan pangan, sebarkan kebaikan.' }}</h1>
            <p class="text-secondary mb-3" dusk="authenticated-heading">Anda berhasil masuk. {{ auth()->user()->role === 'customer' ? 'Temukan makanan surplus dan periksa pesanan Anda.' : 'Temukan donasi tersedia dan periksa informasi pengambilan klaim Anda.' }}</p>
            <div class="d-flex flex-wrap gap-2">
                @if(auth()->user()->role === 'customer')
                    <a class="btn btn-primary" href="{{ route('special-discounts.index') }}">Jelajahi Special Discount</a>
                    <a class="btn btn-secondary" href="{{ route('orders.index') }}">Riwayat Pesanan</a>
                @else
                    <a class="btn btn-primary" href="{{ route('donations.index') }}">Cari donasi tersedia</a>
                    <a class="btn btn-secondary" href="{{ route('donation-claims.index') }}">Klaim Saya</a>
                @endif
            </div>
        </div>
        <div class="card"><div class="card-body">
            <h2 class="h5 fw-bold mb-3">{{ auth()->user()->role === 'customer' ? 'Pesanan terbaru Anda' : 'Klaim terbaru Anda' }}</h2>
            @if(auth()->user()->role === 'customer')
                @forelse($recentOrders as $order)
                    <a class="d-flex flex-column flex-sm-row justify-content-between gap-2 py-3 border-bottom text-decoration-none" href="{{ route('orders.show', $order) }}" dusk="dashboard-order-{{ $order->id }}">
                        <span><strong>{{ $order->order_code }}</strong><span class="d-block small text-secondary">{{ $order->items->first()?->foodListing?->name ?? 'Detail pesanan' }}</span></span>
                        <span class="small">{{ ['pending' => 'Menunggu Konfirmasi', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$order->order_status] ?? $order->order_status }} · Rp {{ number_format((float)$order->total_price, 0, ',', '.') }}</span>
                    </a>
                @empty
                    <p class="text-secondary mb-0">Belum ada pesanan. Mulai dengan memilih makanan di katalog.</p>
                @endforelse
            @else
                @forelse($recentClaims as $claim)
                    <a class="d-flex flex-column flex-sm-row justify-content-between gap-2 py-3 border-bottom text-decoration-none" href="{{ route('donation-claims.show', $claim) }}" dusk="dashboard-claim-{{ $claim->id }}">
                        <span><strong>{{ $claim->foodListing?->name ?? 'Detail klaim' }}</strong><span class="d-block small text-secondary">{{ $claim->quantity }} porsi diklaim · {{ ['claimed' => 'Menunggu pengambilan', 'picked_up' => 'Sudah diambil', 'distributed' => 'Didistribusikan', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$claim->status] ?? $claim->status }}</span></span>
                        <span class="small">Lihat lokasi dan jadwal</span>
                    </a>
                @empty
                    <p class="text-secondary mb-0">Belum ada klaim. Pilih donasi yang tersedia untuk memulai.</p>
                @endforelse
            @endif
        </div></div>
    @endif
@endsection

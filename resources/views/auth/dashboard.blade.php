@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @if(in_array(auth()->user()->role, ['admin', 'vendor'], true))
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
            <div>
                <p class="text-primary fw-semibold mb-1">{{ auth()->user()->role === 'admin' ? 'Admin' : 'Vendor' }}</p>
                <h1 class="h3 fw-bold mb-2">Dashboard</h1>
                <p class="text-secondary mb-0" dusk="authenticated-heading">Anda berhasil masuk. {{ auth()->user()->role === 'admin' ? 'Periksa pengajuan makanan yang menunggu validasi.' : 'Pantau dan kelola seluruh pengajuan makanan Anda.' }}</p>
            </div>
            <div class="d-flex flex-wrap align-items-start gap-2">
                @if(auth()->user()->role === 'admin')
                    <a class="btn btn-primary" href="{{ route('admin.food-submissions.index') }}" dusk="admin-submissions-dashboard-link">Lihat pengajuan makanan</a>
                @else
                    <a class="btn btn-secondary" href="{{ route('food-listings.index') }}">Makanan Saya</a>
                    <a class="btn btn-primary" href="{{ route('food-listings.create') }}">Tambah Makanan</a>
                @endif
            </div>
        </div>
        <div class="row g-3 mb-4">
            @foreach(auth()->user()->role === 'admin' ? ['pending' => 'Menunggu validasi'] : ['total' => 'Seluruh makanan', 'pending' => 'Menunggu validasi', 'active' => 'Status aktif', 'rejected' => 'Ditolak Admin'] as $key => $label)
                <div class="col-6 col-lg-3">
                    <div class="card h-100"><div class="card-body">
                        <p class="small text-secondary mb-2">{{ $label }}</p>
                        <p class="h3 fw-bold mb-0" dusk="dashboard-count-{{ $key }}">{{ $summary[$key] }}</p>
                    </div></div>
                </div>
            @endforeach
        </div>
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
        <div class="card rounded-4 shadow-sm"><div class="card-body p-4 p-md-5">
            <h1 class="h3" dusk="authenticated-heading">Anda berhasil masuk</h1>
            <p class="text-body-secondary mb-0">Fitur SANTAP akan tersedia sesuai hak akses akun Anda.</p>
        </div></div>
    @endif
@endsection

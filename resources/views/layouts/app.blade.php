<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SANTAP') — SANTAP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link btn btn-primary" href="#main-content">Lewati ke konten</a>
    <nav class="navbar navbar-expand-md border-bottom" aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand fs-4" href="{{ url('/') }}">SANTAP</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#account-navigation"
                aria-controls="account-navigation" aria-expanded="false" aria-label="Buka navigasi" dusk="navbar-toggle">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="account-navigation">
                <div class="navbar-nav ms-auto align-items-md-center gap-2 py-2 py-md-0">
                    @guest
                        <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                        <a class="btn btn-primary" href="{{ route('register') }}">Daftar</a>
                    @else
                        @if(auth()->user()->role === 'vendor')
                            <a class="nav-link" href="{{ route('vendor.special-discounts.index') }}" dusk="vendor-discounts-link" @if(request()->routeIs('vendor.special-discounts.*')) aria-current="page" @endif>Kelola Diskon</a>
                            <a class="nav-link" href="{{ route('food-listings.index') }}" dusk="my-foods-link" @if(request()->routeIs('food-listings.index', 'food-listings.edit')) aria-current="page" @endif>Makanan Saya</a>
                            <a class="nav-link" href="{{ route('vendor.donations.index') }}" dusk="vendor-donations-link" @if(request()->routeIs('vendor.donations.*')) aria-current="page" @endif>Status Donasi</a>
                            <a class="nav-link" href="{{ route('food-listings.create') }}" dusk="add-food-link" @if(request()->routeIs('food-listings.create')) aria-current="page" @endif>+ Tambah Makanan</a>
                        @endif
                        @if(auth()->user()->role === 'customer')
                            <a class="nav-link" href="{{ route('special-discounts.index') }}" dusk="customer-discounts-link" @if(request()->routeIs('special-discounts.*')) aria-current="page" @endif>Special Discount</a>
                        @endif
                        @if(auth()->user()->role === 'relawan')
                            <a class="nav-link" href="{{ route('donations.index') }}" dusk="donations-link" @if(request()->routeIs('donations.*')) aria-current="page" @endif>Donasi Makanan</a>
                            <a class="nav-link" href="{{ route('donation-claims.index') }}" dusk="claims-link" @if(request()->routeIs('donation-claims.*')) aria-current="page" @endif>Klaim Saya</a>
                        @endif
                        <a class="nav-link" href="{{ route('dashboard') }}">Beranda akun</a>
                        <a class="nav-link" href="{{ route('profile.show') }}" dusk="profile-link" @if(request()->routeIs('profile.show')) aria-current="page" @endif>Profil saya</a>
                        <span class="navbar-text text-break">{{ auth()->user()->name }}</span>
                        <span class="badge bg-primary-subtle text-primary-emphasis align-self-start align-self-md-center">{{ ucfirst(auth()->user()->role) }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-secondary" type="submit" dusk="logout">Keluar</button>
                        </form>
                    @endguest
                </div>
            </div>
        </div>
    </nav>
    <main id="main-content" class="container py-4 py-md-5" tabindex="-1">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert" dusk="validation-errors">
                <p class="fw-semibold mb-1">Periksa kembali data Anda:</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
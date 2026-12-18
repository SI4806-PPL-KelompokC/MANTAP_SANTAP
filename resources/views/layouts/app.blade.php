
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
    <a class="skip-link btn btn-primary" href="#main-content">
        Lewati ke konten
    </a>

    <nav class="navbar navbar-expand-lg border-bottom"
         aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand fs-4" href="{{ url('/') }}">
                <svg class="brand-mark" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 5c-8-1-14 2-14 8a6 6 0 0 0 6 6c6 0 9-6 8-14Z" stroke="currentColor" stroke-width="1.7"/><path d="m5 20 9-9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                SANTAP
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#account-navigation"
                aria-controls="account-navigation"
                aria-expanded="false"
                aria-label="Buka navigasi"
                dusk="navbar-toggle">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="account-navigation">
                <div class="navbar-nav ms-auto align-items-lg-center gap-2 py-2 py-lg-0">

                    @guest
                        <a class="nav-link" href="{{ route('login') }}">
                            Masuk
                        </a>
                        <a class="btn btn-primary" href="{{ route('register') }}">
                            Daftar
                        </a>
                    @else

                        {{-- Shared Dashboard --}}
                        <a class="nav-link"
                           href="{{ route('dashboard') }}"
                           @if(request()->routeIs('dashboard'))
                               aria-current="page"
                           @endif>
                            Dashboard
                        </a>

                        {{-- Admin --}}
                        @if(auth()->user()->role === 'admin')
                            <a class="nav-link"
                               href="{{ route('admin.transactions.index') }}"
                               dusk="admin-transactions-link"
                               @if(request()->routeIs('admin.transactions.*')) aria-current="page" @endif>
                                Monitoring Transaksi
                            </a>

                            <a class="nav-link"
                               href="{{ route('admin.food-submissions.index') }}"
                               dusk="admin-submissions-link"
                               @if(request()->routeIs('admin.food-submissions.*'))
                                   aria-current="page"
                               @endif>
                                Validasi Pengajuan
                            </a>

                            <a class="nav-link"
                               href="{{ route('admin.donations.index') }}"
                               dusk="admin-donations-link"
                               @if(request()->routeIs('admin.donations.*'))
                                   aria-current="page"
                               @endif>
                                Monitoring Donasi
                            </a>
                        @endif

                        {{-- Vendor --}}
                        @if(auth()->user()->role === 'vendor')

                            <a class="nav-link"
                               href="{{ route('food-listings.index') }}"
                               dusk="my-foods-link"
                               @if(request()->routeIs('food-listings.index', 'food-listings.edit'))
                                   aria-current="page"
                               @endif>
                                Makanan Saya
                            </a>

                            {{-- PBI-15 Farhan --}}
                            <a class="nav-link"
                               href="{{ route('vendor.transactions.index') }}"
                               dusk="vendor-transactions-link"
                               @if(request()->routeIs('vendor.transactions.*')) aria-current="page" @endif>
                                Riwayat Transaksi
                            </a>

                            <a class="nav-link"
                               href="{{ route('vendor.donations.index') }}"
                               dusk="vendor-donations-link"
                               @if(request()->routeIs('vendor.donations.*'))
                                   aria-current="page"
                               @endif>
                                Status Donasi
                            </a>

                            {{-- PBI-31–33 Farhan --}}
                            <a class="nav-link"
                               href="{{ route('vendor.orders.index') }}"
                               dusk="vendor-orders-link"
                               @if(request()->routeIs('vendor.orders.*'))
                                   aria-current="page"
                               @endif>
                                Pesanan Masuk
                            </a>

                            {{-- PBI-22 Michael --}}
                            <a class="nav-link"
                               href="{{ route('vendor.payment-methods.index') }}"
                               dusk="payment-methods-link"
                               @if(request()->routeIs('vendor.payment-methods.*'))
                                   aria-current="page"
                               @endif>
                                Metode Pembayaran
                            </a>

                            <a class="nav-link"
                               href="{{ route('food-listings.create') }}"
                               dusk="add-food-link"
                               @if(request()->routeIs('food-listings.create'))
                                   aria-current="page"
                               @endif>
                                + Tambah Makanan
                            </a>

                        @endif

                        {{-- Customer --}}
                        @if(auth()->user()->role === 'customer')
                            <a class="nav-link"
                               href="{{ route('orders.index') }}"
                               dusk="customer-orders-link"
                               @if(request()->routeIs('orders.index'))
                                   aria-current="page"
                               @endif>
                                Riwayat Pesanan
                            </a>

                            <a class="nav-link"
                               href="{{ route('special-discounts.index') }}"
                               dusk="customer-discounts-link"
                               @if(request()->routeIs('special-discounts.*'))
                                   aria-current="page"
                               @endif>
                                Special Discount
                            </a>
                        @endif

                        {{-- Relawan --}}
                        @if(auth()->user()->role === 'relawan')
                            <a class="nav-link"
                               href="{{ route('donations.index') }}"
                               dusk="donations-link"
                               @if(request()->routeIs('donations.*'))
                                   aria-current="page"
                               @endif>
                                Donasi Makanan
                            </a>

                            <a class="nav-link"
                               href="{{ route('donation-claims.index') }}"
                               dusk="claims-link"
                               @if(request()->routeIs('donation-claims.*'))
                                   aria-current="page"
                               @endif>
                                Klaim Saya
                            </a>
                        @endif

                        {{-- Account Dropdown --}}
                        <div class="nav-item dropdown">
                            <button
                                class="nav-link dropdown-toggle text-start text-break"
                                type="button"
                                id="account-menu-toggle"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                dusk="account-menu-toggle">
                                {{ auth()->user()->name }}
                                <span class="visually-hidden">
                                    , menu akun
                                </span>
                            </button>

                            <ul class="dropdown-menu dropdown-menu-end"
                                aria-labelledby="account-menu-toggle">
                                <li>
                                    <a class="dropdown-item"
                                       href="{{ route('profile.show') }}"
                                       dusk="profile-link">
                                        Profil Saya
                                    </a>
                                </li>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <li>
                                    <form method="POST"
                                          action="{{ route('logout') }}">
                                        @csrf

                                        <button
                                            class="dropdown-item"
                                            type="submit"
                                            dusk="logout">
                                            Keluar
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>

                    @endguest

                </div>
            </div>
        </div>
    </nav>

    <main id="main-content"
          class="container page-shell py-4 py-md-5"
          tabindex="-1">

        @if(session('success'))
            <div class="alert alert-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger"
                 role="alert"
                 dusk="validation-errors">

                <p class="fw-semibold mb-1">
                    Periksa kembali data Anda:
                </p>

                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

    </main>
    <footer class="site-footer">SANTAP · Selamatkan makanan. Bagikan kebaikan.</footer>
</body>
</html>

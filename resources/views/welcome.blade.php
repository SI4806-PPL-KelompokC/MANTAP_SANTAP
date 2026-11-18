@extends('layouts.app')
@section('title', 'Selamat datang')
@section('content')
    <div class="card rounded-4 shadow-sm dashboard-hero">
        <div class="card-body p-4 p-md-5">
            <span class="badge bg-primary-subtle text-primary-emphasis mb-3">Peduli pangan</span>
            <h1 class="display-6 fw-semibold">Selamat datang di SANTAP</h1>
            <p class="lead text-body-secondary">Selamatkan makanan, akses nutrisi, dan ajak berbagi.</p>
            @guest
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary" href="{{ route('register') }}">Daftar akun</a>
                    <a class="btn btn-secondary" href="{{ route('login') }}">Masuk</a>
                </div>
            @else
                <a class="btn btn-primary" href="{{ route('dashboard') }}">Beranda akun</a>
            @endguest
        </div>
    </div>
@endsection

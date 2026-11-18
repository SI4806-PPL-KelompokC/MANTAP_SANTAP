@extends('layouts.app')
@section('title', 'Detail Pesanan ' . $order->order_code)

@section('content')
@php
    $orderStatusLabels = [
        'pending' => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
    $orderStatusBadgeClasses = [
        'pending' => 'bg-warning-subtle text-warning-emphasis',
        'confirmed' => 'bg-info-subtle text-info-emphasis',
        'completed' => 'bg-success-subtle text-success-emphasis',
        'cancelled' => 'bg-danger-subtle text-danger-emphasis',
    ];
    $paymentStatusLabels = [
        'unpaid' => 'Belum Dibayar',
        'paid' => 'Sudah Dibayar',
    ];
    $pickupMethodLabels = [
        'pickup' => 'Ambil Langsung di Lokasi (Self-Pickup)',
        'delivery' => 'Pengantaran oleh Vendor',
    ];
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card rounded-4 shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-4 mb-4 border-bottom">
                    <div>
                        <p class="text-secondary small text-uppercase fw-semibold mb-1">Detail Pesanan Special Discount</p>
                        <h1 class="h3 fw-bold mb-1" dusk="order-code">{{ $order->order_code }}</h1>
                        <p class="text-secondary small mb-0">
                            Dibuat pada {{ $order->created_at?->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>
                    <div class="text-md-end">
                        <div class="mb-2">
                            <span class="small text-secondary me-1">Status Pesanan:</span>
                            <span class="badge {{ $orderStatusBadgeClasses[$order->order_status] ?? 'bg-secondary' }}" dusk="order-status">
                                {{ $orderStatusLabels[$order->order_status] ?? ucfirst($order->order_status) }}
                            </span>
                        </div>
                        <div>
                            <span class="small text-secondary me-1">Status Pembayaran:</span>
                            <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}" dusk="payment-status">
                                {{ $paymentStatusLabels[$order->payment_status] ?? ucfirst($order->payment_status) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <h2 class="h5 fw-bold mb-3">Rincian Makanan yang Dipesan</h2>
                    <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel informasi makanan dan transaksi">
                        <table class="table align-middle" dusk="order-items-table">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Nama Makanan</th>
                                    <th scope="col" class="text-center">Jumlah</th>
                                    <th scope="col" class="text-end">Harga Satuan</th>
                                    <th scope="col" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold" dusk="item-name">{{ $item->foodListing->name ?? 'Makanan Special Discount' }}</div>
                                            @if ($item->foodListing)
                                                <div class="small text-secondary">
                                                    Lokasi Ambil: {{ $item->foodListing->pickup_location }}
                                                    ({{ \Illuminate\Support\Str::substr($item->foodListing->pickup_time_start, 0, 5) }} - {{ \Illuminate\Support\Str::substr($item->foodListing->pickup_time_end, 0, 5) }} WIB)
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center" dusk="item-quantity">{{ $item->quantity }} porsi</td>
                                        <td class="text-end">Rp {{ number_format((float) $item->price, 0, ',', '.') }}</td>
                                        <td class="text-end fw-semibold" dusk="item-subtotal">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Total Pembayaran</th>
                                    <th class="text-end fs-5 text-primary text-nowrap" dusk="order-total-price">
                                        Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card bg-light border-0 rounded-3 p-3 h-100">
                            <h3 class="h6 fw-bold mb-2">Informasi Vendor</h3>
                            <p class="mb-1 fw-semibold" dusk="vendor-name">{{ $order->vendor->name ?? '-' }}</p>
                            @if ($order->vendor?->phone_number)
                                <p class="small text-secondary mb-0">Telepon: {{ $order->vendor->phone_number }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-light border-0 rounded-3 p-3 h-100">
                            <h3 class="h6 fw-bold mb-2">Metode Penerimaan & Catatan</h3>
                            <p class="mb-1" dusk="pickup-method">
                                <strong>Metode:</strong> {{ $pickupMethodLabels[$order->pickup_method] ?? $order->pickup_method }}
                            </p>
                            <p class="small text-secondary mb-0" dusk="order-notes">
                                <strong>Catatan:</strong> {{ $order->notes ?: 'Tidak ada catatan.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="{{ route('dashboard') }}" class="btn btn-secondary" dusk="back-to-dashboard">Kembali ke Beranda</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


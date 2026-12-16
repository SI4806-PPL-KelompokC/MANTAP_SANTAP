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
                                            @php
                                                $foodName = $item->food_name_snapshot ?: ($item->foodListing->name ?? 'Makanan Special Discount');
                                                $pickupLocation = $item->pickup_location_snapshot ?: $item->foodListing?->pickup_location;
                                                $pickupStart = $item->pickup_time_start_snapshot ?: $item->foodListing?->pickup_time_start;
                                                $pickupEnd = $item->pickup_time_end_snapshot ?: $item->foodListing?->pickup_time_end;
                                            @endphp
                                            <div class="fw-semibold" dusk="item-name">{{ $foodName }}</div>
                                            @if ($pickupLocation)
                                                <div class="small text-secondary">
                                                    Lokasi Ambil: {{ $pickupLocation }}
                                                    @if($pickupStart && $pickupEnd)
                                                        ({{ \Illuminate\Support\Str::substr((string) $pickupStart, 0, 5) }} - {{ \Illuminate\Support\Str::substr((string) $pickupEnd, 0, 5) }} WIB)
                                                    @endif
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
                            <p class="mb-1 fw-semibold" dusk="vendor-name">{{ $order->vendor_name_snapshot ?: ($order->vendor->name ?? '-') }}</p>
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

                {{-- PBI-23 — Pilih Metode Pembayaran (Michael) --}}
                @if ($order->payment_status === 'unpaid')
                    <div class="mb-4" dusk="payment-section">
                        <h2 class="h5 fw-bold mb-3">Pembayaran</h2>

                        @if ($order->payment_marked_at)
                            {{-- Sudah ditandai, menunggu verifikasi Vendor (DEC-018) --}}
                            <div class="alert alert-info mb-0" dusk="payment-marked-info">
                                <div class="fw-bold mb-1">&#x23F3; Menunggu Verifikasi Vendor</div>
                                <p class="mb-1">
                                    Anda telah menandai pembayaran melalui
                                    <strong>{{ $order->paymentMethod?->typeLabel() }}</strong>
                                    pada {{ $order->payment_marked_at->format('d/m/Y H:i') }} WIB.
                                </p>
                                <p class="mb-0 small text-secondary">
                                    Vendor akan memeriksa penerimaan dana secara manual dan memverifikasi pembayaran Anda.
                                </p>
                            </div>
                        @elseif ($order->canSelectPaymentMethod())
                            {{-- Vendor sudah konfirmasi, Customer boleh pilih metode --}}
                            @php
                                $activeMethods = \App\Models\PaymentMethod::forVendor($order->vendor_id)->active()->get();
                            @endphp

                            @if ($activeMethods->isEmpty())
                                <div class="alert alert-warning mb-0" dusk="no-payment-methods">
                                    Vendor belum mengatur metode pembayaran. Silakan hubungi Vendor secara langsung.
                                </div>
                            @else
                                <form method="POST" action="{{ route('orders.payment.store', $order) }}" dusk="payment-method-form">
                                    @csrf
                                    <div class="row g-3 mb-3">
                                        @foreach ($activeMethods as $method)
                                            <div class="col-md-6">
                                                <label class="card bg-light border rounded-3 p-3 h-100 d-block"
                                                       style="cursor: pointer;"
                                                       dusk="payment-method-option-{{ $method->id }}">
                                                    <div class="d-flex align-items-start gap-2">
                                                        <input type="radio"
                                                               name="payment_method_id"
                                                               value="{{ $method->id }}"
                                                               class="form-check-input mt-1"
                                                               required
                                                               dusk="payment-method-radio-{{ $method->id }}">
                                                        <div>
                                                            <div class="fw-bold">{{ $method->typeLabel() }}</div>
                                                            <div class="small text-secondary">{{ $method->paymentSummary() }}</div>
                                                            @if ($method->instructions)
                                                                <div class="small text-secondary fst-italic mt-1">{{ $method->instructions }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    @error('payment_method_id')
                                        <div class="text-danger small mb-3">{{ $message }}</div>
                                    @enderror
                                    <button type="submit" class="btn btn-primary fw-semibold" dusk="mark-paid-button">
                                        Tandai Sudah Bayar
                                    </button>
                                </form>
                            @endif
                        @else
                            <div class="alert alert-secondary mb-0" dusk="payment-waiting-confirmation">
                                Menunggu Vendor mengonfirmasi pesanan sebelum Anda dapat memilih metode pembayaran.
                            </div>
                        @endif
                    </div>
                @endif

                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                    <a href="{{ route('orders.index') }}" class="btn btn-secondary" dusk="back-to-order-history">Kembali ke Riwayat Pesanan</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


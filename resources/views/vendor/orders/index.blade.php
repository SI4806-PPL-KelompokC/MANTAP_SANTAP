@extends('layouts.app')

@section('title', 'Pesanan Masuk')

@section('content')
@php
    $orderStatusLabels = \App\Models\Order::ORDER_STATUS_LABELS;
    $orderStatusBadgeClasses = [
        'pending' => 'bg-warning-subtle text-warning-emphasis',
        'confirmed' => 'bg-info-subtle text-info-emphasis',
        'completed' => 'bg-success-subtle text-success-emphasis',
        'cancelled' => 'bg-danger-subtle text-danger-emphasis',
    ];
    $paymentStatusLabels = \App\Models\Order::PAYMENT_STATUS_LABELS;
    $pickupMethodLabels = [
        'pickup' => 'Self-Pickup',
        'delivery' => 'Delivery',
    ];
@endphp

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <p class="page-eyebrow mb-1">Special Discount</p>
            <h1 class="h3 fw-bold mb-1" dusk="vendor-orders-heading">Pesanan Masuk</h1>
            <p class="text-secondary mb-0">
                Pantau pesanan Special Discount yang masuk dan kelola konfirmasi, pemenuhan, serta pembatalan pesanan Anda.
            </p>
        </div>
        <a class="btn btn-secondary" href="{{ route('food-listings.index') }}">
            Kelola Makanan Saya
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="card dashboard-stat h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Total Pesanan</p>
                    <p class="h3 fw-bold mb-0" dusk="orders-count-all">{{ $statusCounts['all'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="card dashboard-stat h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Menunggu Konfirmasi</p>
                    <p class="h3 fw-bold mb-0" dusk="orders-count-pending">{{ $statusCounts['pending'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="card dashboard-stat h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Dikonfirmasi</p>
                    <p class="h3 fw-bold mb-0" dusk="orders-count-confirmed">{{ $statusCounts['confirmed'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="card dashboard-stat h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Selesai</p>
                    <p class="h3 fw-bold mb-0" dusk="orders-count-completed">{{ $statusCounts['completed'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="card dashboard-stat h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-2">Dibatalkan</p>
                    <p class="h3 fw-bold mb-0" dusk="orders-count-cancelled">{{ $statusCounts['cancelled'] }}</p>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('vendor.orders.index') }}" class="card mb-4" dusk="vendor-order-filters">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-4">
                <label for="order_status" class="form-label">Status Pesanan</label>
                <select id="order_status" name="order_status" class="form-select" dusk="filter-order-status">
                    <option value="">Semua status pesanan</option>
                    @foreach ($orderStatusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['order_status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="payment_status" class="form-label">Status Pembayaran</label>
                <select id="payment_status" name="payment_status" class="form-select" dusk="filter-payment-status">
                    <option value="">Semua status pembayaran</option>
                    @foreach ($paymentStatusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit" dusk="apply-order-filters">Terapkan</button>
                <a class="btn btn-secondary" href="{{ route('vendor.orders.index') }}" dusk="reset-order-filters">Reset filter</a>
            </div>
        </div>
    </form>

    <div class="card rounded-4 shadow-sm border-0">
        <div class="card-body p-0">
            @if ($orders->isEmpty())
                <div class="text-center py-5 px-3" dusk="vendor-orders-empty">
                    <h2 class="h5 fw-semibold mb-2">
                        {{ filled($filters['order_status'] ?? null) || filled($filters['payment_status'] ?? null) ? 'Tidak ada pesanan sesuai filter' : 'Belum ada pesanan masuk' }}
                    </h2>
                    <p class="text-secondary mb-0">
                        Pesanan Special Discount dari customer akan muncul di halaman ini.
                    </p>
                </div>
            @else
                <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel daftar pesanan masuk vendor">
                    <table class="table table-hover align-middle mb-0" dusk="vendor-orders-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" scope="col">Kode &amp; Waktu</th>
                                <th scope="col">Customer</th>
                                <th scope="col">Rincian Makanan</th>
                                <th scope="col">Metode</th>
                                <th scope="col" class="text-end">Total</th>
                                <th scope="col">Pembayaran</th>
                                <th scope="col">Status</th>
                                <th class="pe-4" scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $firstItem = $order->items->first();
                                    $firstFoodName = $firstItem?->food_name_snapshot ?: ($firstItem?->foodListing?->name ?? 'Makanan Special Discount');
                                    $totalPortions = (int) $order->items->sum('quantity');
                                    $displayTotal = (float) $order->total_price + (float) ($order->delivery_fee ?? 0);
                                    $isMarkedAwaitingVerification = $order->payment_status === 'unpaid' && $order->payment_marked_at !== null;
                                @endphp
                                <tr dusk="vendor-order-row-{{ $order->id }}">
                                    <td class="ps-4">
                                        <div class="fw-bold">{{ $order->order_code }}</div>
                                        <div class="small text-secondary">{{ $order->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $order->customer?->name ?? 'Customer' }}</div>
                                        @if ($order->customer?->phone_number)
                                            <div class="small text-secondary">{{ $order->customer->phone_number }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-break">
                                            {{ $firstFoodName }}
                                        </div>
                                        <div class="small text-secondary">
                                            {{ $totalPortions }} porsi
                                            @if ($order->items->count() > 1)
                                                ({{ $order->items->count() }} item)
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        {{ $pickupMethodLabels[$order->pickup_method] ?? ucfirst($order->pickup_method) }}
                                    </td>
                                    <td class="text-end fw-semibold text-nowrap">
                                        <div>Rp {{ number_format($displayTotal, 0, ',', '.') }}</div>
                                        @if ($order->pickup_method === 'delivery')
                                            @if ($order->delivery_fee !== null)
                                                <div class="small fw-normal text-secondary">
                                                    Termasuk ongkir Rp {{ number_format((float) $order->delivery_fee, 0, ',', '.') }}
                                                </div>
                                            @else
                                                <div class="small fw-normal text-secondary">
                                                    Menunggu ongkir
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if ($order->payment_status === 'paid')
                                            <span class="badge bg-success-subtle text-success-emphasis">
                                                {{ $paymentStatusLabels['paid'] ?? 'Sudah Dibayar' }}
                                            </span>
                                        @elseif ($isMarkedAwaitingVerification)
                                            <span class="badge bg-info-subtle text-info-emphasis">
                                                Menunggu Verifikasi
                                            </span>
                                            <div class="small text-secondary mt-1">
                                                {{ $order->paymentMethod?->typeLabel() ?? 'Metode dipilih' }}
                                                · {{ $order->payment_marked_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                            </div>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis">
                                                {{ $paymentStatusLabels[$order->payment_status] ?? ucfirst($order->payment_status) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $orderStatusBadgeClasses[$order->order_status] ?? 'bg-secondary' }}">
                                            {{ $orderStatusLabels[$order->order_status] ?? ucfirst($order->order_status) }}
                                        </span>
                                    </td>
                                    <td class="pe-4">
                                        <a href="{{ route('vendor.orders.show', $order) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           dusk="view-order-{{ $order->id }}">
                                            Kelola
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($orders->hasPages())
                    <div class="card-footer bg-white">
                        {{ $orders->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection

@extends('layouts.app')
@section('title', 'Detail Transaksi Vendor')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <p class="page-eyebrow mb-2">Vendor · {{ $type === 'order' ? 'Special Discount' : 'Donasi' }}</p>
        <h1 class="h3 fw-bold mb-0">Detail Transaksi</h1>
    </div>
    <a href="{{ route('vendor.transactions.index') }}" class="btn btn-secondary" dusk="back-to-vendor-transactions">Kembali ke Riwayat</a>
</div>

@if($order)
    @php
        $orderStatusLabels = [
            'pending' => 'Menunggu Konfirmasi',
            'confirmed' => 'Dikonfirmasi',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $paymentStatusLabels = ['unpaid' => 'Belum Dibayar', 'paid' => 'Sudah Dibayar'];
    @endphp
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0" dusk="vendor-order-code">{{ $order->order_code }}</h2>
                        <span class="badge bg-info-subtle text-info-emphasis" dusk="vendor-order-status">{{ $orderStatusLabels[$order->order_status] ?? $order->order_status }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Makanan</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
                            <tbody>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td>{{ $item->food_name_snapshot ?: ($item->foodListing?->name ?? 'Makanan') }}</td>
                                        <td>{{ $item->quantity }} porsi</td>
                                        <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-top pt-3 d-flex justify-content-between fw-bold">
                        <span>Total</span>
                        <span>Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Customer</h2>
                    <p class="mb-1">{{ $order->customer?->name ?? '-' }}</p>
                    <p class="small text-secondary mb-0">{{ $order->customer?->email ?? '-' }}</p>
                    <p class="small text-secondary mt-2 mb-0">Vendor: {{ $order->vendor_name_snapshot ?: ($order->vendor?->name ?? '-') }}</p>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Status Pembayaran</h2>
                    <p class="mb-0">{{ $paymentStatusLabels[$order->payment_status] ?? $order->payment_status }}</p>
                    <p class="small text-secondary mt-2 mb-0">Metode: {{ $order->pickup_method === 'delivery' ? 'Delivery' : 'Pickup' }}</p>
                </div>
            </div>
        </div>
    </div>
@else
    @php
        $claimStatusLabels = [
            'claimed' => 'Diklaim',
            'picked_up' => 'Sudah Diambil',
            'distributed' => 'Sudah Disalurkan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $listing = $claim->foodListing;
        $foodName = $claim->food_name_snapshot ?: ($listing?->name ?? 'Makanan Donasi');
        $location = $claim->pickup_location_snapshot ?: ($listing?->pickup_location ?? '-');
        $start = $claim->pickup_time_start_snapshot ?: $listing?->pickup_time_start;
        $end = $claim->pickup_time_end_snapshot ?: $listing?->pickup_time_end;
    @endphp
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0" dusk="vendor-claim-code">#CLAIM-{{ str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT) }}</h2>
                        <span class="badge bg-success-subtle text-success-emphasis" dusk="vendor-claim-status">{{ $claimStatusLabels[$claim->status] ?? $claim->status }}</span>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Makanan</dt><dd class="col-sm-8">{{ $foodName }}</dd>
                        <dt class="col-sm-4">Jumlah</dt><dd class="col-sm-8">{{ $claim->quantity }} porsi</dd>
                        <dt class="col-sm-4">Lokasi pickup</dt><dd class="col-sm-8">{{ $location }}</dd>
                        <dt class="col-sm-4">Jadwal pickup</dt><dd class="col-sm-8">{{ $start ? substr((string) $start, 0, 5) : '-' }} - {{ $end ? substr((string) $end, 0, 5) : '-' }} WIB</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Relawan</h2>
                    <p class="mb-1">{{ $claim->user?->name ?? '-' }}</p>
                    <p class="small text-secondary mb-0">{{ $claim->user?->email ?? '-' }}</p>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

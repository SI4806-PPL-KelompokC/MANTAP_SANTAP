@extends('layouts.app')
@section('title', 'Detail Monitoring Transaksi')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <p class="page-eyebrow mb-2">Admin · {{ $type === 'order' ? 'Special Discount' : 'Donasi' }}</p>
        <h1 class="h3 fw-bold mb-0">Detail Monitoring</h1>
    </div>
    <a href="{{ route('admin.transactions.index') }}" class="btn btn-secondary" dusk="back-to-admin-transactions">Kembali ke Monitoring</a>
</div>

@if($order)
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0" dusk="admin-order-code">{{ $order->order_code }}</h2>
                        <span class="badge bg-info-subtle text-info-emphasis" dusk="admin-order-status">{{ App\Models\Order::ORDER_STATUS_LABELS[$order->order_status] ?? $order->order_status }}</span>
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
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Pihak Transaksi</h2>
                    <p class="mb-1">Vendor: {{ $order->vendor_name_snapshot ?: ($order->vendor?->name ?? '-') }}</p>
                    <p class="mb-1">Customer: {{ $order->customer?->name ?? '-' }}</p>
                    <p class="small text-secondary mb-0">Pembayaran: {{ App\Models\Order::PAYMENT_STATUS_LABELS[$order->payment_status] ?? $order->payment_status }}</p>
                </div>
            </div>
        </div>
    </div>
@else
    @php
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
                        <h2 class="h5 fw-bold mb-0" dusk="admin-claim-code">{{ $claim->referenceCode() }}</h2>
                        <span class="badge bg-success-subtle text-success-emphasis" dusk="admin-claim-status">{{ App\Models\DonationClaim::statusMeta($claim->status)['label'] }}</span>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Makanan</dt><dd class="col-sm-8">{{ $foodName }}</dd>
                        <dt class="col-sm-4">Jumlah</dt><dd class="col-sm-8">{{ $claim->quantity }} porsi</dd>
                        <dt class="col-sm-4">Vendor</dt><dd class="col-sm-8">{{ $claim->vendor_name_snapshot ?: ($listing?->user?->name ?? '-') }}</dd>
                        <dt class="col-sm-4">Relawan</dt><dd class="col-sm-8">{{ $claim->user?->name ?? '-' }}</dd>
                        <dt class="col-sm-4">Lokasi pickup</dt><dd class="col-sm-8">{{ $location }}</dd>
                        <dt class="col-sm-4">Jadwal pickup</dt><dd class="col-sm-8">{{ $start ? substr((string) $start, 0, 5) : '-' }} - {{ $end ? substr((string) $end, 0, 5) : '-' }} WIB</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

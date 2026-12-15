@extends('layouts.app')
@section('title', 'Riwayat Pesanan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="page-eyebrow mb-2">Customer</p>
        <h1 class="h3 fw-bold mb-2">Riwayat Pesanan</h1>
        <p class="text-secondary mb-0">Pantau status, pembayaran, dan detail pengambilan pesanan Special Discount Anda.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('special-discounts.index') }}">Jelajahi Special Discount</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('orders.index') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="order-status-filter" class="form-label fw-semibold">Filter status pesanan</label>
                <select id="order-status-filter" name="status" class="form-select" dusk="order-status-filter">
                    <option value="">Semua status</option>
                    @foreach($orderStatuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $orderStatusLabels[$status] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-secondary" dusk="apply-order-filter">Terapkan filter</button>
            </div>
            @if($selectedStatus)
                <div class="col-auto">
                    <a href="{{ route('orders.index') }}" class="btn btn-link">Reset</a>
                </div>
            @endif
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        @forelse($orders as $order)
            @php
                $firstItem = $order->items->first();
                $status = $orderStatusLabels[$order->order_status] ?? ucfirst($order->order_status);
                $payment = $paymentStatusLabels[$order->payment_status] ?? ucfirst($order->payment_status);
                $badge = match ($order->order_status) {
                    'completed' => 'bg-success-subtle text-success-emphasis',
                    'cancelled' => 'bg-danger-subtle text-danger-emphasis',
                    'confirmed' => 'bg-info-subtle text-info-emphasis',
                    default => 'bg-warning-subtle text-warning-emphasis',
                };
            @endphp
            <div class="py-3 @unless($loop->last) border-bottom @endunless" dusk="order-history-item-{{ $order->id }}">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="h6 fw-bold mb-0">{{ $order->order_code }}</h2>
                            <span class="badge {{ $badge }}" dusk="order-history-status-{{ $order->id }}">{{ $status }}</span>
                        </div>
                        <p class="mb-1">{{ $firstItem?->food_name_snapshot ?: ($firstItem?->foodListing?->name ?? 'Detail makanan tidak tersedia') }}</p>
                        <p class="small text-secondary mb-0">
                            {{ $order->created_at?->format('d/m/Y H:i') }} WIB · {{ $payment }} · Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <span class="small text-secondary">{{ $order->items->count() }} item</span>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('orders.show', $order) }}" dusk="view-order-{{ $order->id }}">Lihat detail</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <h2 class="h5 fw-bold">Belum ada riwayat pesanan</h2>
                <p class="text-secondary mb-3">Pesanan Special Discount Anda akan muncul di halaman ini.</p>
                <a class="btn btn-primary" href="{{ route('special-discounts.index') }}">Jelajahi Special Discount</a>
            </div>
        @endforelse

        @if($orders->hasPages())
            <div class="mt-3">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection

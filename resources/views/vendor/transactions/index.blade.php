@extends('layouts.app')
@section('title', 'Riwayat Transaksi Vendor')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="page-eyebrow mb-2">Vendor</p>
        <h1 class="h3 fw-bold mb-2">Riwayat Transaksi</h1>
        <p class="text-secondary mb-0">Pantau order Special Discount dan klaim donasi dari listing milik Anda.</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('vendor.transactions.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="transaction-type-filter" class="form-label fw-semibold">Jenis transaksi</label>
                <select id="transaction-type-filter" name="type" class="form-select" dusk="transaction-type-filter">
                    @foreach($typeLabels as $type => $label)
                        <option value="{{ $type }}" @selected($selectedType === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="transaction-status-filter" class="form-label fw-semibold">Status</label>
                <select id="transaction-status-filter" name="status" class="form-select" dusk="transaction-status-filter">
                    <option value="">Semua status</option>
                    @foreach($statusOptions as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-secondary" dusk="apply-transaction-filter">Terapkan filter</button>
            </div>
            @if($selectedType !== 'all' || $selectedStatus)
                <div class="col-auto">
                    <a href="{{ route('vendor.transactions.index') }}" class="btn btn-link">Reset</a>
                </div>
            @endif
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        @forelse($transactions as $transaction)
            @php
                $isOrder = $transaction['type'] === 'order';
                $badge = in_array($transaction['status'], ['completed', 'distributed'], true)
                    ? 'bg-success-subtle text-success-emphasis'
                    : ($transaction['status'] === 'cancelled' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-warning-subtle text-warning-emphasis');
            @endphp
            <div class="py-3 @unless($loop->last) border-bottom @endunless" dusk="vendor-transaction-{{ $transaction['type'] }}-{{ $transaction['id'] }}">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge bg-light text-dark border">{{ $isOrder ? 'Special Discount' : 'Donasi' }}</span>
                            <h2 class="h6 fw-bold mb-0">{{ $transaction['reference'] }}</h2>
                            <span class="badge {{ $badge }}">{{ $transaction['status_label'] }}</span>
                        </div>
                        <p class="mb-1">{{ $transaction['title'] }}</p>
                        <p class="small text-secondary mb-0">
                            {{ $transaction['created_at']?->format('d/m/Y H:i') }} WIB
                            · {{ $isOrder ? $transaction['payment_label'] : $transaction['item_count'] . ' porsi' }}
                            @if($isOrder) · Rp {{ number_format($transaction['amount'], 0, ',', '.') }} @endif
                        </p>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        @if($isOrder)
                            <span class="small text-secondary">{{ $transaction['item_count'] }} item</span>
                        @endif
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('vendor.transactions.show', ['type' => $transaction['type'], 'transaction' => $transaction['id']]) }}" dusk="view-vendor-transaction-{{ $transaction['type'] }}-{{ $transaction['id'] }}">Lihat detail</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <h2 class="h5 fw-bold">Belum ada riwayat transaksi</h2>
                <p class="text-secondary mb-0">Order dan klaim dari listing Anda akan muncul di halaman ini.</p>
            </div>
        @endforelse

        @if($transactions->hasPages())
            <div class="mt-3">{{ $transactions->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection

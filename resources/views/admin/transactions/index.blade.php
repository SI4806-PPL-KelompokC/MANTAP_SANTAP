@extends('layouts.app')
@section('title', 'Monitoring Transaksi & Donasi')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="page-eyebrow mb-2">Admin</p>
        <h1 class="h3 fw-bold mb-2">Monitoring Transaksi &amp; Donasi</h1>
        <p class="text-secondary mb-0">Pantau status order dan klaim donasi secara read-only.</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.transactions.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="admin-transaction-type-filter" class="form-label fw-semibold">Jenis transaksi</label>
                <select id="admin-transaction-type-filter" name="type" class="form-select" dusk="admin-transaction-type-filter">
                    @foreach($typeLabels as $type => $label)
                        <option value="{{ $type }}" @selected($selectedType === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="admin-transaction-status-filter" class="form-label fw-semibold">Status</label>
                <select id="admin-transaction-status-filter" name="status" class="form-select" dusk="admin-transaction-status-filter">
                    <option value="">Semua status</option>
                    @foreach($statusOptions as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>
                            {{ $orderStatusLabels[$status] ?? $claimStatusLabels[$status] ?? $status }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-secondary" dusk="apply-admin-transaction-filter">Terapkan filter</button>
            </div>
            @if($selectedType !== 'all' || $selectedStatus)
                <div class="col-auto">
                    <a href="{{ route('admin.transactions.index') }}" class="btn btn-link">Reset</a>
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
            <div class="py-3 @unless($loop->last) border-bottom @endunless" dusk="admin-transaction-{{ $transaction['type'] }}-{{ $transaction['id'] }}">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge bg-light text-dark border">{{ $isOrder ? 'Special Discount' : 'Donasi' }}</span>
                            <h2 class="h6 fw-bold mb-0">{{ $transaction['reference'] }}</h2>
                            <span class="badge {{ $badge }}">{{ $transaction['status_label'] }}</span>
                        </div>
                        <p class="mb-1">{{ $transaction['title'] }}</p>
                        <p class="small text-secondary mb-0">
                            Vendor: {{ $transaction['owner'] }} · {{ $isOrder ? 'Customer' : 'Relawan' }}: {{ $transaction['counterparty'] }}
                            · {{ $transaction['created_at']?->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <span class="small text-secondary">{{ $isOrder ? $transaction['quantity'] . ' porsi' : $transaction['quantity'] . ' porsi' }}</span>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.transactions.show', ['type' => $transaction['type'], 'transaction' => $transaction['id']]) }}" dusk="view-admin-transaction-{{ $transaction['type'] }}-{{ $transaction['id'] }}">Lihat detail</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <h2 class="h5 fw-bold">Belum ada transaksi</h2>
                <p class="text-secondary mb-0">Order dan klaim donasi akan muncul di halaman monitoring ini.</p>
            </div>
        @endforelse

        @if($transactions->hasPages())
            <div class="mt-3">{{ $transactions->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection

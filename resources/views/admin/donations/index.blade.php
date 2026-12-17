@extends('layouts.app')

@section('title', 'Monitoring Penyaluran Donasi')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Monitoring Penyaluran Donasi</h1>
            <p class="text-secondary mb-0">
                Pantau progres pengambilan dan bukti dokumentasi penyaluran donasi oleh relawan di seluruh SANTAP.
            </p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary align-self-start">
            ← Kembali ke Dashboard
        </a>
    </div>

    <div class="row g-3 mb-4" dusk="admin-donation-summary">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-1">Total Klaim Donasi</p>
                    <p class="h3 fw-bold mb-0" dusk="admin-donation-count-total">{{ $summary['total'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-1">Menunggu Pengambilan</p>
                    <p class="h3 fw-bold mb-0" dusk="admin-donation-count-claimed">{{ $summary['claimed'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-1">Sudah Diambil</p>
                    <p class="h3 fw-bold mb-0" dusk="admin-donation-count-picked-up">{{ $summary['picked_up'] }}</p>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="small text-secondary mb-1">Sudah Didistribusikan</p>
                    <p class="h3 fw-bold text-primary mb-0" dusk="admin-donation-count-distributed">{{ $summary['distributed'] }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.donations.index') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="search" class="form-label small fw-semibold">Cari Makanan, Vendor, atau Relawan</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ $search }}"
                        class="form-control"
                        placeholder="Contoh: Nasi Kotak, Dapur Berkah, Budi..."
                        dusk="admin-donation-search">
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label small fw-semibold">Filter Status Penyaluran</label>
                    <select id="status" name="status" class="form-select" dusk="admin-donation-status-filter">
                        <option value="">Semua Status</option>
                        @foreach(\App\Models\DonationClaim::STATUS_META as $statusKey => $meta)
                            <option value="{{ $statusKey }}" @selected($selectedStatus === $statusKey)>
                                {{ $meta['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" dusk="admin-donation-filter-btn">
                        Terapkan
                    </button>
                    @if($selectedStatus !== '' || $search !== '')
                        <a href="{{ route('admin.donations.index') }}" class="btn btn-outline-secondary" dusk="admin-donation-reset-btn">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if($claims->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 text-center py-5" dusk="admin-donations-empty">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-2">Belum Ada Data Penyaluran Donasi</h2>
                <p class="text-secondary mb-0">
                    Tidak ada klaim atau bukti penyaluran donasi yang sesuai dengan kriteria saat ini.
                </p>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel monitoring penyaluran donasi">
                <table class="table align-middle mb-0">
                    <thead class="table-light text-secondary small">
                        <tr>
                            <th scope="col" class="ps-4">Kode & Makanan</th>
                            <th scope="col">Vendor</th>
                            <th scope="col">Relawan</th>
                            <th scope="col">Porsi</th>
                            <th scope="col">Status Klaim</th>
                            <th scope="col">Bukti</th>
                            <th scope="col" class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($claims as $claim)
                            @php
                                $statusInfo = \App\Models\DonationClaim::statusMeta($claim->status);
                                $foodName = $claim->food_name_snapshot ?: ($claim->foodListing?->name ?? '-');
                                $vendorName = $claim->vendor_name_snapshot ?: ($claim->foodListing?->user?->name ?? 'Vendor');
                            @endphp
                            <tr dusk="admin-claim-row-{{ $claim->id }}">
                                <td class="ps-4">
                                    <div class="small fw-semibold text-primary">{{ $claim->referenceCode() }}</div>
                                    <div class="fw-bold text-dark">{{ $foodName }}</div>
                                </td>
                                <td>{{ $vendorName }}</td>
                                <td>{{ $claim->user?->name ?? 'Relawan' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $claim->quantity }} Porsi</span></td>
                                <td>
                                    <span class="badge border {{ $statusInfo['class'] }}" dusk="admin-claim-status-{{ $claim->id }}">
                                        {{ $statusInfo['label'] }}
                                    </span>
                                </td>
                                <td>
                                    @if($claim->proof_photo)
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Ada Bukti</span>
                                    @else
                                        <span class="small text-secondary">Belum ada</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('admin.donations.show', $claim) }}" class="btn btn-sm btn-outline-primary" dusk="admin-view-claim-{{ $claim->id }}">
                                        Lihat Bukti
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($claims->hasPages())
                <div class="card-footer bg-white">
                    {{ $claims->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    @endif
@endsection


@extends('layouts.app')

@section('title', 'Makanan Saya')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Makanan Surplus Saya</h1>
            <p class="text-secondary mb-0">
                Daftar makanan surplus yang Anda ajukan. Pantau status validasi dan catatan revisi dari admin.
            </p>
        </div>
        <a href="{{ route('food-listings.create') }}" class="btn btn-primary fw-semibold">
            + Tambah Makanan
        </a>
    </div>

    <div class="card rounded-4 shadow-sm border-0">
        <div class="card-body p-0">
            @if ($listings->isEmpty())
                <div class="text-center py-5 px-3">
                    <h5 class="fw-semibold mb-2">Belum ada makanan surplus</h5>
                    <p class="text-secondary mb-3">Kamu belum mengajukan makanan surplus.</p>
                    <a href="{{ route('food-listings.create') }}" class="btn btn-outline-primary fw-semibold">
                        Tambah Makanan Pertama
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" dusk="food-table">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Makanan</th>
                                <th>Mekanisme</th>
                                <th>Porsi</th>
                                <th>Batas Konsumsi</th>
                                <th>Validasi Admin</th>
                                <th>Status</th>
                                <th class="pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($listings as $item)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold">{{ $item->name }}</div>
                                        <small class="text-secondary">{{ $item->category }}</small>
                                    </td>
                                    <td>{{ $item->mechanism === 'donation' ? 'Donasi' : 'Special Discount' }}</td>
                                    <td>{{ $item->available_quantity }} / {{ $item->initial_quantity }}</td>
                                    <td>{{ $item->expiry_date->format('d M Y') }}</td>
                                    <td>
                                        @if ($item->approval_status === 'pending')
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu Validasi</span>
                                        @elseif ($item->approval_status === 'approved')
                                            <span class="badge bg-success-subtle text-success-emphasis">Disetujui</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger-emphasis">Ditolak</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ ucfirst($item->status) }}</span>
                                    </td>
                                    <td class="pe-4">
                                        @if ($item->approval_status === 'pending' && $item->status === 'pending')
                                            <a href="{{ route('food-listings.edit', $item) }}"
                                                class="btn btn-sm btn-outline-primary"
                                                dusk="edit-food-{{ $item->id }}">Ubah</a>
                                        @else
                                            <span class="text-muted small">Tidak dapat diubah</span>
                                        @endif
                                    </td>
                                </tr>
                                @if ($item->approval_status === 'rejected' && $item->revision_notes)
                                    <tr>
                                        <td colspan="7" class="px-4">
                                            <div class="alert alert-danger mb-2">
                                                <strong>Catatan Revisi dari Admin:</strong>
                                                <p class="mb-0 mt-1">{{ $item->revision_notes }}</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($listings->hasPages())
                    <div class="p-3 border-top">{{ $listings->links() }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
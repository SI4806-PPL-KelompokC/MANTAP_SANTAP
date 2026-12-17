@extends('layouts.app')
@section('title', 'Kelola Penawaran Special Discount')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Penawaran Special Discount</h1>
        <p class="text-secondary mb-0">Kelola penawaran diskon Anda. Makanan yang dibuat melalui Tambah Makanan dengan mekanisme Special Discount juga tampil di sini.</p>
    </div>
    <div>
        <a href="{{ route('vendor.special-discounts.create') }}" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2" dusk="create-discount-button">
            + Buat Penawaran Diskon
        </a>
    </div>
</div>

<div class="card rounded-4 shadow-sm border-0">
    <div class="card-body p-0">
        @if($listings->isEmpty())
            <div class="text-center py-5 px-3">
                <div class="mb-3 text-secondary opacity-50">
                    <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="56" height="56" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M2 2a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v13.5a.5.5 0 0 1-.777.416L8 13.101l-5.223 2.815A.5.5 0 0 1 2 15.5V2zm2-1a1 1 0 0 0-1 1v12.566l4.723-2.482a.5.5 0 0 1 .554 0L13 14.566V2a1 1 0 0 0-1-1H4z"/>
                    </svg>
                </div>
                <h5 class="fw-semibold mb-2">Belum Ada Penawaran Special Discount</h5>
                <p class="text-secondary mb-4">Anda belum mendaftarkan makanan surplus untuk dijual dengan harga khusus.</p>
                <a href="{{ route('vendor.special-discounts.create') }}" class="btn btn-outline-primary fw-semibold">
                    Tambah Penawaran Pertama
                </a>
            </div>
        @else
            <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel informasi makanan dan transaksi">
                <table class="table table-hover align-middle mb-0" dusk="discount-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">Makanan</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Harga Khusus</th>
                            <th scope="col">Diskon</th>
                            <th scope="col">Porsi Tersedia</th>
                            <th scope="col">Batas Konsumsi</th>
                            <th scope="col">Validasi Admin</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="pe-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($listings as $item)
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        @if($item->photo)
                                            <img data-food-image loading="lazy" src="{{ asset('storage/' . $item->photo) }}" alt="{{ $item->name }}" class="rounded-3 object-fit-cover" width="48" height="48">
                                        @else
                                            <div class="rounded-3 bg-secondary-subtle d-flex align-items-center justify-content-center text-secondary" style="width: 48px; height: 48px;">
                                                <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3z"/>
                                                </svg>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold text-dark">{{ $item->name }}</div>
                                            <small class="text-secondary d-block text-truncate" style="max-width: 220px;">{{ $item->description }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $item->category }}</span>
                                </td>
                                <td>
                                    <span class="fw-semibold text-primary">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                                </td>
                                <td>
                                    @if($item->discount_percentage)
                                        <span class="badge bg-danger-subtle text-danger fw-semibold">{{ $item->discount_percentage }}% OFF</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-semibold">{{ $item->available_quantity }}</span>
                                    <span class="text-muted small">/ {{ $item->initial_quantity }} porsi</span>
                                </td>
                                <td>
                                    <div class="small fw-semibold">{{ $item->expiry_date->format('d M Y') }}</div>
                                    <small class="text-muted">{{ substr($item->pickup_time_start, 0, 5) }} - {{ substr($item->pickup_time_end, 0, 5) }} WIB</small>
                                </td>
                                <td>
                                    @if($item->approval_status === 'pending')
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu Validasi</span>
                                    @elseif($item->approval_status === 'approved')
                                        <span class="badge bg-success-subtle text-success-emphasis">Disetujui</span>
                                    @elseif($item->approval_status === 'rejected')
                                        <span class="badge bg-danger-subtle text-danger-emphasis">Ditolak</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->status === 'active')
                                        <span class="badge bg-success">Aktif</span>
                                        @if($item->isOutOfStock())
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1" dusk="discount-out-of-stock-{{ $item->id }}">Stok Habis</span>
                                        @endif
                                    @elseif($item->status === 'pending')
                                        <span class="badge bg-secondary">Pending</span>
                                    @elseif($item->status === 'completed')
                                        <span class="badge bg-info">Selesai</span>
                                    @elseif($item->status === 'cancelled')
                                        <span class="badge bg-dark">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if($item->status !== 'completed')
                                            <a href="{{ route('vendor.special-discounts.edit', $item) }}" class="btn btn-sm btn-outline-primary" dusk="edit-discount-{{ $item->id }}" title="Ubah Penawaran">
                                                Ubah
                                            </a>
                                            <form method="POST" action="{{ route('vendor.special-discounts.toggle-status', $item) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                @if($item->status === 'cancelled')
                                                    <button type="submit" class="btn btn-sm btn-outline-success" dusk="toggle-discount-{{ $item->id }}" title="Aktifkan Kembali">
                                                        Aktifkan
                                                    </button>
                                                @else
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" dusk="toggle-discount-{{ $item->id }}" title="Nonaktifkan Penawaran" onclick="return confirm('Apakah Anda yakin ingin menonaktifkan penawaran ini?')">
                                                        Nonaktifkan
                                                    </button>
                                                @endif
                                            </form>
                                        @else
                                            <span class="text-muted small">Selesai</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($listings->hasPages())
                <div class="p-3 border-top">
                    {{ $listings->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection

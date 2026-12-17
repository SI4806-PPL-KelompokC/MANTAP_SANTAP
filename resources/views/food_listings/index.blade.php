
@extends('layouts.app')

@section('title', 'Makanan Saya')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Makanan Surplus Saya</h1>
            <p class="text-secondary mb-0">
                Pantau status validasi, catatan revisi dari admin,
                serta kelola makanan surplus yang Anda ajukan.
            </p>
        </div>

        <a href="{{ route('food-listings.create') }}"
           class="btn btn-primary fw-semibold">
            + Tambah Makanan
        </a>
    </div>

    <form method="GET" action="{{ route('food-listings.index') }}" class="card mb-4" dusk="food-filters">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-3">
                <label for="mechanism" class="form-label">Mekanisme</label>
                <select id="mechanism" name="mechanism" class="form-select">
                    <option value="">Semua mekanisme</option>
                    @foreach(['donation' => 'Donasi', 'special_discount' => 'Special Discount'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('mechanism') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status makanan</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach(['pending' => 'Pending', 'active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="approval_status" class="form-label">Validasi Admin</label>
                <select id="approval_status" name="approval_status" class="form-select">
                    <option value="">Semua validasi</option>
                    @foreach(['pending' => 'Menunggu Validasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('approval_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                <a class="btn btn-secondary" href="{{ route('food-listings.index') }}">Reset filter</a>
            </div>
        </div>
    </form>

    <div class="card rounded-4 shadow-sm border-0">
        <div class="card-body p-0">
            @if ($listings->isEmpty())
                <div class="text-center py-5 px-3">
                    <h5 class="fw-semibold mb-2">
                        {{ request()->filled('mechanism') || request()->filled('status') || request()->filled('approval_status') ? 'Tidak ada makanan sesuai filter' : 'Belum ada makanan surplus' }}
                    </h5>

                    <p class="text-secondary mb-3">
                        Coba ubah filter atau tambahkan pengajuan makanan baru.
                    </p>

                    <a href="{{ route('food-listings.create') }}"
                       class="btn btn-outline-primary fw-semibold">
                        Tambah Makanan Pertama
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0"
                           dusk="food-table">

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
                                        <div class="d-flex align-items-center gap-3">
                                            @include('shared.food-thumbnail', ['listing' => $item, 'size' => 64])
                                            <div>
                                                <div class="fw-bold text-break">{{ $item->name }}</div>
                                                <small class="text-secondary">{{ $item->category }}</small>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        {{ $item->mechanism === 'donation' ? 'Donasi' : 'Special Discount' }}
                                    </td>

                                    <td>
                                        {{ $item->available_quantity }}
                                        /
                                        {{ $item->initial_quantity }}
                                    </td>

                                    <td>
                                        {{ $item->expiry_date->format('d M Y') }}
                                    </td>

                                    <td>
                                        @if ($item->approval_status === 'pending')
                                            <span class="badge bg-warning-subtle text-warning-emphasis">
                                                Menunggu Validasi
                                            </span>
                                        @elseif ($item->approval_status === 'approved')
                                            <span class="badge bg-success-subtle text-success-emphasis">
                                                Disetujui
                                            </span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger-emphasis">
                                                Ditolak
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @if ($item->status === 'active')
                                            <span class="badge bg-success">
                                                Aktif
                                            </span>
                                            @if ($item->isOutOfStock())
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1" dusk="status-out-of-stock-{{ $item->id }}">
                                                    Stok Habis
                                                </span>
                                            @endif
                                        @elseif ($item->status === 'pending')
                                            <span class="badge bg-secondary">
                                                Pending
                                            </span>
                                        @elseif ($item->status === 'completed')
                                            <span class="badge bg-info">
                                                Selesai
                                            </span>
                                        @else
                                            <span class="badge bg-dark"
                                                  dusk="status-cancelled-{{ $item->id }}">
                                                Dibatalkan
                                            </span>
                                        @endif
                                    </td>

                                    <td class="pe-4">
                                        <div class="d-flex flex-wrap gap-2">
                                            @if ($item->approval_status === 'pending' && $item->status === 'pending')
                                                <a href="{{ route('food-listings.edit', $item) }}"
                                                   class="btn btn-sm btn-outline-primary"
                                                   dusk="edit-food-{{ $item->id }}">
                                                    Ubah
                                                </a>
                                            @endif

                                            @if ($item->isRevisable())
                                                <a href="{{ route('food-listings.revise', $item) }}"
                                                   class="btn btn-sm btn-outline-primary"
                                                   dusk="revise-food-{{ $item->id }}">
                                                    Perbaiki &amp; Ajukan Ulang
                                                </a>
                                            @endif

                                            @if ($item->mechanism === 'special_discount' && $item->status !== 'completed')
                                                @unless ($item->approval_status === 'pending' && $item->status === 'pending')
                                                    <a href="{{ route('vendor.special-discounts.edit', $item) }}" class="btn btn-sm btn-outline-primary" dusk="edit-discount-{{ $item->id }}">Ubah diskon</a>
                                                @endunless
                                                @if ($item->status === 'cancelled')
                                                    <form method="POST" action="{{ route('vendor.special-discounts.toggle-status', $item) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="btn btn-sm btn-outline-success" type="submit" dusk="toggle-discount-{{ $item->id }}">Aktifkan diskon</button>
                                                    </form>
                                                @endif
                                            @endif

                                            @if (in_array($item->status, ['pending', 'active'], true))
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#cancel-modal-{{ $item->id }}"
                                                    dusk="cancel-food-{{ $item->id }}">
                                                    Batalkan
                                                </button>
                                            @endif

                                            @if (
                                                ! ($item->approval_status === 'pending' && $item->status === 'pending')
                                                && ! $item->isRevisable()
                                                && ! in_array($item->status, ['pending', 'active'], true)
                                                && ! ($item->mechanism === 'special_discount' && $item->status !== 'completed')
                                            )
                                                <span class="text-muted small">
                                                    Tidak ada aksi
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                {{-- Catatan revisi dari Admin (PBI-09) --}}
                                @if ($item->approval_status === 'rejected' && filled($item->revision_notes))
                                    <tr>
                                        <td colspan="7" class="px-4">
                                            <button class="btn btn-sm btn-outline-danger revision-toggle mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#revision-notes-{{ $item->id }}" aria-expanded="false" aria-controls="revision-notes-{{ $item->id }}" dusk="revision-toggle-{{ $item->id }}">Lihat catatan revisi <svg class="revision-chevron" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                                            <div class="collapse mb-3" id="revision-notes-{{ $item->id }}" dusk="revision-panel-{{ $item->id }}">
                                                <div class="card card-body bg-light">
                                                    <h2 class="h6 fw-semibold">Catatan revisi: {{ $item->name }}</h2>
                                                    <p class="mb-0 text-break" style="white-space: pre-wrap;">{{ $item->revision_notes }}</p>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif

                                {{-- Riwayat keputusan lintas siklus pengajuan (PBI-13 Replacement) --}}
                                @if ($item->decisionHistories->isNotEmpty())
                                    <tr>
                                        <td colspan="7" class="px-4">
                                            <button class="btn btn-sm btn-outline-secondary revision-toggle mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#decision-history-{{ $item->id }}" aria-expanded="false" aria-controls="decision-history-{{ $item->id }}" dusk="decision-history-toggle-{{ $item->id }}">
                                                Riwayat keputusan ({{ $item->decisionHistories->count() }})
                                                <svg class="revision-chevron" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </button>
                                            <div class="collapse mb-3" id="decision-history-{{ $item->id }}" dusk="decision-history-panel-{{ $item->id }}">
                                                <div class="card card-body bg-light">
                                                    <h2 class="h6 fw-semibold mb-2">Riwayat keputusan: {{ $item->name }}</h2>
                                                    <ul class="list-unstyled mb-0 small">
                                                        @foreach ($item->decisionHistories as $history)
                                                            <li class="@unless($loop->last) pb-2 mb-2 border-bottom @endunless">
                                                                <strong>{{ \App\Models\FoodListingDecisionHistory::ACTION_LABELS[$history->action] ?? ucfirst($history->action) }}</strong>
                                                                <span class="text-secondary">· {{ $history->created_at?->format('d/m/Y H:i') }} WIB</span>
                                                                @if (filled($history->notes))
                                                                    <div class="text-break mt-1" style="white-space: pre-wrap;">{{ $history->notes }}</div>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Modal pembatalan makanan (PBI-06) --}}
                @foreach ($listings as $item)
                    @if (in_array($item->status, ['pending', 'active'], true))
                        <div class="modal fade"
                             id="cancel-modal-{{ $item->id }}"
                             tabindex="-1"
                             aria-labelledby="cancel-title-{{ $item->id }}"
                             aria-hidden="true">

                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">

                                    <div class="modal-header">
                                        <h2 class="modal-title fs-5"
                                            id="cancel-title-{{ $item->id }}">
                                            Batalkan makanan surplus?
                                        </h2>

                                        <button type="button"
                                                class="btn-close"
                                                data-bs-dismiss="modal"
                                                aria-label="Tutup">
                                        </button>
                                    </div>

                                    <div class="modal-body">
                                        <p class="mb-1">
                                            Anda akan membatalkan
                                            <strong>{{ $item->name }}</strong>.
                                        </p>

                                        <p class="text-secondary mb-0">
                                            Makanan ini tidak akan dapat
                                            diklaim atau dipesan lagi.
                                        </p>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button"
                                                class="btn btn-secondary"
                                                data-bs-dismiss="modal">
                                            Kembali
                                        </button>

                                        <form method="POST"
                                              action="{{ route('food-listings.cancel', $item) }}">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="btn btn-danger"
                                                    dusk="confirm-cancel-{{ $item->id }}">
                                                Ya, Batalkan
                                            </button>
                                        </form>
                                    </div>

                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach

                @if ($listings->hasPages())
                    <div class="p-3 border-top">
                        {{ $listings->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection

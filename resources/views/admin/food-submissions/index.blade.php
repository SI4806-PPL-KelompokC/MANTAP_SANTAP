
@extends('layouts.app')

@section('title', 'Validasi Pengajuan Makanan')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold">Validasi Pengajuan Makanan</h1>
        <p class="text-body-secondary mb-0">
            Periksa dan setujui atau tolak pengajuan makanan surplus dari vendor.
        </p>
    </div>

    <div class="card rounded-4 shadow-sm">
        <div class="card-body p-4">
            <div class="mb-4">
                <h2 class="h5 fw-semibold mb-1">Daftar Pengajuan</h2>
                <p class="text-body-secondary small mb-0">
                    Pengajuan makanan yang menunggu validasi admin.
                </p>
            </div>

            @forelse ($foodListings as $foodListing)
                <div class="submission-card border rounded-4 p-3 p-lg-4 mb-4">
                    <div class="row g-4">
                        <div class="col-md-8">
                            <div class="d-flex gap-3 mb-3">
                                @include('shared.food-thumbnail', ['listing' => $foodListing, 'size' => 128])
                                <div>
                                    <p class="small text-secondary mb-1">Foto pengajuan</p>
                                    <p class="small mb-0">{{ $foodListing->mechanism === 'donation' ? 'Donasi' : 'Special Discount' }}</p>
                                </div>
                            </div>
                            <h3 class="h6 fw-bold mb-1">
                                {{ $foodListing->name }}
                            </h3>

                            <div class="bg-light rounded-3 p-3 mb-3" dusk="submission-vendor-{{ $foodListing->id }}">
                                <h4 class="h6 fw-semibold">Informasi Vendor</h4>
                                <dl class="row small mb-0">
                                    <dt class="col-sm-4">Nama akun</dt><dd class="col-sm-8 text-break">{{ $foodListing->user?->name ?? 'Tidak tersedia' }}</dd>
                                    <dt class="col-sm-4">Email</dt><dd class="col-sm-8 text-break">{{ $foodListing->user?->email ?? 'Belum diisi' }}</dd>
                                    <dt class="col-sm-4">Telepon</dt><dd class="col-sm-8 text-break">{{ $foodListing->user?->phone_number ?: 'Belum diisi' }}</dd>
                                    <dt class="col-sm-4">Nama usaha</dt><dd class="col-sm-8 text-break">{{ $foodListing->user?->vendorProfile?->vendor_name ?: 'Belum diisi' }}</dd>
                                    <dt class="col-sm-4">Alamat usaha</dt><dd class="col-sm-8 text-break">{{ $foodListing->user?->vendorProfile?->vendor_address ?: 'Belum diisi' }}</dd>
                                </dl>
                                <p class="small text-secondary mt-2 mb-0">Data usaha berasal dari profil Vendor dan bukan bukti verifikasi legalitas usaha.</p>
                            </div>

                            <p class="mb-1">
                                <strong>Kategori:</strong> {{ $foodListing->category }}
                            </p>

                            <p class="mb-1">
                                <strong>Jumlah:</strong> {{ $foodListing->initial_quantity }}
                            </p>

                            <p class="mb-1">
                                <strong>Mekanisme:</strong>
                                {{ $foodListing->mechanism === 'donation' ? 'Donasi' : 'Diskon Spesial' }}
                            </p>

                            <p class="mb-1">
                                <strong>Lokasi Pickup:</strong> {{ $foodListing->pickup_location }}
                            </p>

                            <p class="mb-1">
                                <strong>Waktu Pickup:</strong>
                                {{ $foodListing->pickup_time_start }} - {{ $foodListing->pickup_time_end }}
                            </p>

                            <p class="mb-1">
                                <strong>Expired:</strong>
                                {{ $foodListing->expiry_date->format('d-m-Y') }}
                            </p>

                            <p class="mb-0">
                                <strong>Deskripsi:</strong> {{ $foodListing->description }}
                            </p>
                        </div>

                        <div class="col-md-4 d-flex flex-column gap-3">
                            <span class="badge bg-warning-subtle text-warning-emphasis align-self-md-end">
                                Menunggu Validasi
                            </span>

                            <form
                                action="{{ route('admin.food-submissions.approve', $foodListing) }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menyetujui pengajuan makanan ini?')"
                            >
                                @csrf

                                <button type="submit" class="btn btn-success btn-sm w-100">
                                    Setujui
                                </button>
                            </form>

                            <form
                                action="{{ route('admin.food-submissions.reject', $foodListing) }}"
                                method="POST"
                                id="reject-form-{{ $foodListing->id }}"
                                data-rejection-form
                                data-confirm-modal="reject-modal-{{ $foodListing->id }}"
                            >
                                @csrf

                                <label for="revision_notes_{{ $foodListing->id }}" class="form-label fw-semibold">
                                    Catatan Revisi
                                </label>

                                <textarea
                                    name="revision_notes"
                                    id="revision_notes_{{ $foodListing->id }}"
                                    class="form-control form-control-sm"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Tuliskan alasan penolakan dan data yang perlu diperbaiki..."
                                    required
                                >{{ old('revision_notes') }}</textarea>

                                <button type="submit" class="btn btn-danger btn-sm w-100 mt-2" dusk="review-rejection-{{ $foodListing->id }}">
                                    Tolak Pengajuan
                                </button>
                            </form>
                            <div class="modal" id="reject-modal-{{ $foodListing->id }}" tabindex="-1" aria-labelledby="reject-title-{{ $foodListing->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h2 class="modal-title fs-5" id="reject-title-{{ $foodListing->id }}">Konfirmasi penolakan</h2>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Tolak pengajuan <strong>{{ $foodListing->name }}</strong>?</p>
                                            <h3 class="h6">Catatan revisi</h3>
                                            <p class="text-break mb-0" style="white-space: pre-wrap;" data-rejection-notes-preview dusk="rejection-preview-{{ $foodListing->id }}"></p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" dusk="cancel-rejection-{{ $foodListing->id }}">Kembali</button>
                                            <button type="button" class="btn btn-danger" data-confirm-rejection data-form-id="reject-form-{{ $foodListing->id }}" dusk="confirm-rejection-{{ $foodListing->id }}">Konfirmasi Penolakan</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <h3 class="h6 fw-semibold">Belum ada data pengajuan</h3>
                    <p class="text-body-secondary mb-0">
                        Belum ada pengajuan makanan yang menunggu validasi.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
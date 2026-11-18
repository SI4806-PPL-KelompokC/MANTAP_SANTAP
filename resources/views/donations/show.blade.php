@extends('layouts.app')
@section('title', 'Klaim Donasi: ' . $foodListing->name)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('donations.index') }}">Donasi Makanan</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $foodListing->name }}</li>
            </ol>
        </nav>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="row g-0">
                @if($foodListing->photo)
                    <div class="col-md-5">
                        <img data-food-image loading="lazy" src="{{ asset('storage/' . $foodListing->photo) }}" class="img-fluid h-100 w-100 object-fit-cover" alt="{{ $foodListing->name }}" style="min-height: 250px;">
                    </div>
                @endif
                <div class="{{ $foodListing->photo ? 'col-md-7' : 'col-12' }}">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-success-subtle text-success-emphasis fw-semibold">Donasi Gratis</span>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $foodListing->category }}</span>
                        </div>

                        <h1 class="h3 fw-bold mb-2">{{ $foodListing->name }}</h1>
                        <p class="text-secondary mb-3">Disediakan oleh: <strong>{{ $foodListing->user->name ?? 'Vendor' }}</strong></p>

                        <p class="mb-4 text-secondary">{{ $foodListing->description }}</p>

                        <div class="pickup-summary p-3 rounded-3 mb-4">
                            <div class="row g-2 small">
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Sisa Porsi Tersedia:</span>
                                    <strong class="fs-6 text-primary" dusk="available-stock">{{ $foodListing->available_quantity }} Porsi</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary d-block">Batas Kelayakan:</span>
                                    <strong class="fs-6 text-dark">{{ \Carbon\Carbon::parse($foodListing->expiry_date)->translatedFormat('d F Y') }}</strong>
                                </div>
                                <div class="col-sm-6 mt-2">
                                    <span class="text-secondary d-block">Jadwal Pengambilan:</span>
                                    <strong class="text-dark">{{ substr($foodListing->pickup_time_start, 0, 5) }} - {{ substr($foodListing->pickup_time_end, 0, 5) }}</strong>
                                </div>
                                <div class="col-sm-6 mt-2">
                                    <span class="text-secondary d-block">Lokasi Pengambilan:</span>
                                    <strong class="text-dark">{{ $foodListing->pickup_location }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="border-top pt-4">
                            @if(!empty($existingClaim))
                                <div class="alert alert-warning border-warning-subtle p-3 rounded-3 mb-4" role="alert" dusk="active-claim-alert">
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="fs-4">⚠️</span>
                                        <div>
                                            <h3 class="h6 fw-bold mb-1">Anda Sudah Memiliki Klaim Aktif</h3>
                                            <p class="small text-secondary mb-3">
                                                Anda telah mengklaim <strong>{{ $existingClaim->quantity }} porsi</strong> dari donasi ini yang saat ini sedang menunggu pengambilan. Untuk menghindari penumpukan tiket dan konflik di lokasi vendor, sistem tidak mengizinkan klaim ganda.
                                            </p>
                                            <a href="{{ route('donation-claims.show', $existingClaim) }}" class="btn btn-sm btn-primary" dusk="view-existing-claim-btn">
                                                Lihat Tanda Bukti Klaim Anda (#CLAIM-{{ str_pad($existingClaim->id, 5, '0', STR_PAD_LEFT) }})
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('donations.index') }}" class="btn btn-outline-secondary px-4">← Kembali ke Daftar Donasi</a>
                                </div>
                            @else
                                <h2 class="h5 fw-bold mb-3">Formulir Klaim Donasi</h2>
                                <form method="POST" action="{{ route('donation-claims.store', $foodListing) }}" novalidate>
                                    @csrf

                                    <div class="mb-3">
                                        <label for="quantity" class="form-label fw-semibold">Jumlah Porsi yang Diklaim <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" 
                                                   class="form-control @error('quantity') is-invalid @enderror" 
                                                   id="quantity" 
                                                   name="quantity" 
                                                   value="{{ old('quantity', 1) }}" 
                                                   min="1" 
                                                   max="{{ $foodListing->available_quantity }}" 
                                                   dusk="input-quantity"
                                                   required>
                                            <span class="input-group-text">porsi</span>
                                            @error('quantity')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-text">Maksimal porsi yang dapat diklaim saat ini: {{ $foodListing->available_quantity }} porsi.</div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="pickup_notes" class="form-label fw-semibold">Catatan Pengambilan (Opsional)</label>
                                        <textarea class="form-control @error('pickup_notes') is-invalid @enderror" 
                                                  id="pickup_notes" 
                                                  name="pickup_notes" 
                                                  rows="2" 
                                                  placeholder="Contoh: Estimasi tiba pukul 17:30, membawa kontainer makanan sendiri"
                                                  dusk="input-notes">{{ old('pickup_notes') }}</textarea>
                                    @error('pickup_notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    </div>

                                    <div class="d-flex gap-2">
                                        <a href="{{ route('donations.index') }}" class="btn btn-outline-secondary px-4">Batal</a>
                                        <button type="submit" class="btn btn-primary px-4" dusk="submit-claim">
                                            Konfirmasi Klaim Donasi
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


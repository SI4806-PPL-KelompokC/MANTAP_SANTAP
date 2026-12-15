@extends('layouts.app')
@section('title', 'Perbaiki & Ajukan Ulang Makanan Surplus')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="mb-3">
            <a href="{{ route('food-listings.index') }}" class="btn btn-secondary" dusk="back-to-food-listings">
                &larr; Kembali ke Makanan Saya
            </a>
        </div>

        @if (filled($listing->revision_notes) || $histories->isNotEmpty())
            <div class="card rounded-4 shadow-sm border-0 mb-4" dusk="revision-history-card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-danger mb-2">Catatan Penolakan &amp; Riwayat Keputusan</h2>
                    @if (filled($listing->revision_notes))
                        <div class="alert alert-danger mb-3" role="status" dusk="latest-rejection-note">
                            <p class="fw-semibold mb-1">Catatan penolakan terakhir dari Admin:</p>
                            <p class="mb-0 text-break" style="white-space: pre-wrap;">{{ $listing->revision_notes }}</p>
                        </div>
                    @endif

                    @if ($histories->isNotEmpty())
                        <div class="list-group list-group-flush" dusk="decision-history-list">
                            @foreach ($histories as $history)
                                @php
                                    $actionLabel = \App\Models\FoodListingDecisionHistory::ACTION_LABELS[$history->action] ?? ucfirst($history->action);
                                    $badgeClass = match ($history->action) {
                                        'approved' => 'bg-success-subtle text-success-emphasis',
                                        'rejected' => 'bg-danger-subtle text-danger-emphasis',
                                        default => 'bg-warning-subtle text-warning-emphasis',
                                    };
                                @endphp
                                <div class="list-group-item px-0 py-3" dusk="decision-history-item-{{ $history->id }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <span class="badge {{ $badgeClass }}">{{ $actionLabel }}</span>
                                        <span class="small text-secondary">{{ $history->created_at?->format('d/m/Y H:i') }} WIB</span>
                                    </div>
                                    @if (filled($history->notes))
                                        <p class="mb-1 text-break" style="white-space: pre-wrap;">{{ $history->notes }}</p>
                                    @endif
                                    <p class="small text-secondary mb-0">
                                        Status validasi: {{ $history->approval_status_from ?? '—' }} &rarr; {{ $history->approval_status_to }}
                                        @if ($history->actor)
                                            · Oleh: {{ $history->actor->name }}
                                        @endif
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="card rounded-4 shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center mb-4">
                    <div>
                        <p class="page-eyebrow mb-2">Pengajuan ulang makanan (PBI-13)</p>
                        <h1 class="h3 fw-bold mb-1" dusk="revise-heading">Perbaiki &amp; Ajukan Ulang Makanan Surplus</h1>
                        <p class="text-secondary mb-0">
                            Perbaiki data sesuai catatan Admin lalu ajukan ulang menggunakan pengajuan yang sama. Mekanisme pemanfaatan tidak dapat diubah.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('food-listings.resubmit', $listing) }}" enctype="multipart/form-data" novalidate dusk="revise-food-form">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama Makanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $listing->name) }}" placeholder="Contoh: Nasi Kotak Ayam Bakar" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Deskripsi Makanan <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" placeholder="Jelaskan kondisi makanan, isi menu, atau catatan khusus" required>{{ old('description', $listing->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" required>
                                <option value="" disabled>Pilih Kategori</option>
                                <option value="Makanan Berat" {{ old('category', $listing->category) == 'Makanan Berat' ? 'selected' : '' }}>Makanan Berat</option>
                                <option value="Roti & Kue" {{ old('category', $listing->category) == 'Roti & Kue' ? 'selected' : '' }}>Roti &amp; Kue</option>
                                <option value="Kudapan / Snack" {{ old('category', $listing->category) == 'Kudapan / Snack' ? 'selected' : '' }}>Kudapan / Snack</option>
                                <option value="Minuman" {{ old('category', $listing->category) == 'Minuman' ? 'selected' : '' }}>Minuman</option>
                                <option value="Bahan Segar" {{ old('category', $listing->category) == 'Bahan Segar' ? 'selected' : '' }}>Bahan Segar</option>
                                <option value="Lainnya" {{ old('category', $listing->category) == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="initial_quantity" class="form-label fw-semibold">Jumlah Porsi <span class="text-danger">*</span></label>
                            <input type="number" class="form-control @error('initial_quantity') is-invalid @enderror" id="initial_quantity" name="initial_quantity" value="{{ old('initial_quantity', $listing->initial_quantity) }}" min="1" placeholder="Porsi / item" required>
                            @error('initial_quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="pickup_location" class="form-label fw-semibold">Lokasi Pengambilan <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('pickup_location') is-invalid @enderror" id="pickup_location" name="pickup_location" rows="2" placeholder="Alamat lengkap titik temu/toko" required>{{ old('pickup_location', $listing->pickup_location) }}</textarea>
                        @error('pickup_location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="pickup_time_start" class="form-label fw-semibold">Waktu Mulai Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_start') is-invalid @enderror" id="pickup_time_start" name="pickup_time_start" value="{{ old('pickup_time_start', substr($listing->pickup_time_start, 0, 5)) }}" required>
                            @error('pickup_time_start')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="pickup_time_end" class="form-label fw-semibold">Batas Waktu Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_end') is-invalid @enderror" id="pickup_time_end" name="pickup_time_end" value="{{ old('pickup_time_end', substr($listing->pickup_time_end, 0, 5)) }}" required>
                            @error('pickup_time_end')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="expiry_date" class="form-label fw-semibold">Batas Kelayakan <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('expiry_date') is-invalid @enderror" id="expiry_date" name="expiry_date" value="{{ old('expiry_date', $listing->expiry_date->format('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
                            @error('expiry_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold d-block">Mekanisme Pemanfaatan</label>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis fs-6" dusk="revise-mechanism-locked">{{ $listing->mechanism === 'donation' ? 'Donasi Gratis' : 'Special Discount (Jual Murah)' }}</span>
                    </div>

                    @if($listing->mechanism === 'special_discount')
                        <div class="card bg-light border-0 p-3 mb-4 rounded-3">
                            <h6 class="fw-bold mb-3 text-primary">Pengaturan Special Discount</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="price" class="form-label fw-semibold">Harga Jual (Rp) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror" id="price" name="price" value="{{ old('price', $listing->price) }}" required>
                                    @error('price')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="discount_percentage" class="form-label fw-semibold">Persentase Diskon (%)</label>
                                    <input type="number" class="form-control @error('discount_percentage') is-invalid @enderror" id="discount_percentage" name="discount_percentage" value="{{ old('discount_percentage', $listing->discount_percentage) }}" min="1" max="100" placeholder="Opsional">
                                    @error('discount_percentage')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="mb-4">
                        <label for="photo" class="form-label fw-semibold">Foto Makanan</label>
                        @if($listing->photo)
                            <div class="mb-2"><img src="{{ asset('storage/' . $listing->photo) }}" alt="{{ $listing->name }}" class="rounded-3 object-fit-cover" width="96" height="96"></div>
                        @endif
                        <input type="file" class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" accept="image/jpeg,image/png,image/jpg,image/webp">
                        <div class="form-text">Kosongkan jika tidak ingin mengganti foto. Format: JPG, PNG, WEBP. Maksimal 2MB.</div>
                        @error('photo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="resubmission_notes" class="form-label fw-semibold">Catatan Perbaikan untuk Admin (Opsional)</label>
                        <textarea class="form-control @error('resubmission_notes') is-invalid @enderror" id="resubmission_notes" name="resubmission_notes" rows="2" maxlength="1000" placeholder="Jelaskan singkat bagian yang telah Anda perbaiki...">{{ old('resubmission_notes') }}</textarea>
                        @error('resubmission_notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ route('food-listings.index') }}" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" dusk="resubmit-button">
                            Ajukan Ulang untuk Validasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

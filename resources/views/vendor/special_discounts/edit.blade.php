@extends('layouts.app')
@section('title', 'Ubah Penawaran Special Discount')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card rounded-4 shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center mb-4">
                    <div>
                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold mb-2">Edit Penawaran</span>
                        <p class="page-eyebrow mb-2">Pengajuan makanan</p>
                    <h1 class="h3 fw-bold mb-1">Ubah Penawaran Special Discount</h1>
                        <p class="text-secondary mb-0">Perbarui harga, ketersediaan porsi, atau informasi penawaran agar tetap sesuai dengan kondisi aktual.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('vendor.special-discounts.update', $foodListing) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama Makanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $foodListing->name) }}" dusk="discount-name" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Deskripsi Makanan <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" dusk="discount-description" required>{{ old('description', $foodListing->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" dusk="discount-category" required>
                                <option value="" disabled>Pilih Kategori</option>
                                @foreach(['Makanan Berat', 'Roti & Kue', 'Kudapan / Snack', 'Minuman', 'Bahan Segar', 'Lainnya'] as $cat)
                                    <option value="{{ $cat }}" {{ old('category', $foodListing->category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="available_quantity" class="form-label fw-semibold">Ketersediaan Porsi Saat Ini <span class="text-danger">*</span></label>
                            <input type="number" class="form-control @error('available_quantity') is-invalid @enderror" id="available_quantity" name="available_quantity" value="{{ old('available_quantity', $foodListing->available_quantity) }}" min="0" dusk="discount-quantity" required>
                            @error('available_quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="card bg-primary-subtle border-0 p-3 mb-3 rounded-3">
                        <h6 class="fw-bold mb-3 text-primary-emphasis">Pengaturan Harga Khusus</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="original_price" class="form-label fw-semibold">Harga Normal Asli (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    @php
                                        $initialOrig = ($foodListing->discount_percentage && $foodListing->discount_percentage < 100)
                                            ? round((float)$foodListing->price / (1 - ((int)$foodListing->discount_percentage / 100)))
                                            : null;
                                    @endphp
                                    <input type="number" step="0.01" class="form-control @error('original_price') is-invalid @enderror" id="original_price" name="original_price" value="{{ old('original_price', $initialOrig) }}" placeholder="Contoh: 30000" dusk="discount-original-price">
                                </div>
                                @error('original_price')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="price" class="form-label fw-semibold">Harga Diskon (Rp) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" step="0.01" class="form-control @error('price') is-invalid @enderror" id="price" name="price" value="{{ old('price', $foodListing->price) }}" dusk="discount-price" required>
                                </div>
                                @error('price')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="discount_percentage" class="form-label fw-semibold">Persentase Diskon (%)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control @error('discount_percentage') is-invalid @enderror" id="discount_percentage" name="discount_percentage" value="{{ old('discount_percentage', $foodListing->discount_percentage) }}" min="1" max="100" dusk="discount-percentage">
                                    <span class="input-group-text">% OFF</span>
                                </div>
                                @error('discount_percentage')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="pickup_location" class="form-label fw-semibold">Lokasi Pengambilan <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('pickup_location') is-invalid @enderror" id="pickup_location" name="pickup_location" rows="2" dusk="discount-location" required>{{ old('pickup_location', $foodListing->pickup_location) }}</textarea>
                        @error('pickup_location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="pickup_time_start" class="form-label fw-semibold">Mulai Jam Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_start') is-invalid @enderror" id="pickup_time_start" name="pickup_time_start" value="{{ old('pickup_time_start', substr($foodListing->pickup_time_start, 0, 5)) }}" dusk="discount-time-start" required>
                            @error('pickup_time_start')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="pickup_time_end" class="form-label fw-semibold">Selesai Jam Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_end') is-invalid @enderror" id="pickup_time_end" name="pickup_time_end" value="{{ old('pickup_time_end', substr($foodListing->pickup_time_end, 0, 5)) }}" dusk="discount-time-end" required>
                            @error('pickup_time_end')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="expiry_date" class="form-label fw-semibold">Batas Tanggal Konsumsi <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('expiry_date') is-invalid @enderror" id="expiry_date" name="expiry_date" value="{{ old('expiry_date', $foodListing->expiry_date->format('Y-m-d')) }}" min="{{ date('Y-m-d') }}" dusk="discount-expiry-date" required>
                            @error('expiry_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="photo" class="form-label fw-semibold">Ganti Foto Makanan (Opsional)</label>
                        @if($foodListing->photo)
                            <div class="mb-2">
                                <img data-food-image loading="lazy" src="{{ asset('storage/' . $foodListing->photo) }}" alt="{{ $foodListing->name }}" class="rounded-3" style="max-height: 120px; object-fit: cover;">
                            </div>
                        @endif
                        <input type="file" class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" accept="image/jpeg,image/png,image/jpg,image/webp" dusk="discount-photo">
                        <div class="form-text">Biarkan kosong jika tidak ingin mengganti foto. Format: JPG, PNG, WEBP. Maks 2MB.</div>
                        @error('photo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ route('vendor.special-discounts.index') }}" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" dusk="update-discount-button">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

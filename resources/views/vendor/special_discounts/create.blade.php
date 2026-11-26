@extends('layouts.app')
@section('title', 'Buat Penawaran Special Discount')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card rounded-4 shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center mb-4">
                    <div>
                        <span class="badge bg-danger-subtle text-danger fw-semibold mb-2">Jalur Special Discount</span>
                        <p class="page-eyebrow mb-2">Pengajuan makanan</p>
                    <h1 class="h3 fw-bold mb-1">Buat Penawaran Diskon Makanan</h1>
                        <p class="text-secondary mb-0">Tawarkan makanan surplus berkualitas dengan harga terjangkau bagi masyarakat sebelum waktu operasional toko berakhir.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('vendor.special-discounts.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama Makanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Paket Roti Gandum & Croissant" dusk="discount-name" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Deskripsi Makanan <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" placeholder="Jelaskan rincian makanan, kondisi kelayakan, dan catatan bagi pembeli" dusk="discount-description" required>{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" dusk="discount-category" required>
                                <option value="" disabled {{ old('category') ? '' : 'selected' }}>Pilih Kategori</option>
                                <option value="Makanan Berat" {{ old('category') == 'Makanan Berat' ? 'selected' : '' }}>Makanan Berat</option>
                                <option value="Roti & Kue" {{ old('category') == 'Roti & Kue' ? 'selected' : '' }}>Roti & Kue</option>
                                <option value="Kudapan / Snack" {{ old('category') == 'Kudapan / Snack' ? 'selected' : '' }}>Kudapan / Snack</option>
                                <option value="Minuman" {{ old('category') == 'Minuman' ? 'selected' : '' }}>Minuman</option>
                                <option value="Bahan Segar" {{ old('category') == 'Bahan Segar' ? 'selected' : '' }}>Bahan Segar</option>
                                <option value="Lainnya" {{ old('category') == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="initial_quantity" class="form-label fw-semibold">Jumlah Porsi Tersedia <span class="text-danger">*</span></label>
                            <input type="number" class="form-control @error('initial_quantity') is-invalid @enderror" id="initial_quantity" name="initial_quantity" value="{{ old('initial_quantity') }}" min="1" placeholder="Porsi / paket" dusk="discount-quantity" required>
                            @error('initial_quantity')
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
                                    <input type="number" step="0.01" class="form-control @error('original_price') is-invalid @enderror" id="original_price" name="original_price" value="{{ old('original_price') }}" placeholder="Contoh: 30000" dusk="discount-original-price">
                                </div>
                                @error('original_price')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="price" class="form-label fw-semibold">Harga Diskon (Rp) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" step="0.01" class="form-control @error('price') is-invalid @enderror" id="price" name="price" value="{{ old('price') }}" placeholder="Contoh: 20000" dusk="discount-price" required>
                                </div>
                                @error('price')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="discount_percentage" class="form-label fw-semibold">Persentase Diskon (%)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control @error('discount_percentage') is-invalid @enderror" id="discount_percentage" name="discount_percentage" value="{{ old('discount_percentage') }}" min="1" max="100" placeholder="Opsional, contoh: 50" dusk="discount-percentage">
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
                        <textarea class="form-control @error('pickup_location') is-invalid @enderror" id="pickup_location" name="pickup_location" rows="2" placeholder="Alamat lengkap gerai/toko fisik Anda" dusk="discount-location" required>{{ old('pickup_location') }}</textarea>
                        @error('pickup_location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="pickup_time_start" class="form-label fw-semibold">Mulai Jam Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_start') is-invalid @enderror" id="pickup_time_start" name="pickup_time_start" value="{{ old('pickup_time_start', '18:00') }}" dusk="discount-time-start" required>
                            @error('pickup_time_start')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="pickup_time_end" class="form-label fw-semibold">Selesai Jam Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_end') is-invalid @enderror" id="pickup_time_end" name="pickup_time_end" value="{{ old('pickup_time_end', '21:00') }}" dusk="discount-time-end" required>
                            @error('pickup_time_end')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="expiry_date" class="form-label fw-semibold">Batas Tanggal Konsumsi <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('expiry_date') is-invalid @enderror" id="expiry_date" name="expiry_date" value="{{ old('expiry_date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" dusk="discount-expiry-date" required>
                            @error('expiry_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="photo" class="form-label fw-semibold">Foto Makanan (Opsional)</label>
                        <input type="file" class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" accept="image/jpeg,image/png,image/jpg,image/webp" dusk="discount-photo">
                        <div class="form-text">Format: JPG, PNG, atau WEBP. Maksimal 2MB.</div>
                        @error('photo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ route('vendor.special-discounts.index') }}" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" dusk="submit-discount-button">
                            Kirim Penawaran Diskon
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

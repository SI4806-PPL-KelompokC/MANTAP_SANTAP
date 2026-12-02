@extends('layouts.app')
@section('title', 'Tambah Makanan Surplus')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card rounded-4 shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex align-items-center mb-4">
                    <div>
                        <p class="page-eyebrow mb-2">Pengajuan makanan</p>
                    <h1 class="h3 fw-bold mb-1">Tambah Makanan Surplus</h1>
                        <p class="text-secondary mb-0">Daftarkan makanan surplus Anda agar dapat disalurkan melalui donasi atau diskon spesial.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('food-listings.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama Makanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Nasi Kotak Ayam Bakar" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Deskripsi Makanan <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" placeholder="Jelaskan kondisi makanan, isi menu, atau catatan khusus" required>{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select @error('category') is-invalid @enderror" id="category" name="category" required>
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
                            <label for="initial_quantity" class="form-label fw-semibold">Jumlah Porsi Awal <span class="text-danger">*</span></label>
                            <input type="number" class="form-control @error('initial_quantity') is-invalid @enderror" id="initial_quantity" name="initial_quantity" value="{{ old('initial_quantity') }}" min="1" placeholder="Porsi / item" required>
                            @error('initial_quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="pickup_location" class="form-label fw-semibold">Lokasi Pengambilan <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('pickup_location') is-invalid @enderror" id="pickup_location" name="pickup_location" rows="2" placeholder="Alamat lengkap titik temu/toko" required>{{ old('pickup_location') }}</textarea>
                        @error('pickup_location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="pickup_time_start" class="form-label fw-semibold">Waktu Mulai Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_start') is-invalid @enderror" id="pickup_time_start" name="pickup_time_start" value="{{ old('pickup_time_start') }}" required>
                            @error('pickup_time_start')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="pickup_time_end" class="form-label fw-semibold">Batas Waktu Ambil <span class="text-danger">*</span></label>
                            <input type="time" class="form-control @error('pickup_time_end') is-invalid @enderror" id="pickup_time_end" name="pickup_time_end" value="{{ old('pickup_time_end') }}" required>
                            @error('pickup_time_end')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="expiry_date" class="form-label fw-semibold">Batas Kelayakan <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('expiry_date') is-invalid @enderror" id="expiry_date" name="expiry_date" value="{{ old('expiry_date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
                            @error('expiry_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold d-block">Mekanisme Pemanfaatan <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="card h-100 border p-3 rounded-3 cursor-pointer" for="mech_donation" id="card_mech_donation">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="radio" name="mechanism" id="mech_donation" value="donation" {{ old('mechanism', 'donation') === 'donation' ? 'checked' : '' }} onchange="toggleMechanismFields()">
                                        <span class="form-check-label fw-semibold d-block">Donasi Gratis</span>
                                        <small class="text-secondary d-block mt-1">Makanan disalurkan gratis kepada masyarakat melalui relawan.</small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="card h-100 border p-3 rounded-3 cursor-pointer" for="mech_discount" id="card_mech_discount">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="radio" name="mechanism" id="mech_discount" value="special_discount" {{ old('mechanism') === 'special_discount' ? 'checked' : '' }} onchange="toggleMechanismFields()">
                                        <span class="form-check-label fw-semibold d-block">Special Discount (Jual Murah)</span>
                                        <small class="text-secondary d-block mt-1">Makanan ditawarkan dengan harga khusus kepada customer.</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                        @error('mechanism')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div id="special_discount_section" class="card bg-light border-0 p-3 mb-4 rounded-3" style="display: {{ old('mechanism') === 'special_discount' ? 'block' : 'none' }};">
                        <h6 class="fw-bold mb-3 text-primary">Pengaturan Special Discount</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="price" class="form-label fw-semibold">Harga Jual (Rp) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control @error('price') is-invalid @enderror" id="price" name="price" value="{{ old('price') }}" placeholder="Contoh: 15000">
                                @error('price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="discount_percentage" class="form-label fw-semibold">Persentase Diskon (%)</label>
                                <input type="number" class="form-control @error('discount_percentage') is-invalid @enderror" id="discount_percentage" name="discount_percentage" value="{{ old('discount_percentage') }}" min="1" max="100" placeholder="Opsional, misal: 50">
                                @error('discount_percentage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="photo" class="form-label fw-semibold">Foto Makanan</label>
                        <input type="file" class="form-control @error('photo') is-invalid @enderror" id="photo" name="photo" accept="image/jpeg,image/png,image/jpg,image/webp" onchange="previewPhoto(event)">
                        <div class="form-text">Format: JPG, PNG, WEBP. Maksimal 2MB.</div>
                        <div id="photo_preview_wrapper" class="mt-2 d-none">
                            <img id="photo_preview" src="#" alt="Preview Foto Makanan" class="img-thumbnail rounded-3" style="max-height: 180px; object-fit: cover;">
                        </div>
                        @error('photo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" id="submit-button">Simpan Makanan Surplus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleMechanismFields() {
    const isDiscount = document.getElementById('mech_discount').checked;
    const discountSection = document.getElementById('special_discount_section');
    const priceInput = document.getElementById('price');
    const discountInput = document.getElementById('discount_percentage');
    const cardDonation = document.getElementById('card_mech_donation');
    const cardDiscount = document.getElementById('card_mech_discount');

    discountSection.style.display = isDiscount ? 'block' : 'none';
    priceInput.disabled = !isDiscount;
    priceInput.required = isDiscount;
    discountInput.disabled = !isDiscount;

    cardDonation.classList.toggle('border-primary', !isDiscount);
    cardDonation.classList.toggle('bg-light', !isDiscount);
    cardDiscount.classList.toggle('border-primary', isDiscount);
    cardDiscount.classList.toggle('bg-light', isDiscount);
}

function previewPhoto(event) {
    const file = event.target.files[0];
    const wrapper = document.getElementById('photo_preview_wrapper');
    const preview = document.getElementById('photo_preview');

    if (!file) {
        wrapper.classList.add('d-none');
        return;
    }

    const reader = new FileReader();
    reader.onload = function (e) {
        preview.src = e.target.result;
        wrapper.classList.remove('d-none');
    };
    reader.readAsDataURL(file);
}

document.addEventListener('DOMContentLoaded', toggleMechanismFields);
</script>
@endsection
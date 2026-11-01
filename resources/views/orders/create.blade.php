@extends('layouts.app')
@section('title', 'Pesan Makanan Special Discount')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card rounded-4 shadow-sm border-0 mb-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
                    <div>
                        <span class="badge bg-success-subtle text-success-emphasis mb-2">Special Discount</span>
                        <h1 class="h3 fw-bold mb-1" dusk="order-create-heading">Pesan Makanan Special Discount</h1>
                        <p class="text-secondary mb-0">Pilih jumlah porsi makanan yang ingin Anda pesan sesuai stok yang tersedia.</p>
                    </div>
                </div>

                <div class="card bg-light border-0 rounded-3 p-3 mb-4" dusk="food-listing-summary">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-8">
                            <h2 class="h5 fw-bold mb-1" dusk="food-name">{{ $foodListing->name }}</h2>
                            <p class="text-secondary small mb-2">
                                Mitra Vendor: <strong>{{ $foodListing->user->name ?? 'Vendor SANTAP' }}</strong>
                                &bull; Kategori: {{ $foodListing->category }}
                            </p>
                            <p class="mb-2">{{ $foodListing->description }}</p>
                            <div class="small text-secondary">
                                <div><strong>Lokasi Pengambilan:</strong> {{ $foodListing->pickup_location }}</div>
                                <div>
                                    <strong>Waktu Pengambilan:</strong>
                                    {{ \Illuminate\Support\Str::substr($foodListing->pickup_time_start, 0, 5) }} - {{ \Illuminate\Support\Str::substr($foodListing->pickup_time_end, 0, 5) }} WIB
                                    &bull; <strong>Batas Kelayakan:</strong> {{ $foodListing->expiry_date->format('d/m/Y') }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            @if ($foodListing->discount_percentage)
                                <span class="badge bg-danger mb-1">Hemat {{ $foodListing->discount_percentage }}%</span>
                            @endif
                            <div class="fs-4 fw-bold text-primary" dusk="unit-price" data-price="{{ (float) $foodListing->price }}">
                                Rp {{ number_format((float) $foodListing->price, 0, ',', '.') }}
                            </div>
                            <div class="small text-secondary">per porsi</div>
                            <div class="mt-2">
                                <span class="badge {{ $foodListing->available_quantity > 0 ? 'bg-primary-subtle text-primary-emphasis' : 'bg-secondary' }}" dusk="available-stock">
                                    Stok Tersedia: {{ $foodListing->available_quantity }} porsi
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('orders.store', $foodListing) }}" novalidate dusk="order-form">
                    @csrf
                    <input type="hidden" name="food_listing_id" value="{{ $foodListing->id }}">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="quantity" class="form-label fw-semibold">Jumlah Pesanan (Porsi) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control @error('quantity') is-invalid @enderror"
                                id="quantity"
                                name="quantity"
                                dusk="quantity-input"
                                value="{{ old('quantity', 1) }}"
                                min="1"
                                max="{{ max(1, $foodListing->available_quantity) }}"
                                oninput="updateEstimatedTotal()"
                                required
                            >
                            <div class="form-text">Maksimal {{ $foodListing->available_quantity }} porsi sesuai ketersediaan stok.</div>
                            @error('quantity')
                                <div class="invalid-feedback" dusk="quantity-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="pickup_method" class="form-label fw-semibold">Metode Penerimaan</label>
                            <select class="form-select @error('pickup_method') is-invalid @enderror" id="pickup_method" name="pickup_method" dusk="pickup-method-select">
                                <option value="pickup" {{ old('pickup_method', 'pickup') === 'pickup' ? 'selected' : '' }}>Ambil Langsung di Lokasi (Self-Pickup)</option>
                                <option value="delivery" {{ old('pickup_method') === 'delivery' ? 'selected' : '' }}>Pengantaran oleh Vendor</option>
                            </select>
                            @error('pickup_method')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold">Catatan Pesanan (Opsional)</label>
                        <textarea
                            class="form-control @error('notes') is-invalid @enderror"
                            id="notes"
                            name="notes"
                            dusk="notes-input"
                            rows="2"
                            placeholder="Tambahkan catatan untuk vendor bila diperlukan"
                        >{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="card border rounded-3 p-3 mb-4 bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-secondary">Estimasi Total Harga</span>
                            <span class="fs-4 fw-bold text-primary" id="estimated-total" dusk="estimated-total">
                                Rp {{ number_format((float) $foodListing->price * (int) old('quantity', 1), 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">Batal</a>
                        <button
                            type="submit"
                            class="btn btn-primary px-4 fw-semibold"
                            id="submit-order-button"
                            dusk="submit-order-button"
                            @if ($foodListing->available_quantity < 1) disabled @endif
                        >
                            Buat Pesanan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function updateEstimatedTotal() {
    const priceEl = document.querySelector('[data-price]');
    const quantityInput = document.getElementById('quantity');
    const totalEl = document.getElementById('estimated-total');

    if (!priceEl || !quantityInput || !totalEl) return;

    const unitPrice = parseFloat(priceEl.getAttribute('data-price')) || 0;
    const quantity = Math.max(1, parseInt(quantityInput.value, 10) || 1);
    const total = Math.round(unitPrice * quantity);

    totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
}
</script>
@endsection


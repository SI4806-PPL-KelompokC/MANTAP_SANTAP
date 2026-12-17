
@extends('layouts.app')
@section('title', 'Pesan Makanan Special Discount')

@section('content')
@php
    $unitPrice = (float) $foodListing->price;
    $discountPct = (int) ($foodListing->discount_percentage ?? 0);
    $originalUnitPrice = ($discountPct > 0 && $discountPct < 100)
        ? round($unitPrice / (1 - ($discountPct / 100)))
        : $unitPrice;
    $initialQty = max(1, (int) old('quantity', 1));
    $initialSubtotalOrig = $originalUnitPrice * $initialQty;
    $initialTotal = $unitPrice * $initialQty;
    $initialDiscountAmt = max(0, $initialSubtotalOrig - $initialTotal);
    $initialCo2 = number_format(0.8 * $initialQty, 1, '.', '');
    $startTime = \Illuminate\Support\Str::substr($foodListing->pickup_time_start, 0, 5);
    $endTime = \Illuminate\Support\Str::substr($foodListing->pickup_time_end, 0, 5);

    $offersDelivery = (bool) (
        $foodListing->user?->vendorProfile?->offers_delivery ?? false
    );
    $selectedMethod = old('pickup_method', 'pickup');
    $deliveryAddress = old('delivery_address', '');
@endphp

<div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-4">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb mb-0 small fw-medium">
            <li class="breadcrumb-item">
                <a href="{{ Route::has('orders.catalog') ? route('orders.catalog') : route('dashboard') }}" class="text-decoration-none text-secondary">
                    Katalog Makanan
                </a>
            </li>
            <li class="breadcrumb-item text-secondary">{{ $foodListing->user->name ?? 'Vendor SANTAP' }}</li>
            <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">Checkout &amp; Konfirmasi</li>
        </ol>
    </nav>
    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-success-subtle text-success-emphasis small fw-semibold shadow-sm">
        <span>&#x1F6E1;</span>
        <span>Pesan Makanan Special Discount &bull; Transaksi Terverifikasi</span>
    </div>
</div>

<form method="POST" action="{{ route('orders.store', $foodListing) }}" novalidate dusk="order-form">
    @csrf
    <input type="hidden" name="food_listing_id" value="{{ $foodListing->id }}">

    <div class="row g-4 align-items-start">
        <div class="col-lg-7 d-flex flex-column gap-4">

            <div class="card rounded-4 shadow-sm border-0" dusk="food-listing-summary">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                        <div>
                            <span class="badge bg-success-subtle text-success-emphasis text-uppercase mb-1">Special Discount</span>
                            <h1 class="h4 fw-bold mb-0" dusk="order-create-heading">Pesan Makanan Special Discount</h1>
                            <p class="text-secondary small mb-0">Detail Menu Surplus Pilihan</p>
                        </div>
                        <div class="d-inline-flex align-items-center gap-1 px-3 py-1 rounded-pill bg-light text-secondary small fw-medium">
                            <span>&#x1F3EA;</span>
                            <span>{{ $foodListing->user->name ?? 'Vendor SANTAP' }} &bull; {{ $foodListing->category }}</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-4 bg-light mb-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-sm-4">
                                <div class="position-relative rounded-3 overflow-hidden bg-white shadow-sm" style="aspect-ratio: 4/3;">
                                    @if ($foodListing->photo)
                                        <img data-food-image loading="lazy" src="{{ asset('storage/' . $foodListing->photo) }}" alt="{{ $foodListing->name }}" class="w-100 h-100" style="object-fit: cover;">
                                    @else
                                        <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-success-subtle text-success-emphasis p-3 text-center">
                                            <span class="fs-2">&#x1F950;</span>
                                            <span class="small fw-semibold mt-1">{{ $foodListing->category }}</span>
                                        </div>
                                    @endif
                                    @if ($discountPct > 0)
                                        <span class="position-absolute top-0 start-0 m-2 badge rounded-pill text-white fw-bold shadow-sm" style="background-color: var(--santap-primary-dark);">
                                            Hemat {{ $discountPct }}%
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="col-sm-8">
                                <h2 class="h5 fw-bold mb-1" dusk="food-name">{{ $foodListing->name }}</h2>
                                <p class="text-secondary small mb-2">{{ $foodListing->description }}</p>

                                <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 pt-2">
                                    <div>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <span
                                                class="fs-4 fw-bold text-primary"
                                                dusk="unit-price"
                                                data-price="{{ $unitPrice }}"
                                                data-original-price="{{ $originalUnitPrice }}"
                                                data-discount-pct="{{ $discountPct }}"
                                            >
                                                Rp {{ number_format($unitPrice, 0, ',', '.') }}
                                            </span>
                                            @if ($originalUnitPrice > $unitPrice)
                                                <span class="text-secondary text-decoration-line-through small">
                                                    Rp {{ number_format($originalUnitPrice, 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>
                                        <span class="small text-secondary">/ porsi hemat</span>
                                    </div>

                                    <div class="text-sm-end">
                                        <span class="badge {{ $foodListing->available_quantity > 0 ? 'bg-primary-subtle text-primary-emphasis' : 'bg-secondary' }} px-3 py-2 rounded-pill" dusk="available-stock">
                                            Stok Tersedia: {{ $foodListing->available_quantity }} porsi
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stepper & Input Jumlah Porsi -->
                    @if ($foodListing->isOutOfStock())
                        <div class="alert alert-secondary mb-3" role="alert" dusk="stock-exhausted-alert">
                            <strong>Stok Habis:</strong> Seluruh porsi makanan ini telah terpesan dan tidak dapat dipesan lagi saat ini.
                        </div>
                    @endif

                    <div class="row g-3 align-items-center pt-2">
                        <div class="col-md-7">
                            <label for="quantity" class="form-label fw-semibold mb-1">
                                Jumlah Pesanan (Porsi) <span class="text-danger">*</span>
                            </label>
                            <div class="form-text mt-0">
                                Pilih jumlah porsi makanan yang ingin dipesan (maksimal {{ $foodListing->available_quantity }} porsi).
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="input-group">
                                <button
                                    class="btn btn-outline-secondary fw-bold"
                                    type="button"
                                    aria-label="Kurangi porsi"
                                    onclick="adjustOrderQuantity(-1)"
                                    @disabled($foodListing->isOutOfStock())
                                >&minus;</button>
                                <input
                                    type="number"
                                    class="form-control text-center fw-bold @error('quantity') is-invalid @enderror"
                                    id="quantity"
                                    name="quantity"
                                    dusk="quantity-input"
                                    value="{{ old('quantity', 1) }}"
                                    min="1"
                                    max="{{ max(1, $foodListing->available_quantity) }}"
                                    oninput="updateEstimatedTotal()"
                                    @disabled($foodListing->isOutOfStock())
                                    required
                                >
                                <button
                                    class="btn btn-outline-secondary fw-bold"
                                    type="button"
                                    aria-label="Tambah porsi"
                                    onclick="adjustOrderQuantity(1)"
                                    @disabled($foodListing->isOutOfStock())
                                >&plus;</button>
                                @error('quantity')
                                    <div class="invalid-feedback d-block text-end" dusk="quantity-error">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-success-subtle text-dark d-flex align-items-start gap-3 mt-3">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                            <span>&#x2714;</span>
                        </div>
                        <div class="small">
                            <div class="fw-bold">Makanan surplus segar hari ini, layak konsumsi &amp; terverifikasi</div>
                            <div class="text-secondary">
                                Disimpan sesuai pedoman keamanan pangan SANTAP. Batas kelayakan konsumsi:
                                <strong>{{ $foodListing->expiry_date->format('d/m/Y') }}</strong>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card rounded-4 shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <span class="text-uppercase small fw-bold text-secondary">Logistik Pesanan</span>
                            <h2 class="h5 fw-bold mb-0">Metode Penerimaan Makanan</h2>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="pickup_method" class="form-label fw-semibold">Pilih Metode Penerimaan</label>
                        <select
                            class="form-select @error('pickup_method') is-invalid @enderror"
                            id="pickup_method"
                            name="pickup_method"
                            dusk="pickup-method-select"
                        >
                            <option value="pickup" @selected($selectedMethod === 'pickup')>
                                Ambil Langsung di Lokasi (Self-Pickup)
                            </option>

                            @if ($offersDelivery)
                                <option value="delivery" @selected($selectedMethod === 'delivery')>
                                    Delivery
                                </option>
                            @endif
                        </select>
                        @error('pickup_method')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div
                        id="delivery-address-section"
                        class="mb-3"
                        @if ($selectedMethod !== 'delivery') hidden @endif
                    >
                        <label for="delivery_address" class="form-label fw-semibold">
                            Alamat Pengiriman <span class="text-danger">*</span>
                        </label>
                        <textarea
                            class="form-control @error('delivery_address') is-invalid @enderror"
                            id="delivery_address"
                            name="delivery_address"
                            rows="3"
                            maxlength="2000"
                            placeholder="Masukkan alamat lengkap tujuan pengiriman"
                            @if ($selectedMethod === 'delivery') required @endif
                        >{{ is_string($deliveryAddress) ? $deliveryAddress : '' }}</textarea>
                        <div class="form-text">
                            Pastikan alamat lengkap dan mudah ditemukan oleh Vendor.
                            Jarak maksimal layanan delivery adalah 10 km.
                        </div>
                        @error('delivery_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <div id="card-pickup-self" class="p-3 rounded-4 border border-primary bg-success-subtle">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                                <span class="fw-bold">Ambil Langsung di Lokasi (Self-Pickup)</span>
                                <span class="badge bg-primary rounded-pill">Paling Ramah Emisi</span>
                            </div>
                            <p class="small text-secondary mb-2">
                                <strong>Lokasi Pengambilan:</strong> {{ $foodListing->pickup_location }}
                            </p>
                            <div class="p-2 px-3 rounded-3 bg-warning-subtle text-warning-emphasis small fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span>&#x23F0; Batas Penjemputan Hari Ini: {{ $startTime }} - {{ $endTime }} WIB</span>
                                <span>Tunjukkan kode pesanan di kasir</span>
                            </div>
                        </div>

                        @if ($offersDelivery)
                            <div class="p-3 rounded-4 border">
                                <div class="fw-bold mb-1">Delivery</div>
                                <p class="small text-secondary mb-0">
                                    Vendor menyediakan layanan delivery untuk pesanan ini.
                                    Ongkir akan dihitung setelah Vendor memperkirakan jarak pengiriman.
                                    Customer harus menyetujui estimasi ongkir sebelum melakukan pembayaran.
                                </p>
                            </div>
                        @else
                            <p class="small text-secondary mb-0" dusk="delivery-unavailable">
                                Delivery belum tersedia. Pesanan diambil langsung di lokasi Vendor.
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card rounded-4 shadow-sm border-0">
                <div class="card-body p-4">
                    <span class="text-uppercase small fw-bold text-secondary">Personalisasi</span>
                    <h2 class="h5 fw-bold mb-3">Catatan untuk Mitra Vendor</h2>
                    <div>
                        <label for="notes" class="form-label fw-semibold">Catatan Pesanan (Opsional)</label>
                        <textarea
                            class="form-control @error('notes') is-invalid @enderror"
                            id="notes"
                            name="notes"
                            dusk="notes-input"
                            rows="3"
                            placeholder="Contoh: Tolong pisahkan saus, atau saya ambil tepat pukul {{ $startTime }} WIB..."
                        >{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5 position-sticky" style="top: 1.5rem;">
            <div class="card rounded-4 shadow-sm border-0 mb-3">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                        <div>
                            <span class="text-uppercase small fw-bold text-secondary">Kalkulasi Transparan</span>
                            <h2 class="h5 fw-bold mb-0">Ringkasan Pesanan</h2>
                        </div>
                        <span class="badge bg-success-subtle text-success-emphasis rounded-pill px-3 py-2">&#x1F9FE; Checkout</span>
                    </div>

                    <div class="d-flex flex-column gap-2 small mb-3">
                        <div class="d-flex justify-content-between align-items-center text-secondary">
                            <span>Subtotal Harga Asli</span>
                            <span class="fw-semibold text-dark" id="price-original-subtotal">
                                Rp {{ number_format($initialSubtotalOrig, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-primary fw-semibold">
                            <span>Potongan Diskon Surplus {{ $discountPct > 0 ? "(-{$discountPct}%)" : '' }}</span>
                            <span id="price-discount">
                                -Rp {{ number_format($initialDiscountAmt, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="p-3 rounded-4 bg-light mb-3">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <div>
                                <span class="small text-uppercase fw-bold text-secondary d-block">Subtotal Makanan</span>
                                <span class="small text-secondary">Belum termasuk ongkos kirim</span>
                            </div>
                            <span class="fs-3 fw-bold text-primary" id="estimated-total" dusk="estimated-total">
                                Rp {{ number_format($initialTotal, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="mt-2 pt-2 border-top small fw-semibold text-primary d-flex align-items-center gap-1">
                            <span>&#x1F331;</span>
                            <span>
                                Penyelamatan ini memangkas <strong id="co2-diverted-metric">{{ $initialCo2 }} kg CO₂e</strong> jejak emisi!
                            </span>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-warning-subtle text-warning-emphasis small mb-4">
                        <div class="fw-bold mb-1">&#x1F4B3; Pembayaran Langsung ke Vendor</div>
                        <div>
                            Pembayaran dilakukan langsung kepada Vendor melalui QRIS atau transfer sesuai metode yang tersedia, tanpa pemrosesan dana oleh SANTAP.
                            Anda dapat memilih metode pembayaran setelah Vendor mengonfirmasi pesanan.
                            Jika memilih delivery, Vendor akan memberikan estimasi ongkir yang harus Anda setujui terlebih dahulu sebelum pesanan dikonfirmasi dan pembayaran dilakukan.
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button
                            type="submit"
                            class="btn btn-primary py-3 fw-bold rounded-3 shadow-sm"
                            id="submit-order-button"
                            dusk="submit-order-button"
                            @if ($foodListing->available_quantity < 1) disabled @endif
                        >
                            Konfirmasi Pemesanan &rarr;
                        </button>
                        <a href="{{ Route::has('orders.catalog') ? route('orders.catalog') : route('dashboard') }}" class="btn btn-secondary py-2 rounded-3">
                            Batal
                        </a>
                    </div>

                    <p class="small text-secondary text-center mt-3 mb-0">
                        Dengan mengonfirmasi, Anda berkomitmen menerima makanan surplus sesuai metode penerimaan yang dipilih.
                    </p>
                </div>
            </div>

            <div class="card rounded-4 border-0 bg-light shadow-sm">
                <div class="card-body p-3 small">
                    <div class="fw-bold mb-2 text-primary">&#x2705; Jaminan Kebaikan SANTAP</div>
                    <div class="text-secondary mb-1">&bull; <strong>Kualitas Terjaga:</strong> Makanan layak konsumsi yang telah divalidasi.</div>
                    <div class="text-secondary">&bull; <strong>Dampak SDG 2 (Zero Hunger):</strong> Mencegah pemborosan pangan bersama mitra kuliner.</div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
function adjustOrderQuantity(delta) {
    const quantityInput = document.getElementById('quantity');
    if (!quantityInput) return;

    const minVal = parseInt(quantityInput.getAttribute('min'), 10) || 1;
    const maxVal = parseInt(quantityInput.getAttribute('max'), 10) || 999;
    const currentVal = parseInt(quantityInput.value, 10) || 1;
    const nextVal = Math.max(minVal, Math.min(maxVal, currentVal + delta));

    quantityInput.value = nextVal;
    updateEstimatedTotal();
}

function updateEstimatedTotal() {
    const priceEl = document.querySelector('[data-price]');
    const quantityInput = document.getElementById('quantity');
    const totalEl = document.getElementById('estimated-total');
    const origSubtotalEl = document.getElementById('price-original-subtotal');
    const discountEl = document.getElementById('price-discount');
    const co2El = document.getElementById('co2-diverted-metric');

    if (!priceEl || !quantityInput || !totalEl) return;

    const unitPrice = parseFloat(priceEl.getAttribute('data-price')) || 0;
    const origUnitPrice = parseFloat(priceEl.getAttribute('data-original-price')) || unitPrice;
    const quantity = Math.max(1, parseInt(quantityInput.value, 10) || 1);

    const total = Math.round(unitPrice * quantity);
    const totalOriginal = Math.round(origUnitPrice * quantity);
    const totalDiscount = Math.max(0, totalOriginal - total);
    const co2Saved = (0.8 * quantity).toFixed(1);

    totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    if (origSubtotalEl) {
        origSubtotalEl.textContent = 'Rp ' + totalOriginal.toLocaleString('id-ID');
    }
    if (discountEl) {
        discountEl.textContent = '-Rp ' + totalDiscount.toLocaleString('id-ID');
    }
    if (co2El) {
        co2El.textContent = co2Saved + ' kg CO₂e';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const methodSelect = document.getElementById('pickup_method');
    const addressSection = document.getElementById('delivery-address-section');
    const addressInput = document.getElementById('delivery_address');

    if (!methodSelect || !addressSection || !addressInput) return;

    const updateDeliveryAddress = () => {
        const isDelivery = methodSelect.value === 'delivery';

        addressSection.hidden = !isDelivery;
        addressInput.required = isDelivery;
    };

    methodSelect.addEventListener('change', updateDeliveryAddress);
    updateDeliveryAddress();
});
</script>
@endsection

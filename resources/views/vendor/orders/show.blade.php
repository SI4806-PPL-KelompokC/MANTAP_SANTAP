@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->order_code)

@section('content')
@php
    $orderStatusLabels = \App\Models\Order::ORDER_STATUS_LABELS;
    $orderStatusBadgeClasses = [
        'pending' => 'bg-warning-subtle text-warning-emphasis',
        'confirmed' => 'bg-info-subtle text-info-emphasis',
        'completed' => 'bg-success-subtle text-success-emphasis',
        'cancelled' => 'bg-danger-subtle text-danger-emphasis',
    ];

    $paymentStatusLabels = \App\Models\Order::PAYMENT_STATUS_LABELS;
    $pickupMethodLabels = \App\Models\Order::PICKUP_METHOD_LABELS;
    $deliveryFeeStatusLabels = \App\Models\Order::DELIVERY_FEE_STATUS_LABELS;

    $vendorProfile = auth()->user()->vendorProfile;
    $deliveryRate = $order->delivery_rate_per_km
        ?? $vendorProfile?->delivery_rate_per_km;

    $canEstimateDelivery = $order->pickup_method === 'delivery'
        && $order->delivery_fee_status === 'pending'
        && $order->payment_status === 'unpaid'
        && $order->order_status === 'pending'
        && $vendorProfile?->offers_delivery
        && $deliveryRate;
@endphp

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="mb-3">
            <a href="{{ route('vendor.orders.index') }}" class="btn btn-secondary" dusk="back-to-vendor-orders">
                &larr; Kembali ke Pesanan Masuk
            </a>
        </div>

        <div class="card rounded-4 shadow-sm border-0">
            <div class="card-body p-4 p-md-5">

                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-4 mb-4 border-bottom">
                    <div>
                        <p class="text-secondary small text-uppercase fw-semibold mb-1">Detail Pesanan Masuk Vendor</p>
                        <h1 class="h3 fw-bold mb-1" dusk="vendor-order-code">{{ $order->order_code }}</h1>
                        <p class="text-secondary small mb-0">
                            Dibuat pada {{ $order->created_at?->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>

                    <div class="text-md-end">
                        <div class="mb-2">
                            <span class="small text-secondary me-1">Status Pesanan:</span>
                            <span class="badge {{ $orderStatusBadgeClasses[$order->order_status] ?? 'bg-secondary' }}" dusk="vendor-order-status">
                                {{ $orderStatusLabels[$order->order_status] ?? ucfirst($order->order_status) }}
                            </span>
                        </div>
                        <div>
                            <span class="small text-secondary me-1">Status Pembayaran:</span>
                            <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}" dusk="vendor-payment-status">
                                {{ $paymentStatusLabels[$order->payment_status] ?? ucfirst($order->payment_status) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <h2 class="h5 fw-bold mb-3">Rincian Makanan yang Dipesan</h2>

                    <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel rincian item pesanan">
                        <table class="table align-middle" dusk="vendor-order-items-table">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Nama Makanan</th>
                                    <th scope="col" class="text-center">Jumlah</th>
                                    <th scope="col" class="text-end">Harga Satuan</th>
                                    <th scope="col" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $item->foodListing?->name ?? 'Makanan Special Discount' }}</div>
                                            @if ($item->foodListing)
                                                <div class="small text-secondary">
                                                    Lokasi Ambil: {{ $item->foodListing->pickup_location }}
                                                    ({{ \Illuminate\Support\Str::substr($item->foodListing->pickup_time_start, 0, 5) }} - {{ \Illuminate\Support\Str::substr($item->foodListing->pickup_time_end, 0, 5) }} WIB)
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $item->quantity }} porsi</td>
                                        <td class="text-end">Rp {{ number_format((float) $item->price, 0, ',', '.') }}</td>
                                        <td class="text-end fw-semibold">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Subtotal Makanan</th>
                                    <th class="text-end text-nowrap">
                                        Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}
                                    </th>
                                </tr>

                                @if ($order->pickup_method === 'delivery')
                                    <tr>
                                        <th colspan="3" class="text-end">Ongkos Kirim</th>
                                        <th class="text-end text-nowrap">
                                            @if ($order->delivery_fee !== null)
                                                Rp {{ number_format((float) $order->delivery_fee, 0, ',', '.') }}
                                            @else
                                                Belum ditentukan
                                            @endif
                                        </th>
                                    </tr>
                                @endif

                                <tr>
                                    <th colspan="3" class="text-end">Total Tagihan</th>
                                    <th class="text-end fs-5 text-primary text-nowrap" dusk="vendor-order-total">
                                        Rp {{ number_format((float) $order->total_price + (float) ($order->delivery_fee ?? 0), 0, ',', '.') }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card bg-light border-0 rounded-3 p-3 h-100">
                            <h3 class="h6 fw-bold mb-2">Informasi Customer</h3>
                            <p class="mb-1 fw-semibold" dusk="customer-name">{{ $order->customer?->name ?? '-' }}</p>

                            @if ($order->customer?->phone_number)
                                <p class="small text-secondary mb-1">Telepon: {{ $order->customer->phone_number }}</p>
                            @endif

                            @if ($order->customer?->address)
                                <p class="small text-secondary mb-0">Alamat Profil: {{ $order->customer->address }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card bg-light border-0 rounded-3 p-3 h-100">
                            <h3 class="h6 fw-bold mb-2">Metode Penerimaan &amp; Catatan</h3>
                            <p class="mb-1" dusk="vendor-order-pickup-method">
                                <strong>Metode:</strong> {{ $pickupMethodLabels[$order->pickup_method] ?? $order->pickup_method }}
                            </p>
                            <p class="small text-secondary mb-0" dusk="vendor-order-notes">
                                <strong>Catatan:</strong> {{ $order->notes ?: 'Tidak ada catatan.' }}
                            </p>
                        </div>
                    </div>
                </div>

                @if ($order->pickup_method === 'delivery')
                    <div class="border rounded-3 p-3 p-md-4 mb-4" dusk="vendor-delivery-details">
                        <h2 class="h5 fw-bold mb-3">Informasi Pengiriman</h2>

                        <div class="mb-3">
                            <span class="fw-semibold">Alamat Pengiriman Customer:</span>
                            <p class="mb-0" dusk="delivery-address">
                                {{ $order->delivery_address ?: 'Alamat pengiriman belum tersedia.' }}
                            </p>
                        </div>

                        <div class="mb-3">
                            <span class="fw-semibold">Status Ongkir:</span>
                            <span class="badge bg-info-subtle text-info-emphasis" dusk="delivery-fee-status">
                                {{ $deliveryFeeStatusLabels[$order->delivery_fee_status] ?? 'Belum tersedia' }}
                            </span>
                        </div>

                        @if ($order->delivery_distance_km !== null)
                            <div class="row g-3">
                                <div class="col-sm-4">
                                    <p class="small text-secondary mb-1">Estimasi Jarak</p>
                                    <p class="fw-semibold mb-0">{{ number_format((float) $order->delivery_distance_km, 2, ',', '.') }} km</p>
                                </div>
                                <div class="col-sm-4">
                                    <p class="small text-secondary mb-1">Tarif per KM</p>
                                    <p class="fw-semibold mb-0">Rp {{ number_format((float) $order->delivery_rate_per_km, 0, ',', '.') }}</p>
                                </div>
                                <div class="col-sm-4">
                                    <p class="small text-secondary mb-1">Total Ongkir</p>
                                    <p class="fw-semibold text-primary mb-0">Rp {{ number_format((float) $order->delivery_fee, 0, ',', '.') }}</p>
                                </div>
                            </div>
                        @endif

                        @if ($order->delivery_fee_status === 'awaiting_approval')
                            <div class="alert alert-info mt-3 mb-0">
                                Estimasi ongkir sudah dikirim. Saat ini menunggu persetujuan customer.
                            </div>
                        @elseif ($order->delivery_fee_status === 'approved')
                            <div class="alert alert-success mt-3 mb-0">
                                Customer telah menyetujui ongkos kirim.
                            </div>
                        @elseif ($order->delivery_fee_status === 'rejected')
                            <div class="alert alert-danger mt-3 mb-0">
                                Ongkos kirim ditolak oleh customer.
                            </div>
                        @endif

                        @if ($canEstimateDelivery)
                            <hr class="my-4">

                            <h3 class="h6 fw-bold mb-2">Kirim Estimasi Ongkos Kirim</h3>
                            <p class="small text-secondary">
                                Masukkan perkiraan jarak dari lokasi usaha ke alamat customer. Maksimal jarak layanan adalah 10 km.
                            </p>

                            <div class="alert alert-light border">
                                <span class="fw-semibold">Tarif delivery usaha:</span>
                                Rp {{ number_format((float) $deliveryRate, 0, ',', '.') }}/km
                            </div>

                            <form
                                method="POST"
                                action="{{ route('vendor.orders.delivery-estimate', $order) }}"
                                id="delivery-estimate-form"
                                dusk="delivery-estimate-form">
                                @csrf
                                @method('PATCH')

                                <div class="mb-3">
                                    <label for="delivery_distance_km" class="form-label fw-semibold">
                                        Estimasi Jarak (KM)
                                    </label>

                                    <input
                                        type="number"
                                        name="delivery_distance_km"
                                        id="delivery_distance_km"
                                        class="form-control @error('delivery_distance_km') is-invalid @enderror"
                                        min="0.01"
                                        max="10"
                                        step="0.01"
                                        value="{{ old('delivery_distance_km') }}"
                                        placeholder="Contoh: 2.50"
                                        required
                                        dusk="delivery-distance-input">

                                    @error('delivery_distance_km')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    <div class="form-text">
                                        Masukkan angka maksimal 2 angka di belakang koma.
                                    </div>
                                </div>

                                <div class="alert alert-primary" id="delivery-fee-preview" aria-live="polite">
                                    Estimasi ongkir: <strong id="delivery-fee-preview-value">Rp 0</strong>
                                </div>

                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                    dusk="submit-delivery-estimate-button">
                                    Kirim Estimasi Ongkir
                                </button>
                            </form>
                        @elseif (
                            $order->delivery_fee_status === 'pending'
                            && $order->order_status === 'pending'
                        )
                            <div class="alert alert-warning mt-3 mb-0">
                                Tarif delivery belum diatur atau layanan delivery belum aktif di profil usaha. Silakan periksa pengaturan profil.
                            </div>
                        @endif
                    </div>
                @endif

                <div class="border-top pt-4" dusk="vendor-order-actions">
                    <h2 class="h5 fw-bold mb-3">Aksi Pengelolaan Pesanan</h2>

                    @if ($order->order_status === 'confirmed' && $order->payment_status !== 'paid')
                        <div class="alert alert-warning mb-3" role="status" dusk="awaiting-payment-notice">
                            Pembayaran pesanan ini belum diverifikasi. Pesanan baru dapat diselesaikan setelah pembayaran berstatus <strong>Sudah Dibayar</strong>.
                        </div>
                    @endif

                    @if ($order->payment_status === 'paid' && ! in_array($order->order_status, ['completed', 'cancelled'], true))
                        <div class="alert alert-info mb-3" role="status" dusk="paid-cancellation-notice">
                            Pembayaran sudah terverifikasi. Pembatalan melalui aplikasi tidak tersedia; apabila terdapat kendala setelah pembayaran, silakan tangani secara manual di luar aplikasi.
                        </div>
                    @endif

                    @if ($order->order_status === 'completed')
                        <div class="alert alert-success mb-0" role="status" dusk="order-completed-notice">
                            Pesanan ini telah selesai diproses. Tidak ada perubahan status lanjutan.
                        </div>
                    @elseif ($order->order_status === 'cancelled')
                        <div class="alert alert-danger mb-0" role="status" dusk="order-cancelled-notice">
                            Pesanan ini telah dibatalkan dan stok yang direservasi telah dikembalikan.
                        </div>
                    @else
                        <div class="d-flex flex-wrap gap-2">
                            @if ($order->canBeConfirmed())
                                <form method="POST" action="{{ route('vendor.orders.confirm', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-primary" dusk="confirm-order-button">
                                        Konfirmasi Pesanan
                                    </button>
                                </form>
                            @endif

                            @if ($order->canBeCompleted())
                                <form method="POST" action="{{ route('vendor.orders.complete', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-primary" dusk="complete-order-button">
                                        Selesaikan Pesanan
                                    </button>
                                </form>
                            @endif

                            @if ($order->canBeCancelledBeforePayment())
                                <button
                                    type="button"
                                    class="btn btn-outline-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#cancel-order-modal"
                                    dusk="cancel-order-button">
                                    {{ $order->order_status === 'pending' ? 'Tolak / Batalkan Pesanan' : 'Batalkan Pesanan' }}
                                </button>
                            @endif
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>

@if ($order->canBeCancelledBeforePayment())
    <div class="modal fade"
         id="cancel-order-modal"
         tabindex="-1"
         aria-labelledby="cancel-order-modal-title"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="cancel-order-modal-title">Batalkan Pesanan {{ $order->order_code }}?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">
                        Pesanan akan berstatus <strong>Dibatalkan</strong> dan jumlah porsi yang dipesan akan dikembalikan ke stok makanan terkait. Tindakan ini tidak dapat dibatalkan ulang.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kembali</button>
                    <form method="POST" action="{{ route('vendor.orders.cancel', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-danger" dusk="confirm-cancel-order-button">
                            Ya, Batalkan Pesanan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const distanceInput = document.getElementById('delivery_distance_km');
    const feePreview = document.getElementById('delivery-fee-preview-value');
    const form = document.getElementById('delivery-estimate-form');

    if (!distanceInput || !feePreview || !form) {
        return;
    }

    const rate = {{ (int) ($deliveryRate ?? 0) }};

    function updateFeePreview() {
        const distance = Number(distanceInput.value);
        const fee = distance > 0 && distance <= 10
            ? Math.round(distance * rate)
            : 0;

        feePreview.textContent = 'Rp ' + fee.toLocaleString('id-ID');
    }

    distanceInput.addEventListener('input', updateFeePreview);
    updateFeePreview();

    form.addEventListener('submit', function (event) {
        const distance = Number(distanceInput.value);
        const decimalPart = distanceInput.value.split('.')[1] || '';

        if (
            !Number.isFinite(distance)
            || distance <= 0
            || distance > 10
            || decimalPart.length > 2
        ) {
            event.preventDefault();
            distanceInput.setCustomValidity(
                'Jarak harus lebih dari 0 km, maksimal 10 km, dan paling banyak 2 angka desimal.'
            );
            distanceInput.reportValidity();
            return;
        }

        distanceInput.setCustomValidity('');
    });

    distanceInput.addEventListener('input', function () {
        distanceInput.setCustomValidity('');
    });
});
</script>
@endsection

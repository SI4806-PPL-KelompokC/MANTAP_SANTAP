@php
    $statusInfo = \App\Models\DonationClaim::statusMeta($claim->status);
    $foodName = $claim->food_name_snapshot ?: ($claim->foodListing?->name ?? '-');
@endphp

<div class="card border rounded-3 p-4" dusk="monitoring-claim-card-{{ $claim->id }}">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 border-bottom pb-3 mb-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <strong class="text-primary" dusk="claim-ref-{{ $claim->id }}">{{ $claim->referenceCode() }}</strong>
                <span class="badge bg-light text-dark border">{{ $claim->quantity }} Porsi</span>
                @if($showFoodTitle ?? false)
                    <span class="fw-semibold text-dark">{{ $foodName }}</span>
                @endif
            </div>
            <div class="small text-secondary mt-1">
                Relawan: <strong class="text-dark" dusk="claim-relawan-{{ $claim->id }}">{{ $claim->user?->name ?? 'Relawan' }}</strong>
                @if(!empty($claim->user?->phone_number))
                    · Telp: {{ $claim->user->phone_number }}
                @endif
            </div>
        </div>

        <span class="badge border px-3 py-2 align-self-start align-self-md-center {{ $statusInfo['class'] }}" dusk="monitoring-claim-status-{{ $claim->id }}">
            {{ $statusInfo['label'] }}
        </span>
    </div>

    <div class="row g-3 small mb-3">
        <div class="col-md-4">
            <span class="text-secondary d-block">Diklaim:</span>
            <strong class="text-dark">{{ $claim->claimed_at ? \Carbon\Carbon::parse($claim->claimed_at)->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</strong>
        </div>
        <div class="col-md-4">
            <span class="text-secondary d-block">Diambil dari Vendor:</span>
            <strong class="text-dark">{{ $claim->picked_up_at ? \Carbon\Carbon::parse($claim->picked_up_at)->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum diambil' }}</strong>
        </div>
        <div class="col-md-4">
            <span class="text-secondary d-block">Disalurkan:</span>
            <strong class="text-dark">{{ $claim->distributed_at ? \Carbon\Carbon::parse($claim->distributed_at)->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum disalurkan' }}</strong>
        </div>
    </div>

    @if($claim->pickup_notes)
        <div class="p-3 bg-light rounded-3 mb-3 small">
            <span class="text-secondary fw-semibold d-block">Catatan Pengambilan Relawan:</span>
            <span class="text-dark">{{ $claim->pickup_notes }}</span>
        </div>
    @endif

    @if($claim->status === 'distributed' || $claim->distribution_notes || $claim->proof_photo)
        <div class="row g-3 align-items-start border-top pt-3">
            @if($claim->proof_photo)
                <div class="col-md-4">
                    <img
                        src="{{ asset('storage/' . $claim->proof_photo) }}"
                        alt="Bukti penyaluran {{ $claim->referenceCode() }}"
                        class="img-fluid rounded-3 border object-fit-cover w-100"
                        style="max-height: 200px;"
                        dusk="monitoring-proof-photo-{{ $claim->id }}"
                        onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                    <div hidden class="bg-light border rounded-3 p-3 text-center text-secondary small">
                        Foto bukti tidak dapat dimuat.
                    </div>
                </div>
            @endif

            <div class="{{ $claim->proof_photo ? 'col-md-8' : 'col-12' }}">
                <div class="p-3 bg-light rounded-3 border-start border-primary border-3">
                    <span class="text-secondary small fw-semibold d-block">Catatan Penyaluran:</span>
                    <div class="text-dark small mt-1 text-break" style="white-space: pre-line;" dusk="monitoring-distribution-notes-{{ $claim->id }}">{{ $claim->distribution_notes ?: 'Tidak ada catatan tambahan.' }}</div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-light border text-secondary small mb-0" dusk="monitoring-no-proof-{{ $claim->id }}">
            Bukti dan catatan penyaluran belum diunggah oleh relawan.
        </div>
    @endif
</div>

@php
    $isEdit = isset($method);
    $type = $isEdit ? $method->type : old('type', 'transfer');
@endphp

<form method="POST" enctype="multipart/form-data" dusk="payment-method-form"
      action="{{ $isEdit ? route('vendor.payment-methods.update', $method) : route('vendor.payment-methods.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="mb-3">
        <span class="form-label d-block">Jenis metode</span>
        @if ($isEdit)
            <p class="mb-0 fw-semibold" dusk="payment-type-readonly">{{ $method->typeLabel() }}</p>
            <div class="form-text">Jenis metode tidak dapat diubah. Buat metode baru jika perlu.</div>
        @else
            @foreach (\App\Models\PaymentMethod::TYPE_LABELS as $value => $label)
                <div class="form-check form-check-inline">
                    <input class="form-check-input @error('type') is-invalid @enderror" type="radio" name="type"
                           id="type_{{ $value }}" value="{{ $value }}" @checked($type === $value) dusk="type-{{ $value }}">
                    <label class="form-check-label" for="type_{{ $value }}">{{ $label }}</label>
                </div>
            @endforeach
            @error('type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        @endif
    </div>

    <div class="mb-3">
        <label class="form-label" for="account_name">Nama penerima</label>
        <input class="form-control @error('account_name') is-invalid @enderror" id="account_name" name="account_name"
               value="{{ old('account_name', $method->account_name ?? '') }}" maxlength="255">
        @error('account_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div id="section-transfer" @if ($type !== 'transfer') hidden @endif>
        <div class="mb-3">
            <label class="form-label" for="bank_name">Nama bank</label>
            <input class="form-control @error('bank_name') is-invalid @enderror" id="bank_name" name="bank_name"
                   value="{{ old('bank_name', $method->bank_name ?? '') }}" maxlength="100">
            @error('bank_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="account_number">Nomor rekening</label>
            <input class="form-control @error('account_number') is-invalid @enderror" id="account_number" name="account_number"
                   inputmode="numeric" value="{{ old('account_number', $method->account_number ?? '') }}" maxlength="30">
            @error('account_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div id="section-qris" @if ($type !== 'qris') hidden @endif>
        <div class="mb-3">
            <label class="form-label" for="qris_image">Gambar QRIS</label>
            @if ($isEdit && $method->qris_image)
                <div class="mb-2">
                    <img src="{{ asset('storage/'.$method->qris_image) }}" alt="QRIS saat ini" width="140" class="rounded border"
                         onerror="this.hidden=true">
                </div>
            @endif
            <input class="form-control @error('qris_image') is-invalid @enderror" id="qris_image" name="qris_image"
                   type="file" accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPEG, PNG, atau WEBP, maksimal 2MB.@if ($isEdit) Kosongkan jika tidak ingin mengganti.@endif</div>
            @error('qris_image') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="mb-4">
        <label class="form-label" for="instructions">Instruksi pembayaran <span class="text-body-secondary">(opsional)</span></label>
        <textarea class="form-control @error('instructions') is-invalid @enderror" id="instructions" name="instructions"
                  rows="3" maxlength="1000">{{ old('instructions', $method->instructions ?? '') }}</textarea>
        @error('instructions') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit" dusk="payment-method-save">Simpan</button>
        <a class="btn btn-secondary" href="{{ route('vendor.payment-methods.index') }}">Batal</a>
    </div>
</form>

@unless ($isEdit)
    <script>
        document.querySelectorAll('input[name="type"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                document.getElementById('section-transfer').hidden = this.value !== 'transfer';
                document.getElementById('section-qris').hidden = this.value !== 'qris';
            });
        });
    </script>
@endunless

@extends('layouts.app')
@section('title', 'Ubah profil')
@section('content')
    @php
        $name = old('name', $user->name);
        $phoneNumber = old('phone_number', $user->phone_number);
        $address = old('address', $user->address);
    @endphp
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 fw-semibold mb-4">Ubah profil</h1>
            @include('profile._completeness')
            <div class="card rounded-4 shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('profile.update') }}" dusk="profile-edit-form">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label" for="name">Nama</label>
                            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                value="{{ is_string($name) ? $name : '' }}" required maxlength="255" autocomplete="name"
                                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                            @error('name')
                                <div id="name-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" id="email" type="email" value="{{ $user->email }}" readonly aria-describedby="account-fields-help">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="role">Role</label>
                            <input class="form-control" id="role" value="{{ ucfirst($user->role) }}" readonly aria-describedby="account-fields-help">
                            <div id="account-fields-help" class="form-text">Email dan role hanya dapat dilihat pada halaman ini.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="phone_number">Nomor telepon <span class="text-body-secondary">{{ $user->role === 'admin' ? '(opsional)' : '(diperlukan untuk profil lengkap)' }}</span></label>
                            <input class="form-control @error('phone_number') is-invalid @enderror" id="phone_number" name="phone_number"
                                type="tel" value="{{ is_string($phoneNumber) ? $phoneNumber : '' }}" maxlength="30" autocomplete="tel"
                                @error('phone_number') aria-invalid="true" aria-describedby="phone-error" @enderror>
                            @error('phone_number')
                                <div id="phone-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="address">Alamat <span class="text-body-secondary">(opsional)</span></label>
                            <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address"
                                rows="3" maxlength="2000" autocomplete="street-address"
                                @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ is_string($address) ? $address : '' }}</textarea>
                            @error('address')
                                <div id="address-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if ($user->role === 'vendor')
                            @php
                                $vendorName = old('vendor_name', $user->vendorProfile?->vendor_name);
                                $vendorAddress = old('vendor_address', $user->vendorProfile?->vendor_address);
                                $offersDelivery = old('offers_delivery', $user->vendorProfile?->offers_delivery ?? false);
                                $deliveryRate = old('delivery_rate_per_km', $user->vendorProfile?->delivery_rate_per_km);
                            @endphp

                            <h2 class="h5">Informasi usaha</h2>
                            <p class="text-body-secondary">Nama dan alamat usaha diperlukan untuk profil Vendor yang lengkap.</p>

                            <div class="mb-3">
                                <label class="form-label" for="vendor_name">Nama usaha</label>
                                <input class="form-control @error('vendor_name') is-invalid @enderror" id="vendor_name" name="vendor_name"
                                    value="{{ is_string($vendorName) ? $vendorName : '' }}" maxlength="255" autocomplete="organization"
                                    @error('vendor_name') aria-invalid="true" aria-describedby="vendor-name-error" @enderror>
                                @error('vendor_name')
                                    <div id="vendor-name-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="vendor_address">Alamat usaha</label>
                                <textarea class="form-control @error('vendor_address') is-invalid @enderror" id="vendor_address" name="vendor_address"
                                    rows="3" maxlength="2000" @error('vendor_address') aria-invalid="true" aria-describedby="vendor-address-error" @enderror>{{ is_string($vendorAddress) ? $vendorAddress : '' }}</textarea>
                                @error('vendor_address')
                                    <div id="vendor-address-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-3">
                                <input type="hidden" name="offers_delivery" value="0">
                                <input class="form-check-input" type="checkbox" id="offers_delivery"
                                    name="offers_delivery" value="1"
                                    @checked((bool) $offersDelivery)>
                                <label class="form-check-label" for="offers_delivery">
                                    Menyediakan layanan delivery
                                </label>
                                <div class="form-text">
                                    Aktifkan jika usaha Anda menyediakan layanan delivery.
                                </div>
                                @error('offers_delivery')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="delivery_rate_per_km">
                                    Tarif delivery per kilometer (Rp)
                                </label>
                                <input
                                    class="form-control @error('delivery_rate_per_km') is-invalid @enderror"
                                    type="number"
                                    id="delivery_rate_per_km"
                                    name="delivery_rate_per_km"
                                    value="{{ $deliveryRate }}"
                                    min="1000"
                                    max="10000"
                                    step="500"
                                    placeholder="Contoh: 3000"
                                >
                                <div class="form-text">
                                    Minimum Rp1.000/km, maksimum Rp10.000/km, kelipatan Rp500.
                                </div>
                                @error('delivery_rate_per_km')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-primary" type="submit" dusk="profile-save">Simpan perubahan</button>
                            <a class="btn btn-secondary" href="{{ route('profile.show') }}">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

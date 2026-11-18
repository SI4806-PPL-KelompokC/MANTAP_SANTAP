@extends('layouts.app')
@section('title', 'Profil saya')
@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <h1 class="h3 fw-semibold mb-0">Profil saya</h1>
                <a class="btn btn-primary" href="{{ route('profile.edit') }}" dusk="profile-edit">Ubah profil</a>
            </div>
            @include('profile._completeness')
            <div class="card rounded-4 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 mb-4">Informasi akun</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nama</dt>
                        <dd class="col-sm-8 text-break" dusk="profile-name">{{ $user->name }}</dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8 text-break" dusk="profile-email">{{ $user->email }}</dd>
                        <dt class="col-sm-4">Role</dt>
                        <dd class="col-sm-8" dusk="profile-role">
                            <span class="badge bg-primary-subtle text-primary-emphasis">{{ ucfirst($user->role) }}</span>
                        </dd>
                        <dt class="col-sm-4">Nomor telepon</dt>
                        <dd class="col-sm-8 text-break" dusk="profile-phone">{{ filled($user->phone_number) ? $user->phone_number : 'Belum diisi' }}</dd>
                        <dt class="col-sm-4">Alamat</dt>
                        <dd class="col-sm-8 text-break mb-0" dusk="profile-address">{{ filled($user->address) ? $user->address : 'Belum diisi' }}</dd>
                        @if ($user->role === 'vendor')
                            <dt class="col-sm-4 mt-3">Nama usaha</dt>
                            <dd class="col-sm-8 mt-sm-3 text-break" dusk="profile-vendor-name">{{ filled($user->vendorProfile?->vendor_name) ? $user->vendorProfile->vendor_name : 'Belum diisi' }}</dd>
                            <dt class="col-sm-4">Alamat usaha</dt>
                            <dd class="col-sm-8 text-break mb-0" dusk="profile-vendor-address">{{ filled($user->vendorProfile?->vendor_address) ? $user->vendorProfile->vendor_address : 'Belum diisi' }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection

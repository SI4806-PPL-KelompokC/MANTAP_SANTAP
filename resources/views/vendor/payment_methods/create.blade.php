@extends('layouts.app')

@section('title', 'Tambah Metode Pembayaran')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 fw-bold mb-1">Tambah Metode Pembayaran</h1>

            <p class="text-secondary mb-4">
                Pembayaran dilakukan Customer langsung kepada Anda;
                SANTAP tidak memproses dana.
            </p>

            <div class="card rounded-4 shadow-sm border-0">
                <div class="card-body p-4">
                    @include('vendor.payment_methods.form')
                </div>
            </div>
        </div>
    </div>
@endsection

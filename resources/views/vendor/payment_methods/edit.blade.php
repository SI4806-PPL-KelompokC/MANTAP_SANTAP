@extends('layouts.app')

@section('title', 'Ubah Metode Pembayaran')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 fw-bold mb-4">Ubah Metode Pembayaran</h1>

            <div class="card rounded-4 shadow-sm border-0">
                <div class="card-body p-4">
                    @include('vendor.payment_methods.form')
                </div>
            </div>
        </div>
    </div>
@endsection

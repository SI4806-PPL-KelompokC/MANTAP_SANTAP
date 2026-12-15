@extends('layouts.app')
@section('title', 'Metode Pembayaran')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">Metode Pembayaran</h1>
            <p class="text-secondary mb-0">Atur transfer rekening atau QRIS yang dapat dipilih Customer. Pembayaran dilakukan di luar SANTAP.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('vendor.payment-methods.create') }}" dusk="add-payment-method">+ Tambah Metode</a>
    </div>

    @if ($methods->isEmpty())
        <div class="card border-0 shadow-sm" dusk="payment-methods-empty">
            <div class="card-body py-5 text-center">
                <h2 class="h5">Belum ada metode pembayaran</h2>
                <p class="text-secondary mb-3">Tambahkan minimal satu metode agar Customer mengetahui cara membayar.</p>
                <a class="btn btn-primary" href="{{ route('vendor.payment-methods.create') }}">Tambah Metode</a>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Tabel metode pembayaran">
                <table class="table align-middle mb-0" dusk="payment-methods-table">
                    <thead>
                        <tr>
                            <th scope="col">Jenis</th>
                            <th scope="col">Penerima</th>
                            <th scope="col">Detail</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($methods as $method)
                            <tr dusk="payment-method-{{ $method->id }}">
                                <td>{{ $method->typeLabel() }}</td>
                                <td>{{ $method->account_name }}</td>
                                <td>
                                    @if ($method->type === 'transfer')
                                        {{ $method->bank_name }} — {{ $method->account_number }}
                                    @else
                                        <span class="text-secondary">Gambar QRIS</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $method->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}"
                                          dusk="payment-status-{{ $method->id }}">
                                        {{ $method->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('vendor.payment-methods.edit', $method) }}"
                                       dusk="edit-payment-{{ $method->id }}">Ubah</a>
                                    <form class="d-inline" method="POST" action="{{ route('vendor.payment-methods.toggle', $method) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm btn-outline-secondary" type="submit" dusk="toggle-payment-{{ $method->id }}">
                                            {{ $method->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->role === 'customer';
    }

    protected function prepareForValidation(): void
    {
        // Kompatibilitas pesanan lama: default ke pickup
        // jika metode penerimaan tidak dikirim atau bernilai null.
        if (
            ! $this->exists('pickup_method')
            || $this->input('pickup_method') === null
        ) {
            $this->merge([
                'pickup_method' => 'pickup',
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'food_listing_id' => [
                'sometimes',
                'integer',
                'exists:food_listings,id',
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'pickup_method' => [
                'required',
                'string',
                Rule::in(['pickup', 'delivery']),
            ],

            'delivery_address' => [
                Rule::requiredIf(
                    fn () => $this->input('pickup_method') === 'delivery'
                ),
                'nullable',
                'string',
                'max:2000',
            ],

            // Data ongkir hanya boleh ditentukan oleh sistem dan vendor.
            'delivery_distance_km' => ['prohibited'],
            'delivery_rate_per_km' => ['prohibited'],
            'delivery_fee' => ['prohibited'],
            'delivery_fee_status' => ['prohibited'],

            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'food_listing_id.exists' => 'Penawaran makanan tidak ditemukan.',

            'quantity.required' => 'Jumlah makanan yang dipesan wajib diisi.',
            'quantity.integer' => 'Jumlah makanan harus berupa angka bulat.',
            'quantity.min' => 'Jumlah pesanan minimal 1 porsi.',

            'pickup_method.required' => 'Metode penerimaan wajib dipilih.',
            'pickup_method.in' => 'Metode penerimaan hanya dapat berupa pickup atau delivery.',

            'delivery_address.required' => 'Alamat pengiriman wajib diisi untuk layanan delivery.',
            'delivery_address.string' => 'Alamat pengiriman harus berupa teks.',
            'delivery_address.max' => 'Alamat pengiriman maksimal 2000 karakter.',

            'delivery_distance_km.prohibited' => 'Jarak pengiriman ditentukan oleh Vendor.',
            'delivery_rate_per_km.prohibited' => 'Tarif delivery ditentukan oleh sistem.',
            'delivery_fee.prohibited' => 'Ongkos kirim dihitung oleh sistem.',
            'delivery_fee_status.prohibited' => 'Status persetujuan ongkir ditentukan oleh sistem.',

            'notes.max' => 'Catatan pesanan maksimal 500 karakter.',
        ];
    }
}

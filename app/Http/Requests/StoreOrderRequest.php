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
                'nullable',
                'string',
                Rule::in(['pickup', 'delivery']),
            ],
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
            'pickup_method.in' => 'Metode penerimaan hanya dapat berupa pickup atau delivery.',
            'notes.max' => 'Catatan pesanan maksimal 500 karakter.',
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isVendor = $this->user()?->role === 'vendor';

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:2000'],

            'vendor_name' => $isVendor
                ? ['sometimes', 'nullable', 'string', 'max:255']
                : ['prohibited'],

            'vendor_address' => $isVendor
                ? ['sometimes', 'nullable', 'string', 'max:2000']
                : ['prohibited'],

            'offers_delivery' => $isVendor
                ? ['sometimes', 'boolean']
                : ['prohibited'],

            'delivery_rate_per_km' => $isVendor
                ? [
                    Rule::requiredIf(fn () => $this->boolean('offers_delivery')),
                    'nullable',
                    'bail',
                    'integer',
                    'min:1000',
                    'max:10000',
                    function ($attribute, $value, $fail) {
                        if (
                            $value !== null
                            && is_numeric($value)
                            && (int) $value % 500 !== 0
                        ) {
                            $fail('Tarif delivery harus dalam kelipatan Rp500.');
                        }
                    },
                ]
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Nama harus berupa teks.',
            'name.max' => 'Nama maksimal 255 karakter.',

            'phone_number.string' => 'Nomor telepon harus berupa teks.',
            'phone_number.max' => 'Nomor telepon maksimal 30 karakter.',

            'address.string' => 'Alamat harus berupa teks.',
            'address.max' => 'Alamat maksimal 2000 karakter.',

            'vendor_name.string' => 'Nama usaha harus berupa teks.',
            'vendor_name.max' => 'Nama usaha maksimal 255 karakter.',
            'vendor_name.prohibited' => 'Data usaha hanya dapat diisi oleh Vendor.',

            'vendor_address.string' => 'Alamat usaha harus berupa teks.',
            'vendor_address.max' => 'Alamat usaha maksimal 2000 karakter.',
            'vendor_address.prohibited' => 'Data usaha hanya dapat diisi oleh Vendor.',

            'offers_delivery.boolean' => 'Pilihan layanan delivery tidak valid.',
            'offers_delivery.prohibited' => 'Pengaturan delivery hanya dapat diubah oleh Vendor.',

            'delivery_rate_per_km.required' => 'Tarif delivery wajib diisi jika layanan delivery aktif.',
            'delivery_rate_per_km.integer' => 'Tarif delivery harus berupa angka bulat.',
            'delivery_rate_per_km.min' => 'Tarif minimum delivery adalah Rp1.000/km.',
            'delivery_rate_per_km.max' => 'Tarif maksimum delivery adalah Rp10.000/km.',
            'delivery_rate_per_km.prohibited' => 'Tarif delivery hanya dapat diatur oleh Vendor.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSpecialDiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'vendor';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'string', 'max:100'],
            'available_quantity' => ['required', 'integer', 'min:0'],
            'pickup_location' => ['required', 'string', 'max:500'],
            'pickup_time_start' => ['required', 'date_format:H:i'],
            'pickup_time_end' => ['required', 'date_format:H:i', 'after:pickup_time_start'],
            'expiry_date' => ['required', 'date', 'after_or_equal:today'],
            'price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'min:0'],
            'discount_percentage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('original_price') && is_numeric($this->input('original_price')) && is_numeric($this->input('price'))) {
                $price = (float) $this->input('price');
                $origPrice = (float) $this->input('original_price');

                if ($price > $origPrice) {
                    $validator->errors()->add('price', 'Harga diskon tidak boleh lebih besar dari harga asli.');
                } elseif ($price == $origPrice) {
                    $validator->errors()->add('price', 'Harga diskon harus lebih rendah dari harga asli (tidak boleh sama).');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama makanan wajib diisi.',
            'description.required' => 'Deskripsi makanan wajib diisi.',
            'category.required' => 'Kategori makanan wajib diisi.',
            'available_quantity.required' => 'Jumlah ketersediaan porsi wajib diisi.',
            'available_quantity.min' => 'Jumlah ketersediaan porsi tidak boleh bernilai negatif.',
            'pickup_location.required' => 'Lokasi pengambilan wajib diisi.',
            'pickup_time_start.required' => 'Waktu awal pengambilan wajib diisi.',
            'pickup_time_end.required' => 'Waktu akhir pengambilan wajib diisi.',
            'pickup_time_end.after' => 'Waktu akhir pengambilan harus setelah waktu awal.',
            'expiry_date.required' => 'Batas waktu kelayakan konsumsi wajib diisi.',
            'expiry_date.after_or_equal' => 'Batas waktu kelayakan konsumsi tidak boleh tanggal yang sudah lewat.',
            'price.required' => 'Harga khusus diskon wajib diisi.',
            'price.numeric' => 'Harga harus berupa angka.',
            'price.min' => 'Harga tidak boleh bernilai negatif.',
            'original_price.numeric' => 'Harga asli harus berupa angka.',
            'original_price.min' => 'Harga asli tidak boleh bernilai negatif.',
            'discount_percentage.integer' => 'Persentase diskon harus berupa bilangan bulat.',
            'discount_percentage.min' => 'Persentase diskon minimal 1%.',
            'discount_percentage.max' => 'Persentase diskon maksimal 100%.',
            'photo.image' => 'Berkas foto harus berupa gambar.',
            'photo.mimes' => 'Format foto harus berupa JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2MB.',
        ];
    }
}

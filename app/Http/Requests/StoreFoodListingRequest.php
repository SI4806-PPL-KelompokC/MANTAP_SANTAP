<?php

namespace App\Http\Requests;

use App\Models\FoodListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFoodListingRequest extends FormRequest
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
            'initial_quantity' => ['required', 'integer', 'min:1'],
            'pickup_location' => ['required', 'string', 'max:500'],
            'pickup_time_start' => ['required', 'date_format:H:i'],
            'pickup_time_end' => ['required', 'date_format:H:i', 'after:pickup_time_start'],
            'expiry_date' => ['required', 'date', 'after_or_equal:today'],
            'mechanism' => ['required', 'string', Rule::in(FoodListing::MECHANISMS)],
            'price' => [
                'nullable',
                Rule::requiredIf(fn () => $this->input('mechanism') === 'special_discount'),
                'numeric',
                'min:0',
            ],
            'discount_percentage' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama makanan wajib diisi.',
            'description.required' => 'Deskripsi makanan wajib diisi.',
            'category.required' => 'Kategori makanan wajib diisi.',
            'initial_quantity.required' => 'Jumlah porsi awal wajib diisi.',
            'initial_quantity.min' => 'Jumlah porsi minimal 1.',
            'pickup_location.required' => 'Lokasi pengambilan wajib diisi.',
            'pickup_time_start.required' => 'Waktu awal pengambilan wajib diisi.',
            'pickup_time_end.required' => 'Waktu akhir pengambilan wajib diisi.',
            'pickup_time_end.after' => 'Waktu akhir pengambilan harus setelah waktu awal.',
            'expiry_date.required' => 'Batas waktu kelayakan konsumsi wajib diisi.',
            'expiry_date.after_or_equal' => 'Batas waktu kelayakan konsumsi tidak boleh tanggal yang sudah lewat.',
            'mechanism.required' => 'Mekanisme pemanfaatan wajib dipilih.',
            'price.required' => 'Harga wajib diisi untuk mekanisme diskon spesial.',
            'price.min' => 'Harga tidak boleh bernilai negatif.',
            'photo.image' => 'Berkas harus berupa gambar.',
            'photo.max' => 'Ukuran gambar maksimal 2MB.',
        ];
    }
}

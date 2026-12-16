<?php

namespace App\Http\Requests;

use App\Models\FoodListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ResubmitFoodListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'vendor';
    }

    public function rules(): array
    {
        /** @var FoodListing|null $listing */
        $listing = $this->route('foodListing');
        $isDiscount = $listing?->mechanism === 'special_discount';

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category' => ['required', 'string', 'max:100'],
            'initial_quantity' => ['required', 'integer', 'min:1'],
            'pickup_location' => ['required', 'string', 'max:500'],
            'pickup_time_start' => ['required', 'date_format:H:i'],
            'pickup_time_end' => ['required', 'date_format:H:i', 'after:pickup_time_start'],
            'expiry_date' => ['required', 'date', 'after_or_equal:today'],
            'price' => $isDiscount
                ? ['required', 'numeric', 'min:0']
                : ['prohibited'],
            'discount_percentage' => $isDiscount
                ? ['nullable', 'integer', 'min:1', 'max:100']
                : ['prohibited'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'resubmission_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $expiryDate = (string) $this->input('expiry_date');
                $pickupTimeEnd = (string) $this->input('pickup_time_end');

                if ($expiryDate === now()->toDateString() && $pickupTimeEnd.':00' <= now()->format('H:i:s')) {
                    $validator->errors()->add(
                        'pickup_time_end',
                        'Batas waktu pengambilan sudah terlewat untuk tanggal hari ini.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama makanan wajib diisi.',
            'description.required' => 'Deskripsi makanan wajib diisi.',
            'category.required' => 'Kategori makanan wajib diisi.',
            'initial_quantity.required' => 'Jumlah porsi wajib diisi.',
            'initial_quantity.min' => 'Jumlah porsi minimal 1.',
            'pickup_location.required' => 'Lokasi pengambilan wajib diisi.',
            'pickup_time_start.required' => 'Waktu awal pengambilan wajib diisi.',
            'pickup_time_end.required' => 'Waktu akhir pengambilan wajib diisi.',
            'pickup_time_end.after' => 'Waktu akhir pengambilan harus setelah waktu awal.',
            'expiry_date.required' => 'Batas waktu kelayakan konsumsi wajib diisi.',
            'expiry_date.after_or_equal' => 'Batas waktu kelayakan konsumsi tidak boleh tanggal yang sudah lewat.',
            'price.required' => 'Harga wajib diisi untuk mekanisme diskon spesial.',
            'price.min' => 'Harga tidak boleh bernilai negatif.',
            'price.prohibited' => 'Harga hanya berlaku untuk mekanisme diskon spesial.',
            'discount_percentage.prohibited' => 'Persentase diskon hanya berlaku untuk mekanisme diskon spesial.',
            'photo.image' => 'Berkas harus berupa gambar.',
            'photo.max' => 'Ukuran gambar maksimal 2MB.',
            'resubmission_notes.max' => 'Catatan pengajuan ulang maksimal 1000 karakter.',
        ];
    }
}

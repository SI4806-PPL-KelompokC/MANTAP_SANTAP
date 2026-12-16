<?php

namespace App\Http\Requests;

use App\Models\DonationClaim;
use Illuminate\Foundation\Http\FormRequest;

class StoreDonationDistributionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $claim = $this->route('donationClaim');

        return $this->user() !== null
            && $this->user()->role === 'relawan'
            && (! $claim instanceof DonationClaim || $claim->user_id === $this->user()->id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'distribution_notes' => ['required', 'string', 'min:5', 'max:2000'],
            'proof_photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'distribution_notes.required' => 'Catatan penyaluran donasi wajib diisi.',
            'distribution_notes.string' => 'Catatan penyaluran harus berupa teks yang valid.',
            'distribution_notes.min' => 'Catatan penyaluran minimal 5 karakter.',
            'distribution_notes.max' => 'Catatan penyaluran maksimal 2000 karakter.',
            'proof_photo.required' => 'Foto bukti penyaluran wajib diunggah.',
            'proof_photo.file' => 'Bukti penyaluran harus berupa berkas yang valid.',
            'proof_photo.image' => 'Bukti penyaluran harus berupa file gambar.',
            'proof_photo.mimes' => 'Format foto bukti penyaluran harus jpg, jpeg, png, atau webp.',
            'proof_photo.max' => 'Ukuran foto bukti penyaluran maksimal 2 MB.',
        ];
    }
}

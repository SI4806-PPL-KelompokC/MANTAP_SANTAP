<?php

namespace App\Http\Requests;

use App\Models\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk store dan update metode pembayaran Vendor (PBI-22).
 * Pada update, jenis metode tidak dapat diubah.
 */
class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || $user->role !== 'vendor') {
            return false;
        }

        $method = $this->route('paymentMethod');

        return ! $method instanceof PaymentMethod || $method->vendor_id === $user->id;
    }

    public function rules(): array
    {
        $existing = $this->route('paymentMethod');
        $isUpdate = $existing instanceof PaymentMethod;
        $type = $isUpdate ? $existing->type : $this->input('type');

        $rules = [
            'account_name' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'bank_name' => ['nullable'],
            'account_number' => ['nullable'],
            'qris_image' => ['nullable'],
        ];

        if (! $isUpdate) {
            $rules['type'] = ['required', Rule::in(PaymentMethod::TYPES)];
        }

        if ($type === PaymentMethod::TYPE_TRANSFER) {
            $rules['bank_name'] = ['required', 'string', 'max:100'];
            $rules['account_number'] = ['required', 'regex:/^[0-9]{5,30}$/'];
        } elseif ($type === PaymentMethod::TYPE_QRIS) {
            $rules['qris_image'] = [
                $isUpdate && filled($existing->qris_image) ? 'nullable' : 'required',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:2048',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'account_name.string' => 'Nama penerima harus berupa teks.',
            'bank_name.string' => 'Nama bank harus berupa teks.',
            'account_number.string' => 'Nomor rekening harus berupa teks.',
            'account_number.min' => 'Nomor rekening minimal 5 digit.',
            'account_number.max' => 'Nomor rekening maksimal 30 digit.',
            'instructions.string' => 'Instruksi pembayaran harus berupa teks.',
            'type.required' => 'Jenis metode pembayaran wajib dipilih.',
            'type.in' => 'Jenis metode pembayaran tidak valid.',
            'account_name.required' => 'Nama penerima wajib diisi.',
            'account_name.max' => 'Nama penerima maksimal 255 karakter.',
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_name.max' => 'Nama bank maksimal 100 karakter.',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_number.regex' => 'Nomor rekening harus berupa angka 5–30 digit.',
            'qris_image.required' => 'Gambar QRIS wajib diunggah.',
            'qris_image.image' => 'Berkas QRIS harus berupa gambar.',
            'qris_image.mimes' => 'Gambar QRIS harus berformat JPEG, PNG, atau WEBP.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2MB.',
            'instructions.max' => 'Instruksi pembayaran maksimal 1000 karakter.',
        ];
    }
}

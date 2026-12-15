<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// PBI-23 — Customer memilih metode pembayaran (Michael)
// DEC-018: Customer hanya menandai sudah bayar; payment_status tetap
// 'unpaid' sampai Vendor memverifikasi (PBI-24).
class StoreOrderPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Order $order */
        $order = $this->route('order');

        if (! $this->user() || $this->user()->role !== 'customer') {
            return false;
        }

        // Hanya pemilik order yang boleh memilih metode pembayarannya sendiri
        return $order->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');

        return [
            'payment_method_id' => [
                'required',
                Rule::exists('payment_methods', 'id')
                    ->where('vendor_id', $order->vendor_id)
                    ->where('is_active', true),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method_id.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method_id.exists'   => 'Metode pembayaran tidak tersedia atau tidak aktif.',
        ];
    }
}

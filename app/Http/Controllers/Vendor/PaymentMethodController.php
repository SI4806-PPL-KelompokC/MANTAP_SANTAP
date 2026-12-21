<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(Request $request): View
    {
        $methods = PaymentMethod::query()
            ->forVendor((int) $request->user()->id)
            ->latest()
            ->get();

        return view('vendor.payment_methods.index', compact('methods'));
    }

    public function create(): View
    {
        return view('vendor.payment_methods.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), (new PaymentMethodRequest)->messages());

        $data = [
            'vendor_id' => $request->user()->id,
            'type' => $validated['type'],
            'account_name' => $validated['account_name'],
            'instructions' => $validated['instructions'] ?? null,
            'is_active' => true,
        ];

        if ($validated['type'] === PaymentMethod::TYPE_TRANSFER) {
            $data['bank_name'] = $validated['bank_name'];
            $data['account_number'] = $validated['account_number'];
            $data['qris_image'] = null;
        } else {
            /** @var UploadedFile $image */
            $image = $validated['qris_image'];

            $data['bank_name'] = null;
            $data['account_number'] = null;
            $data['qris_image'] = $image->store('payment-methods', 'public');
        }

        PaymentMethod::create($data);

        return redirect()
            ->route('vendor.payment-methods.index')
            ->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function edit(Request $request, PaymentMethod $paymentMethod): View
    {
        $this->authorizeOwnership($request, $paymentMethod);

        return view('vendor.payment_methods.edit', [
            'method' => $paymentMethod,
        ]);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorizeOwnership($request, $paymentMethod);

        $validated = $request->validate($this->rules(
            isUpdate: true,
            method: $paymentMethod
        ), (new PaymentMethodRequest)->messages());

        $data = [
            'account_name' => $validated['account_name'],
            'instructions' => $validated['instructions'] ?? null,
        ];

        if ($paymentMethod->type === PaymentMethod::TYPE_TRANSFER) {
            $data['bank_name'] = $validated['bank_name'];
            $data['account_number'] = $validated['account_number'];
        }

        if (
            $paymentMethod->type === PaymentMethod::TYPE_QRIS
            && isset($validated['qris_image'])
        ) {
            /** @var UploadedFile $image */
            $image = $validated['qris_image'];

            $newPath = $image->store('payment-methods', 'public');

            if ($paymentMethod->qris_image) {
                Storage::disk('public')->delete($paymentMethod->qris_image);
            }

            $data['qris_image'] = $newPath;
        }

        $paymentMethod->update($data);

        return redirect()
            ->route('vendor.payment-methods.index')
            ->with('success', 'Metode pembayaran berhasil diperbarui.');
    }

    public function toggle(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorizeOwnership($request, $paymentMethod);

        $paymentMethod->is_active = ! $paymentMethod->is_active;
        $paymentMethod->save();

        return redirect()
            ->route('vendor.payment-methods.index')
            ->with('success', 'Status metode pembayaran berhasil diperbarui.');
    }

    private function authorizeOwnership(
        Request $request,
        PaymentMethod $paymentMethod
    ): void {
        abort_unless(
            (int) $paymentMethod->vendor_id === (int) $request->user()->id,
            403
        );
    }

    private function rules(
        bool $isUpdate = false,
        ?PaymentMethod $method = null
    ): array {
        $type = $isUpdate
            ? $method?->type
            : request()->input('type');

        $rules = [
            'account_name' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ];

        if (! $isUpdate) {
            $rules['type'] = [
                'required',
                Rule::in([
                    PaymentMethod::TYPE_TRANSFER,
                    PaymentMethod::TYPE_QRIS,
                ]),
            ];
        }

        if ($type === PaymentMethod::TYPE_TRANSFER) {
            $rules['bank_name'] = [
                'required',
                'string',
                'max:100',
            ];

            $rules['account_number'] = [
                'required',
                'string',
                'min:5',
                'max:30',
                'regex:/^[0-9]+$/',
            ];
        }

        if ($type === PaymentMethod::TYPE_QRIS) {
            $rules['qris_image'] = $isUpdate
                ? ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }

        return $rules;
    }
}

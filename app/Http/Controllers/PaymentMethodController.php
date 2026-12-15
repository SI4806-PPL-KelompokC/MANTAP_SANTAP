<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * PBI-22 — Vendor mengatur metode pembayaran (Michael).
 * Pembayaran dilakukan di luar aplikasi (DEC-018); SANTAP hanya menyimpan informasinya.
 */
class PaymentMethodController extends Controller
{
    public function index(Request $request): View
    {
        $methods = PaymentMethod::forVendor($request->user()->id)
            ->orderByDesc('is_active')
            ->latest('id')
            ->get();

        return view('vendor.payment_methods.index', compact('methods'));
    }

    public function create(): View
    {
        return view('vendor.payment_methods.create');
    }

    public function store(PaymentMethodRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isQris = $data['type'] === PaymentMethod::TYPE_QRIS;

        PaymentMethod::create([
            'vendor_id' => $request->user()->id,
            'type' => $data['type'],
            'account_name' => $data['account_name'],
            'bank_name' => $isQris ? null : $data['bank_name'],
            'account_number' => $isQris ? null : $data['account_number'],
            'qris_image' => $isQris ? $request->file('qris_image')->store('payment-methods', 'public') : null,
            'instructions' => $data['instructions'] ?? null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('vendor.payment-methods.index')
            ->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function edit(Request $request, PaymentMethod $paymentMethod): View
    {
        $this->ensureOwner($request, $paymentMethod);

        return view('vendor.payment_methods.edit', ['method' => $paymentMethod]);
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $data = $request->validated();
        $oldImage = null;

        $attributes = [
            'account_name' => $data['account_name'],
            'instructions' => $data['instructions'] ?? null,
        ];

        if ($paymentMethod->type === PaymentMethod::TYPE_TRANSFER) {
            $attributes['bank_name'] = $data['bank_name'];
            $attributes['account_number'] = $data['account_number'];
        } elseif ($request->hasFile('qris_image')) {
            $oldImage = $paymentMethod->qris_image;
            $attributes['qris_image'] = $request->file('qris_image')->store('payment-methods', 'public');
        }

        $paymentMethod->update($attributes);

        if (is_string($oldImage) && str_starts_with($oldImage, 'payment-methods/')) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('vendor.payment-methods.index')
            ->with('success', 'Metode pembayaran berhasil diperbarui.');
    }

    public function toggle(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->ensureOwner($request, $paymentMethod);

        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        return redirect()
            ->route('vendor.payment-methods.index')
            ->with('success', $paymentMethod->is_active
                ? 'Metode pembayaran diaktifkan.'
                : 'Metode pembayaran dinonaktifkan.');
    }

    private function ensureOwner(Request $request, PaymentMethod $paymentMethod): void
    {
        abort_unless($paymentMethod->vendor_id === $request->user()->id, 403);
    }
}

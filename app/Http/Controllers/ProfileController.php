<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $changes = $request->safe()->only(['name', 'phone_number', 'address']);
        $vendorChanges = $request->safe()->only([
        'vendor_name',
        'vendor_address',
        'offers_delivery',
        'delivery_rate_per_km',
    ]);

        try {
            DB::transaction(function () use ($request, $changes, $vendorChanges): void {
                // Serialize updates for this account, including first creation of its business profile.
                $user = User::query()->lockForUpdate()->findOrFail($request->user()->getKey());

                if (! $user->forceFill($changes)->save()) {
                    throw new RuntimeException('User profile could not be saved.');
                }

                if ($user->role === 'vendor' && $vendorChanges !== []) {
                    $profile = $user->vendorProfile()->firstOrNew();

                    if (! $profile->fill($vendorChanges)->save()) {
                        throw new RuntimeException('Vendor profile could not be saved.');
                    }
                }
            });

            $request->user()->refresh();

            return redirect()->route('profile.show')->with('success', 'Profil berhasil diperbarui.');
        } catch (QueryException|RuntimeException $exception) {
            report($exception);
        }

        return redirect()->route('profile.edit')
            ->withInput(array_merge($changes, $vendorChanges))
            ->with('error', 'Profil belum berhasil disimpan. Silakan coba lagi.');
    }
}
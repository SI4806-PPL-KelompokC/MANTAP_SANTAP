<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        $user = $request->user()->forceFill($changes);

        try {
            if ($user->save()) {
                return redirect()->route('profile.show')->with('success', 'Profil berhasil diperbarui.');
            }
        } catch (QueryException $exception) {
            report($exception);
        }

        return redirect()->route('profile.edit')
            ->withInput($changes)
            ->with('error', 'Profil belum berhasil disimpan. Silakan coba lagi.');
    }
}

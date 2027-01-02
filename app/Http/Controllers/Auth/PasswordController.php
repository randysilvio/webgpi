<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $awal = (bool) $request->user()->wajib_ganti_sandi;
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        if ($awal) {
            $request->user()->forceFill(['wajib_ganti_sandi' => false])->save();

            return redirect()->route('admin.dashboard')->with('success', 'Kata sandi sudah diganti. Selamat bekerja.');
        }

        return back()->with('status', 'password-updated');
    }
}

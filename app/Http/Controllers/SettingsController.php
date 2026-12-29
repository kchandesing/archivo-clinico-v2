<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Display the user's settings page (appearance, password, delete account).
     */
    public function show(): View
    {
        return view('settings.show');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated()['password']),
        ]);

         return redirect()
            ->route('settings')
            ->with('swal', [
                'icon'  => 'success',
                'title' => '¡Contraseña actualizada!',
                'text'  => 'Tu contraseña se actualizó correctamente.',
            ]);
    }
}

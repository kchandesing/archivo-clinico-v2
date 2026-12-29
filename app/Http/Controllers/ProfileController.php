<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $request->user()->update([
            'nombres'          => mb_strtoupper(trim($datos['nombres']), 'UTF-8'),
            'apellido_paterno' => mb_strtoupper(trim($datos['apellido_paterno']), 'UTF-8'),
            'apellido_materno' => !empty($datos['apellido_materno'])
                ? mb_strtoupper(trim($datos['apellido_materno']), 'UTF-8')
                : null,
        ]);

        return redirect()
            ->route('profile')
            ->with('swal', [
                'icon'  => 'success',
                'title' => '¡Perfil actualizado!',
                'text'  => 'Tus datos personales se guardaron correctamente.',
            ]);
    }
}

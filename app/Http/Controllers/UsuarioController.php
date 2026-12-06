<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUsuarioRequest;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    /**
     * Lista al personal registrado con su rol asignado.
     */
    public function index(): View
    {
        $usuarios = User::with('roles')
            ->orderBy('nombres')
            ->get();

        return view('usuarios.index', compact('usuarios'));
    }

    /**
     * Muestra el formulario para registrar nuevo personal.
     */
    public function create(): View
    {
        $roles = Role::where('name', '!=', 'Administrador')
        ->get();

        // Si el operador actual no es Administrador, oculta el rol Administrador
        if (!Auth::user()->hasRole('Administrador')) {
            $roles = $roles->where('nombre_rol', '!=', 'Administrador');
        }

        return view('usuarios.create', compact('roles'));
    }

    /**
     * Guarda al nuevo usuario en la base de datos.
     */
    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        // Bloqueo de seguridad: evitar escalada de privilegios por manipulación HTML
        $rolDestino = Role::findOrFail($request->id_rol);
        if ($rolDestino->nombre_rol === 'Administrador' && Auth::user()->role?->nombre_rol !== 'Administrador') {
            abort(403, 'Solo un Administrador puede crear otras cuentas de Administrador.');
        }

        User::create([
            'id_rol'           => $nuevoUsuario->assignRole($request->role),
            'nombres'          => mb_strtoupper(trim($request->nombres), 'UTF-8'),
            'apellido_paterno' => mb_strtoupper(trim($request->apellido_paterno), 'UTF-8'),
            'apellido_materno' => $request->apellido_materno
                ? mb_strtoupper(trim($request->apellido_materno), 'UTF-8')
                : null,
            'email'            => strtolower(trim($request->email)),
            'password'         => Hash::make($request->password),
            'activo'           => true,
            'fecha_creacion'   => now(),
        ]);

        return redirect()
            ->route('usuarios.index')
            ->with('status', 'Usuario registrado correctamente en el sistema.');
    }

    /**
     * Bloquea o reactiva el acceso de un usuario sin eliminarlo.
     */
    public function toggleEstado(User $usuario): RedirectResponse
    {
        // Evitar autobloqueo de la cuenta en sesión
        if ($usuario->id_usuario === Auth::id()) {
            return back()->withErrors([
                'error' => 'No puedes bloquear tu propia cuenta mientras tienes sesión activa.',
            ]);
        }

        // Evitar que un Responsable bloquee a un Administrador
        if ($usuario->role?->nombre_rol === 'Administrador' && Auth::user()->role?->nombre_rol !== 'Administrador') {
            abort(403, 'No tienes privilegios para modificar el estado de un Administrador.');
        }

        $usuario->activo = !$usuario->activo;
        $usuario->save();

        $estadoTexto = $usuario->activo ? 'reactivado' : 'bloqueado';

        return back()->with('status', "El acceso de {$usuario->name} ha sido {$estadoTexto}.");
    }
}

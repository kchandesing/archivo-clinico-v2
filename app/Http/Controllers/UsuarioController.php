<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateUsuariosRequest;
use App\Http\Requests\StoreUsuarioRequest;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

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

       $roles = Role::all();
            if (!Auth::user()->hasRole('Administrador')) {
                $roles = $roles->where('name', '!=', 'Administrador');
            }

        return view('usuarios.index', compact('usuarios', 'roles'));

    }

    /**
     * Muestra el formulario para registrar nuevo personal.
     */
    public function create(): View
    {
        $roles = Role::all();

        // Si el operador actual no es Administrador, oculta el rol Administrador
        if (!Auth::user()->hasRole('Administrador')) {
            $roles = $roles->where('name', '!=', 'Administrador');
        }

        return view('usuarios.create', compact('roles'));
    }

    /**
     * Guarda al nuevo usuario en la base de datos y le asigna su rol Spatie.
     */
    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        // Bloqueo de seguridad: evitar escalada de privilegios
        if ($request->role === 'Administrador' && !Auth::user()->hasRole('Administrador')) {
            abort(403, 'Solo un Administrador puede crear otras cuentas de Administrador.');
        }

        $nuevoUsuario = User::create([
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

        $nuevoUsuario->assignRole($request->role);

        return redirect()
            ->route('usuarios.index')
            ->with('swal', [
                'icon' => 'success',
                'title' => '¡Guardado!',
                'text' => 'Usuario guardado correctamente.',
            ]);
    }

    /**
     * Bloquea o reactiva el acceso de un usuario sin eliminarlo.
     */
    public function toggleEstado(User $usuario): RedirectResponse
    {
        // Validar permiso granular de bloqueo
        if (!Auth::user()->can('admin')) {
            abort(403, 'No tienes permisos para bloquear o reactivar cuentas.');
        }

        // Evitar autobloqueo de la cuenta en sesión
        if ($usuario->id_usuario === Auth::id()) {
            return back()->withErrors([
                'error' => 'No puedes bloquear tu propia cuenta mientras tienes sesión activa.',
            ]);
        }

        // Evitar que un no-Administrador modifique a un Administrador
        if ($usuario->hasRole('Administrador') && !Auth::user()->hasRole('Administrador')) {
            abort(403, 'No tienes privilegios para modificar el estado de un Administrador.');
        }

        $usuario->activo = !$usuario->activo;
        $usuario->save();

        $estadoTexto = $usuario->activo ? 'reactivado' : 'bloqueado';

        return back()->with('status', "El acceso de {$usuario->name} ha sido {$estadoTexto}.");
    }

    /**
     * Actualiza la información de un usuario existente.
     */
    public function update(UpdateUsuariosRequest $request, User $usuario): RedirectResponse
    {
        
        // Bloqueo de seguridad: un no-Administrador no puede editar a un Administrador ni asignar ese rol
            if (($usuario->hasRole('Administrador') || $request->role === 'Administrador') && !Auth::user()->hasRole('Administrador')) {
                abort(403, 'No tienes privilegios para editar o asignar el rol de Administrador.');
            }
            if ($usuario->hasRole('Administrador') && $request->role !== 'Administrador') {
                    $adminsActivos = User::role('Administrador')->where('activo', true)->count();
                    if ($adminsActivos <= 1) {
                        return back()->withErrors([
                            'role' => 'No puedes quitar el rol de Administrador al único administrador activo del sistema.',
                        ]);
                    }
                }

            $usuario->update([
                'nombres'          => mb_strtoupper(trim($request->nombres), 'UTF-8'),
                'apellido_paterno' => mb_strtoupper(trim($request->apellido_paterno), 'UTF-8'),
                'apellido_materno' => $request->apellido_materno
                    ? mb_strtoupper(trim($request->apellido_materno), 'UTF-8')
                    : null,
                'email'            => strtolower(trim($request->email)),
            ]);

            $usuario->syncRoles([$request->role]);

            return redirect()
                ->route('usuarios.index')
                ->with('swal', [
                    'icon' => 'success',
                    'title' => '¡Actualizado!',
                    'text' => 'Usuario actualizado correctamente.',
                ]);


    }

    public function updatePassword(Request $request, User $usuario): RedirectResponse
    {
        if (!Auth::user()->can('admin')) {
            abort(403, 'Solo un Administrador puede restablecer contraseñas.');
        }

        $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'min:8', 'confirmed'],
        ]);

        $usuario->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()
            ->route('usuarios.index')
            ->with('swal', [
                'icon'  => 'success',
                'title' => '¡Contraseña actualizada!',
                'text'  => "La contraseña de {$usuario->name} ha sido restablecida.",
            ]);
    }
}

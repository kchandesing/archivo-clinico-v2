<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Verifica que el usuario autenticado posea alguno de los roles autorizados.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Validar sesión activa y coincidencia exacta con el nombre del rol en la BD
        if (!$user || !$user->role || !in_array($user->role->nombre_rol, $roles)) {
            abort(403, 'Acceso denegado: No cuentas con los privilegios necesarios para este módulo.');
        }

        return $next($request);
    }
}

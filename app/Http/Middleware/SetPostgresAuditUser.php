<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class SetPostgresAuditUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (DB::getDriverName() === 'pgsql' && Auth::check()) {
            $usuario = (string) (Auth::user()->email ?? Auth::id());

            // Tercer parámetro en true = alcance local a la transacción actual
            // (si tu app no envuelve cada request en DB::transaction, usa false y límpialo en terminate)
            DB::statement("SELECT set_config('myapp.usuario_actual', ?, true)", [$usuario]);
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("RESET myapp.usuario_actual");
        }
    }
}

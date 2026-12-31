<?php

use App\Http\Middleware\CheckIfInstalled;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\SetPostgresAuditUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Agrega el verificador de instalación a todas las peticiones web
        $middleware->web(append: [
            CheckIfInstalled::class,
        ]);
        // Alias para proteger rutas por perfil (ej: middleware('role:Administrador,Responsable'))
                $middleware->alias([
                    'active' => EnsureUserIsActive::class,
                    'audit.pg' => SetPostgresAuditUser::class,
                    'no.back' => PreventBackHistory::class,
                    'role' => RoleMiddleware::class,
                    'permission' => PermissionMiddleware::class,
                    'role_or_permission' => RoleOrPermissionMiddleware::class,
                ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

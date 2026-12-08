<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 1. Ver menú y crear usuarios: Administrador y Responsable (Gerente)
        Gate::define('gestionar-personal', function (User $user) {
            return in_array($user->role?->nombre_rol, ['Administrador', 'Responsable']);
        });

        // 2. Bloquear o reactivar cuentas: Exclusivo del Administrador
        Gate::define('bloquear-personal', function (User $user) {
            return $user->role?->nombre_rol === 'Administrador';
        });

        // 3. Ver menú y módulos: Exclusivo del Administrador
        Gate::define('ver-auditoria', function (User $user) {
            return $user->role?->nombre_rol === 'Administrador';
        });

        // 3. Ver menú y módulos: Exclusivo del Administrador
        Gate::define('ver-admin', function (User $user) {
            return $user->role?->nombre_rol === 'Administrador';
        });
    }
}

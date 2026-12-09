<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Limpiar caché y permisos obsoletos
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereNotIn('name', ['operar', 'gestionar', 'admin'])->delete();

        // 2. Crear los 3 permisos universales
        $permisos = ['operar', 'gestionar', 'admin'];
        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        // 3. Asignar permisos a cada rol
        Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web'])
            ->syncPermissions($permisos);

        Role::firstOrCreate(['name' => 'Responsable', 'guard_name' => 'web'])
            ->syncPermissions(['operar', 'gestionar']);

        Role::firstOrCreate(['name' => 'Personal', 'guard_name' => 'web'])
            ->syncPermissions(['operar']);

    }
}

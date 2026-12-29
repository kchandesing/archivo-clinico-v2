<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class PermisosYPacientesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Simular que el sistema ya está instalado para pasar CheckIfInstalled
        if (!File::exists(storage_path('installed.lock'))) {
            File::put(storage_path('installed.lock'), 'test');
        }

        foreach (['operar', 'gestionar', 'admin'] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'Personal', 'guard_name' => 'web'])->syncPermissions(['operar']);
        Role::firstOrCreate(['name' => 'Responsable', 'guard_name' => 'web'])->syncPermissions(['operar', 'gestionar']);
        Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web'])->syncPermissions(['operar', 'gestionar', 'admin']);
    }

    public function test_personal_puede_ver_pacientes_pero_recibe_403_en_usuarios_y_roles(): void
    {
        $personal = User::create([
            'nombres'          => 'ANA',
            'apellido_paterno' => 'PEREZ',
            'email'            => 'ana_' . uniqid() . '@clinica.test',
            'password'         => Hash::make('Password123!'),
            'activo'           => true,
        ]);
        $personal->assignRole('Personal');

        $this->actingAs($personal)->get('/pacientes')->assertOk();
        $this->actingAs($personal)->get('/usuarios')->assertForbidden();
        $this->actingAs($personal)->get('/rol')->assertForbidden();
    }

    public function test_usuario_bloqueado_es_expulsado_al_navegar(): void
    {
        $usuario = User::create([
            'nombres'          => 'CARLOS',
            'apellido_paterno' => 'RUIZ',
            'email'            => 'carlos_' . uniqid() . '@clinica.test',
            'password'         => Hash::make('Password123!'),
            'activo'           => false,
        ]);
        $usuario->assignRole('Personal');

        $response = $this->actingAs($usuario)->get('/pacientes');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}

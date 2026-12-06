<?php

namespace App\Http\Controllers;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Http\Requests\InstallRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDO;
use Exception;

class InstallController extends Controller
{
    public function index()
    {
        $provisionalKey = 'HCPY-' . Str::random(4). '-' . Str::random(4) ;
        return view('install.index', compact('provisionalKey'));
    }

    public function store(InstallRequest $request)
    {
        $sqlPath = database_path('sql/database_schema.sql');
        if (!File::exists($sqlPath)) {
            return back()->withErrors(['sql' => 'No se encontró el archivo database/sql/database_schema.sql.'])->withInput();
        }

        try {
            $host   = $request->db_host;
            $port   = $request->db_port;
            $user   = $request->db_username;
            $pass   = $request->db_password;
            $dbName = strtolower($request->database_name);

            // 1. Conexión administrativa a PostgreSQL para crear la nueva BD
            $pdo = new PDO("pgsql:host={$host};port={$port};dbname=postgres", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            $stmt = $pdo->query("SELECT 1 FROM pg_database WHERE datname = '{$dbName}'");
            if (!$stmt->fetch()) {
                $pdo->exec("CREATE DATABASE \"{$dbName}\" WITH ENCODING 'UTF8'");
            }
            $pdo = null;

            // 2. Configurar conexión dinámica en Laravel hacia la nueva BD
            config([
                'database.connections.pgsql.host'     => $host,
                'database.connections.pgsql.port'     => $port,
                'database.connections.pgsql.database' => $dbName,
                'database.connections.pgsql.username' => $user,
                'database.connections.pgsql.password' => $pass,
            ]);
            DB::purge('pgsql');
            DB::reconnect('pgsql');

            // 3. Inyectar el esquema SQL maestro completo
            $sqlScript = File::get($sqlPath);
            DB::unprepared($sqlScript);

                        // 4. Crear Permisos Granulares y Roles Oficiales con Spatie
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            $permGestionar = Permission::create(['name' => 'gestionar-personal']);
            $permBloquear  = Permission::create(['name' => 'bloquear-personal']);
            $permAuditoria = Permission::create(['name' => 'ver-auditoria']);

            $rolAdmin = Role::create(['name' => 'Administrador']);
            $rolAdmin->givePermissionTo([$permGestionar, $permBloquear, $permAuditoria]);

            $rolGerente = Role::create(['name' => 'Responsable']); // Gerente
            $rolGerente->givePermissionTo([$permGestionar]);

            Role::create(['name' => 'Personal']); // Operativo sin permisos admin

            // 5. Crear al Administrador Inicial y asignarle su Rol
            $adminUser = User::create([
                'nombres'          => mb_strtoupper(trim($request->admin_nombres), 'UTF-8'),
                'apellido_paterno' => mb_strtoupper(trim($request->admin_paterno), 'UTF-8'),
                'apellido_materno' => $request->admin_materno ? mb_strtoupper(trim($request->admin_materno), 'UTF-8') : null,
                'email'            => strtolower(trim($request->admin_email)),
                'password'         => Hash::make($request->admin_password),
                'activo'           => true,
                'fecha_creacion'   => now(),
            ]);
            $adminUser->assignRole($rolAdmin);


            // 6. Encriptar la Master Key asignada por el usuario
            $hashedMasterKey = Hash::make($request->master_key);

            // 7. Actualizar el archivo .env en caliente
            $this->updateEnvFile([
                'INSTALL_MASTER_KEY' => "\"{$hashedMasterKey}\"",
                'DB_CONNECTION'      => 'pgsql',
                'DB_HOST'            => $host,
                'DB_PORT'            => $port,
                'DB_DATABASE'        => $dbName,
                'DB_USERNAME'        => $user,
                'DB_PASSWORD'        => "\"{$pass}\"",
            ]);

            // 8. Crear archivo testigo
            File::put(storage_path('installed.lock'), 'Instalado el: ' . now()->toDateTimeString());

            Log::info("Syslog_Instalador: Sistema aprovisionado y Master Key encriptada en BD {$dbName}.");

            return redirect()->route('login')->with('status', '¡Instalación completada! Inicia sesión con tu cuenta de Administrador.');

        } catch (Exception $e) {
            Log::error("Syslog_Instalador: Error en aprovisionamiento: " . $e->getMessage());
            return back()->withErrors(['db_error' => 'Error de PostgreSQL: ' . $e->getMessage()])->withInput();
        }
    }

    private function updateEnvFile(array $data): void
    {
        $envPath = base_path('.env');
        if (!File::exists($envPath)) return;

        $content = File::get($envPath);
        foreach ($data as $key => $value) {
            $escaped = preg_quote($key, '/');
            if (preg_match("/^{$escaped}=.*/m", $content)) {
                $content = preg_replace("/^{$escaped}=.*/m", "{$key}={$value}", $content);
            } else {
                $content .= "\n{$key}={$value}";
            }
        }
        File::put($envPath, $content);
    }
}

<?php

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PDO;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class InstallationService
{
    public function runFullInstallation(array $data): string
    {
        $masterKey = $data['master_key'];

        // 1. Crear base de datos física en PostgreSQL
        $pdoInit = $this->createMasterConnection($data);
        $this->checkIfDatabaseExists($pdoInit, $data['database_name']);
        $pdoInit->exec('CREATE DATABASE "' . str_replace('"', '""', $data['database_name']) . '"');
        unset($pdoInit);

        // 2. Inyectar esquema SQL
        $pdoClinica = $this->createClinicaConnection($data);
        $this->injectSqlSchema($pdoClinica);
        unset($pdoClinica);

        // 3. Apuntar la conexión activa de Laravel a la nueva BD para usar Eloquent y Spatie
        $this->switchRuntimeDatabase($data);

        // 4. Sembrar permisos universales, roles y primer Administrador con Spatie
        $this->seedRolesAndAdmin($data);

        // 5. Guardar credenciales cifradas y Master Key en .env y crear candado
        $encryptedString = Crypt::encrypt([
            'host'     => $data['db_host'],
            'port'     => $data['db_port'],
            'database' => $data['database_name'],
            'username' => $data['db_username'],
            'password' => $data['db_password'],
        ]);

        $this->updateEnvironmentFile($encryptedString, $masterKey, $data);
        File::put(storage_path('installed.lock'), now()->toDateTimeString());

        Log::info('Syslog_Instalador: Instalación v2 completada con éxito.');

        return $masterKey;
    }

    protected function createMasterConnection(array $data): PDO
    {
        $dsn = "pgsql:host={$data['db_host']};port={$data['db_port']};dbname=postgres";
        return new PDO($dsn, $data['db_username'], $data['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }

    protected function checkIfDatabaseExists(PDO $pdo, string $dbName): void
    {
        $stmt = $pdo->prepare('SELECT 1 FROM pg_database WHERE datname = ?');
        $stmt->execute([$dbName]);

        if ($stmt->fetch()) {
            throw new Exception("La base de datos '{$dbName}' ya existe en PostgreSQL.");
        }
    }

    protected function createClinicaConnection(array $data): PDO
    {
        $dsn = "pgsql:host={$data['db_host']};port={$data['db_port']};dbname={$data['database_name']}";
        return new PDO($dsn, $data['db_username'], $data['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }

    protected function injectSqlSchema(PDO $pdo): void
    {
        $sqlPath = database_path('sql/database_schema.sql');
        if (!File::exists($sqlPath)) {
            throw new Exception('No se encontró el archivo database/sql/database_schema.sql');
        }
        $pdo->exec(File::get($sqlPath));
    }

    protected function switchRuntimeDatabase(array $data): void
    {
        Config::set('database.default', 'pgsql');
        Config::set('database.connections.pgsql.host', $data['db_host']);
        Config::set('database.connections.pgsql.port', $data['db_port']);
        Config::set('database.connections.pgsql.database', $data['database_name']);
        Config::set('database.connections.pgsql.username', $data['db_username']);
        Config::set('database.connections.pgsql.password', $data['db_password']);

        DB::purge('pgsql');
        DB::reconnect('pgsql');
    }

    protected function seedRolesAndAdmin(array $data): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permisos = ['operar', 'gestionar', 'admin'];
        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $rolAdmin = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $rolAdmin->syncPermissions($permisos);

        Role::firstOrCreate(['name' => 'Responsable', 'guard_name' => 'web'])
            ->syncPermissions(['operar', 'gestionar']);

        Role::firstOrCreate(['name' => 'Personal', 'guard_name' => 'web'])
            ->syncPermissions(['operar']);

        $admin = User::create([
            'nombres'          => mb_strtoupper(trim($data['admin_nombres']), 'UTF-8'),
            'apellido_paterno' => mb_strtoupper(trim($data['admin_paterno']), 'UTF-8'),
            'apellido_materno' => !empty($data['admin_materno']) ? mb_strtoupper(trim($data['admin_materno']), 'UTF-8') : null,
            'email'            => strtolower(trim($data['admin_email'])),
            'password'         => Hash::make($data['admin_password']),
            'activo'           => true,
            'fecha_creacion'   => now(),
        ]);

        $admin->assignRole($rolAdmin);
    }

    protected function updateEnvironmentFile(string $encryptedData, string $masterKey, array $data): void
    {
        $envPath = base_path('.env');
        if (!File::exists($envPath)) {
            return;
        }

        $envContent = File::get($envPath);
        $masterKeyHash = Hash::make($masterKey);

        $updates = [
            'APP_INSTALLED'     => 'true',
            'DB_CONNECTION'     => 'pgsql',
            'DB_ENCRYPTED_DATA' => '"' . $encryptedData . '"',
            'APP_MASTER_KEY'    => '"' . $masterKeyHash . '"',
            'DB_HOST'           => $data['db_host'],
            'DB_PORT'           => $data['db_port'],
            'DB_DATABASE'       => $data['database_name'],
            'DB_USERNAME'       => $data['db_username'],
            'DB_PASSWORD'       => "\"{$data['db_password']}\"",
        ];

        foreach ($updates as $key => $value) {
            if (preg_match("/^{$key}=.*/m", $envContent)) {
                $envContent = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $envContent);
            } else {
                $envContent .= "\n{$key}={$value}";
            }
        }

        File::put($envPath, $envContent);
        Artisan::call('config:clear');
    }
}

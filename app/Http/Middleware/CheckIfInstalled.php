<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Exception;

class CheckIfInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $isInstallRoute = $request->is('install') || $request->is('install/*');
        $isInstalled = false;

        // Comprobar archivo testigo y existencia real de la tabla 'usuarios' en PostgreSQL
        if (File::exists(storage_path('installed.lock'))) {
            try {
                DB::connection()->getPdo();
                if (Schema::hasTable('usuarios')) {
                    $isInstalled = true;
                }
            } catch (Exception $e) {
                $isInstalled = false;
            }
        }

        if (!$isInstalled && !$isInstallRoute) {
            return redirect()->route('install.index');
        }

        if ($isInstalled && $isInstallRoute) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}

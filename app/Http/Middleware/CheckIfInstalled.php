<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class CheckIfInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        $isInstalled = File::exists(storage_path('installed.lock'));
        $isInstallRoute = $request->is('install*');

        if ($isInstalled) {
            return $isInstallRoute ? redirect()->route('home') : $next($request);
        }

        return $isInstallRoute ? $next($request) : redirect()->route('install.index');
    }
}

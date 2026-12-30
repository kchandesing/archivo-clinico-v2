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
use App\Services\InstallationService;

class InstallController extends Controller
{
    public function index()
    {
        $provisionalKey = 'HCPY-' . Str::random(4). '-' . Str::random(4) ;
        return view('install.index', compact('provisionalKey'));
    }

    public function store(InstallRequest $request, InstallationService $installer)
    {
        try {
            $installer->runFullInstallation($request->validated());
        } catch (Exception $e) {
            Log::error('Syslog_Instalador: Error durante la instalación - ' . $e->getMessage());
            return redirect()->back()->withErrors(['db_error' => 'Error durante la instalación: ' . $e->getMessage()]);
        }
        return redirect()->route('login')->with('status', 'Instalación completada con éxito. Por favor, inicia sesión con el usuario administrador.');
    }   
    
}

<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\PrestamoController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\SetPostgresAuditUser;
use App\Http\Middleware\PreventBackHistory;

Route::get('/', function () {
    return redirect()->route('login');
});

// Asistente de Instalación
Route::get('/install', [InstallController::class, 'index'])->name('install.index');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');

require __DIR__.'/auth.php';

// Rutas protegidas para personal autenticado y activo
    Route::middleware(['auth', EnsureUserIsActive::class, SetPostgresAuditUser::class, PreventBackHistory::class, 'permission:operar'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Módulo de Gestión de Pacientes (Personal, Responsable y Administrador)
    Route::get('/pacientes', [PacienteController::class, 'index'])->name('pacientes.index');
    Route::get('/pacientes/municipios/{nombreEstado}', [PacienteController::class, 'municipiosAjax'])->name('pacientes.municipios');
    Route::post('/pacientes/create', [PacienteController::class, 'store'])->name('pacientes.store');
    Route::put('/pacientes/{id}', [PacienteController::class, 'update'])->name('pacientes.update');
    Route::get('/pacientes/{id}/pdf/{formato}', [PacienteController::class, 'generarPdf'])->name('pacientes.pdf');

    // Módulo de Préstamos y Rotación de Expedientes
    Route::get('/prestamos', [PrestamoController::class, 'index'])->name('prestamos.index');
    Route::post('/prestamos', [PrestamoController::class, 'store'])->name('prestamos.store');
    Route::post('/prestamos/{id}/rotar', [PrestamoController::class, 'rotar'])->name('prestamos.rotar');
    Route::patch('/prestamos/{id}/devolver', [PrestamoController::class, 'devolver'])->name('prestamos.devolver');


    // Módulo de Gestión de Personal (Responsable y Administrador)
    Route::middleware('permission:gestionar')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}/editar', [UsuarioController::class, 'update'])->name('usuarios.update');
    });

    // Funciones Exclusivas de Administrador
    Route::middleware('permission:admin')->group(function () {
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('usuarios.toggle');
        Route::patch('/usuarios/{usuario}/password', [UsuarioController::class, 'updatePassword'])->name('usuarios.password');

        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');

        Route::get('/rol', [RoleController::class, 'index'])->name('rol.index');
        Route::post('/rol/create', [RoleController::class, 'store'])->name('rol.store');
        Route::put('/rol/{id}/edit', [RoleController::class, 'update'])->name('rol.update');
        Route::delete('/rol/{id}/delete', [RoleController::class, 'destroy'])->name('rol.destroy');
    });
});

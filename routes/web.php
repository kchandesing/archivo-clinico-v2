<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PacienteController;

// Ruta raíz: redirige al login (el middleware CheckIfInstalled intercepta si falta la BD)
Route::get('/', function () {
    return redirect()->route('login');
});

// Rutas del Asistente de Instalación tipo Odoo
Route::get('/install', [InstallController::class, 'index'])->name('install.index');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');

require __DIR__.'/auth.php';

// Rutas protegidas para todo el personal autenticado (Administrador, Responsable y Personal)
    Route::middleware('permission:operar')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Módulo de Gestión de Pacientes (personal y responsable/gerente)
    Route::get('/pacientes', [PacienteController::class, 'index'])->name('pacientes.index');
    Route::get('/pacientes/buscar-ajax', [PacienteController::class, 'buscarAjax'])->name('pacientes.buscarAjax');
    Route::get('/pacientes/municipios/{nombreEstado}', [PacienteController::class, 'municipiosAjax'])->name('pacientes.municipios');
    Route::get('/pacientes/localidades', [PacienteController::class, 'localidadesAjax'])->name('pacientes.localidades');
    Route::post('/pacientes/create', [PacienteController::class, 'store'])->name('pacientes.store');
    Route::get('/pacientes/{id}/editar', [PacienteController::class, 'edit'])->name('pacientes.edit');
    Route::put('/pacientes/{id}', [PacienteController::class, 'update'])->name('pacientes.update');
    Route::delete('/pacientes/{id}', [PacienteController::class, 'destroy'])->name('pacientes.destroy');
    

    // Módulo de Gestión de Personal (Administrador y Responsable/Gerente)
    Route::middleware('permission:gestionar')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}/editar', [UsuarioController::class, 'update'])->name('usuarios.update');
    });

    // Bloqueo y reactivación de cuentas (Exclusivo Administrador)
    Route::middleware('permission:admin')->group(function () {
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('usuarios.toggle');
        Route::patch('/usuarios/{usuario}/password', [UsuarioController::class, 'updatePassword'])->name('usuarios.password');

        });

    // modulo roles
    Route::middleware('permission:admin')->group(function (){
        Route::get('/rol', [RoleController::class, 'index'])->name('rol.index');
        Route::post('/rol/create', [RoleController::class, 'store'])->name('rol.store');
        Route::put('/rol/{id}/edit', [RoleController::class, 'update'])->name('rol.update');
        Route::delete('/rol/{id}/delete', [RoleController::class, 'destroy'])->name('rol.destroy');
        Route::get('/rol/{id}/permisos', [RoleController::class, 'permisos'])->name('rol.permisos');
        Route::get('/rol/{id}/permisos/toggle', [RoleController::class, 'togglePermisos'])->name('rol.togglePermisos');
    });


});



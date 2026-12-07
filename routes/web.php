<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UsuarioController;

// Ruta raíz: redirige al login (el middleware CheckIfInstalled intercepta si falta la BD)
Route::get('/', function () {
    return redirect()->route('login');
});

// Rutas del Asistente de Instalación tipo Odoo
Route::get('/install', [InstallController::class, 'index'])->name('install.index');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');

// Rutas protegidas para todo el personal autenticado (Administrador, Responsable y Personal)
Route::middleware('auth')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Módulo de Gestión de Personal (Administrador y Responsable/Gerente)
    Route::middleware('permission:gestionar-personal')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    });

    // Bloqueo y reactivación de cuentas (Exclusivo Administrador)
    Route::middleware('permission:bloquear-personal')->group(function () {
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('usuarios.toggle');
    });
});

require __DIR__.'/auth.php';

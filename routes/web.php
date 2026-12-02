<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstallController;

// Ruta raíz: redirige al login (o al instalador si no existe la BD)
Route::get('/', function () {
    return redirect()->route('login');
});

// Rutas del Asistente de Instalación tipo Odoo
Route::get('/install', [InstallController::class, 'index'])->name('install.index');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');

// Ruta temporal de destino tras instalar
Route::get('/login', function () {
    return '¡Instalación completada! Listo para configurar el Login con Tablar.';
})->name('login');

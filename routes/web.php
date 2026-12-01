<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Registro e inicio de sesión
Route::middleware('guest')->group(function () {
    Route::view('/registro', 'auth.acceso', [
        'registro' => true,
    ])->name('registro');

    Route::post('/registro', [AuthController::class, 'register']);

    Route::view('/login', 'auth.acceso', [
        'registro' => false,
    ])->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');
});

// Panel y cierre de sesión
Route::middleware('auth')->group(function () {
    Route::view('/panel', 'auth.panel')->name('panel');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});

// Carga los catálogos cuando crees sus rutas.
if (is_file(__DIR__ . '/musica_web.php')) {
    require __DIR__ . '/musica_web.php';
}
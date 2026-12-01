<?php

use App\Http\Controllers\AuthController;
use App\Http\Middleware\JwtActivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::post('/registro', [AuthController::class, 'register']);

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

// Rutas que requieren un token JWT activo
Route::middleware(JwtActivo::class)->group(function () {
    Route::get('/perfil', function (Request $request) {
        return response()->json(
            $request->user()->only(['id', 'nombre', 'email'])
        );
    });

    Route::post('/logout', [AuthController::class, 'logout']);
});

// Carga las rutas de música cuando crees ese archivo.
if (is_file(__DIR__ . '/musica_api.php')) {
    require __DIR__ . '/musica_api.php';
}
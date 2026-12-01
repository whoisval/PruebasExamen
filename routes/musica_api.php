<?php

use App\Http\Controllers\CancionController;
use App\Http\Controllers\CantanteController;
use App\Http\Middleware\JwtActivo;
use Illuminate\Support\Facades\Route;

Route::middleware(JwtActivo::class)->group(function () {
    Route::get(
        'canciones/obtener-duracion/{orden}',
        [CancionController::class, 'duracion']
    )->whereIn('orden', ['asc', 'desc']);

    Route::apiResource('cantantes', CantanteController::class)
        ->parameters(['cantantes' => 'cantante'])
        ->whereNumber('cantante');

    Route::apiResource('canciones', CancionController::class)
        ->parameters(['canciones' => 'cancion'])
        ->whereNumber('cancion');

        Route::patch('cantantes/{cantante}/toggle-active',
        [CantanteController::class, 'toggleActive']
        )->whereNumber('cantante');

        Route::patch(
    'canciones/{cancion}/toggle-active',
    [CancionController::class, 'toggleActive']
)->whereNumber('cancion');
});
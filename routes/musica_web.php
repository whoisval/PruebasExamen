<?php

use App\Http\Controllers\CancionController;
use App\Http\Controllers\CantanteController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('/cantantes', 'musica.catalogo', [
        'tipo' => 'cantantes',
    ]);

    Route::view('/canciones', 'musica.catalogo', [
        'tipo' => 'canciones',
    ]);

    Route::prefix('gestion')->name('gestion.')->group(function () {
        Route::patch(
            'cantantes/{cantante}/toggle-active',
            [CantanteController::class, 'toggleActive']
        )->whereNumber('cantante');

        Route::patch(
            'canciones/{cancion}/toggle-active',
            [CancionController::class, 'toggleActive']
        )->whereNumber('cancion');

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
    });
});
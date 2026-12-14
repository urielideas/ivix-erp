<?php

use App\Http\Controllers\Sitio\ConsultasController;
use App\Http\Middleware\ClaveDelSitio;
use Illuminate\Support\Facades\Route;

/*
 * El puente con www.ivixrobotics.com.
 *
 * El sitio es la boca del embudo: lo que entra por ahí tiene que llegar
 * acá, donde se trabaja. Sin esto, una consulta queda en el sitio y nadie
 * la sigue.
 */
Route::middleware(['throttle:sitio-puerta', ClaveDelSitio::class])
    ->prefix('sitio')
    ->group(function (): void {
        Route::post('consultas', ConsultasController::class);
    });

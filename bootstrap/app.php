<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                 ->prefix('conceptos-novedades')
                 ->group(base_path('routes/web/conceptos_novedades.php'));

            Route::middleware('web')
                 ->prefix('modulos-principales')
                 ->group(base_path('routes/web/modulos_principales.php'));

            Route::middleware('web')
                 ->prefix('liquidaciones')
                 ->group(base_path('routes/web/liquidaciones.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

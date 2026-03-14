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
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            \Illuminate\Http\Middleware\HandleCors::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\SessionTimeout::class,
        ]);

        // Middleware de alias
        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
            'check.status' => \App\Http\Middleware\CheckUserStatus::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            '2fa' => \App\Http\Middleware\TwoFactorMiddleware::class,
            'audit' => \App\Http\Middleware\AuditMiddleware::class,
        ]);

        // Middleware de grupo para rutas protegidas
        $middleware->group([
            'auth.session',
            'check.status',
            'audit',
        ], 'protected');

        // Middleware de grupo para administradores
        $middleware->group([
            'auth.session',
            'check.status',
            'role:admin',
            'audit',
        ], 'admin');

        // Middleware de grupo para API
        $middleware->group([
            'rate.limit',
            'audit',
        ], 'api-protected');

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

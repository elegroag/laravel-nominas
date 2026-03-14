<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            \Illuminate\Http\Middleware\HandleCors::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\SessionTimeout::class,
        ]);

        $middleware->api(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\ApiRateLimit::class,
        ]);

        // Middleware de autenticación
        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
            'check.status' => \App\Http\Middleware\CheckUserStatus::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            '2fa' => \App\Http\Middleware\TwoFactorMiddleware::class,
            'audit' => \App\Http\Middleware\AuditMiddleware::class,
            'rate.limit' => \App\Http\Middleware\ApiRateLimit::class,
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

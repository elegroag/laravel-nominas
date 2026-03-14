<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

require __DIR__.'/web/dashboard.php';
require __DIR__.'/web/auth.php';
require __DIR__.'/web/parametrizacion.php';
require __DIR__.'/web/usuarios.php';
require __DIR__.'/web/usuario-roles.php';
require __DIR__.'/web/profile.php';
require __DIR__.'/web/deducciones_pagos.php';

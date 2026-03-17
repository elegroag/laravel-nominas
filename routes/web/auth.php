<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Jetstream\Jetstream;

Route::prefix('auth')->group(function () {
    Route::get('/login', function () {
        return Inertia::render('Auth/Login');
    })->name('web.login');

    Route::get('/register', function () {
        return Inertia::render('Auth/Register');
    })->name('web.register');

    Route::get('/forgot-password', function () {
        return Inertia::render('Auth/ForgotPassword');
    })->name('web.forgot-password');

    Route::get('/reset-password', function () {
        return Inertia::render('Auth/ResetPassword');
    })->name('web.reset-password');

    Route::get('/verify-email', function () {
        return Inertia::render('Auth/VerifyEmail');
    })->name('web.verify-email');

    Route::get('/logout', function () {
        auth()->logout();
        return redirect()->route('web.login');
    })->name('web.logout')->middleware([
        'auth:sanctum',
        config('jetstream.auth_session'),
        'verified',
    ]);

});

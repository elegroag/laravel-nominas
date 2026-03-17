<?php

use App\Http\Controllers\BancoEmpleadoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\EmpleadoController;
use Illuminate\Support\Facades\Route;

Route::prefix('main-dashboard')->name('main.dashboard.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/empleados', [EmpleadoController::class, 'dashboard'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'dashboard'])->name('contratos');
    Route::get('/bancos', [BancoEmpleadoController::class, 'dashboard'])->name('bancos');
    Route::get('/resumen', [EmpleadoController::class, 'resumen'])->name('resumen');
});

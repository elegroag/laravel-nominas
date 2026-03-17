<?php

use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\BancoEmpleadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Acciones Masivas
|--------------------------------------------------------------------------
|
| Rutas para acciones masivas de módulos principales
|
*/

Route::prefix('main-batch')->name('main.batch.')->middleware(['auth'])->group(function () {
    Route::post('/empleados/activate', [EmpleadoController::class, 'batchActivate'])->name('activate-empleados');
    Route::post('/empleados/deactivate', [EmpleadoController::class, 'batchDeactivate'])->name('deactivate-empleados');
    Route::post('/contratos/terminate', [ContratoController::class, 'batchTerminate'])->name('terminate-contratos');
    Route::post('/contratos/renew', [ContratoController::class, 'batchRenew'])->name('renew-contratos');
    Route::post('/bancos/verify', [BancoEmpleadoController::class, 'batchVerify'])->name('verify-bancos');
});

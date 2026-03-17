<?php

use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\BancoEmpleadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Reportes
|--------------------------------------------------------------------------
|
| Rutas para reportes de módulos principales
|
*/

Route::prefix('main-reportes')->name('main.reportes.')->middleware(['auth'])->group(function () {
    Route::get('/empleados', [EmpleadoController::class, 'report'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'report'])->name('contratos');
    Route::get('/bancos', [BancoEmpleadoController::class, 'report'])->name('bancos');
    Route::get('/contratos/activos', [ContratoController::class, 'activeContractsReport'])->name('contratos-activos');
    Route::get('/empleados/rotacion', [EmpleadoController::class, 'rotationReport'])->name('empleados-rotacion');
    Route::post('/generate', [EmpleadoController::class, 'generateReport'])->name('generate');
    Route::get('/preview', [EmpleadoController::class, 'previewReport'])->name('preview');
});

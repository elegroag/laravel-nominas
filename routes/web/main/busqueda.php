<?php

use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\BancoEmpleadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Búsqueda Global
|--------------------------------------------------------------------------
|
| Rutas para búsqueda global de módulos principales
|
*/

Route::prefix('main-search')->name('main.search.')->middleware(['auth'])->group(function () {
    Route::get('/global', [EmpleadoController::class, 'globalSearch'])->name('global');
    Route::get('/empleados', [EmpleadoController::class, 'searchEmployees'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'searchContracts'])->name('contratos');
    Route::get('/bancos', [BancoEmpleadoController::class, 'searchBanks'])->name('bancos');
});

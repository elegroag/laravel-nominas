<?php

use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\BancoEmpleadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Configuración
|--------------------------------------------------------------------------
|
| Rutas para configuración de módulos principales
|
*/

Route::prefix('configuracion')->name('config.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/empleados', [EmpleadoController::class, 'config'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'config'])->name('contratos');
    Route::post('/empleados/import', [EmpleadoController::class, 'import'])->name('import-empleados');
    Route::post('/contratos/import', [ContratoController::class, 'import'])->name('import-contratos');
    Route::post('/empleados/bulk', [EmpleadoController::class, 'bulkCreate'])->name('bulk-empleados');
    Route::post('/contratos/bulk', [ContratoController::class, 'bulkCreate'])->name('bulk-contratos');
});

<?php

use App\Http\Controllers\DeduccionEmpleadoController;
use Illuminate\Support\Facades\Route;

// Rutas de Deducciones de Empleado
Route::prefix('deducciones-empleado')->name('deducciones_empleado.')->group(function () {
    Route::get('/', [DeduccionEmpleadoController::class, 'index'])->name('index');
    Route::get('/create', [DeduccionEmpleadoController::class, 'create'])->name('create');
    Route::post('/', [DeduccionEmpleadoController::class, 'store'])->name('store');
    Route::get('/{deduccionEmpleado}', [DeduccionEmpleadoController::class, 'show'])->name('show');
    Route::get('/{deduccionEmpleado}/edit', [DeduccionEmpleadoController::class, 'edit'])->name('edit');
    Route::put('/{deduccionEmpleado}', [DeduccionEmpleadoController::class, 'update'])->name('update');
    Route::delete('/{deduccionEmpleado}', [DeduccionEmpleadoController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::get('/api/contrato/{contratoId}', [DeduccionEmpleadoController::class, 'apiByContrato'])->name('api.by_contrato');
    Route::get('/api/stats', [DeduccionEmpleadoController::class, 'apiStats'])->name('api.stats');
    Route::put('/api/{deduccionEmpleado}/cuotas', [DeduccionEmpleadoController::class, 'apiActualizarCuotas'])->name('api.actualizar_cuotas');
});

<?php

use App\Http\Controllers\PagoEmpleadoController;
use Illuminate\Support\Facades\Route;

// Rutas de Pagos de Empleado
Route::prefix('pagos-empleado')->name('pagos_empleado.')->group(function () {
    Route::get('/', [PagoEmpleadoController::class, 'index'])->name('index');
    Route::get('/create', [PagoEmpleadoController::class, 'create'])->name('create');
    Route::post('/', [PagoEmpleadoController::class, 'store'])->name('store');
    Route::get('/{pagoEmpleado}', [PagoEmpleadoController::class, 'show'])->name('show');
    Route::get('/{pagoEmpleado}/edit', [PagoEmpleadoController::class, 'edit'])->name('edit');
    Route::put('/{pagoEmpleado}', [PagoEmpleadoController::class, 'update'])->name('update');
    Route::delete('/{pagoEmpleado}', [PagoEmpleadoController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::get('/api/orden/{ordenPagoId}', [PagoEmpleadoController::class, 'apiByOrden'])->name('api.by_orden');
    Route::put('/api/{pagoEmpleado}/procesar', [PagoEmpleadoController::class, 'apiProcesar'])->name('api.procesar');
    Route::put('/api/{pagoEmpleado}/confirmar', [PagoEmpleadoController::class, 'apiConfirmar'])->name('api.confirmar');
    Route::put('/api/{pagoEmpleado}/rechazar', [PagoEmpleadoController::class, 'apiRechazar'])->name('api.rechazar');
    Route::get('/api/stats', [PagoEmpleadoController::class, 'apiStats'])->name('api.stats');
    Route::post('/api/procesar-masivo', [PagoEmpleadoController::class, 'apiProcesarMasivo'])->name('api.procesar_masivo');
    Route::post('/api/confirmar-masivo', [PagoEmpleadoController::class, 'apiConfirmarMasivo'])->name('api.confirmar_masivo');
});

<?php

use App\Http\Controllers\OrdenPagoController;
use Illuminate\Support\Facades\Route;

// Rutas de Órdenes de Pago
Route::prefix('ordenes-pago')->name('ordenes_pago.')->group(function () {
    Route::get('/', [OrdenPagoController::class, 'index'])->name('index');
    Route::get('/create', [OrdenPagoController::class, 'create'])->name('create');
    Route::post('/', [OrdenPagoController::class, 'store'])->name('store');
    Route::get('/{ordenPago}', [OrdenPagoController::class, 'show'])->name('show');
    Route::get('/{ordenPago}/edit', [OrdenPagoController::class, 'edit'])->name('edit');
    Route::put('/{ordenPago}', [OrdenPagoController::class, 'update'])->name('update');
    Route::delete('/{ordenPago}', [OrdenPagoController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::post('/api/{ordenPago}/generar-ach', [OrdenPagoController::class, 'apiGenerarACH'])->name('api.generar_ach');
    Route::get('/api/stats', [OrdenPagoController::class, 'apiStats'])->name('api.stats');
    Route::get('/api/{ordenPago}/descargar-ach', [OrdenPagoController::class, 'apiDescargarACH'])->name('api.descargar_ach');
});

<?php

use App\Http\Controllers\LiquidacionDefinitivaController;
use Illuminate\Support\Facades\Route;

// Rutas de Liquidaciones Definitivas
Route::prefix('liquidaciones-definitivas')->name('liquidaciones_definitivas.')->group(function () {
    Route::get('/', [LiquidacionDefinitivaController::class, 'index'])->name('index');
    Route::get('/create', [LiquidacionDefinitivaController::class, 'create'])->name('create');
    Route::post('/', [LiquidacionDefinitivaController::class, 'store'])->name('store');
    Route::get('/{liquidacionDefinitiva}', [LiquidacionDefinitivaController::class, 'show'])->name('show');
    Route::get('/{liquidacionDefinitiva}/edit', [LiquidacionDefinitivaController::class, 'edit'])->name('edit');
    Route::put('/{liquidacionDefinitiva}', [LiquidacionDefinitivaController::class, 'update'])->name('update');
    Route::delete('/{liquidacionDefinitiva}', [LiquidacionDefinitivaController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::post('/api/calcular', [LiquidacionDefinitivaController::class, 'apiCalcular'])->name('api.calcular');
    Route::get('/api/stats', [LiquidacionDefinitivaController::class, 'apiStats'])->name('api.stats');
    Route::put('/api/{liquidacionDefinitiva}/aprobar', [LiquidacionDefinitivaController::class, 'apiAprobar'])->name('api.aprobar');
    Route::put('/api/{liquidacionDefinitiva}/pagar', [LiquidacionDefinitivaController::class, 'apiPagar'])->name('api.pagar');
});

<?php

use App\Http\Controllers\LiquidacionSSController;
use Illuminate\Support\Facades\Route;

// Rutas de Liquidaciones de Seguridad Social
Route::prefix('liquidaciones-ss')->name('liquidaciones_ss.')->group(function () {
    Route::get('/', [LiquidacionSSController::class, 'index'])->name('index');
    Route::get('/create', [LiquidacionSSController::class, 'create'])->name('create');
    Route::post('/', [LiquidacionSSController::class, 'store'])->name('store');
    Route::get('/{liquidacionSS}', [LiquidacionSSController::class, 'show'])->name('show');
    Route::get('/{liquidacionSS}/edit', [LiquidacionSSController::class, 'edit'])->name('edit');
    Route::put('/{liquidacionSS}', [LiquidacionSSController::class, 'update'])->name('update');
    Route::delete('/{liquidacionSS}', [LiquidacionSSController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::post('/api/{liquidacionSS}/calcular', [LiquidacionSSController::class, 'apiCalcular'])->name('api.calcular');
    Route::post('/api/{liquidacionSS}/generar-pila', [LiquidacionSSController::class, 'apiGenerarPILA'])->name('api.generar_pila');
    Route::get('/api/stats', [LiquidacionSSController::class, 'apiStats'])->name('api.stats');
    Route::get('/api/{liquidacionSS}/descargar-pila', [LiquidacionSSController::class, 'apiDescargarPILA'])->name('api.descargar_pila');
});

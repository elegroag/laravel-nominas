<?php

use App\Http\Controllers\LiquidacionController;
use Illuminate\Support\Facades\Route;

// Rutas de Reportes para Liquidaciones
Route::prefix('liquidaciones-reportes')->name('liquidaciones.reportes.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/liquidaciones', [LiquidacionController::class, 'index'])->name('liquidaciones');
    Route::get('/liquidaciones/{liquidacion}', [LiquidacionController::class, 'show'])->name('liquidaciones-detalle');
    Route::post('/liquidaciones/exportar', [LiquidacionController::class, 'exportar'])->name('liquidaciones-exportar');
});

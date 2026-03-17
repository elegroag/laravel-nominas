<?php

use App\Http\Controllers\LiquidacionController;
use Illuminate\Support\Facades\Route;

// Rutas de Dashboard y Estadísticas para Liquidaciones
Route::prefix('liquidaciones-dashboard')->name('liquidaciones.dashboard.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/liquidaciones', [LiquidacionController::class, 'index'])->name('liquidaciones');
    Route::get('/liquidaciones-resumen', [LiquidacionController::class, 'apiStats'])->name('liquidaciones-resumen');
});

<?php

use App\Http\Controllers\ConceptoController;
use App\Http\Controllers\NovedadController;
use Illuminate\Support\Facades\Route;

Route::prefix('conceptos-dashboard')->name('conceptos.dashboard.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/conceptos', [ConceptoController::class, 'dashboard'])->name('conceptos');
    Route::get('/novedades', [NovedadController::class, 'dashboard'])->name('novedades');
    Route::get('/resumen', [ConceptoController::class, 'resumen'])->name('resumen');
});

// Rutas de Reportes
Route::prefix('conceptos-reportes')->name('conceptos.reportes.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/conceptos', [ConceptoController::class, 'report'])->name('conceptos');
    Route::get('/novedades', [NovedadController::class, 'report'])->name('novedades');
    Route::get('/periodos', [NovedadController::class, 'periodReport'])->name('periodos');
    Route::post('/generate', [ConceptoController::class, 'generateReport'])->name('generate');
});

// Rutas de Configuración
Route::prefix('conceptos-configuracion')->name('conceptos.config.')->middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/conceptos', [ConceptoController::class, 'config'])->name('conceptos');
    Route::post('/conceptos/import', [ConceptoController::class, 'import'])->name('import-conceptos');
    Route::post('/conceptos/export', [ConceptoController::class, 'exportConfig'])->name('export-conceptos');
});

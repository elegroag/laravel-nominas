<?php

use App\Http\Controllers\LiquidacionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Liquidación de Nómina
|--------------------------------------------------------------------------
|
| Aquí se definen todas las rutas web para el módulo de Liquidación de Nómina.
| Incluyen rutas CRUD, acciones especiales y AJAX para consumo frontend.
| Todas las rutas usan Inertia para vistas y JSON para respuestas AJAX.
|
*/

// Grupo de rutas para Liquidaciones
Route::prefix('liquidaciones')->name('liquidaciones.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de Liquidaciones
    Route::get('/', [LiquidacionController::class, 'index'])->name('index');
    Route::get('/create', [LiquidacionController::class, 'create'])->name('create');
    Route::post('/', [LiquidacionController::class, 'store'])->name('store');
    Route::get('/{liquidacion}', [LiquidacionController::class, 'show'])->name('show');
    Route::get('/{liquidacion}/edit', [LiquidacionController::class, 'edit'])->name('edit');
    Route::put('/{liquidacion}', [LiquidacionController::class, 'update'])->name('update');
    Route::delete('/{liquidacion}', [LiquidacionController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para Liquidaciones
    Route::post('/{liquidacion}/calcular', [LiquidacionController::class, 'calcular'])->name('calcular');
    Route::post('/{liquidacion}/pasar-a-revision', [LiquidacionController::class, 'pasarARevision'])->name('pasar-a-revision');
    Route::post('/{liquidacion}/aprobar', [LiquidacionController::class, 'aprobar'])->name('aprobar');
    Route::post('/{liquidacion}/cerrar', [LiquidacionController::class, 'cerrar'])->name('cerrar');
    Route::get('/{liquidacion}/detalles', [LiquidacionController::class, 'detalles'])->name('detalles');
    Route::get('/{liquidacion}/exportar', [LiquidacionController::class, 'exportar'])->name('exportar');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [LiquidacionController::class, 'apiList'])->name('list');
    Route::get('/stats', [LiquidacionController::class, 'apiStats'])->name('stats');
    Route::get('/{liquidacion}/api-details', [LiquidacionController::class, 'apiDetails'])->name('api-details');
});

// Rutas de Dashboard y Estadísticas para Liquidaciones
Route::prefix('dashboard')->name('dashboard.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/liquidaciones', [LiquidacionController::class, 'index'])->name('liquidaciones');
    Route::get('/liquidaciones-resumen', [LiquidacionController::class, 'apiStats'])->name('liquidaciones-resumen');
});

// Rutas de Reportes para Liquidaciones
Route::prefix('reportes')->name('reportes.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/liquidaciones', [LiquidacionController::class, 'index'])->name('liquidaciones');
    Route::get('/liquidaciones/{liquidacion}', [LiquidacionController::class, 'show'])->name('liquidaciones-detalle');
    Route::post('/liquidaciones/exportar', [LiquidacionController::class, 'exportar'])->name('liquidaciones-exportar');
});

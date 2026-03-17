<?php

use App\Http\Controllers\ConceptoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Conceptos
|--------------------------------------------------------------------------
|
| Rutas para el módulo de Conceptos
|
*/

Route::prefix('conceptos')->name('conceptos.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de Conceptos
    Route::get('/', [ConceptoController::class, 'index'])->name('index');
    Route::get('/create', [ConceptoController::class, 'create'])->name('create');
    Route::post('/', [ConceptoController::class, 'store'])->name('store');
    Route::get('/{concepto}', [ConceptoController::class, 'show'])->name('show');
    Route::get('/{concepto}/edit', [ConceptoController::class, 'edit'])->name('edit');
    Route::put('/{concepto}', [ConceptoController::class, 'update'])->name('update');
    Route::delete('/{concepto}', [ConceptoController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para Conceptos
    Route::post('/{concepto}/toggle', [ConceptoController::class, 'toggle'])->name('toggle');
    Route::get('/{concepto}/validate-formula', [ConceptoController::class, 'validateFormula'])->name('validate-formula');
    Route::get('/search', [ConceptoController::class, 'search'])->name('search');
    Route::get('/export', [ConceptoController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [ConceptoController::class, 'apiList'])->name('list');
    Route::get('/stats', [ConceptoController::class, 'apiStats'])->name('stats');
    Route::get('/{concepto}/details', [ConceptoController::class, 'apiDetails'])->name('details');
});

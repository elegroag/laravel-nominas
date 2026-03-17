<?php

use App\Http\Controllers\ConceptoEmpresaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Conceptos Empresa
|--------------------------------------------------------------------------
|
| Rutas para el módulo de Conceptos Empresa
|
*/

Route::prefix('conceptos-empresa')->name('conceptos-empresa.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de ConceptosEmpresa
    Route::get('/', [ConceptoEmpresaController::class, 'index'])->name('index');
    Route::get('/create', [ConceptoEmpresaController::class, 'create'])->name('create');
    Route::post('/', [ConceptoEmpresaController::class, 'store'])->name('store');
    Route::get('/{conceptoEmpresa}', [ConceptoEmpresaController::class, 'show'])->name('show');
    Route::get('/{conceptoEmpresa}/edit', [ConceptoEmpresaController::class, 'edit'])->name('edit');
    Route::put('/{conceptoEmpresa}', [ConceptoEmpresaController::class, 'update'])->name('update');
    Route::delete('/{conceptoEmpresa}', [ConceptoEmpresaController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para ConceptosEmpresa
    Route::post('/{conceptoEmpresa}/toggle', [ConceptoEmpresaController::class, 'toggle'])->name('toggle');
    Route::post('/{conceptoEmpresa}/duplicate', [ConceptoEmpresaController::class, 'duplicate'])->name('duplicate');
    Route::get('/search', [ConceptoEmpresaController::class, 'search'])->name('search');
    Route::get('/export', [ConceptoEmpresaController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/by-empresa/{empresa}', [ConceptoEmpresaController::class, 'apiByEmpresa'])->name('by-empresa');
    Route::get('/by-concepto/{concepto}', [ConceptoEmpresaController::class, 'apiByConcepto'])->name('by-concepto');
    Route::get('/stats', [ConceptoEmpresaController::class, 'apiStats'])->name('stats');
});

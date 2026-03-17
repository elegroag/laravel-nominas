<?php

use App\Http\Controllers\TipoNovedadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Tipos Novedad
|--------------------------------------------------------------------------
|
| Rutas para el módulo de Tipos Novedad
|
*/

Route::prefix('tipos-novedad')->name('tipos-novedad.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de TiposNovedad
    Route::get('/', [TipoNovedadController::class, 'index'])->name('index');
    Route::get('/create', [TipoNovedadController::class, 'create'])->name('create');
    Route::post('/', [TipoNovedadController::class, 'store'])->name('store');
    Route::get('/{tipoNovedad}', [TipoNovedadController::class, 'show'])->name('show');
    Route::get('/{tipoNovedad}/edit', [TipoNovedadController::class, 'edit'])->name('edit');
    Route::put('/{tipoNovedad}', [TipoNovedadController::class, 'update'])->name('update');
    Route::delete('/{tipoNovedad}', [TipoNovedadController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para TiposNovedad
    Route::post('/{tipoNovedad}/toggle', [TipoNovedadController::class, 'toggle'])->name('toggle');
    Route::get('/{tipoNovedad}/validate', [TipoNovedadController::class, 'validate'])->name('validate');
    Route::get('/search', [TipoNovedadController::class, 'search'])->name('search');
    Route::get('/export', [TipoNovedadController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [TipoNovedadController::class, 'apiList'])->name('list');
    Route::get('/by-categoria/{categoria}', [TipoNovedadController::class, 'apiByCategoria'])->name('by-categoria');
    Route::get('/stats', [TipoNovedadController::class, 'apiStats'])->name('stats');
    Route::get('/suggestions', [TipoNovedadController::class, 'apiSuggestions'])->name('suggestions');
});

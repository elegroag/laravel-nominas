<?php

use App\Http\Controllers\OperadorSSController;
use Illuminate\Support\Facades\Route;

// Rutas de Operadores de Seguridad Social
Route::prefix('operadores-ss')->name('operadores_ss.')->group(function () {
    Route::get('/', [OperadorSSController::class, 'index'])->name('index');
    Route::get('/create', [OperadorSSController::class, 'create'])->name('create');
    Route::post('/', [OperadorSSController::class, 'store'])->name('store');
    Route::get('/{operadorSS}', [OperadorSSController::class, 'show'])->name('show');
    Route::get('/{operadorSS}/edit', [OperadorSSController::class, 'edit'])->name('edit');
    Route::put('/{operadorSS}', [OperadorSSController::class, 'update'])->name('update');
    Route::delete('/{operadorSS}', [OperadorSSController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::get('/api/tipo/{tipo}', [OperadorSSController::class, 'apiByTipo'])->name('api.by_tipo');
    Route::get('/api/activos', [OperadorSSController::class, 'apiActivos'])->name('api.activos');
    Route::get('/api/stats', [OperadorSSController::class, 'apiStats'])->name('api.stats');
    Route::put('/api/{operadorSS}/toggle-status', [OperadorSSController::class, 'apiToggleStatus'])->name('api.toggle_status');
    Route::post('/api/importar', [OperadorSSController::class, 'apiImportar'])->name('api.importar');
    Route::get('/api/exportar', [OperadorSSController::class, 'apiExportar'])->name('api.exportar');
});

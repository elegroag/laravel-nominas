<?php

use App\Http\Controllers\Parametrizacion\ModuleController;
use Illuminate\Support\Facades\Route;

// Módulos
Route::prefix('modulos')->name('modulos.')->group(function () {
    Route::get('/', [ModuleController::class, 'index'])->name('index');
    Route::get('/create', [ModuleController::class, 'create'])->name('create');
    Route::post('/', [ModuleController::class, 'store'])->name('store');
    Route::get('/{modulo}', [ModuleController::class, 'show'])->name('show');
    Route::get('/{modulo}/edit', [ModuleController::class, 'edit'])->name('edit');
    Route::put('/{modulo}', [ModuleController::class, 'update'])->name('update');
    Route::delete('/{modulo}', [ModuleController::class, 'destroy'])->name('destroy');

    // Acciones adicionales
    Route::post('/{modulo}/toggle-status', [ModuleController::class, 'toggleStatus'])->name('toggle-status');
    Route::post('/reorder', [ModuleController::class, 'reorder'])->name('reorder');

    // API para selects
    Route::get('/api/search', [ModuleController::class, 'apiIndex'])->name('api.search');
});

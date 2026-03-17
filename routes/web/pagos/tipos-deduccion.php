<?php

use App\Http\Controllers\TipoDeduccionController;
use Illuminate\Support\Facades\Route;

Route::prefix('tipos-deduccion')->name('tipos_deduccion.')->group(function () {
    Route::get('/', [TipoDeduccionController::class, 'index'])->name('index');
    Route::get('/create', [TipoDeduccionController::class, 'create'])->name('create');
    Route::post('/', [TipoDeduccionController::class, 'store'])->name('store');
    Route::get('/{tipoDeduccion}', [TipoDeduccionController::class, 'show'])->name('show');
    Route::get('/{tipoDeduccion}/edit', [TipoDeduccionController::class, 'edit'])->name('edit');
    Route::put('/{tipoDeduccion}', [TipoDeduccionController::class, 'update'])->name('update');
    Route::delete('/{tipoDeduccion}', [TipoDeduccionController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::get('/api/list', [TipoDeduccionController::class, 'apiList'])->name('api.list');
    Route::get('/api/{tipoDeduccion}', [TipoDeduccionController::class, 'apiShow'])->name('api.show');
    Route::get('/api/stats', [TipoDeduccionController::class, 'apiStats'])->name('api.stats');
});

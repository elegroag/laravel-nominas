<?php

use App\Http\Controllers\AfiliacionSSController;
use Illuminate\Support\Facades\Route;

// Rutas de Afiliaciones de Seguridad Social
Route::prefix('afiliaciones-ss')->name('afiliaciones_ss.')->group(function () {
    Route::get('/', [AfiliacionSSController::class, 'index'])->name('index');
    Route::get('/create', [AfiliacionSSController::class, 'create'])->name('create');
    Route::post('/', [AfiliacionSSController::class, 'store'])->name('store');
    Route::get('/{afiliacionSS}', [AfiliacionSSController::class, 'show'])->name('show');
    Route::get('/{afiliacionSS}/edit', [AfiliacionSSController::class, 'edit'])->name('edit');
    Route::put('/{afiliacionSS}', [AfiliacionSSController::class, 'update'])->name('update');
    Route::delete('/{afiliacionSS}', [AfiliacionSSController::class, 'destroy'])->name('destroy');

    // Rutas API
    Route::get('/api/contrato/{contratoId}', [AfiliacionSSController::class, 'apiByContrato'])->name('api.by_contrato');
    Route::get('/api/tipo/{tipo}', [AfiliacionSSController::class, 'apiByTipo'])->name('api.by_tipo');
    Route::put('/api/{afiliacionSS}/finalizar', [AfiliacionSSController::class, 'apiFinalizar'])->name('api.finalizar');
    Route::get('/api/stats', [AfiliacionSSController::class, 'apiStats'])->name('api.stats');
    Route::post('/api/crear-masivas', [AfiliacionSSController::class, 'apiCrearMasivas'])->name('api.crear_masivas');
    Route::put('/api/{afiliacionSS}/transferir', [AfiliacionSSController::class, 'apiTransferir'])->name('api.transferir');
});

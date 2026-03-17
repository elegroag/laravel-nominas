<?php

use App\Http\Controllers\NovedadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Novedades
|--------------------------------------------------------------------------
|
| Rutas para el módulo de Novedades
|
*/

Route::prefix('novedades')->name('novedades.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de Novedades
    Route::get('/', [NovedadController::class, 'index'])->name('index');
    Route::get('/create', [NovedadController::class, 'create'])->name('create');
    Route::post('/', [NovedadController::class, 'store'])->name('store');
    Route::get('/{novedad}', [NovedadController::class, 'show'])->name('show');
    Route::get('/{novedad}/edit', [NovedadController::class, 'edit'])->name('edit');
    Route::put('/{novedad}', [NovedadController::class, 'update'])->name('update');
    Route::delete('/{novedad}', [NovedadController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para Novedades
    Route::post('/{novedad}/approve', [NovedadController::class, 'approve'])->name('approve');
    Route::post('/{novedad}/reject', [NovedadController::class, 'reject'])->name('reject');
    Route::post('/{novedad}/calculate', [NovedadController::class, 'calculate'])->name('calculate');
    Route::post('/{novedad}/duplicate', [NovedadController::class, 'duplicate'])->name('duplicate');
    Route::get('/search', [NovedadController::class, 'search'])->name('search');
    Route::get('/export', [NovedadController::class, 'export'])->name('export');

    // Rutas de aprobación masiva
    Route::prefix('batch')->name('batch.')->group(function () {
        Route::post('/approve', [NovedadController::class, 'batchApprove'])->name('approve');
        Route::post('/reject', [NovedadController::class, 'batchReject'])->name('reject');
        Route::post('/delete', [NovedadController::class, 'batchDelete'])->name('delete');
    });

    // Rutas AJAX para consumo frontend
    Route::get('/list', [NovedadController::class, 'apiList'])->name('list');
    Route::get('/by-contrato/{contrato}', [NovedadController::class, 'apiByContrato'])->name('by-contrato');
    Route::get('/by-periodo/{periodo}', [NovedadController::class, 'apiByPeriodo'])->name('by-periodo');
    Route::get('/by-tipo/{tipo}', [NovedadController::class, 'apiByTipo'])->name('by-tipo');
    Route::get('/stats', [NovedadController::class, 'apiStats'])->name('stats');
    Route::get('/pending', [NovedadController::class, 'apiPending'])->name('pending');
});

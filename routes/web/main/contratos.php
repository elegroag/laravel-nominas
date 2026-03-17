<?php

use App\Http\Controllers\ContratoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Contratos
|--------------------------------------------------------------------------
|
| Rutas para el módulo de Contratos
|
*/

Route::prefix('contratos')->name('contratos.')->middleware(['auth'])->group(function () {

    // Rutas principales de Contratos
    Route::get('/', [ContratoController::class, 'index'])->name('index');
    Route::get('/create', [ContratoController::class, 'create'])->name('create');
    Route::post('/', [ContratoController::class, 'store'])->name('store');
    Route::get('/{contrato}', [ContratoController::class, 'show'])->name('show');
    Route::get('/{contrato}/edit', [ContratoController::class, 'edit'])->name('edit');
    Route::put('/{contrato}', [ContratoController::class, 'update'])->name('update');
    Route::delete('/{contrato}', [ContratoController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para Contratos
    Route::post('/{contrato}/toggle', [ContratoController::class, 'toggle'])->name('toggle');
    Route::post('/{contrato}/terminate', [ContratoController::class, 'terminate'])->name('terminate');
    Route::post('/{contrato}/renew', [ContratoController::class, 'renew'])->name('renew');
    Route::get('/{contrato}/payments', [ContratoController::class, 'payments'])->name('payments');
    Route::get('/{contrato}/history', [ContratoController::class, 'history'])->name('history');
    Route::get('/search', [ContratoController::class, 'search'])->name('search');
    Route::get('/export', [ContratoController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [ContratoController::class, 'apiList'])->name('list');
    Route::get('/stats', [ContratoController::class, 'apiStats'])->name('stats');
    Route::get('/{contrato}/details', [ContratoController::class, 'apiDetails'])->name('details');
    Route::get('/active', [ContratoController::class, 'apiActive'])->name('active');
    Route::get('/by-employee/{employee}', [ContratoController::class, 'apiByEmployee'])->name('by-employee');
    Route::get('/by-position/{position}', [ContratoController::class, 'apiByPosition'])->name('by-position');
    Route::get('/expiring', [ContratoController::class, 'apiExpiring'])->name('expiring');
});

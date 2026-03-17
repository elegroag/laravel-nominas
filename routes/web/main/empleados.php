<?php

use App\Http\Controllers\EmpleadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Empleados
|--------------------------------------------------------------------------
|
| Rutas para el módulo de Empleados
|
*/

Route::prefix('empleados')->name('empleados.')->middleware(['auth'])->group(function () {

    // Rutas principales de Empleados
    Route::get('/', [EmpleadoController::class, 'index'])->name('index');
    Route::get('/create', [EmpleadoController::class, 'create'])->name('create');
    Route::post('/', [EmpleadoController::class, 'store'])->name('store');
    Route::get('/{empleado}', [EmpleadoController::class, 'show'])->name('show');
    Route::get('/{empleado}/edit', [EmpleadoController::class, 'edit'])->name('edit');
    Route::put('/{empleado}', [EmpleadoController::class, 'update'])->name('update');
    Route::delete('/{empleado}', [EmpleadoController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para Empleados
    Route::post('/{empleado}/toggle', [EmpleadoController::class, 'toggle'])->name('toggle');
    Route::post('/{empleado}/reactivate', [EmpleadoController::class, 'reactivate'])->name('reactivate');
    Route::get('/{empleado}/contracts', [EmpleadoController::class, 'contracts'])->name('contracts');
    Route::get('/{empleado}/banks', [EmpleadoController::class, 'banks'])->name('banks');
    Route::get('/{empleado}/history', [EmpleadoController::class, 'history'])->name('history');
    Route::get('/search', [EmpleadoController::class, 'search'])->name('search');
    Route::get('/export', [EmpleadoController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [EmpleadoController::class, 'apiList'])->name('list');
    Route::get('/stats', [EmpleadoController::class, 'apiStats'])->name('stats');
    Route::get('/{empleado}/details', [EmpleadoController::class, 'apiDetails'])->name('details');
    Route::get('/active', [EmpleadoController::class, 'apiActive'])->name('active');
    Route::get('/by-department/{department}', [EmpleadoController::class, 'apiByDepartment'])->name('by-department');
});

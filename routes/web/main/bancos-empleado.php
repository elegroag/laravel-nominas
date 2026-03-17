<?php

use App\Http\Controllers\BancoEmpleadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Bancos Empleado
|--------------------------------------------------------------------------
|
| Rutas para el módulo de Bancos Empleado
|
*/

Route::prefix('bancos-empleado')->name('bancos-empleado.')->middleware(['auth'])->group(function () {

    // Rutas principales de BancosEmpleado
    Route::get('/', [BancoEmpleadoController::class, 'index'])->name('index');
    Route::get('/create', [BancoEmpleadoController::class, 'create'])->name('create');
    Route::post('/', [BancoEmpleadoController::class, 'store'])->name('store');
    Route::get('/{bancoEmpleado}', [BancoEmpleadoController::class, 'show'])->name('show');
    Route::get('/{bancoEmpleado}/edit', [BancoEmpleadoController::class, 'edit'])->name('edit');
    Route::put('/{bancoEmpleado}', [BancoEmpleadoController::class, 'update'])->name('update');
    Route::delete('/{bancoEmpleado}', [BancoEmpleadoController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para BancosEmpleado
    Route::post('/{bancoEmpleado}/toggle', [BancoEmpleadoController::class, 'toggle'])->name('toggle');
    Route::post('/{bancoEmpleado}/verify', [BancoEmpleadoController::class, 'verify'])->name('verify');
    Route::post('/{bancoEmpleado}/set-primary', [BancoEmpleadoController::class, 'setPrimary'])->name('set-primary');
    Route::post('/{bancoEmpleado}/marcar-como-principal', [BancoEmpleadoController::class, 'marcarComoPrincipal'])->name('marcar-como-principal');
    Route::get('/{bancoEmpleado}/transactions', [BancoEmpleadoController::class, 'transactions'])->name('transactions');
    Route::get('/{bancoEmpleado}/history', [BancoEmpleadoController::class, 'history'])->name('history');
    Route::get('/search', [BancoEmpleadoController::class, 'search'])->name('search');
    Route::get('/export', [BancoEmpleadoController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [BancoEmpleadoController::class, 'apiList'])->name('list');
    Route::get('/stats', [BancoEmpleadoController::class, 'apiStats'])->name('stats');
    Route::get('/{bancoEmpleado}/details', [BancoEmpleadoController::class, 'apiDetails'])->name('details');
    Route::get('/by-employee/{employee}', [BancoEmpleadoController::class, 'apiByEmployee'])->name('by-employee');
    Route::get('/by-bank/{bank}', [BancoEmpleadoController::class, 'apiByBank'])->name('by-bank');
    Route::get('/primary/{employee}', [BancoEmpleadoController::class, 'apiPrimary'])->name('primary');
    Route::get('/verified', [BancoEmpleadoController::class, 'apiVerified'])->name('verified');
});

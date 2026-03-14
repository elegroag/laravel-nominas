<?php

use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\BancosEmpleadoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Módulos Principales (v4.0)
|--------------------------------------------------------------------------
|
| Aquí se definen todas las rutas web para los módulos de Empleados,
| Contratos y BancosEmpleado. Incluyen rutas CRUD, acciones especiales y AJAX.
| Todas las rutas usan Inertia para vistas y JSON para respuestas AJAX.
|
*/

// Grupo de rutas para Empleados
Route::prefix('empleados')->name('empleados.')->middleware(['auth', 'verified'])->group(function () {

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

// Grupo de rutas para Contratos
Route::prefix('contratos')->name('contratos.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de Contratos
    Route::get('/', [ContratoController::class, 'index'])->name('index');
    Route::get('/create', [ContratoController::class, 'create'])->name('create');
    Route::post('/', [ContratoController::class, 'store'])->name('store');
    Route::get('/{contrato}', [ContratoController::class, 'show'])->name('show');
    Route::get('/{contrato}/edit', [ContratoController::class, 'edit'])->name('edit');
    Route::put('/{contrato}', [ContratoController::class, 'update'])->name('update');
    Route::delete('/{contrato}', [ContratoController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para Contratos
    Route::post('/{contrato}/terminate', [ContratoController::class, 'terminate'])->name('terminate');
    Route::post('/{contrato}/suspend', [ContratoController::class, 'suspend'])->name('suspend');
    Route::post('/{contrato}/reactivate', [ContratoController::class, 'reactivate'])->name('reactivate');
    Route::post('/{contrato}/renew', [ContratoController::class, 'renew'])->name('renew');
    Route::get('/{contrato}/payments', [ContratoController::class, 'payments'])->name('payments');
    Route::get('/{contrato}/novedades', [ContratoController::class, 'novedades'])->name('novedades');
    Route::get('/{contrato}/history', [ContratoController::class, 'history'])->name('history');
    Route::get('/search', [ContratoController::class, 'search'])->name('search');
    Route::get('/export', [ContratoController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [ContratoController::class, 'apiList'])->name('list');
    Route::get('/stats', [ContratoController::class, 'apiStats'])->name('stats');
    Route::get('/{contrato}/details', [ContratoController::class, 'apiDetails'])->name('details');
    Route::get('/active', [ContratoController::class, 'apiActive'])->name('active');
    Route::get('/by-employee/{employee}', [ContratoController::class, 'apiByEmployee'])->name('by-employee');
    Route::get('/by-type/{type}', [ContratoController::class, 'apiByType'])->name('by-type');
    Route::get('/expiring', [ContratoController::class, 'apiExpiring'])->name('expiring');
    Route::get('/by-status/{status}', [ContratoController::class, 'apiByStatus'])->name('by-status');
});

// Grupo de rutas para BancosEmpleado
Route::prefix('bancos-empleado')->name('bancos-empleado.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de BancosEmpleado
    Route::get('/', [BancosEmpleadoController::class, 'index'])->name('index');
    Route::get('/create', [BancosEmpleadoController::class, 'create'])->name('create');
    Route::post('/', [BancosEmpleadoController::class, 'store'])->name('store');
    Route::get('/{bancoEmpleado}', [BancosEmpleadoController::class, 'show'])->name('show');
    Route::get('/{bancoEmpleado}/edit', [BancosEmpleadoController::class, 'edit'])->name('edit');
    Route::put('/{bancoEmpleado}', [BancosEmpleadoController::class, 'update'])->name('update');
    Route::delete('/{bancoEmpleado}', [BancosEmpleadoController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para BancosEmpleado
    Route::post('/{bancoEmpleado}/toggle', [BancosEmpleadoController::class, 'toggle'])->name('toggle');
    Route::post('/{bancoEmpleado}/verify', [BancosEmpleadoController::class, 'verify'])->name('verify');
    Route::post('/{bancoEmpleado}/set-primary', [BancosEmpleadoController::class, 'setPrimary'])->name('set-primary');
    Route::get('/{bancoEmpleado}/transactions', [BancosEmpleadoController::class, 'transactions'])->name('transactions');
    Route::get('/{bancoEmpleado}/history', [BancosEmpleadoController::class, 'history'])->name('history');
    Route::get('/search', [BancosEmpleadoController::class, 'search'])->name('search');
    Route::get('/export', [BancosEmpleadoController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [BancosEmpleadoController::class, 'apiList'])->name('list');
    Route::get('/stats', [BancosEmpleadoController::class, 'apiStats'])->name('stats');
    Route::get('/{bancoEmpleado}/details', [BancosEmpleadoController::class, 'apiDetails'])->name('details');
    Route::get('/by-employee/{employee}', [BancosEmpleadoController::class, 'apiByEmployee'])->name('by-employee');
    Route::get('/by-bank/{bank}', [BancosEmpleadoController::class, 'apiByBank'])->name('by-bank');
    Route::get('/primary/{employee}', [BancosEmpleadoController::class, 'apiPrimary'])->name('primary');
    Route::get('/verified', [BancosEmpleadoController::class, 'apiVerified'])->name('verified');
});

// Rutas de Dashboard y Estadísticas para módulos principales
Route::prefix('dashboard')->name('dashboard.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/empleados', [EmpleadoController::class, 'dashboard'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'dashboard'])->name('contratos');
    Route::get('/bancos', [BancosEmpleadoController::class, 'dashboard'])->name('bancos');
    Route::get('/resumen', [EmpleadoController::class, 'resumen'])->name('resumen');
});

// Rutas de Reportes para módulos principales
Route::prefix('reportes')->name('reportes.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/empleados', [EmpleadoController::class, 'report'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'report'])->name('contratos');
    Route::get('/bancos', [BancosEmpleadoController::class, 'report'])->name('bancos');
    Route::get('/contratos/activos', [ContratoController::class, 'activeContractsReport'])->name('contratos-activos');
    Route::get('/empleados/rotacion', [EmpleadoController::class, 'rotationReport'])->name('empleados-rotacion');
    Route::post('/generate', [EmpleadoController::class, 'generateReport'])->name('generate');
});

// Rutas de Configuración para módulos principales
Route::prefix('configuracion')->name('config.')->middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/empleados', [EmpleadoController::class, 'config'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'config'])->name('contratos');
    Route::post('/empleados/import', [EmpleadoController::class, 'import'])->name('import-empleados');
    Route::post('/contratos/import', [ContratoController::class, 'import'])->name('import-contratos');
    Route::post('/empleados/export', [EmpleadoController::class, 'exportConfig'])->name('export-empleados');
    Route::post('/contratos/export', [ContratoController::class, 'exportConfig'])->name('export-contratos');
});

// Rutas de búsqueda global
Route::prefix('search')->name('search.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/global', [EmpleadoController::class, 'globalSearch'])->name('global');
    Route::get('/empleados', [EmpleadoController::class, 'searchEmployees'])->name('empleados');
    Route::get('/contratos', [ContratoController::class, 'searchContracts'])->name('contratos');
    Route::get('/bancos', [BancosEmpleadoController::class, 'searchBanks'])->name('bancos');
});

// Rutas de acciones masivas
Route::prefix('batch')->name('batch.')->middleware(['auth', 'verified'])->group(function () {
    Route::post('/empleados/activate', [EmpleadoController::class, 'batchActivate'])->name('activate-empleados');
    Route::post('/empleados/deactivate', [EmpleadoController::class, 'batchDeactivate'])->name('deactivate-empleados');
    Route::post('/contratos/terminate', [ContratoController::class, 'batchTerminate'])->name('terminate-contratos');
    Route::post('/contratos/suspend', [ContratoController::class, 'batchSuspend'])->name('suspend-contratos');
    Route::post('/bancos/verify', [BancosEmpleadoController::class, 'batchVerify'])->name('verify-bancos');
});

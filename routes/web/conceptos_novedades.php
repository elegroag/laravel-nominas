<?php

use App\Http\Controllers\ConceptoController;
use App\Http\Controllers\ConceptoEmpresaController;
use App\Http\Controllers\TipoNovedadController;
use App\Http\Controllers\NovedadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Conceptos y Novedades
|--------------------------------------------------------------------------
|
| Aquí se definen todas las rutas web para los módulos de Conceptos y Novedades.
| Incluyen rutas CRUD, acciones especiales y AJAX para consumo frontend.
| Todas las rutas usan Inertia para vistas y JSON para respuestas AJAX.
|
*/

// Grupo de rutas para Conceptos
Route::prefix('conceptos')->name('conceptos.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de Conceptos
    Route::get('/', [ConceptoController::class, 'index'])->name('index');
    Route::get('/create', [ConceptoController::class, 'create'])->name('create');
    Route::post('/', [ConceptoController::class, 'store'])->name('store');
    Route::get('/{concepto}', [ConceptoController::class, 'show'])->name('show');
    Route::get('/{concepto}/edit', [ConceptoController::class, 'edit'])->name('edit');
    Route::put('/{concepto}', [ConceptoController::class, 'update'])->name('update');
    Route::delete('/{concepto}', [ConceptoController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para Conceptos
    Route::post('/{concepto}/toggle', [ConceptoController::class, 'toggle'])->name('toggle');
    Route::get('/{concepto}/validate-formula', [ConceptoController::class, 'validateFormula'])->name('validate-formula');
    Route::get('/search', [ConceptoController::class, 'search'])->name('search');
    Route::get('/export', [ConceptoController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/list', [ConceptoController::class, 'apiList'])->name('list');
    Route::get('/stats', [ConceptoController::class, 'apiStats'])->name('stats');
    Route::get('/{concepto}/details', [ConceptoController::class, 'apiDetails'])->name('details');
});

// Grupo de rutas para ConceptosEmpresa
Route::prefix('conceptos-empresa')->name('conceptos-empresa.')->middleware(['auth', 'verified'])->group(function () {

    // Rutas principales de ConceptosEmpresa
    Route::get('/', [ConceptoEmpresaController::class, 'index'])->name('index');
    Route::get('/create', [ConceptoEmpresaController::class, 'create'])->name('create');
    Route::post('/', [ConceptoEmpresaController::class, 'store'])->name('store');
    Route::get('/{conceptoEmpresa}', [ConceptoEmpresaController::class, 'show'])->name('show');
    Route::get('/{conceptoEmpresa}/edit', [ConceptoEmpresaController::class, 'edit'])->name('edit');
    Route::put('/{conceptoEmpresa}', [ConceptoEmpresaController::class, 'update'])->name('update');
    Route::delete('/{conceptoEmpresa}', [ConceptoEmpresaController::class, 'destroy'])->name('destroy');

    // Rutas de acciones especiales para ConceptosEmpresa
    Route::post('/{conceptoEmpresa}/toggle', [ConceptoEmpresaController::class, 'toggle'])->name('toggle');
    Route::post('/{conceptoEmpresa}/duplicate', [ConceptoEmpresaController::class, 'duplicate'])->name('duplicate');
    Route::get('/search', [ConceptoEmpresaController::class, 'search'])->name('search');
    Route::get('/export', [ConceptoEmpresaController::class, 'export'])->name('export');

    // Rutas AJAX para consumo frontend
    Route::get('/by-empresa/{empresa}', [ConceptoEmpresaController::class, 'apiByEmpresa'])->name('by-empresa');
    Route::get('/by-concepto/{concepto}', [ConceptoEmpresaController::class, 'apiByConcepto'])->name('by-concepto');
    Route::get('/stats', [ConceptoEmpresaController::class, 'apiStats'])->name('stats');
});

// Grupo de rutas para TiposNovedad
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

// Grupo de rutas para Novedades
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

// Rutas de Dashboard y Estadísticas
Route::prefix('dashboard')->name('dashboard.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/conceptos', [ConceptoController::class, 'dashboard'])->name('conceptos');
    Route::get('/novedades', [NovedadController::class, 'dashboard'])->name('novedades');
    Route::get('/resumen', [ConceptoController::class, 'resumen'])->name('resumen');
});

// Rutas de Reportes
Route::prefix('reportes')->name('reportes.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/conceptos', [ConceptoController::class, 'report'])->name('conceptos');
    Route::get('/novedades', [NovedadController::class, 'report'])->name('novedades');
    Route::get('/periodos', [NovedadController::class, 'periodReport'])->name('periodos');
    Route::post('/generate', [ConceptoController::class, 'generateReport'])->name('generate');
});

// Rutas de Configuración
Route::prefix('configuracion')->name('config.')->middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/conceptos', [ConceptoController::class, 'config'])->name('conceptos');
    Route::post('/conceptos/import', [ConceptoController::class, 'import'])->name('import-conceptos');
    Route::post('/conceptos/export', [ConceptoController::class, 'exportConfig'])->name('export-conceptos');
});

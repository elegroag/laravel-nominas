<?php

use App\Http\Controllers\TipoDeduccionController;
use App\Http\Controllers\DeduccionEmpleadoController;
use App\Http\Controllers\LiquidacionDefinitivaController;
use App\Http\Controllers\OrdenPagoController;
use App\Http\Controllers\PagoEmpleadoController;
use App\Http\Controllers\OperadorSSController;
use App\Http\Controllers\AfiliacionSSController;
use App\Http\Controllers\LiquidacionSSController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Deducciones y Pagos
|--------------------------------------------------------------------------
|
| Rutas para el módulo de gestión de deducciones y pagos del sistema COMFACA Nóminas
| Todas las rutas son web con respuestas duales (Inertia/JSON)
|
*/

// Rutas de Tipos de Deducción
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

// Rutas de Deducciones de Empleado
Route::prefix('deducciones-empleado')->name('deducciones_empleado.')->group(function () {
    Route::get('/', [DeduccionEmpleadoController::class, 'index'])->name('index');
    Route::get('/create', [DeduccionEmpleadoController::class, 'create'])->name('create');
    Route::post('/', [DeduccionEmpleadoController::class, 'store'])->name('store');
    Route::get('/{deduccionEmpleado}', [DeduccionEmpleadoController::class, 'show'])->name('show');
    Route::get('/{deduccionEmpleado}/edit', [DeduccionEmpleadoController::class, 'edit'])->name('edit');
    Route::put('/{deduccionEmpleado}', [DeduccionEmpleadoController::class, 'update'])->name('update');
    Route::delete('/{deduccionEmpleado}', [DeduccionEmpleadoController::class, 'destroy'])->name('destroy');
    
    // Rutas API
    Route::get('/api/contrato/{contratoId}', [DeduccionEmpleadoController::class, 'apiByContrato'])->name('api.by_contrato');
    Route::get('/api/stats', [DeduccionEmpleadoController::class, 'apiStats'])->name('api.stats');
    Route::put('/api/{deduccionEmpleado}/cuotas', [DeduccionEmpleadoController::class, 'apiActualizarCuotas'])->name('api.actualizar_cuotas');
});

// Rutas de Liquidaciones Definitivas
Route::prefix('liquidaciones-definitivas')->name('liquidaciones_definitivas.')->group(function () {
    Route::get('/', [LiquidacionDefinitivaController::class, 'index'])->name('index');
    Route::get('/create', [LiquidacionDefinitivaController::class, 'create'])->name('create');
    Route::post('/', [LiquidacionDefinitivaController::class, 'store'])->name('store');
    Route::get('/{liquidacionDefinitiva}', [LiquidacionDefinitivaController::class, 'show'])->name('show');
    Route::get('/{liquidacionDefinitiva}/edit', [LiquidacionDefinitivaController::class, 'edit'])->name('edit');
    Route::put('/{liquidacionDefinitiva}', [LiquidacionDefinitivaController::class, 'update'])->name('update');
    Route::delete('/{liquidacionDefinitiva}', [LiquidacionDefinitivaController::class, 'destroy'])->name('destroy');
    
    // Rutas API
    Route::post('/api/calcular', [LiquidacionDefinitivaController::class, 'apiCalcular'])->name('api.calcular');
    Route::get('/api/stats', [LiquidacionDefinitivaController::class, 'apiStats'])->name('api.stats');
    Route::put('/api/{liquidacionDefinitiva}/aprobar', [LiquidacionDefinitivaController::class, 'apiAprobar'])->name('api.aprobar');
    Route::put('/api/{liquidacionDefinitiva}/pagar', [LiquidacionDefinitivaController::class, 'apiPagar'])->name('api.pagar');
});

// Rutas de Órdenes de Pago
Route::prefix('ordenes-pago')->name('ordenes_pago.')->group(function () {
    Route::get('/', [OrdenPagoController::class, 'index'])->name('index');
    Route::get('/create', [OrdenPagoController::class, 'create'])->name('create');
    Route::post('/', [OrdenPagoController::class, 'store'])->name('store');
    Route::get('/{ordenPago}', [OrdenPagoController::class, 'show'])->name('show');
    Route::get('/{ordenPago}/edit', [OrdenPagoController::class, 'edit'])->name('edit');
    Route::put('/{ordenPago}', [OrdenPagoController::class, 'update'])->name('update');
    Route::delete('/{ordenPago}', [OrdenPagoController::class, 'destroy'])->name('destroy');
    
    // Rutas API
    Route::post('/api/{ordenPago}/generar-ach', [OrdenPagoController::class, 'apiGenerarACH'])->name('api.generar_ach');
    Route::get('/api/stats', [OrdenPagoController::class, 'apiStats'])->name('api.stats');
    Route::get('/api/{ordenPago}/descargar-ach', [OrdenPagoController::class, 'apiDescargarACH'])->name('api.descargar_ach');
});

// Rutas de Pagos de Empleado
Route::prefix('pagos-empleado')->name('pagos_empleado.')->group(function () {
    Route::get('/', [PagoEmpleadoController::class, 'index'])->name('index');
    Route::get('/create', [PagoEmpleadoController::class, 'create'])->name('create');
    Route::post('/', [PagoEmpleadoController::class, 'store'])->name('store');
    Route::get('/{pagoEmpleado}', [PagoEmpleadoController::class, 'show'])->name('show');
    Route::get('/{pagoEmpleado}/edit', [PagoEmpleadoController::class, 'edit'])->name('edit');
    Route::put('/{pagoEmpleado}', [PagoEmpleadoController::class, 'update'])->name('update');
    Route::delete('/{pagoEmpleado}', [PagoEmpleadoController::class, 'destroy'])->name('destroy');
    
    // Rutas API
    Route::get('/api/orden/{ordenPagoId}', [PagoEmpleadoController::class, 'apiByOrden'])->name('api.by_orden');
    Route::put('/api/{pagoEmpleado}/procesar', [PagoEmpleadoController::class, 'apiProcesar'])->name('api.procesar');
    Route::put('/api/{pagoEmpleado}/confirmar', [PagoEmpleadoController::class, 'apiConfirmar'])->name('api.confirmar');
    Route::put('/api/{pagoEmpleado}/rechazar', [PagoEmpleadoController::class, 'apiRechazar'])->name('api.rechazar');
    Route::get('/api/stats', [PagoEmpleadoController::class, 'apiStats'])->name('api.stats');
    Route::post('/api/procesar-masivo', [PagoEmpleadoController::class, 'apiProcesarMasivo'])->name('api.procesar_masivo');
    Route::post('/api/confirmar-masivo', [PagoEmpleadoController::class, 'apiConfirmarMasivo'])->name('api.confirmar_masivo');
});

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

// Rutas de Liquidaciones de Seguridad Social
Route::prefix('liquidaciones-ss')->name('liquidaciones_ss.')->group(function () {
    Route::get('/', [LiquidacionSSController::class, 'index'])->name('index');
    Route::get('/create', [LiquidacionSSController::class, 'create'])->name('create');
    Route::post('/', [LiquidacionSSController::class, 'store'])->name('store');
    Route::get('/{liquidacionSS}', [LiquidacionSSController::class, 'show'])->name('show');
    Route::get('/{liquidacionSS}/edit', [LiquidacionSSController::class, 'edit'])->name('edit');
    Route::put('/{liquidacionSS}', [LiquidacionSSController::class, 'update'])->name('update');
    Route::delete('/{liquidacionSS}', [LiquidacionSSController::class, 'destroy'])->name('destroy');
    
    // Rutas API
    Route::post('/api/{liquidacionSS}/calcular', [LiquidacionSSController::class, 'apiCalcular'])->name('api.calcular');
    Route::post('/api/{liquidacionSS}/generar-pila', [LiquidacionSSController::class, 'apiGenerarPILA'])->name('api.generar_pila');
    Route::get('/api/stats', [LiquidacionSSController::class, 'apiStats'])->name('api.stats');
    Route::get('/api/{liquidacionSS}/descargar-pila', [LiquidacionSSController::class, 'apiDescargarPILA'])->name('api.descargar_pila');
});

// Rutas de Dashboard de Deducciones y Pagos
Route::prefix('deducciones-pagos')->name('deducciones_pagos.')->group(function () {
    Route::get('/dashboard', function () {
        return inertia('DeduccionesPagos/Dashboard');
    })->name('dashboard');
    
    // API para dashboard
    Route::get('/api/dashboard/stats', function () {
        $stats = [
            'tipos_deduccion' => \App\Models\TipoDeduccion::count(),
            'deducciones_activas' => \App\Models\DeduccionEmpleado::where('activa', true)->count(),
            'liquidaciones_definitivas' => \App\Models\LiquidacionDefinitiva::count(),
            'ordenes_pago' => \App\Models\OrdenPago::count(),
            'pagos_procesados' => \App\Models\PagoEmpleado::whereIn('estado', ['PROCESADO', 'PAGADO'])->count(),
            'operadores_ss' => \App\Models\OperadorSS::where('activo', true)->count(),
            'afiliaciones_activas' => \App\Models\AfiliacionSS::whereNull('fecha_fin')->count(),
            'liquidaciones_ss' => \App\Models\LiquidacionSS::count(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    })->name('api.dashboard.stats');
});

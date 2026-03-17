<?php

use App\Models\AfiliacionSS;
use App\Models\DeduccionEmpleado;
use App\Models\LiquidacionDefinitiva;
use App\Models\LiquidacionSS;
use App\Models\OperadorSS;
use App\Models\OrdenPago;
use App\Models\PagoEmpleado;
use App\Models\TipoDeduccion;
use Illuminate\Support\Facades\Route;

// Rutas de Dashboard de Deducciones y Pagos
Route::prefix('deducciones-pagos')->name('deducciones_pagos.')->group(function () {
    Route::get('/dashboard', function () {
        return inertia('DeduccionesPagos/Dashboard');
    })->name('dashboard');

    // API para dashboard
    Route::get('/api/dashboard/stats', function () {
        $stats = [
            'tipos_deduccion' => TipoDeduccion::count(),
            'deducciones_activas' =>DeduccionEmpleado::where('activa', true)->count(),
            'liquidaciones_definitivas' => LiquidacionDefinitiva::count(),
            'ordenes_pago' => OrdenPago::count(),
            'pagos_procesados' => PagoEmpleado::whereIn('estado', ['PROCESADO', 'PAGADO'])->count(),
            'operadores_ss' => OperadorSS::where('activo', true)->count(),
            'afiliaciones_activas' => AfiliacionSS::whereNull('fecha_fin')->count(),
            'liquidaciones_ss' => LiquidacionSS::count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    })->name('api.dashboard.stats');
});

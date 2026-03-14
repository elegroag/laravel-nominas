<?php

namespace App\Http\Controllers;

use App\Models\LiquidacionDefinitiva;
use App\Models\Contrato;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class LiquidacionDefinitivaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = LiquidacionDefinitiva::with([
            'contrato.empleado',
            'contrato.empresa'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->whereHas('contrato.empleado', function ($q) use ($search) {
                $q->where('primer_nombre', 'ilike', "%{$search}%")
                  ->orWhere('primer_apellido', 'ilike', "%{$search}%")
                  ->orWhere('num_doc', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        if ($request->filled('causa_retiro')) {
            $query->where('causa_retiro', $request->get('causa_retiro'));
        }

        if ($request->filled('empresa_id')) {
            $query->whereHas('contrato', function ($q) use ($request) {
                $q->where('empresa_id', $request->get('empresa_id'));
            });
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha_retiro', '>=', $request->get('fecha_inicio'));
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha_retiro', '<=', $request->get('fecha_fin'));
        }

        $liquidaciones = $query->orderBy('fecha_retiro', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('LiquidacionesDefinitivas/Index', [
            'liquidaciones' => $liquidaciones,
            'filters' => $request->only(['search', 'estado', 'causa_retiro', 'empresa_id', 'fecha_inicio', 'fecha_fin']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $contrato = null;
        if ($request->filled('contrato_id')) {
            $contrato = Contrato::with('empleado', 'empresa')->find($request->get('contrato_id'));
        }

        return Inertia::render('LiquidacionesDefinitivas/Create', [
            'contrato' => $contrato,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contrato_id' => 'required|exists:contrato,id|unique:liquidacion_definitiva,contrato_id',
            'causa_retiro' => 'required|string|max:50',
            'fecha_retiro' => 'required|date',
            'total_cesantias' => 'required|numeric|min:0',
            'total_intereses' => 'required|numeric|min:0',
            'total_prima' => 'required|numeric|min:0',
            'total_vacaciones' => 'required|numeric|min:0',
            'total_indemnizacion' => 'nullable|numeric|min:0',
        ]);

        // Calcular total neto
        $validated['total_neto'] = $validated['total_cesantias'] + 
                                 $validated['total_intereses'] + 
                                 $validated['total_prima'] + 
                                 $validated['total_vacaciones'] + 
                                 ($validated['total_indemnizacion'] ?? 0);

        $validated['estado'] = 'CALCULADA';

        $liquidacion = LiquidacionDefinitiva::create($validated);

        // Actualizar estado del contrato
        $contrato = Contrato::find($validated['contrato_id']);
        if ($contrato) {
            $contrato->update(['estado' => 'FINALIZADO']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Liquidación definitiva creada exitosamente',
                'data' => $liquidacion->load(['contrato.empleado', 'contrato.empresa'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Liquidación definitiva creada exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(LiquidacionDefinitiva $liquidacionDefinitiva): Response
    {
        $liquidacionDefinitiva->load([
            'contrato.empleado',
            'contrato.empresa',
            'contrato.cargo',
            'contrato.tipoContrato'
        ]);

        return Inertia::render('LiquidacionesDefinitivas/Show', [
            'liquidacion' => $liquidacionDefinitiva
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(LiquidacionDefinitiva $liquidacionDefinitiva): Response
    {
        $liquidacionDefinitiva->load('contrato.empleado');

        return Inertia::render('LiquidacionesDefinitivas/Edit', [
            'liquidacion' => $liquidacionDefinitiva
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LiquidacionDefinitiva $liquidacionDefinitiva): JsonResponse
    {
        $validated = $request->validate([
            'causa_retiro' => 'required|string|max:50',
            'fecha_retiro' => 'required|date',
            'total_cesantias' => 'required|numeric|min:0',
            'total_intereses' => 'required|numeric|min:0',
            'total_prima' => 'required|numeric|min:0',
            'total_vacaciones' => 'required|numeric|min:0',
            'total_indemnizacion' => 'nullable|numeric|min:0',
            'estado' => 'required|string|in:CALCULADA,APROBADA,PAGADA',
        ]);

        // Recalcular total neto
        $validated['total_neto'] = $validated['total_cesantias'] + 
                                 $validated['total_intereses'] + 
                                 $validated['total_prima'] + 
                                 $validated['total_vacaciones'] + 
                                 ($validated['total_indemnizacion'] ?? 0);

        $liquidacionDefinitiva->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Liquidación definitiva actualizada exitosamente',
                'data' => $liquidacionDefinitiva->load(['contrato.empleado', 'contrato.empresa'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Liquidación definitiva actualizada exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LiquidacionDefinitiva $liquidacionDefinitiva): JsonResponse
    {
        // Reactivar contrato si está finalizado
        $contrato = $liquidacionDefinitiva->contrato;
        if ($contrato && $contrato->estado === 'FINALIZADO') {
            $contrato->update(['estado' => 'ACTIVO']);
        }

        $liquidacionDefinitiva->delete();

        return response()->json([
            'success' => true,
            'message' => 'Liquidación definitiva eliminada exitosamente'
        ]);
    }

    /**
     * API: Calcular liquidación definitiva
     */
    public function apiCalcular(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contrato_id' => 'required|exists:contrato,id',
            'fecha_retiro' => 'required|date',
            'causa_retiro' => 'required|string|max:50',
        ]);

        $contrato = Contrato::with(['empleado', 'empresa'])->find($validated['contrato_id']);
        
        if (!$contrato) {
            return response()->json([
                'success' => false,
                'message' => 'Contrato no encontrado'
            ], 404);
        }

        // Aquí iría la lógica de cálculo de prestaciones sociales
        // Por ahora, valores de ejemplo
        $fechaRetiro = Carbon::parse($validated['fecha_retiro']);
        $fechaInicio = Carbon::parse($contrato->fecha_ingreso);
        $diasTrabajados = $fechaInicio->diffInDays($fechaRetiro);

        $salarioBase = $contrato->salario_base;
        
        // Cálculos básicos (deberían implementarse según normativa colombiana)
        $cesantias = ($salarioBase * $diasTrabajados) / 360;
        $interesesCesantias = $cesantias * 0.12 * ($diasTrabajados / 360);
        $primaServicios = ($salarioBase * $diasTrabajados) / 360;
        $vacaciones = ($salarioBase * $diasTrabajados) / 720;
        
        // Cálculo de indemnización según causa
        $indemnizacion = 0;
        if (in_array($validated['causa_retiro'], ['DESPIDO_SIN_JUSTA_CAUSA', 'TERMINACION_UNILATERAL'])) {
            $indemnizacion = $salarioBase * 30; // 30 días por año worked
        }

        $totalNeto = $cesantias + $interesesCesantias + $primaServicios + $vacaciones + $indemnizacion;

        return response()->json([
            'success' => true,
            'data' => [
                'contrato' => $contrato,
                'dias_trabajados' => $diasTrabajados,
                'total_cesantias' => round($cesantias, 2),
                'total_intereses' => round($interesesCesantias, 2),
                'total_prima' => round($primaServicios, 2),
                'total_vacaciones' => round($vacaciones, 2),
                'total_indemnizacion' => round($indemnizacion, 2),
                'total_neto' => round($totalNeto, 2),
                'fecha_retiro' => $validated['fecha_retiro'],
                'causa_retiro' => $validated['causa_retiro'],
            ]
        ]);
    }

    /**
     * API: Obtener estadísticas de liquidaciones definitivas
     */
    public function apiStats(): JsonResponse
    {
        $total = LiquidacionDefinitiva::count();
        $calculadas = LiquidacionDefinitiva::where('estado', 'CALCULADA')->count();
        $aprobadas = LiquidacionDefinitiva::where('estado', 'APROBADA')->count();
        $pagadas = LiquidacionDefinitiva::where('estado', 'PAGADA')->count();

        $totalPagado = LiquidacionDefinitiva::where('estado', 'PAGADA')->sum('total_neto');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'calculadas' => $calculadas,
                'aprobadas' => $aprobadas,
                'pagadas' => $pagadas,
                'total_pagado' => $totalPagado,
                'promedio_pago' => $pagadas > 0 ? round($totalPagado / $pagadas, 2) : 0,
            ]
        ]);
    }

    /**
     * API: Aprobar liquidación definitiva
     */
    public function apiAprobar(Request $request, LiquidacionDefinitiva $liquidacionDefinitiva): JsonResponse
    {
        if ($liquidacionDefinitiva->estado !== 'CALCULADA') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden aprobar liquidaciones en estado CALCULADA'
            ], 422);
        }

        $liquidacionDefinitiva->update(['estado' => 'APROBADA']);

        return response()->json([
            'success' => true,
            'message' => 'Liquidación aprobada exitosamente',
            'data' => $liquidacionDefinitiva
        ]);
    }

    /**
     * API: Marcar como pagada liquidación definitiva
     */
    public function apiPagar(Request $request, LiquidacionDefinitiva $liquidacionDefinitiva): JsonResponse
    {
        if ($liquidacionDefinitiva->estado !== 'APROBADA') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden pagar liquidaciones en estado APROBADA'
            ], 422);
        }

        $liquidacionDefinitiva->update(['estado' => 'PAGADA']);

        return response()->json([
            'success' => true,
            'message' => 'Liquidación marcada como pagada exitosamente',
            'data' => $liquidacionDefinitiva
        ]);
    }
}

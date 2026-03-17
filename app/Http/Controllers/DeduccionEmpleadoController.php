<?php

namespace App\Http\Controllers;

use App\Models\DeduccionEmpleado;
use App\Models\Contrato;
use App\Models\TipoDeduccion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class DeduccionEmpleadoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = DeduccionEmpleado::with([
            'contrato.empleado',
            'tipoDeduccion'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('contrato.empleado', function ($q) use ($search) {
                $q->where('primer_nombre', 'ilike', "%{$search}%")
                  ->orWhere('primer_apellido', 'ilike', "%{$search}%")
                  ->orWhere('num_doc', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('tipo_deduccion_id')) {
            $query->where('tipo_deduccion_id', $request->input('tipo_deduccion_id'));
        }

        if ($request->filled('activa')) {
            $query->where('activa', $request->boolean('activa'));
        }

        if ($request->filled('contrato_id')) {
            $query->where('contrato_id', $request->input('contrato_id'));
        }

        $deducciones = $query->orderBy('fecha_inicio', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Datos para filtros
        $tiposDeduccion = TipoDeduccion::orderBy('nombre')->get(['id', 'nombre']);

        return Inertia::render('DeduccionesEmpleado/Index', [
            'deducciones' => $deducciones,
            'tiposDeduccion' => $tiposDeduccion,
            'filters' => $request->only(['search', 'tipo_deduccion_id', 'activa', 'contrato_id']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $tiposDeduccion = TipoDeduccion::orderBy('nombre')->get(['id', 'codigo', 'nombre', 'es_ley']);
        $contratos = [];

        if ($request->filled('contrato_id')) {
            $contrato = Contrato::with('empleado')->find($request->input('contrato_id'));
            if ($contrato) {
                $contratos = [$contrato];
            }
        } else {
            $contratos = Contrato::with('empleado')
                ->where('estado', 'ACTIVO')
                ->orderByHas('empleado', function ($query) {
                    $query->orderBy('primer_apellido')->orderBy('primer_nombre');
                })
                ->get();
        }

        return Inertia::render('DeduccionesEmpleado/Create', [
            'tiposDeduccion' => $tiposDeduccion,
            'contratos' => $contratos,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contrato_id' => 'required|exists:contrato,id',
            'tipo_deduccion_id' => 'required|exists:tipo_deduccion,id',
            'valor_cuota' => 'required|numeric|min:0',
            'num_cuotas' => 'nullable|integer|min:1',
            'cuotas_pagadas' => 'nullable|integer|min:0',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'activa' => 'required|boolean',
            'descripcion' => 'nullable|string|max:500',
        ]);

        // Validar que no exista una deducción activa del mismo tipo para el mismo contrato
        $existingDeduccion = DeduccionEmpleado::where('contrato_id', $validated['contrato_id'])
            ->where('tipo_deduccion_id', $validated['tipo_deduccion_id'])
            ->where('activa', true)
            ->first();

        if ($existingDeduccion) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una deducción activa de este tipo para este contrato'
            ], 422);
        }

        $deduccion = DeduccionEmpleado::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Deducción creada exitosamente',
                'data' => $deduccion->load(['contrato.empleado', 'tipoDeduccion'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Deducción creada exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(DeduccionEmpleado $deduccionEmpleado): Response
    {
        $deduccionEmpleado->load([
            'contrato.empleado',
            'contrato.empresa',
            'tipoDeduccion'
        ]);

        return Inertia::render('DeduccionesEmpleado/Show', [
            'deduccion' => $deduccionEmpleado
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DeduccionEmpleado $deduccionEmpleado): Response
    {
        $deduccionEmpleado->load('contrato.empleado');

        $tiposDeduccion = TipoDeduccion::orderBy('nombre')->get(['id', 'codigo', 'nombre', 'es_ley']);

        return Inertia::render('DeduccionesEmpleado/Edit', [
            'deduccion' => $deduccionEmpleado,
            'tiposDeduccion' => $tiposDeduccion,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DeduccionEmpleado $deduccionEmpleado): JsonResponse
    {
        $validated = $request->validate([
            'tipo_deduccion_id' => 'required|exists:tipo_deduccion,id',
            'valor_cuota' => 'required|numeric|min:0',
            'num_cuotas' => 'nullable|integer|min:1',
            'cuotas_pagadas' => 'nullable|integer|min:0',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'activa' => 'required|boolean',
            'descripcion' => 'nullable|string|max:500',
        ]);

        // Validar que no exista una deducción activa del mismo tipo para el mismo contrato (excluyendo la actual)
        $existingDeduccion = DeduccionEmpleado::where('contrato_id', $deduccionEmpleado->contrato_id)
            ->where('tipo_deduccion_id', $validated['tipo_deduccion_id'])
            ->where('activa', true)
            ->where('id', '!=', $deduccionEmpleado->id)
            ->first();

        if ($existingDeduccion) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una deducción activa de este tipo para este contrato'
            ], 422);
        }

        $deduccionEmpleado->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Deducción actualizada exitosamente',
                'data' => $deduccionEmpleado->load(['contrato.empleado', 'tipoDeduccion'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Deducción actualizada exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DeduccionEmpleado $deduccionEmpleado): JsonResponse
    {
        $deduccionEmpleado->delete();

        return response()->json([
            'success' => true,
            'message' => 'Deducción eliminada exitosamente'
        ]);
    }

    /**
     * API: Obtener deducciones de un contrato
     */
    public function apiByContrato(Request $request, $contratoId): JsonResponse
    {
        $deducciones = DeduccionEmpleado::with('tipoDeduccion')
            ->where('contrato_id', $contratoId)
            ->where('activa', true)
            ->orderBy('fecha_inicio', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $deducciones
        ]);
    }

    /**
     * API: Obtener estadísticas de deducciones
     */
    public function apiStats(): JsonResponse
    {
        $total = DeduccionEmpleado::count();
        $activas = DeduccionEmpleado::where('activa', true)->count();
        $inactivas = DeduccionEmpleado::where('activa', false)->count();

        $totalValor = DeduccionEmpleado::where('activa', true)->sum('valor_cuota');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'activas' => $activas,
                'inactivas' => $inactivas,
                'total_valor_mensual' => $totalValor,
                'promedio_valor' => $activas > 0 ? round($totalValor / $activas, 2) : 0,
            ]
        ]);
    }

    /**
     * API: Actualizar cuotas pagadas
     */
    public function apiActualizarCuotas(Request $request, DeduccionEmpleado $deduccionEmpleado): JsonResponse
    {
        $validated = $request->validate([
            'cuotas_pagadas' => 'required|integer|min:0',
        ]);

        // Validar que las cuotas pagadas no excedan el número total de cuotas
        if ($deduccionEmpleado->num_cuotas && $validated['cuotas_pagadas'] > $deduccionEmpleado->num_cuotas) {
            return response()->json([
                'success' => false,
                'message' => 'Las cuotas pagadas no pueden exceder el número total de cuotas'
            ], 422);
        }

        $deduccionEmpleado->update($validated);

        // Si todas las cuotas están pagadas, desactivar la deducción
        if ($deduccionEmpleado->num_cuotas && $validated['cuotas_pagadas'] >= $deduccionEmpleado->num_cuotas) {
            $deduccionEmpleado->update(['activa' => false]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Cuotas actualizadas exitosamente',
            'data' => $deduccionEmpleado
        ]);
    }
}

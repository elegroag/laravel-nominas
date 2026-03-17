<?php

namespace App\Http\Controllers;

use App\Models\AfiliacionSS;
use App\Models\Contrato;
use App\Models\OperadorSS;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class AfiliacionSSController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = AfiliacionSS::with([
            'contrato.empleado',
            'contrato.empresa',
            'operadorSS'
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

        if ($request->filled('operador_ss_id')) {
            $query->where('operador_ss_id', $request->input('operador_ss_id'));
        }

        if ($request->filled('tipo_operador')) {
            $query->whereHas('operadorSS', function ($q) use ($request) {
                $q->where('tipo', $request->input('tipo_operador'));
            });
        }

        if ($request->filled('empresa_id')) {
            $query->whereHas('contrato', function ($q) use ($request) {
                $q->where('empresa_id', $request->input('empresa_id'));
            });
        }

        if ($request->filled('activa')) {
            if ($request->boolean('activa')) {
                $query->whereNull('fecha_fin');
            } else {
                $query->whereNotNull('fecha_fin');
            }
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha_inicio', '>=', $request->input('fecha_inicio'));
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha_fin', '<=', $request->input('fecha_fin'));
        }

        $afiliaciones = $query->orderBy('fecha_inicio', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Datos para filtros
        $operadores = OperadorSS::where('activo', true)
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'tipo']);

        return Inertia::render('AfiliacionesSS/Index', [
            'afiliaciones' => $afiliaciones,
            'operadores' => $operadores,
            'filters' => $request->only(['search', 'operador_ss_id', 'tipo_operador', 'empresa_id', 'activa', 'fecha_inicio', 'fecha_fin']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $contrato = null;
        if ($request->filled('contrato_id')) {
            $contrato = Contrato::with('empleado')->find($request->input('contrato_id'));
        }

        $operadores = OperadorSS::where('activo', true)
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'tipo']);

        return Inertia::render('AfiliacionesSS/Create', [
            'contrato' => $contrato,
            'operadores' => $operadores,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contrato_id' => 'required|exists:contrato,id',
            'operador_ss_id' => 'required|exists:operador_ss,id',
            'num_afiliacion' => 'nullable|string|max:50',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        // Verificar que no exista una afiliación activa del mismo tipo para el mismo contrato
        $operador = OperadorSS::find($validated['operador_ss_id']);
        $afiliacionExistente = AfiliacionSS::where('contrato_id', $validated['contrato_id'])
            ->whereHas('operadorSS', function ($q) use ($operador) {
                $q->where('tipo', $operador->tipo);
            })
            ->whereNull('fecha_fin')
            ->first();

        if ($afiliacionExistente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una afiliación activa de tipo ' . $operador->tipo . ' para este contrato'
            ], 422);
        }

        $afiliacion = AfiliacionSS::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Afiliación creada exitosamente',
                'data' => $afiliacion->load(['contrato.empleado', 'operadorSS'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Afiliación creada exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(AfiliacionSS $afiliacionSS): Response
    {
        $afiliacionSS->load([
            'contrato.empleado',
            'contrato.empresa',
            'operadorSS'
        ]);

        return Inertia::render('AfiliacionesSS/Show', [
            'afiliacion' => $afiliacionSS
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AfiliacionSS $afiliacionSS): Response
    {
        $afiliacionSS->load('contrato.empleado');

        $operadores = OperadorSS::where('activo', true)
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'tipo']);

        return Inertia::render('AfiliacionesSS/Edit', [
            'afiliacion' => $afiliacionSS,
            'operadores' => $operadores,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AfiliacionSS $afiliacionSS): JsonResponse
    {
        $validated = $request->validate([
            'operador_ss_id' => 'required|exists:operador_ss,id',
            'num_afiliacion' => 'nullable|string|max:50',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        // Verificar que no exista una afiliación activa del mismo tipo para el mismo contrato (excluyendo la actual)
        $operador = OperadorSS::find($validated['operador_ss_id']);
        $afiliacionExistente = AfiliacionSS::where('contrato_id', $afiliacionSS->contrato_id)
            ->whereHas('operadorSS', function ($q) use ($operador) {
                $q->where('tipo', $operador->tipo);
            })
            ->whereNull('fecha_fin')
            ->where('id', '!=', $afiliacionSS->id)
            ->first();

        if ($afiliacionExistente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una afiliación activa de tipo ' . $operador->tipo . ' para este contrato'
            ], 422);
        }

        $afiliacionSS->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Afiliación actualizada exitosamente',
                'data' => $afiliacionSS->load(['contrato.empleado', 'operadorSS'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Afiliación actualizada exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AfiliacionSS $afiliacionSS): JsonResponse
    {
        $afiliacionSS->delete();

        return response()->json([
            'success' => true,
            'message' => 'Afiliación eliminada exitosamente'
        ]);
    }

    /**
     * API: Obtener afiliaciones de un contrato
     */
    public function apiByContrato(Request $request, $contratoId): JsonResponse
    {
        $afiliaciones = AfiliacionSS::with('operadorSS')
            ->where('contrato_id', $contratoId)
            ->whereNull('fecha_fin') // Solo activas
            ->orderBy('fecha_inicio', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $afiliaciones
        ]);
    }

    /**
     * API: Obtener afiliaciones por tipo de operador
     */
    public function apiByTipo(Request $request, $tipo): JsonResponse
    {
        $query = AfiliacionSS::with(['contrato.empleado', 'operadorSS'])
            ->whereHas('operadorSS', function ($q) use ($tipo) {
                $q->where('tipo', $tipo);
            })
            ->whereNull('fecha_fin');

        if ($request->filled('empresa_id')) {
            $query->whereHas('contrato', function ($q) use ($request) {
                $q->where('empresa_id', $request->input('empresa_id'));
            });
        }

        $afiliaciones = $query->orderBy('fecha_inicio', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $afiliaciones
        ]);
    }

    /**
     * API: Finalizar afiliación
     */
    public function apiFinalizar(Request $request, AfiliacionSS $afiliacionSS): JsonResponse
    {
        if ($afiliacionSS->fecha_fin) {
            return response()->json([
                'success' => false,
                'message' => 'Esta afiliación ya está finalizada'
            ], 422);
        }

        $validated = $request->validate([
            'fecha_fin' => 'required|date|after_or_equal:' . $afiliacionSS->fecha_inicio,
        ]);

        $afiliacionSS->update(['fecha_fin' => $validated['fecha_fin']]);

        return response()->json([
            'success' => true,
            'message' => 'Afiliación finalizada exitosamente',
            'data' => $afiliacionSS
        ]);
    }

    /**
     * API: Obtener estadísticas de afiliaciones
     */
    public function apiStats(): JsonResponse
    {
        $total = AfiliacionSS::count();
        $activas = AfiliacionSS::whereNull('fecha_fin')->count();
        $finalizadas = AfiliacionSS::whereNotNull('fecha_fin')->count();

        // Por tipo de operador
        $eps = AfiliacionSS::whereHas('operadorSS', function ($q) {
            $q->where('tipo', 'EPS');
        })->whereNull('fecha_fin')->count();

        $afp = AfiliacionSS::whereHas('operadorSS', function ($q) {
            $q->where('tipo', 'AFP');
        })->whereNull('fecha_fin')->count();

        $arl = AfiliacionSS::whereHas('operadorSS', function ($q) {
            $q->where('tipo', 'ARL');
        })->whereNull('fecha_fin')->count();

        $ccf = AfiliacionSS::whereHas('operadorSS', function ($q) {
            $q->where('tipo', 'CCF');
        })->whereNull('fecha_fin')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'activas' => $activas,
                'finalizadas' => $finalizadas,
                'por_tipo_activo' => [
                    'EPS' => $eps,
                    'AFP' => $afp,
                    'ARL' => $arl,
                    'CCF' => $ccf,
                ],
                'porcentaje_activas' => $total > 0 ? round(($activas / $total) * 100, 2) : 0,
            ]
        ]);
    }

    /**
     * API: Crear afiliaciones masivas para un contrato
     */
    public function apiCrearMasivas(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contrato_id' => 'required|exists:contrato,id',
            'afiliaciones' => 'required|array',
            'afiliaciones.*.operador_ss_id' => 'required|exists:operador_ss,id',
            'afiliaciones.*.num_afiliacion' => 'nullable|string|max:50',
            'afiliaciones.*.fecha_inicio' => 'required|date',
        ]);

        $contrato = Contrato::find($validated['contrato_id']);
        $creadas = 0;
        $errores = [];

        foreach ($validated['afiliaciones'] as $afiliacionData) {
            try {
                // Verificar que no exista afiliación activa del mismo tipo
                $operador = OperadorSS::find($afiliacionData['operador_ss_id']);
                $existente = AfiliacionSS::where('contrato_id', $validated['contrato_id'])
                    ->whereHas('operadorSS', function ($q) use ($operador) {
                        $q->where('tipo', $operador->tipo);
                    })
                    ->whereNull('fecha_fin')
                    ->first();

                if ($existente) {
                    $errores[] = "Ya existe afiliación activa de tipo {$operador->tipo}";
                    continue;
                }

                AfiliacionSS::create([
                    'contrato_id' => $validated['contrato_id'],
                    'operador_ss_id' => $afiliacionData['operador_ss_id'],
                    'num_afiliacion' => $afiliacionData['num_afiliacion'] ?? null,
                    'fecha_inicio' => $afiliacionData['fecha_inicio'],
                ]);

                $creadas++;
            } catch (\Exception $e) {
                $errores[] = $e->getMessage();
            }
        }

        return response()->json([
            'success' => $creadas > 0,
            'message' => "Se crearon {$creadas} afiliaciones exitosamente",
            'data' => [
                'creadas' => $creadas,
                'solicitadas' => count($validated['afiliaciones']),
                'errores' => $errores
            ]
        ]);
    }

    /**
     * API: Transferir afiliación a nuevo operador
     */
    public function apiTransferir(Request $request, AfiliacionSS $afiliacionSS): JsonResponse
    {
        $validated = $request->validate([
            'nuevo_operador_ss_id' => 'required|exists:operador_ss,id',
            'fecha_transferencia' => 'required|date',
            'nuevo_num_afiliacion' => 'nullable|string|max:50',
        ]);

        // Verificar que el nuevo operador sea del mismo tipo
        $nuevoOperador = OperadorSS::find($validated['nuevo_operador_ss_id']);
        $operadorActual = $afiliacionSS->operadorSS;

        if ($nuevoOperador->tipo !== $operadorActual->tipo) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se puede transferir a operadores del mismo tipo'
            ], 422);
        }

        // Finalizar afiliación actual
        $afiliacionSS->update([
            'fecha_fin' => $validated['fecha_transferencia']
        ]);

        // Crear nueva afiliación
        $nuevaAfiliacion = AfiliacionSS::create([
            'contrato_id' => $afiliacionSS->contrato_id,
            'operador_ss_id' => $validated['nuevo_operador_ss_id'],
            'num_afiliacion' => $validated['nuevo_num_afiliacion'],
            'fecha_inicio' => $validated['fecha_transferencia'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Afiliación transferida exitosamente',
            'data' => [
                'afiliacion_anterior' => $afiliacionSS,
                'nueva_afiliacion' => $nuevaAfiliacion->load(['contrato.empleado', 'operadorSS'])
            ]
        ]);
    }
}

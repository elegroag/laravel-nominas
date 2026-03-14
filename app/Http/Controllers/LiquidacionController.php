<?php

namespace App\Http\Controllers;

use App\Models\Liquidacion;
use App\Models\LiquidacionEmpleado;
use App\Models\LiquidacionDetalle;
use App\Models\Empresa;
use App\Models\PeriodoNomina;
use App\Models\Concepto;
use App\Models\Contrato;
use App\Models\Novedad;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Http\RedirectResponse;

class LiquidacionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): InertiaResponse|JsonResponse
    {
        $query = Liquidacion::with([
            'empresa',
            'periodo',
            'aprobador',
            'liquidacionesEmpleado.contrato.empleado'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('empresa', function ($subQuery) use ($search) {
                    $subQuery->where('razon_social', 'like', "%{$search}%");
                })
                ->orWhereHas('periodo', function ($subQuery) use ($search) {
                    $subQuery->where('descripcion', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('empresa_id')) {
            $query->where('empresa_id', $request->get('empresa_id'));
        }

        if ($request->filled('periodo_id')) {
            $query->where('periodo_id', $request->get('periodo_id'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->get('tipo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        $liquidaciones = $query->orderBy('created_at', 'desc')
                            ->paginate(15);

        // Datos para filtros
        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $periodos = PeriodoNomina::orderBy('fecha_inicio', 'desc')->get();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $liquidaciones->items(),
                'meta' => [
                    'current_page' => $liquidaciones->currentPage(),
                    'last_page' => $liquidaciones->lastPage(),
                    'per_page' => $liquidaciones->perPage(),
                    'total' => $liquidaciones->total(),
                    'from' => $liquidaciones->firstItem(),
                    'to' => $liquidaciones->lastItem(),
                ],
            ]);
        }

        return Inertia::render('Liquidaciones/Index', [
            'liquidaciones' => $liquidaciones,
            'filters' => $request->only(['search', 'empresa_id', 'periodo_id', 'tipo', 'estado']),
            'empresas' => $empresas,
            'periodos' => $periodos,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): InertiaResponse
    {
        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $periodos = PeriodoNomina::where('activo', true)->orderBy('fecha_inicio', 'desc')->get();

        return Inertia::render('Liquidaciones/Create', [
            'empresas' => $empresas,
            'periodos' => $periodos,
            'tipos' => [
                ['value' => Liquidacion::TIPO_ORDINARIA, 'label' => 'Ordinaria'],
                ['value' => Liquidacion::TIPO_COMPLEMENTARIA, 'label' => 'Complementaria'],
                ['value' => Liquidacion::TIPO_RETROACTIVA, 'label' => 'Retroactiva'],
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'empresa_id' => 'required|exists:empresa,id',
            'periodo_id' => 'required|exists:periodo_nomina,id',
            'tipo' => 'required|in:' . Liquidacion::TIPO_ORDINARIA . ',' . Liquidacion::TIPO_COMPLEMENTARIA . ',' . Liquidacion::TIPO_RETROACTIVA,
        ], [
            'empresa_id.required' => 'La empresa es obligatoria',
            'periodo_id.required' => 'El período es obligatorio',
            'tipo.required' => 'El tipo de liquidación es obligatorio',
        ]);

        try {
            // Verificar si ya existe una liquidación para la misma empresa, período y tipo
            $existente = Liquidacion::where('empresa_id', $validated['empresa_id'])
                                  ->where('periodo_id', $validated['periodo_id'])
                                  ->where('tipo', $validated['tipo'])
                                  ->first();

            if ($existente) {
                throw ValidationException::withMessages([
                    'general' => 'Ya existe una liquidación para esta empresa, período y tipo'
                ]);
            }

            DB::beginTransaction();

            $liquidacion = Liquidacion::create([
                'empresa_id' => $validated['empresa_id'],
                'periodo_id' => $validated['periodo_id'],
                'tipo' => $validated['tipo'],
                'estado' => Liquidacion::ESTADO_PRE,
                'total_devengado' => 0,
                'total_deduccion' => 0,
                'total_neto' => 0,
            ]);

            // Obtener contratos activos de la empresa
            $contratos = Contrato::where('empresa_id', $validated['empresa_id'])
                                ->where('estado', 'ACTIVO')
                                ->with('empleado')
                                ->get();

            // Crear liquidaciones para cada empleado
            foreach ($contratos as $contrato) {
                LiquidacionEmpleado::create([
                    'liquidacion_id' => $liquidacion->id,
                    'contrato_id' => $contrato->id,
                    'dias_trabajados' => 30, // Valor por defecto, se calculará después
                    'salario_base' => $contrato->salario_base,
                    'ibc' => $contrato->salario_base, // IBC por defecto
                    'total_devengado' => 0,
                    'total_deduccion' => 0,
                    'neto_pagar' => 0,
                ]);
            }

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Liquidación creada exitosamente',
                    'data' => $liquidacion->load(['empresa', 'periodo'])
                ], 201);
            }

            return redirect()
                ->route('liquidaciones.show', $liquidacion)
                ->with('success', 'Liquidación creada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear la liquidación',
                    'error' => $e->getMessage()
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear la liquidación: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Liquidacion $liquidacion): InertiaResponse|JsonResponse
    {
        $liquidacion->load([
            'empresa',
            'periodo',
            'aprobador',
            'liquidacionesEmpleado.contrato.empleado',
            'liquidacionesEmpleado.liquidacionDetalles.concepto'
        ]);

        // Estadísticas
        $estadisticas = [
            'total_empleados' => $liquidacion->liquidacionesEmpleado->count(),
            'total_devengado' => $liquidacion->total_devengado,
            'total_deduccion' => $liquidacion->total_deduccion,
            'total_neto' => $liquidacion->total_neto,
            'promedio_devengado' => $liquidacion->liquidacionesEmpleado->avg('total_devengado'),
            'promedio_neto' => $liquidacion->liquidacionesEmpleado->avg('neto_pagar'),
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => [
                    'liquidacion' => $liquidacion,
                    'estadisticas' => $estadisticas,
                ]
            ]);
        }

        return Inertia::render('Liquidaciones/Show', [
            'liquidacion' => $liquidacion,
            'estadisticas' => $estadisticas,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Liquidacion $liquidacion): InertiaResponse
    {
        if (!$liquidacion->estaPre()) {
            abort(403, 'Solo se pueden editar liquidaciones en estado PRE');
        }

        $liquidacion->load(['empresa', 'periodo']);

        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $periodos = PeriodoNomina::where('activo', true)->orderBy('fecha_inicio', 'desc')->get();

        return Inertia::render('Liquidaciones/Edit', [
            'liquidacion' => $liquidacion,
            'empresas' => $empresas,
            'periodos' => $periodos,
            'tipos' => [
                ['value' => Liquidacion::TIPO_ORDINARIA, 'label' => 'Ordinaria'],
                ['value' => Liquidacion::TIPO_COMPLEMENTARIA, 'label' => 'Complementaria'],
                ['value' => Liquidacion::TIPO_RETROACTIVA, 'label' => 'Retroactiva'],
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Liquidacion $liquidacion): RedirectResponse|JsonResponse
    {
        if (!$liquidacion->estaPre()) {
            abort(403, 'Solo se pueden editar liquidaciones en estado PRE');
        }

        $validated = $request->validate([
            'tipo' => 'required|in:' . Liquidacion::TIPO_ORDINARIA . ',' . Liquidacion::TIPO_COMPLEMENTARIA . ',' . Liquidacion::TIPO_RETROACTIVA,
        ]);

        try {
            $liquidacion->update($validated);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Liquidación actualizada exitosamente',
                    'data' => $liquidacion
                ]);
            }

            return redirect()
                ->route('liquidaciones.show', $liquidacion)
                ->with('success', 'Liquidación actualizada exitosamente');

        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar la liquidación',
                    'error' => $e->getMessage()
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar la liquidación: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Liquidacion $liquidacion): RedirectResponse|JsonResponse
    {
        if (!$liquidacion->estaPre()) {
            abort(403, 'Solo se pueden eliminar liquidaciones en estado PRE');
        }

        try {
            DB::beginTransaction();

            // Eliminar detalles y liquidaciones de empleados
            $liquidacion->liquidacionesEmpleado()->each(function ($le) {
                $le->liquidacionDetalles()->delete();
                $le->delete();
            });

            $liquidacion->delete();

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Liquidación eliminada exitosamente'
                ]);
            }

            return redirect()
                ->route('liquidaciones.index')
                ->with('success', 'Liquidación eliminada exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar la liquidación',
                    'error' => $e->getMessage()
                ], 500);
            }

            return redirect()
                ->back()
                ->withErrors(['error' => 'Error al eliminar la liquidación: ' . $e->getMessage()]);
        }
    }

    /**
     * Calcular liquidación
     */
    public function calcular(Liquidacion $liquidacion): JsonResponse
    {
        if (!$liquidacion->estaPre()) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden calcular liquidaciones en estado PRE'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // Obtener conceptos activos
            $conceptos = Concepto::where('activo', true)->get();

            foreach ($liquidacion->liquidacionesEmpleado as $le) {
                // Limpiar detalles existentes
                $le->liquidacionDetalles()->delete();

                $totalDevengado = 0;
                $totalDeduccion = 0;

                foreach ($conceptos as $concepto) {
                    $valor = $this->calcularConcepto($concepto, $le);

                    if ($valor > 0) {
                        $le->liquidacionDetalles()->create([
                            'concepto_id' => $concepto->id,
                            'cantidad' => 1,
                            'valor_unitario' => $valor,
                            'valor_total' => $valor,
                            'formula_aplicada' => $concepto->formula ?? null,
                        ]);

                        if ($concepto->esDevengado()) {
                            $totalDevengado += $valor;
                        } else {
                            $totalDeduccion += $valor;
                        }
                    }
                }

                // Actualizar totales del empleado
                $le->total_devengado = $totalDevengado;
                $le->total_deduccion = $totalDeduccion;
                $le->neto_pagar = $totalDevengado - $totalDeduccion;
                $le->save();
            }

            // Recalcular totales de la liquidación
            $liquidacion->recalcularTotales();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Liquidación calculada exitosamente',
                'data' => $liquidacion->load(['liquidacionesEmpleado.liquidacionDetalles.concepto'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Error al calcular la liquidación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Pasar a revisión
     */
    public function pasarARevision(Liquidacion $liquidacion): JsonResponse
    {
        if (!$liquidacion->puedeRevisar()) {
            return response()->json([
                'success' => false,
                'message' => 'La liquidación no puede pasar a revisión'
            ], 403);
        }

        try {
            $liquidacion->pasarARevision();

            return response()->json([
                'success' => true,
                'message' => 'Liquidación pasada a revisión exitosamente',
                'data' => $liquidacion
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al pasar a revisión',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Aprobar liquidación
     */
    public function aprobar(Request $request, Liquidacion $liquidacion): JsonResponse
    {
        if (!$liquidacion->puedeAprobar()) {
            return response()->json([
                'success' => false,
                'message' => 'La liquidación no puede ser aprobada'
            ], 403);
        }

        $request->validate([
            'aprobador_id' => 'required|exists:usuario,id'
        ]);

        try {
            $liquidacion->aprobar($request->aprobador_id);

            return response()->json([
                'success' => true,
                'message' => 'Liquidación aprobada exitosamente',
                'data' => $liquidacion->load('aprobador')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al aprobar la liquidación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cerrar liquidación
     */
    public function cerrar(Liquidacion $liquidacion): JsonResponse
    {
        if (!$liquidacion->puedeCerrar()) {
            return response()->json([
                'success' => false,
                'message' => 'La liquidación no puede ser cerrada'
            ], 403);
        }

        try {
            $liquidacion->cerrar();

            return response()->json([
                'success' => true,
                'message' => 'Liquidación cerrada exitosamente',
                'data' => $liquidacion
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cerrar la liquidación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener detalles de liquidación
     */
    public function detalles(Liquidacion $liquidacion): JsonResponse
    {
        $liquidacion->load([
            'liquidacionesEmpleado.contrato.empleado',
            'liquidacionesEmpleado.liquidacionDetalles.concepto'
        ]);

        return response()->json([
            'success' => true,
            'data' => $liquidacion
        ]);
    }

    /**
     * Exportar liquidación
     */
    public function exportar(Request $request, Liquidacion $liquidacion): JsonResponse
    {
        $format = $request->get('format', 'excel');

        try {
            // Aquí iría la lógica de exportación
            return response()->json([
                'success' => true,
                'message' => "Exportación en formato {$format} iniciada",
                'data' => [
                    'format' => $format,
                    'download_url' => route('liquidaciones.download', [
                        'liquidacion' => $liquidacion->id,
                        'format' => $format
                    ])
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al exportar la liquidación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * API list for frontend consumption
     */
    public function apiList(Request $request): JsonResponse
    {
        $query = Liquidacion::with(['empresa', 'periodo']);

        // Aplicar filtros
        if ($request->has('empresa_id')) {
            $query->where('empresa_id', $request->empresa_id);
        }

        if ($request->has('periodo_id')) {
            $query->where('periodo_id', $request->periodo_id);
        }

        if ($request->has('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        // Ordenamiento
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginación
        $perPage = $request->get('per_page', 15);
        $liquidaciones = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $liquidaciones->items(),
            'meta' => [
                'current_page' => $liquidaciones->currentPage(),
                'last_page' => $liquidaciones->lastPage(),
                'per_page' => $liquidaciones->perPage(),
                'total' => $liquidaciones->total(),
                'from' => $liquidaciones->firstItem(),
                'to' => $liquidaciones->lastItem(),
            ],
            'links' => $liquidaciones->linkCollection()->toArray()
        ]);
    }

    /**
     * API stats
     */
    public function apiStats(): JsonResponse
    {
        $stats = [
            'total' => Liquidacion::count(),
            'pre' => Liquidacion::where('estado', Liquidacion::ESTADO_PRE)->count(),
            'revision' => Liquidacion::where('estado', Liquidacion::ESTADO_REVISION)->count(),
            'aprobadas' => Liquidacion::where('estado', Liquidacion::ESTADO_APROBADO)->count(),
            'cerradas' => Liquidacion::where('estado', Liquidacion::ESTADO_CERRADO)->count(),
            'ordinarias' => Liquidacion::where('tipo', Liquidacion::TIPO_ORDINARIA)->count(),
            'complementarias' => Liquidacion::where('tipo', Liquidacion::TIPO_COMPLEMENTARIA)->count(),
            'retroactivas' => Liquidacion::where('tipo', Liquidacion::TIPO_RETROACTIVA)->count(),
        ];

        // Estadísticas por empresa
        $stats['por_empresa'] = Liquidacion::selectRaw('empresa_id, COUNT(*) as total')
            ->with('empresa:id,razon_social')
            ->groupBy('empresa_id')
            ->get();

        // Estadísticas por período
        $stats['por_periodo'] = Liquidacion::selectRaw('periodo_id, COUNT(*) as total')
            ->with('periodo:id,descripcion')
            ->groupBy('periodo_id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * API details
     */
    public function apiDetails(Liquidacion $liquidacion): JsonResponse
    {
        $liquidacion->load([
            'empresa',
            'periodo',
            'aprobador',
            'liquidacionesEmpleado.contrato.empleado',
            'liquidacionesEmpleado.liquidacionDetalles.concepto'
        ]);

        return response()->json([
            'success' => true,
            'data' => $liquidacion
        ]);
    }

    /**
     * Método privado para calcular concepto
     */
    private function calcularConcepto(Concepto $concepto, LiquidacionEmpleado $le): float
    {
        // Implementación básica del cálculo
        // Aquí iría la lógica completa del motor de fórmulas
        
        if (!$concepto->activo) {
            return 0;
        }

        // Por ahora, implementamos valores fijos según el concepto
        // Esto se mejorará con el servicio de cálculo
        return match($concepto->codigo) {
            'SALARIO_BASE' => $le->salario_base,
            'AUX_TRANSPORTE' => 162000, // Valor fijo
            'SUBSIDIO_TRANS' => $le->salario_base <= 2320000 ? 140606 : 0,
            'SALUD_EMP' => $le->ibc * 0.04,
            'SALUD_EMPR' => $le->ibc * 0.085,
            'PENSION_EMP' => $le->ibc * 0.04,
            'PENSION_EMPR' => $le->ibc * 0.12,
            default => 0,
        };
    }
}

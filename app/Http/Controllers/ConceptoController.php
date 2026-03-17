<?php

namespace App\Http\Controllers;

use App\Models\Concepto;
use App\Http\Requests\ConceptoRequest;
use App\Services\Business\ConceptoBusinessService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ConceptoController extends Controller
{
    protected ConceptoBusinessService $service;

    public function __construct(ConceptoBusinessService $service)
    {
        $this->service = $service;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): InertiaResponse|JsonResponse
    {
        $query = Concepto::with(['conceptoEmpresas', 'tipoNovedades'])
            ->when($request->search, function ($query, $search) {
                $query->where('codigo', 'like', "%{$search}%")
                      ->orWhere('nombre', 'like', "%{$search}%");
            })
            ->when($request->naturaleza, function ($query, $naturaleza) {
                $query->where('naturaleza', $naturaleza);
            })
            ->when($request->tipo, function ($query, $tipo) {
                $query->where('tipo', $tipo);
            })
            ->when($request->afecta_ibc, function ($query) {
                $query->where('afecta_ibc', true);
            })
            ->when($request->afecta_retfuente, function ($query) {
                $query->where('afecta_retfuente', true);
            })
            ->when($request->activo !== null, function ($query, $activo) {
                $query->where('activo', $activo === '1');
            })
            ->orderBy('orden_calculo')
            ->orderBy('codigo');

        $conceptos = $query->paginate(15);

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $conceptos->items(),
                'meta' => [
                    'current_page' => $conceptos->currentPage(),
                    'last_page' => $conceptos->lastPage(),
                    'per_page' => $conceptos->perPage(),
                    'total' => $conceptos->total(),
                    'from' => $conceptos->firstItem(),
                    'to' => $conceptos->lastItem(),
                ]
            ]);
        }

        return Inertia::render('Conceptos/Index', [
            'conceptos' => $conceptos,
            'filters' => $request->only(['search', 'naturaleza', 'tipo', 'afecta_ibc', 'afecta_retfuente', 'activo']),
            'estadisticas' => [
                'total_conceptos' => Concepto::count(),
                'devengados' => Concepto::devengados()->count(),
                'deducciones' => Concepto::deducciones()->count(),
                'activos' => Concepto::activos()->count(),
                'afectan_ibc' => Concepto::afectanIBC()->count(),
                'afectan_retfuente' => Concepto::afectanRetfuente()->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Conceptos/Create', [
            'tipos' => [
                'SALARIAL' => 'Salarial',
                'NO_SALARIAL' => 'No Salarial',
                'SEGURIDAD_SOCIAL' => 'Seguridad Social',
                'PRESTACION' => 'Prestación',
                'BONIFICACION' => 'Bonificación',
            ],
            'naturalezas' => [
                'DEVENGADO' => 'Devengado',
                'DEDUCCION' => 'Deducción',
            ],
            'bases_calculo' => [
                'SALARIO_BASE' => 'Salario Base',
                'IBC' => 'Ingreso Base de Cotización',
                'SALARIO_MINIMO' => 'Salario Mínimo',
                'UVT' => 'Unidad de Valor Tributario',
                'VALOR_FIJO' => 'Valor Fijo',
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ConceptoRequest $request): JsonResponse
    {
        try {
            $concepto = Concepto::create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Concepto creado exitosamente',
                'data' => $concepto->load(['conceptoEmpresas', 'tipoNovedades'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el concepto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Concepto $concepto): InertiaResponse|JsonResponse
    {
        $concepto->load(['conceptoEmpresas.empresa', 'tipoNovedades']);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $concepto
            ]);
        }

        return Inertia::render('Conceptos/Show', [
            'concepto' => $concepto,
            'estadisticas' => [
                'empresas_configuradas' => $concepto->conceptoEmpresas->count(),
                'tipos_novedad_asociados' => $concepto->tipoNovedades->count(),
                'empresas_activas' => $concepto->conceptoEmpresas->where('activo', true)->count(),
                'tiene_formula' => $concepto->tieneFormula(),
                'es_devengado' => $concepto->esDevengado(),
                'es_deduccion' => $concepto->esDeduccion(),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Concepto $concepto): InertiaResponse
    {
        return Inertia::render('Conceptos/Edit', [
            'concepto' => $concepto,
            'tipos' => [
                'SALARIAL' => 'Salarial',
                'NO_SALARIAL' => 'No Salarial',
                'SEGURIDAD_SOCIAL' => 'Seguridad Social',
                'PRESTACION' => 'Prestación',
                'BONIFICACION' => 'Bonificación',
            ],
            'naturalezas' => [
                'DEVENGADO' => 'Devengado',
                'DEDUCCION' => 'Deducción',
            ],
            'bases_calculo' => [
                'SALARIO_BASE' => 'Salario Base',
                'IBC' => 'Ingreso Base de Cotización',
                'SALARIO_MINIMO' => 'Salario Mínimo',
                'UVT' => 'Unidad de Valor Tributario',
                'VALOR_FIJO' => 'Valor Fijo',
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ConceptoRequest $request, Concepto $concepto): JsonResponse
    {
        try {
            $concepto->update($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Concepto actualizado exitosamente',
                'data' => $concepto->fresh()->load(['conceptoEmpresas', 'tipoNovedades'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el concepto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Concepto $concepto): JsonResponse
    {
        try {
            // Verificar si tiene relaciones activas
            if ($concepto->conceptoEmpresas()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar el concepto porque tiene configuraciones de empresa asociadas'
                ], 422);
            }

            if ($concepto->tipoNovedades()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar el concepto porque tiene tipos de novedad asociados'
                ], 422);
            }

            $concepto->delete();

            return response()->json([
                'success' => true,
                'message' => 'Concepto eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el concepto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Activar o desactivar un concepto.
     */
    public function toggleStatus(Concepto $concepto): JsonResponse
    {
        try {
            $concepto->activo = !$concepto->activo;
            $concepto->save();

            $accion = $concepto->activo ? 'activado' : 'desactivado';

            return response()->json([
                'success' => true,
                'message' => "Concepto {$accion} exitosamente",
                'data' => $concepto->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar el estado del concepto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener conceptos para selects (API).
     */
    public function getForSelect(Request $request): JsonResponse
    {
        $query = Concepto::activos()
            ->when($request->naturaleza, function ($query, $naturaleza) {
                $query->where('naturaleza', $naturaleza);
            })
            ->orderBy('orden_calculo')
            ->orderBy('codigo');

        $conceptos = $query->get(['id', 'codigo', 'nombre', 'naturaleza', 'tipo']);

        return response()->json([
            'success' => true,
            'data' => $conceptos
        ]);
    }

    /**
     * Obtener conceptos por naturaleza (API).
     */
    public function getByNaturaleza(string $naturaleza): JsonResponse
    {
        $conceptos = Concepto::where('naturaleza', $naturaleza)
            ->activos()
            ->orderBy('orden_calculo')
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre', 'tipo', 'base_calculo']);

        return response()->json([
            'success' => true,
            'data' => $conceptos
        ]);
    }

    /**
     * Validar fórmula de concepto.
     */
    public function validarFormula(Request $request): JsonResponse
    {
        $request->validate([
            'formula' => 'required|string',
            'variables' => 'array',
            'variables.*.nombre' => 'required|string',
            'variables.*.valor' => 'required|numeric'
        ]);

        try {
            $formula = $request->formula;
            $variables = collect($request->variables)->pluck('valor', 'nombre')->toArray();

            // Implementar validación básica de fórmula
            $validacion = $this->validarSintaxisFormula($formula, $variables);

            if (!$validacion['valida']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error en la fórmula: ' . $validacion['error'],
                    'errores' => $validacion['errores'] ?? []
                ], 422);
            }

            // Intentar calcular la fórmula
            $resultado = $this->calcularFormula($formula, $variables);

            return response()->json([
                'success' => true,
                'message' => 'Fórmula válida',
                'resultado' => $resultado
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al validar la fórmula: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de conceptos.
     */
    public function getEstadisticas(): JsonResponse
    {
        try {
            $estadisticas = [
                'total' => Concepto::count(),
                'activos' => Concepto::activos()->count(),
                'inactivos' => Concepto::where('activo', false)->count(),
                'devengados' => Concepto::devengados()->count(),
                'deducciones' => Concepto::deducciones()->count(),
                'afectan_ibc' => Concepto::afectanIBC()->count(),
                'afectan_retfuente' => Concepto::afectanRetfuente()->count(),
                'por_tipo' => [
                    'SALARIAL' => Concepto::where('tipo', 'SALARIAL')->count(),
                    'NO_SALARIAL' => Concepto::where('tipo', 'NO_SALARIAL')->count(),
                    'SEGURIDAD_SOCIAL' => Concepto::where('tipo', 'SEGURIDAD_SOCIAL')->count(),
                    'PRESTACION' => Concepto::where('tipo', 'PRESTACION')->count(),
                    'BONIFICACION' => Concepto::where('tipo', 'BONIFICACION')->count(),
                ],
                'con_formula' => Concepto::whereNotNull('formula')->where('formula', '!=', '')->count(),
                'sin_formula' => Concepto::whereNull('formula')->orWhere('formula', '')->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $estadisticas
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validar sintaxis básica de fórmula.
     */
    private function validarSintaxisFormula(string $formula, array $variables): array
    {
        $errores = [];

        // Verificar variables usadas en la fórmula
        preg_match_all('/\b([a-zA-Z_][a-zA-Z0-9_]*)\b/', $formula, $matches);

        foreach ($matches[1] as $variable) {
            if (!in_array($variable, array_keys($variables)) && !in_array($variable, ['+', '-', '*', '/', '(', ')', '.', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'])) {
                $errores[] = "Variable '{$variable}' no definida";
            }
        }

        // Verificar paréntesis balanceados
        $abiertos = substr_count($formula, '(');
        $cerrados = substr_count($formula, ')');

        if ($abiertos !== $cerrados) {
            $errores[] = "Paréntesis no balanceados";
        }

        return [
            'valida' => empty($errores),
            'error' => empty($errores) ? null : implode(', ', $errores),
            'errores' => $errores
        ];
    }

    /**
     * Calcular fórmula (implementación básica).
     */
    private function calcularFormula(string $formula, array $variables): float
    {
        // Reemplazar variables con sus valores
        foreach ($variables as $nombre => $valor) {
            $formula = str_replace($nombre, $valor, $formula);
        }

        // Evaluar la fórmula de forma segura
        // NOTA: Esta es una implementación básica. En producción se debería usar un motor de fórmulas más seguro
        try {
            // Permitir solo operaciones matemáticas básicas
            if (!preg_match('/^[0-9+\-*\/().\s]+$/', $formula)) {
                throw new \Exception('Fórmula contiene caracteres no permitidos');
            }

            return eval("return {$formula};");
        } catch (\Exception $e) {
            throw new \Exception('Error al calcular la fórmula: ' . $e->getMessage());
        }
    }

    // Métodos adicionales consolidados del ConceptoApiController

    /**
     * Search conceptos.
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $limit = $request->input('limit', 10);

        $conceptos = Concepto::where('codigo', 'like', '%' . $query . '%')
            ->orWhere('nombre', 'like', '%' . $query . '%')
            ->where('activo', true)
            ->limit($limit)
            ->get(['id', 'codigo', 'nombre', 'naturaleza', 'tipo']);

        return response()->json([
            'success' => true,
            'data' => $conceptos
        ]);
    }

    /**
     * Filter conceptos.
     */
    public function filter(Request $request): JsonResponse
    {
        $query = Concepto::query();

        // Aplicar filtros avanzados
        if ($request->has('naturalezas')) {
            $query->whereIn('naturaleza', $request->naturalezas);
        }

        if ($request->has('tipos')) {
            $query->whereIn('tipo', $request->tipos);
        }

        if ($request->has('con_formula')) {
            if ($request->boolean('con_formula')) {
                $query->whereNotNull('formula');
            } else {
                $query->whereNull('formula');
            }
        }

        if ($request->has('afecta_ibc')) {
            $query->where('afecta_ibc', $request->boolean('afecta_ibc'));
        }

        if ($request->has('afecta_retfuente')) {
            $query->where('afecta_retfuente', $request->boolean('afecta_retfuente'));
        }

        $conceptos = $query->get();

        return response()->json([
            'success' => true,
            'data' => $conceptos
        ]);
    }

    /**
     * Toggle active status.
     */
    public function toggle(Concepto $concepto): JsonResponse
    {
        try {
            $concepto->update(['activo' => !$concepto->activo]);

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado exitosamente',
                'data' => [
                    'activo' => $concepto->activo
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el estado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate formula.
     */
    public function validateFormula(Request $request): JsonResponse
    {
        $request->validate([
            'formula' => 'required|string',
            'base_calculo' => 'nullable|string',
        ]);

        try {
            $errores = $this->service->validarReglasConcepto([
                'formula' => $request->formula,
                'base_calculo' => $request->base_calculo,
                'naturaleza' => $request->input('naturaleza', 'DEVENGADO'),
            ]);

            if (empty($errores)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fórmula válida'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Fórmula inválida',
                    'errors' => $errores
                ], 422);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al validar la fórmula',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate concept value for a contract.
     */
    public function calculate(Concepto $concepto, Request $request): JsonResponse
    {
        $request->validate([
            'contrato_id' => 'required|exists:contrato,id',
            'variables' => 'nullable|array',
        ]);

        try {
            $contrato = $request->user()->contratos()->findOrFail($request->contrato_id);
            $variables = $request->input('variables', []);

            $valor = $this->service->calcularValorConcepto($concepto, $contrato, $variables);

            return response()->json([
                'success' => true,
                'data' => [
                    'valor' => $valor,
                    'valor_formateado' => number_format($valor, 2, ',', '.')
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al calcular el valor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics by naturaleza.
     */
    public function statsByNaturaleza(): JsonResponse
    {
        $stats = Concepto::selectRaw('naturaleza, COUNT(*) as total')
            ->groupBy('naturaleza')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get statistics by tipo.
     */
    public function statsByTipo(): JsonResponse
    {
        $stats = Concepto::selectRaw('tipo, COUNT(*) as total')
            ->groupBy('tipo')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Export conceptos.
     */
    public function export(Request $request): JsonResponse
    {
        try {
            $format = $request->input('format', 'excel');
            $filters = $request->input('filters', []);

            // Aquí iría la lógica de exportación
            // Por ahora retornamos una respuesta de éxito

            return response()->json([
                'success' => true,
                'message' => 'Exportación iniciada',
                'data' => [
                    'format' => $format,
                    'filters' => $filters,
                    'download_url' => route('conceptos.download', ['report' => 'conceptos_' . date('Y-m-d_H-i-s')])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al exportar',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get configuration.
     */
    public function config(): JsonResponse
    {
        $config = [
            'naturalezas' => ['DEVENGADO', 'DEDUCCION'],
            'tipos' => ['SALARIAL', 'NO_SALARIAL', 'SEGURIDAD_SOCIAL', 'PRESTACION', 'BONIFICACION'],
            'bases_calculo' => ['SALARIO_BASE', 'IBC', 'SALARIO_MINIMO', 'UVT', 'VALOR_FIJO'],
            'validations' => [
                'codigo_max_length' => 30,
                'nombre_max_length' => 150,
                'formula_max_length' => 1000,
                'orden_calculo_min' => 1,
                'orden_calculo_max' => 999,
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $config
        ]);
    }

    /**
     * Import conceptos.
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        try {
            // Aquí iría la lógica de importación
            // Por ahora retornamos una respuesta de éxito

            return response()->json([
                'success' => true,
                'message' => 'Importación iniciada',
                'data' => [
                    'file_name' => $request->file('file')->getClientOriginalName(),
                    'file_size' => $request->file('file')->getSize(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al importar',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk store conceptos.
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $request->validate([
            'conceptos' => 'required|array|min:1|max:100',
            'conceptos.*.codigo' => 'required|string|max:30',
            'conceptos.*.nombre' => 'required|string|max:150',
            'conceptos.*.naturaleza' => 'required|in:DEVENGADO,DEDUCCION',
            'conceptos.*.tipo' => 'required|in:SALARIAL,NO_SALARIAL,SEGURIDAD_SOCIAL,PRESTACION,BONIFICACION',
        ]);

        try {
            $conceptos = [];
            foreach ($request->conceptos as $conceptoData) {
                $concepto = Concepto::create($conceptoData);
                $conceptos[] = $concepto;
            }

            return response()->json([
                'success' => true,
                'message' => 'Conceptos creados exitosamente',
                'data' => $conceptos
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear conceptos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk destroy conceptos.
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'exists:concepto,id',
        ]);

        try {
            $deleted = Concepto::whereIn('id', $request->ids)->delete();

            return response()->json([
                'success' => true,
                'message' => "Se eliminaron {$deleted} conceptos exitosamente"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar conceptos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Dashboard resumen.
     */
    public function dashboardResumen(): JsonResponse
    {
        $stats = [
            'total_conceptos' => Concepto::count(),
            'conceptos_activos' => Concepto::where('activo', true)->count(),
            'devengados' => Concepto::where('naturaleza', 'DEVENGADO')->count(),
            'deducciones' => Concepto::where('naturaleza', 'DEDUCCION')->count(),
            'con_formula' => Concepto::whereNotNull('formula')->count(),
            'empresas_configuradas' => \App\Models\ConceptoEmpresa::distinct('empresa_id')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Dashboard conceptos.
     */
    public function dashboardConceptos(): JsonResponse
    {
        $stats = [
            'por_naturaleza' => Concepto::selectRaw('naturaleza, COUNT(*) as total')
                ->groupBy('naturaleza')
                ->pluck('total', 'naturaleza')
                ->toArray(),
            'por_tipo' => Concepto::selectRaw('tipo, COUNT(*) as total')
                ->groupBy('tipo')
                ->pluck('total', 'tipo')
                ->toArray(),
            'activos_vs_inactivos' => [
                'activos' => Concepto::where('activo', true)->count(),
                'inactivos' => Concepto::where('activo', false)->count(),
            ],
            'con_vs_sin_formula' => [
                'con_formula' => Concepto::whereNotNull('formula')->count(),
                'sin_formula' => Concepto::whereNull('formula')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Estadísticas conceptos.
     */
    public function estadisticasConceptos(): JsonResponse
    {
        $estadisticas = [
            'totales' => [
                'total' => Concepto::count(),
                'activos' => Concepto::where('activo', true)->count(),
                'inactivos' => Concepto::where('activo', false)->count(),
            ],
            'por_naturaleza' => Concepto::selectRaw('naturaleza, COUNT(*) as total')
                ->groupBy('naturaleza')
                ->get(),
            'por_tipo' => Concepto::selectRaw('tipo, COUNT(*) as total')
                ->groupBy('tipo')
                ->get(),
            'caracteristicas' => [
                'con_formula' => Concepto::whereNotNull('formula')->count(),
                'afectan_ibc' => Concepto::where('afecta_ibc', true)->count(),
                'afectan_retfuente' => Concepto::where('afecta_retfuente', true)->count(),
            ],
            'tendencias' => [
                'creados_ultimo_mes' => Concepto::where('created_at', '>=', now()->subMonth())->count(),
                'actualizados_ultima_semana' => Concepto::where('updated_at', '>=', now()->subWeek())->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $estadisticas
        ]);
    }

    /**
     * Metrics actividad.
     */
    public function metricsActividad(): JsonResponse
    {
        $metrics = [
            'ultimos_7_dias' => [
                'creados' => Concepto::where('created_at', '>=', now()->subDays(7))->count(),
                'actualizados' => Concepto::where('updated_at', '>=', now()->subDays(7))->count(),
            ],
            'ultimos_30_dias' => [
                'creados' => Concepto::where('created_at', '>=', now()->subDays(30))->count(),
                'actualizados' => Concepto::where('updated_at', '>=', now()->subDays(30))->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $metrics
        ]);
    }

    /**
     * API list for frontend consumption.
     */
    public function apiList(Request $request): JsonResponse
    {
        $query = Concepto::query();

        // Aplicar filtros
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('codigo', 'like', '%' . $request->search . '%')
                  ->orWhere('nombre', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->has('naturaleza')) {
            $query->where('naturaleza', $request->naturaleza);
        }

        if ($request->has('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        // Ordenamiento
        $sortBy = $request->input('sort_by', 'orden_calculo');
        $sortOrder = $request->input('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginación
        $perPage = $request->input('per_page', 15);
        $conceptos = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $conceptos->items(),
            'meta' => [
                'current_page' => $conceptos->currentPage(),
                'last_page' => $conceptos->lastPage(),
                'per_page' => $conceptos->perPage(),
                'total' => $conceptos->total(),
                'from' => $conceptos->firstItem(),
                'to' => $conceptos->lastItem(),
            ],
            'links' => $conceptos->linkCollection()->toArray()
        ]);
    }

    /**
     * API stats.
     */
    public function apiStats(): JsonResponse
    {
        $stats = [
            'total' => Concepto::count(),
            'activos' => Concepto::where('activo', true)->count(),
            'inactivos' => Concepto::where('activo', false)->count(),
            'devengados' => Concepto::where('naturaleza', 'DEVENGADO')->count(),
            'deducciones' => Concepto::where('naturaleza', 'DEDUCCION')->count(),
            'con_formula' => Concepto::whereNotNull('formula')->count(),
            'afectan_ibc' => Concepto::where('afecta_ibc', true)->count(),
            'afectan_retfuente' => Concepto::where('afecta_retfuente', true)->count(),
        ];

        // Estadísticas por tipo
        $stats['por_tipo'] = Concepto::selectRaw('tipo, COUNT(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo')
            ->toArray();

        // Estadísticas por naturaleza
        $stats['por_naturaleza'] = Concepto::selectRaw('naturaleza, COUNT(*) as total')
            ->groupBy('naturaleza')
            ->pluck('total', 'naturaleza')
            ->toArray();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * API details.
     */
    public function apiDetails(Concepto $concepto): JsonResponse
    {
        // Cargar relaciones adicionales
        $concepto->load(['conceptoEmpresas.empresa', 'tiposNovedad']);

        return response()->json([
            'success' => true,
            'data' => $concepto
        ]);
    }

    /**
     * API active.
     */
    public function apiActive(): JsonResponse
    {
        $conceptos = Concepto::where('activo', true)
            ->orderBy('orden_calculo')
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre', 'naturaleza', 'tipo']);

        return response()->json([
            'success' => true,
            'data' => $conceptos
        ]);
    }

    /**
     * API by empresa.
     */
    public function apiByEmpresa(int $empresa): JsonResponse
    {
        $conceptos = Concepto::whereHas('conceptoEmpresas', function ($query) use ($empresa) {
                $query->where('empresa_id', $empresa);
            })
            ->where('activo', true)
            ->orderBy('orden_calculo')
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'nombre', 'naturaleza', 'tipo']);

        return response()->json([
            'success' => true,
            'data' => $conceptos
        ]);
    }

    /**
     * API by concepto.
     */
    public function apiByConcepto(int $concepto): JsonResponse
    {
        $concepto = Concepto::find($concepto);

        if (!$concepto) {
            return response()->json([
                'success' => false,
                'message' => 'Concepto no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $concepto
        ]);
    }
}

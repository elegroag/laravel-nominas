<?php

namespace App\Http\Controllers;

use App\Models\ConceptoEmpresa;
use App\Models\Concepto;
use App\Models\Empresa;
use App\Http\Requests\ConceptoEmpresaRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class ConceptoEmpresaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = ConceptoEmpresa::with(['concepto', 'empresa'])
            ->when($request->search, function ($query, $search) {
                $query->whereHas('concepto', function ($q) use ($search) {
                    $q->where('codigo', 'like', "%{$search}%")
                      ->orWhere('nombre', 'like', "%{$search}%");
                })
                ->orWhereHas('empresa', function ($q) use ($search) {
                    $q->where('razon_social', 'like', "%{$search}%")
                      ->orWhere('nit', 'like', "%{$search}%");
                });
            })
            ->when($request->concepto_id, function ($query, $conceptoId) {
                $query->where('concepto_id', $conceptoId);
            })
            ->when($request->empresa_id, function ($query, $empresaId) {
                $query->where('empresa_id', $empresaId);
            })
            ->when($request->tipo_calculo, function ($query, $tipo) {
                if ($tipo === 'valor_fijo') {
                    $query->whereNotNull('valor_fijo');
                } elseif ($tipo === 'formula') {
                    $query->whereNotNull('formula')->where('formula', '!=', '');
                }
            })
            ->when($request->activo !== null, function ($query, $activo) {
                $query->where('activo', $activo === '1');
            })
            ->orderBy('empresa_id')
            ->orderBy('concepto_id');

        $conceptosEmpresa = $query->paginate(15);

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $conceptosEmpresa->items(),
                'meta' => [
                    'current_page' => $conceptosEmpresa->currentPage(),
                    'last_page' => $conceptosEmpresa->lastPage(),
                    'per_page' => $conceptosEmpresa->perPage(),
                    'total' => $conceptosEmpresa->total(),
                    'from' => $conceptosEmpresa->firstItem(),
                    'to' => $conceptosEmpresa->lastItem(),
                ]
            ]);
        }

        return Inertia::render('ConceptosEmpresa/Index', [
            'conceptosEmpresa' => $conceptosEmpresa,
            'filters' => $request->only(['search', 'concepto_id', 'empresa_id', 'tipo_calculo', 'activo']),
            'conceptos' => Concepto::select('id', 'codigo', 'nombre', 'naturaleza')->orderBy('codigo')->get(),
            'empresas' => Empresa::select('id', 'razon_social', 'nit')->orderBy('razon_social')->get(),
            'estadisticas' => [
                'total_configuraciones' => ConceptoEmpresa::count(),
                'configuraciones_activas' => ConceptoEmpresa::activos()->count(),
                'con_valor_fijo' => ConceptoEmpresa::conValorFijo()->count(),
                'con_formula' => ConceptoEmpresa::conFormula()->count(),
                'empresas_con_config' => ConceptoEmpresa::distinct('empresa_id')->count(),
                'conceptos_configurados' => ConceptoEmpresa::distinct('concepto_id')->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('ConceptosEmpresa/Create', [
            'conceptos' => Concepto::select('id', 'codigo', 'nombre', 'naturaleza', 'tipo')->orderBy('codigo')->get(),
            'empresas' => Empresa::select('id', 'razon_social', 'nit')->orderBy('razon_social')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ConceptoEmpresaRequest $request): JsonResponse
    {
        try {
            // Verificar si ya existe la configuración para este concepto y empresa
            $existente = ConceptoEmpresa::where('concepto_id', $request->concepto_id)
                                      ->where('empresa_id', $request->empresa_id)
                                      ->first();

            if ($existente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una configuración para este concepto y empresa'
                ], 422);
            }

            $conceptoEmpresa = ConceptoEmpresa::create($request->validated());
            
            return response()->json([
                'success' => true,
                'message' => 'Configuración de concepto por empresa creada exitosamente',
                'data' => $conceptoEmpresa->load(['concepto', 'empresa'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear la configuración: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(ConceptoEmpresa $conceptoEmpresa): Response|JsonResponse
    {
        $conceptoEmpresa->load(['concepto', 'empresa']);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $conceptoEmpresa
            ]);
        }

        return Inertia::render('ConceptosEmpresa/Show', [
            'conceptoEmpresa' => $conceptoEmpresa,
            'estadisticas' => [
                'tiene_valor_fijo' => $conceptoEmpresa->tieneValorFijo(),
                'tiene_formula' => $conceptoEmpresa->tieneFormula(),
                'tipo_calculo' => $conceptoEmpresa->tipo_calculo,
                'valor_formateado' => $conceptoEmpresa->valor_formateado,
                'concepto_naturaleza' => $conceptoEmpresa->concepto->naturaleza_texto,
                'concepto_tipo' => $conceptoEmpresa->concepto->tipo,
                'empresa_activa' => $conceptoEmpresa->empresa->activo,
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ConceptoEmpresa $conceptoEmpresa): Response
    {
        return Inertia::render('ConceptosEmpresa/Edit', [
            'conceptoEmpresa' => $conceptoEmpresa->load(['concepto', 'empresa']),
            'conceptos' => Concepto::select('id', 'codigo', 'nombre', 'naturaleza', 'tipo')->orderBy('codigo')->get(),
            'empresas' => Empresa::select('id', 'razon_social', 'nit')->orderBy('razon_social')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ConceptoEmpresaRequest $request, ConceptoEmpresa $conceptoEmpresa): JsonResponse
    {
        try {
            $conceptoEmpresa->update($request->validated());
            
            return response()->json([
                'success' => true,
                'message' => 'Configuración actualizada exitosamente',
                'data' => $conceptoEmpresa->fresh()->load(['concepto', 'empresa'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la configuración: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ConceptoEmpresa $conceptoEmpresa): JsonResponse
    {
        try {
            $conceptoEmpresa->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Configuración eliminada exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la configuración: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Activar o desactivar una configuración.
     */
    public function toggleStatus(ConceptoEmpresa $conceptoEmpresa): JsonResponse
    {
        try {
            $conceptoEmpresa->activo = !$conceptoEmpresa->activo;
            $conceptoEmpresa->save();
            
            $accion = $conceptoEmpresa->activo ? 'activada' : 'desactivada';
            
            return response()->json([
                'success' => true,
                'message' => "Configuración {$accion} exitosamente",
                'data' => $conceptoEmpresa->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar el estado: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener configuraciones por empresa (API).
     */
    public function getByEmpresa(Request $request, int $empresaId): JsonResponse
    {
        try {
            $query = ConceptoEmpresa::where('empresa_id', $empresaId)
                ->with('concepto')
                ->activos();

            if ($request->naturaleza) {
                $query->whereHas('concepto', function ($q) use ($request) {
                    $q->where('naturaleza', $request->naturaleza);
                });
            }

            $configuraciones = $query->get();

            return response()->json([
                'success' => true,
                'data' => $configuraciones
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener configuraciones: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener configuraciones por concepto (API).
     */
    public function getByConcepto(Request $request, int $conceptoId): JsonResponse
    {
        try {
            $configuraciones = ConceptoEmpresa::where('concepto_id', $conceptoId)
                ->with('empresa')
                ->activos()
                ->get();

            return response()->json([
                'success' => true,
                'data' => $configuraciones
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener configuraciones: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear configuración masiva para múltiples empresas.
     */
    public function storeMasivo(Request $request): JsonResponse
    {
        $request->validate([
            'concepto_id' => 'required|exists:concepto,id',
            'empresas' => 'required|array',
            'empresas.*' => 'required|exists:empresa,id',
            'valor_fijo' => 'nullable|numeric|min:0',
            'formula' => 'nullable|string|max:1000',
            'activo' => 'boolean',
        ]);

        try {
            $concepto = Concepto::findOrFail($request->concepto_id);
            $empresas = $request->empresas;
            $creadas = [];
            $errores = [];

            foreach ($empresas as $empresaId) {
                try {
                    // Verificar si ya existe
                    $existente = ConceptoEmpresa::where('concepto_id', $request->concepto_id)
                                              ->where('empresa_id', $empresaId)
                                              ->first();

                    if ($existente) {
                        $errores[] = "Empresa ID {$empresaId} ya tiene configuración para este concepto";
                        continue;
                    }

                    $configuracion = ConceptoEmpresa::create([
                        'concepto_id' => $request->concepto_id,
                        'empresa_id' => $empresaId,
                        'valor_fijo' => $request->valor_fijo,
                        'formula' => $request->formula,
                        'activo' => $request->get('activo', true),
                    ]);

                    $creadas[] = $configuracion->load('empresa');
                } catch (\Exception $e) {
                    $errores[] = "Error en empresa ID {$empresaId}: " . $e->getMessage();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Proceso completado',
                'data' => [
                    'creadas' => $creadas,
                    'total_creadas' => count($creadas),
                    'total_errores' => count($errores),
                    'errores' => $errores
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error en proceso masivo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validar fórmula de configuración.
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
     * Obtener estadísticas de configuraciones.
     */
    public function getEstadisticas(): JsonResponse
    {
        try {
            $estadisticas = [
                'total' => ConceptoEmpresa::count(),
                'activas' => ConceptoEmpresa::activos()->count(),
                'inactivas' => ConceptoEmpresa::where('activo', false)->count(),
                'con_valor_fijo' => ConceptoEmpresa::conValorFijo()->count(),
                'con_formula' => ConceptoEmpresa::conFormula()->count(),
                'empresas_con_config' => ConceptoEmpresa::distinct('empresa_id')->count(),
                'conceptos_configurados' => ConceptoEmpresa::distinct('concepto_id')->count(),
                'por_empresa' => ConceptoEmpresa::join('empresa', 'concepto_empresa.empresa_id', '=', 'empresa.id')
                    ->groupBy('empresa.razon_social')
                    ->selectRaw('empresa.razon_social as nombre, COUNT(*) as total')
                    ->orderBy('total', 'desc')
                    ->get(),
                'por_concepto' => ConceptoEmpresa::join('concepto', 'concepto_empresa.concepto_id', '=', 'concepto.id')
                    ->groupBy('concepto.nombre')
                    ->selectRaw('concepto.nombre as nombre, COUNT(*) as total')
                    ->orderBy('total', 'desc')
                    ->get(),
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
}

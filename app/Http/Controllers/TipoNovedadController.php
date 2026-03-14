<?php

namespace App\Http\Controllers;

use App\Models\TipoNovedad;
use App\Models\Concepto;
use App\Http\Requests\TipoNovedadRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class TipoNovedadController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = TipoNovedad::with(['concepto'])
            ->when($request->search, function ($query, $search) {
                $query->where('codigo', 'like', "%{$search}%")
                      ->orWhere('nombre', 'like', "%{$search}%");
            })
            ->when($request->categoria, function ($query, $categoria) {
                $query->where('categoria', $categoria);
            })
            ->when($request->concepto_id, function ($query, $conceptoId) {
                $query->where('concepto_id', $conceptoId);
            })
            ->when($request->requiere_soporte !== null, function ($query) {
                $query->where('requiere_soporte', $request->requiere_soporte === '1');
            })
            ->when($request->descuenta_dias !== null, function ($query) {
                $query->where('descuenta_dias', $request->descuenta_dias === '1');
            })
            ->orderBy('categoria')
            ->orderBy('codigo');

        $tiposNovedad = $query->paginate(15);

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $tiposNovedad->items(),
                'meta' => [
                    'current_page' => $tiposNovedad->currentPage(),
                    'last_page' => $tiposNovedad->lastPage(),
                    'per_page' => $tiposNovedad->perPage(),
                    'total' => $tiposNovedad->total(),
                    'from' => $tiposNovedad->firstItem(),
                    'to' => $tiposNovedad->lastItem(),
                ]
            ]);
        }

        return Inertia::render('TiposNovedad/Index', [
            'tiposNovedad' => $tiposNovedad,
            'filters' => $request->only(['search', 'categoria', 'concepto_id', 'requiere_soporte', 'descuenta_dias']),
            'conceptos' => Concepto::select('id', 'codigo', 'nombre', 'naturaleza')->orderBy('codigo')->get(),
            'estadisticas' => [
                'total_tipos' => TipoNovedad::count(),
                'horas_extras' => TipoNovedad::horasExtras()->count(),
                'ausentismos' => TipoNovedad::ausentismos()->count(),
                'vacaciones' => TipoNovedad::vacaciones()->count(),
                'bonificaciones' => TipoNovedad::bonificaciones()->count(),
                'descuentos' => TipoNovedad::descuentos()->count(),
                'requieren_soporte' => TipoNovedad::requierenSoporte()->count(),
                'descuentan_dias' => TipoNovedad::descuentanDias()->count(),
                'con_concepto_asociado' => TipoNovedad::whereNotNull('concepto_id')->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('TiposNovedad/Create', [
            'categorias' => [
                'HE' => 'Horas Extra',
                'AUSENTISMO' => 'Ausentismo',
                'VACACIONES' => 'Vacaciones',
                'BONIFICACION' => 'Bonificación',
                'DESCUENTO' => 'Descuento',
            ],
            'conceptos' => Concepto::select('id', 'codigo', 'nombre', 'naturaleza', 'tipo')->orderBy('codigo')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TipoNovedadRequest $request): JsonResponse
    {
        try {
            $tipoNovedad = TipoNovedad::create($request->validated());
            
            return response()->json([
                'success' => true,
                'message' => 'Tipo de novedad creado exitosamente',
                'data' => $tipoNovedad->load('concepto')
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el tipo de novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(TipoNovedad $tipoNovedad): Response|JsonResponse
    {
        $tipoNovedad->load(['concepto', 'novedades']);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $tipoNovedad
            ]);
        }

        return Inertia::render('TiposNovedad/Show', [
            'tipoNovedad' => $tipoNovedad,
            'estadisticas' => [
                'novedades_registradas' => $tipoNovedad->novedades->count(),
                'novedades_pendientes' => $tipoNovedad->novedades()->where('estado', 'PENDIENTE')->count(),
                'novedades_aprobadas' => $tipoNovedad->novedades()->where('estado', 'APROBADO')->count(),
                'novedades_rechazadas' => $tipoNovedad->novedades()->where('estado', 'RECHAZADO')->count(),
                'tiene_concepto_asociado' => $tipoNovedad->tieneConceptoAsociado(),
                'es_calculable' => $tipoNovedad->esCalculable(),
                'categoria_texto' => $tipoNovedad->categoria_texto,
                'requiere_soporte' => $tipoNovedad->requiereSoporte(),
                'descuenta_dias' => $tipoNovedad->descuentaDias(),
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TipoNovedad $tipoNovedad): Response
    {
        return Inertia::render('TiposNovedad/Edit', [
            'tipoNovedad' => $tipoNovedad->load('concepto'),
            'categorias' => [
                'HE' => 'Horas Extra',
                'AUSENTISMO' => 'Ausentismo',
                'VACACIONES' => 'Vacaciones',
                'BONIFICACION' => 'Bonificación',
                'DESCUENTO' => 'Descuento',
            ],
            'conceptos' => Concepto::select('id', 'codigo', 'nombre', 'naturaleza', 'tipo')->orderBy('codigo')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TipoNovedadRequest $request, TipoNovedad $tipoNovedad): JsonResponse
    {
        try {
            $tipoNovedad->update($request->validated());
            
            return response()->json([
                'success' => true,
                'message' => 'Tipo de novedad actualizado exitosamente',
                'data' => $tipoNovedad->fresh()->load('concepto')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el tipo de novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TipoNovedad $tipoNovedad): JsonResponse
    {
        try {
            // Verificar si tiene novedades asociadas
            if ($tipoNovedad->novedades()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar el tipo de novedad porque tiene novedades asociadas'
                ], 422);
            }

            $tipoNovedad->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Tipo de novedad eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el tipo de novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener tipos de novedad por categoría (API).
     */
    public function getByCategoria(Request $request, string $categoria): JsonResponse
    {
        try {
            $tiposNovedad = TipoNovedad::where('categoria', $categoria)
                ->with('concepto')
                ->orderBy('codigo')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $tiposNovedad
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener tipos de novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener tipos de novedad para selects (API).
     */
    public function getForSelect(Request $request): JsonResponse
    {
        try {
            $query = TipoNovedad::select('id', 'codigo', 'nombre', 'categoria');

            if ($request->categoria) {
                $query->where('categoria', $request->categoria);
            }

            if ($request->requiere_soporte !== null) {
                $query->where('requiere_soporte', $request->requiere_soporte);
            }

            if ($request->descuenta_dias !== null) {
                $query->where('descuenta_dias', $request->descuenta_dias);
            }

            $tiposNovedad = $query->orderBy('categoria')->orderBy('codigo')->get();

            return response()->json([
                'success' => true,
                'data' => $tiposNovedad
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener tipos de novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener tipos de novedad calculables (API).
     */
    public function getCalculables(Request $request): JsonResponse
    {
        try {
            $tiposNovedad = TipoNovedad::where(function ($query) {
                    $query->whereNotNull('concepto_id')
                          ->orWhere('categoria', 'HE'); // Horas extra siempre son calculables
                })
                ->with('concepto')
                ->orderBy('categoria')
                ->orderBy('codigo')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $tiposNovedad
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener tipos de novedad calculables: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de tipos de novedad.
     */
    public function getEstadisticas(): JsonResponse
    {
        try {
            $estadisticas = [
                'total' => TipoNovedad::count(),
                'por_categoria' => [
                    'HE' => TipoNovedad::horasExtras()->count(),
                    'AUSENTISMO' => TipoNovedad::ausentismos()->count(),
                    'VACACIONES' => TipoNovedad::vacaciones()->count(),
                    'BONIFICACION' => TipoNovedad::bonificaciones()->count(),
                    'DESCUENTO' => TipoNovedad::descuentos()->count(),
                ],
                'requieren_soporte' => TipoNovedad::requierenSoporte()->count(),
                'descuentan_dias' => TipoNovedad::descuentanDias()->count(),
                'con_concepto_asociado' => TipoNovedad::whereNotNull('concepto_id')->count(),
                'sin_concepto_asociado' => TipoNovedad::whereNull('concepto_id')->count(),
                'calculables' => TipoNovedad::where(function ($query) {
                    $query->whereNotNull('concepto_id')
                          ->orWhere('categoria', 'HE');
                })->count(),
                'no_calculables' => TipoNovedad::where(function ($query) {
                    $query->whereNull('concepto_id')
                          ->where('categoria', '!=', 'HE');
                })->count(),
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
     * Obtener conceptos sugeridos para una categoría.
     */
    public function getConceptosSugeridos(Request $request): JsonResponse
    {
        $request->validate([
            'categoria' => 'required|string|in:HE,AUSENTISMO,VACACIONES,BONIFICACION,DESCUENTO'
        ]);

        try {
            $query = Concepto::query();

            // Sugerir conceptos según la categoría
            switch ($request->categoria) {
                case 'HE':
                    $query->where('naturaleza', 'DEVENGADO')
                          ->where('tipo', 'SALARIAL');
                    break;
                case 'AUSENTISMO':
                    $query->where('naturaleza', 'DEDUCCION');
                    break;
                case 'VACACIONES':
                    $query->where('naturaleza', 'DEVENGADO')
                          ->where('tipo', 'PRESTACION');
                    break;
                case 'BONIFICACION':
                    $query->where('naturaleza', 'DEVENGADO')
                          ->where('tipo', 'BONIFICACION');
                    break;
                case 'DESCUENTO':
                    $query->where('naturaleza', 'DEDUCCION');
                    break;
            }

            $conceptos = $query->select('id', 'codigo', 'nombre', 'naturaleza', 'tipo')
                            ->orderBy('codigo')
                            ->get();

            return response()->json([
                'success' => true,
                'data' => $conceptos
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener conceptos sugeridos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verificar si un tipo de novedad puede ser eliminado.
     */
    public function verificarEliminacion(TipoNovedad $tipoNovedad): JsonResponse
    {
        try {
            $novedadesCount = $tipoNovedad->novedades()->count();
            
            $puedeEliminar = $novedadesCount === 0;
            
            return response()->json([
                'success' => true,
                'puede_eliminar' => $puedeEliminar,
                'mensaje' => $puedeEliminar 
                    ? 'El tipo de novedad puede ser eliminado'
                    : "No se puede eliminar porque tiene {$novedadesCount} novedad(es) asociada(s)",
                'novedades_count' => $novedadesCount
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar eliminación: ' . $e->getMessage()
            ], 500);
        }
    }
}

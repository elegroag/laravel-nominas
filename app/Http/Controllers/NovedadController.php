<?php

namespace App\Http\Controllers;

use App\Models\Novedad;
use App\Models\Contrato;
use App\Models\PeriodoNomina;
use App\Models\TipoNovedad;
use App\Http\Requests\NovedadRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class NovedadController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = Novedad::with(['contrato.empleado', 'periodo', 'tipoNovedad', 'tipoNovedad.concepto', 'creador'])
            ->when($request->search, function ($query, $search) {
                $query->whereHas('contrato.empleado', function ($q) use ($search) {
                    $q->where('nombre_completo', 'like', "%{$search}%")
                      ->orWhere('num_doc', 'like', "%{$search}%");
                })
                ->orWhereHas('tipoNovedad', function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                      ->orWhere('codigo', 'like', "%{$search}%");
                })
                ->orWhere('observacion', 'like', "%{$search}%");
            })
            ->when($request->contrato_id, function ($query, $contratoId) {
                $query->where('contrato_id', $contratoId);
            })
            ->when($request->periodo_id, function ($query, $periodoId) {
                $query->where('periodo_id', $periodoId);
            })
            ->when($request->tipo_novedad_id, function ($query, $tipoNovedadId) {
                $query->where('tipo_novedad_id', $tipoNovedadId);
            })
            ->when($request->estado, function ($query, $estado) {
                $query->where('estado', $estado);
            })
            ->when($request->fecha_inicio && $request->fecha_fin, function ($query) use ($request) {
                $query->whereDate('fecha_inicio', '>=', $request->fecha_inicio)
                      ->whereDate('fecha_fin', '<=', $request->fecha_fin);
            })
            ->when($request->categoria, function ($query, $categoria) {
                $query->whereHas('tipoNovedad', function ($q) use ($categoria) {
                    $q->where('categoria', $categoria);
                });
            })
            ->orderBy('created_at', 'desc');

        $novedades = $query->paginate(15);

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $novedades->items(),
                'meta' => [
                    'current_page' => $novedades->currentPage(),
                    'last_page' => $novedades->lastPage(),
                    'per_page' => $novedades->perPage(),
                    'total' => $novedades->total(),
                    'from' => $novedades->firstItem(),
                    'to' => $novedades->lastItem(),
                ]
            ]);
        }

        return Inertia::render('Novedades/Index', [
            'novedades' => $novedades,
            'filters' => $request->only(['search', 'contrato_id', 'periodo_id', 'tipo_novedad_id', 'estado', 'fecha_inicio', 'fecha_fin', 'categoria']),
            'contratos' => Contrato::select('id', 'empleado_id')->with('empleado:id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,num_doc')->get(),
            'periodos' => PeriodoNomina::select('id', 'tipo', 'fecha_inicio', 'fecha_fin', 'estado')->orderBy('fecha_inicio', 'desc')->get(),
            'tiposNovedad' => TipoNovedad::select('id', 'codigo', 'nombre', 'categoria')->orderBy('categoria')->orderBy('codigo')->get(),
            'estadisticas' => [
                'total_novedades' => Novedad::count(),
                'pendientes' => Novedad::pendientes()->count(),
                'aprobadas' => Novedad::aprobados()->count(),
                'rechazadas' => Novedad::where('estado', 'RECHAZADO')->count(),
                'horas_extras' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'HE'); })->count(),
                'ausentismos' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'AUSENTISMO'); })->count(),
                'vacaciones' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'VACACIONES'); })->count(),
                'valor_total_pendiente' => Novedad::pendientes()->sum('valor_manual'),
                'valor_total_aprobado' => Novedad::aprobados()->sum('valor_manual'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Novedades/Create', [
            'contratos' => Contrato::select('id', 'empleado_id', 'empresa_id', 'cargo_id', 'salario_base')
                ->with(['empleado:id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,num_doc', 'empresa:id,razon_social', 'cargo:id,nombre'])
                ->where('estado', 'ACTIVO')
                ->get(),
            'periodos' => PeriodoNomina::select('id', 'tipo', 'fecha_inicio', 'fecha_fin', 'estado')
                ->where('estado', 'ABIERTO')
                ->orderBy('fecha_inicio', 'desc')
                ->get(),
            'tiposNovedad' => TipoNovedad::select('id', 'codigo', 'nombre', 'categoria', 'requiere_soporte', 'descuenta_dias')
                ->with('concepto:id,codigo,nombre,naturaleza')
                ->orderBy('categoria')
                ->orderBy('codigo')
                ->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(NovedadRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['created_by'] = auth()->id(); // Asumiendo que hay autenticación
            
            $novedad = Novedad::create($data);
            
            return response()->json([
                'success' => true,
                'message' => 'Novedad creada exitosamente',
                'data' => $novedad->load(['contrato.empleado', 'periodo', 'tipoNovedad', 'tipoNovedad.concepto'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear la novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Novedad $novedad): Response|JsonResponse
    {
        $novedad->load(['contrato.empleado', 'contrato.empresa', 'contrato.cargo', 'periodo', 'tipoNovedad', 'tipoNovedad.concepto', 'creador']);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $novedad
            ]);
        }

        return Inertia::render('Novedades/Show', [
            'novedad' => $novedad,
            'estadisticas' => [
                'dias_duracion' => $novedad->dias_duracion,
                'valor_calculado' => $novedad->valor_calculado,
                'es_pendiente' => $novedad->esPendiente(),
                'es_aprobada' => $novedad->esAprobado(),
                'es_rechazada' => $novedad->esRechazado(),
                'tiene_valor_manual' => $novedad->tieneValorManual(),
                'tiene_cantidad' => $novedad->tieneCantidad(),
                'es_hora_extra' => $novedad->esHoraExtra(),
                'es_ausentismo' => $novedad->esAusentismo(),
                'es_vacacion' => $novedad->esVacacion(),
                'factor_hora_extra' => $novedad->getFactorHoraExtra(),
                'salario_diario' => $novedad->contrato ? $novedad->contrato->salario_base / 30 : 0,
                'valor_hora' => $novedad->contrato ? ($novedad->contrato->salario_base / 30) / 8 : 0,
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Novedad $novedad): Response
    {
        return Inertia::render('Novedades/Edit', [
            'novedad' => $novedad->load(['contrato.empleado', 'periodo', 'tipoNovedad']),
            'contratos' => Contrato::select('id', 'empleado_id', 'empresa_id', 'cargo_id', 'salario_base')
                ->with(['empleado:id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,num_doc', 'empresa:id,razon_social', 'cargo:id,nombre'])
                ->where('estado', 'ACTIVO')
                ->get(),
            'periodos' => PeriodoNomina::select('id', 'tipo', 'fecha_inicio', 'fecha_fin', 'estado')
                ->orderBy('fecha_inicio', 'desc')
                ->get(),
            'tiposNovedad' => TipoNovedad::select('id', 'codigo', 'nombre', 'categoria', 'requiere_soporte', 'descuenta_dias')
                ->with('concepto:id,codigo,nombre,naturaleza')
                ->orderBy('categoria')
                ->orderBy('codigo')
                ->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(NovedadRequest $request, Novedad $novedad): JsonResponse
    {
        try {
            // Solo permitir editar si está pendiente
            if (!$novedad->esPendiente()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden editar novedades en estado PENDIENTE'
                ], 422);
            }

            $novedad->update($request->validated());
            
            return response()->json([
                'success' => true,
                'message' => 'Novedad actualizada exitosamente',
                'data' => $novedad->fresh()->load(['contrato.empleado', 'periodo', 'tipoNovedad', 'tipoNovedad.concepto'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Novedad $novedad): JsonResponse
    {
        try {
            // Solo permitir eliminar si está pendiente
            if (!$novedad->esPendiente()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden eliminar novedades en estado PENDIENTE'
                ], 422);
            }

            $novedad->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Novedad eliminada exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Aprobar una novedad.
     */
    public function aprobar(Novedad $novedad): JsonResponse
    {
        try {
            if (!$novedad->esPendiente()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden aprobar novedades en estado PENDIENTE'
                ], 422);
            }

            $novedad->aprobar();
            
            return response()->json([
                'success' => true,
                'message' => 'Novedad aprobada exitosamente',
                'data' => $novedad->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al aprobar la novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rechazar una novedad.
     */
    public function rechazar(Request $request, Novedad $novedad): JsonResponse
    {
        $request->validate([
            'motivo_rechazo' => 'required|string|max:500'
        ]);

        try {
            if (!$novedad->esPendiente()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden rechazar novedades en estado PENDIENTE'
                ], 422);
            }

            $novedad->estado = 'RECHAZADO';
            $novedad->observacion = ($novedad->observacion ?? '') . "\n\n[MOTIVO RECHAZO]: " . $request->motivo_rechazo;
            $novedad->save();
            
            return response()->json([
                'success' => true,
                'message' => 'Novedad rechazada exitosamente',
                'data' => $novedad->fresh()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al rechazar la novedad: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener novedades por contrato (API).
     */
    public function getByContrato(Request $request, int $contratoId): JsonResponse
    {
        try {
            $query = Novedad::where('contrato_id', $contratoId)
                ->with(['tipoNovedad', 'periodo']);

            if ($request->estado) {
                $query->where('estado', $request->estado);
            }

            if ($request->periodo_id) {
                $query->where('periodo_id', $request->periodo_id);
            }

            $novedades = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $novedades
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener novedades: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener novedades por período (API).
     */
    public function getByPeriodo(Request $request, int $periodoId): JsonResponse
    {
        try {
            $query = Novedad::where('periodo_id', $periodoId)
                ->with(['contrato.empleado', 'tipoNovedad']);

            if ($request->estado) {
                $query->where('estado', $request->estado);
            }

            if ($request->categoria) {
                $query->whereHas('tipoNovedad', function ($q) use ($request) {
                    $q->where('categoria', $request->categoria);
                });
            }

            $novedades = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $novedades
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener novedades: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calcular valor de novedad (API).
     */
    public function calcularValor(Request $request): JsonResponse
    {
        $request->validate([
            'tipo_novedad_id' => 'required|exists:tipo_novedad,id',
            'contrato_id' => 'required|exists:contrato,id',
            'cantidad' => 'nullable|numeric|min:0',
            'valor_manual' => 'nullable|numeric|min:0',
        ]);

        try {
            $tipoNovedad = TipoNovedad::findOrFail($request->tipo_novedad_id);
            $contrato = Contrato::findOrFail($request->contrato_id);

            // Crear novedad temporal para cálculo
            $novedadTemporal = new Novedad([
                'tipo_novedad_id' => $request->tipo_novedad_id,
                'contrato_id' => $request->contrato_id,
                'cantidad' => $request->cantidad,
                'valor_manual' => $request->valor_manual,
            ]);

            // Asociar relaciones para cálculo
            $novedadTemporal->setRelation('tipoNovedad', $tipoNovedad);
            $novedadTemporal->setRelation('contrato', $contrato);

            $valorCalculado = $novedadTemporal->calcularValor();

            return response()->json([
                'success' => true,
                'message' => 'Valor calculado exitosamente',
                'data' => [
                    'valor_calculado' => $valorCalculado,
                    'valor_formateado' => '$' . number_format($valorCalculado, 2, ',', '.'),
                    'es_hora_extra' => $tipoNovedad->esHoraExtra(),
                    'factor_hora_extra' => $novedadTemporal->getFactorHoraExtra(),
                    'salario_diario' => $contrato->salario_base / 30,
                    'valor_hora' => ($contrato->salario_base / 30) / 8,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al calcular el valor: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de novedades.
     */
    public function getEstadisticas(): JsonResponse
    {
        try {
            $estadisticas = [
                'total' => Novedad::count(),
                'por_estado' => [
                    'PENDIENTE' => Novedad::pendientes()->count(),
                    'APROBADO' => Novedad::aprobados()->count(),
                    'RECHAZADO' => Novedad::where('estado', 'RECHAZADO')->count(),
                ],
                'por_categoria' => [
                    'HE' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'HE'); })->count(),
                    'AUSENTISMO' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'AUSENTISMO'); })->count(),
                    'VACACIONES' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'VACACIONES'); })->count(),
                    'BONIFICACION' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'BONIFICACION'); })->count(),
                    'DESCUENTO' => Novedad::whereHas('tipoNovedad', function ($q) { $q->where('categoria', 'DESCUENTO'); })->count(),
                ],
                'valores' => [
                    'total_pendiente' => Novedad::pendientes()->sum('valor_manual'),
                    'total_aprobado' => Novedad::aprobados()->sum('valor_manual'),
                    'promedio_pendiente' => Novedad::pendientes()->avg('valor_manual'),
                    'promedio_aprobado' => Novedad::aprobados()->avg('valor_manual'),
                ],
                'recientes' => Novedad::with(['contrato.empleado', 'tipoNovedad'])
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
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
     * Obtener novedades para selects (API).
     */
    public function getForSelect(Request $request): JsonResponse
    {
        try {
            $query = Novedad::select('id', 'contrato_id', 'tipo_novedad_id', 'estado', 'fecha_inicio', 'fecha_fin')
                ->with(['contrato.empleado:id,nombre_completo', 'tipoNovedad:id,nombre']);

            if ($request->estado) {
                $query->where('estado', $request->estado);
            }

            if ($request->contrato_id) {
                $query->where('contrato_id', $request->contrato_id);
            }

            if ($request->periodo_id) {
                $query->where('periodo_id', $request->periodo_id);
            }

            $novedades = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $novedades
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener novedades: ' . $e->getMessage()
            ], 500);
        }
    }
}

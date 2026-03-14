<?php

namespace App\Http\Controllers;

use App\Models\PeriodoNomina;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class PeriodoNominaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = PeriodoNomina::with([
            'empresa',
            'liquidaciones',
            'novedades'
        ]);

        // Filtros
        if ($request->filled('empresa_id')) {
            $query->porEmpresa($request->get('empresa_id'));
        }

        if ($request->filled('tipo')) {
            $query->porTipo($request->get('tipo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        if ($request->filled('anio')) {
            $query->porAnio($request->get('anio'));
        }

        if ($request->filled('mes')) {
            $query->porMes($request->get('mes'));
        }

        if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
            $query->entreFechas($request->get('fecha_inicio'), $request->get('fecha_fin'));
        }

        if ($request->filled('con_liquidaciones')) {
            if ($request->get('con_liquidaciones')) {
                $query->conLiquidaciones();
            } else {
                $query->whereDoesntHave('liquidaciones');
            }
        }

        if ($request->filled('con_novedades')) {
            if ($request->get('con_novedades')) {
                $query->conNovedades();
            } else {
                $query->whereDoesntHave('novedades');
            }
        }

        if ($request->filled('ordenar_por')) {
            $direccion = $request->get('direccion', 'desc');
            switch ($request->get('ordenar_por')) {
                case 'fecha_inicio':
                    $query->orderBy('fecha_inicio', $direccion);
                    break;
                case 'fecha_fin':
                    $query->orderBy('fecha_fin', $direccion);
                    break;
                case 'dias_periodo':
                    $query->orderByRaw('(fecha_fin - fecha_inicio + 1) ' . $direccion);
                    break;
                case 'estado':
                    $query->orderBy('estado', $direccion);
                    break;
                default:
                    $query->ordenadosPorFecha($direccion);
            }
        } else {
            $query->ordenadosPorFecha();
        }

        $periodos = $query->paginate(15);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $periodos->items(),
                'meta' => [
                    'current_page' => $periodos->currentPage(),
                    'last_page' => $periodos->lastPage(),
                    'per_page' => $periodos->perPage(),
                    'total' => $periodos->total(),
                ],
            ]);
        }

        return Inertia::render('PeriodosNomina/Index', [
            'periodos' => $periodos,
            'filters' => $request->only([
                'empresa_id', 'tipo', 'estado', 'anio', 'mes', 
                'fecha_inicio', 'fecha_fin', 'con_liquidaciones', 
                'con_novedades', 'ordenar_por', 'direccion'
            ]),
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'tipos' => $this->getTipos(),
            'estados' => $this->getEstados(),
            'anios' => $this->getAniosDisponibles(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $empresaId = $request->get('empresa_id');

        return Inertia::render('PeriodosNomina/Create', [
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'empresaSeleccionada' => $empresaId ? Empresa::find($empresaId) : null,
            'tipos' => $this->getTipos(),
            'estados' => $this->getEstados(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $validator = Validator::make($request->all(), $this->getValidationRules(), $this->getValidationMessages());

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $data = $validator->validated();
            
            $periodo = PeriodoNomina::create($data);

            // Validar que no haya solapamiento de fechas
            if (!$periodo->validarFechas()) {
                $periodo->delete();
                throw new \Exception('Las fechas del período se solapan con otro período existente.');
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Período de nómina creado exitosamente.',
                    'data' => $periodo->load(['empresa', 'liquidaciones', 'novedades']),
                ], 201);
            }

            return redirect()
                ->route('periodos-nomina.index')
                ->with('success', 'Período de nómina creado exitosamente.');

        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $e->errors(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            \Log::error('Error al crear período de nómina', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear el período de nómina.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al crear el período de nómina.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(PeriodoNomina $periodo, Request $request): Response|JsonResponse
    {
        $periodo->load([
            'empresa',
            'liquidaciones.liquidacionesEmpleados',
            'novedades.tipoNovedad',
            'novedades.contrato.empleado'
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $periodo,
                'resumen' => $periodo->getResumen(),
                'analisis' => $periodo->getAnalisis(),
            ]);
        }

        return Inertia::render('PeriodosNomina/Show', [
            'periodo' => $periodo,
            'resumen' => $periodo->getResumen(),
            'analisis' => $periodo->getAnalisis(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PeriodoNomina $periodo): Response
    {
        $periodo->load('empresa');

        return Inertia::render('PeriodosNomina/Edit', [
            'periodo' => $periodo,
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'tipos' => $this->getTipos(),
            'estados' => $this->getEstados(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PeriodoNomina $periodo): JsonResponse|RedirectResponse
    {
        try {
            if (!$periodo->puedeEditar()) {
                throw new \Exception('No se puede editar un período en estado ' . $periodo->estado);
            }

            $validator = Validator::make($request->all(), $this->getValidationRules($periodo->id), $this->getValidationMessages());

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $data = $validator->validated();
            
            $periodo->update($data);

            // Validar que no haya solapamiento de fechas
            if (!$periodo->validarFechas()) {
                throw new \Exception('Las fechas del período se solapan con otro período existente.');
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Período de nómina actualizado exitosamente.',
                    'data' => $periodo->fresh()->load(['empresa', 'liquidaciones', 'novedades']),
                ]);
            }

            return redirect()
                ->route('periodos-nomina.index')
                ->with('success', 'Período de nómina actualizado exitosamente.');

        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $e->errors(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            \Log::error('Error al actualizar período de nómina', [
                'error' => $e->getMessage(),
                'periodo_id' => $periodo->id,
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar el período de nómina.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al actualizar el período de nómina.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PeriodoNomina $periodo, Request $request): JsonResponse|RedirectResponse
    {
        try {
            if (!$periodo->puedeEliminar()) {
                $message = 'No se puede eliminar el período. Tiene liquidaciones o novedades asociadas.';
                
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return redirect()
                    ->back()
                    ->with('error', $message);
            }

            $periodo->delete();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Período de nómina eliminado exitosamente.',
                ]);
            }

            return redirect()
                ->route('periodos-nomina.index')
                ->with('success', 'Período de nómina eliminado exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error al eliminar período de nómina', [
                'error' => $e->getMessage(),
                'periodo_id' => $periodo->id,
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar el período de nómina.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al eliminar el período de nómina.');
        }
    }

    /**
     * Cambiar el estado de un período.
     */
    public function changeStatus(PeriodoNomina $periodo, Request $request): JsonResponse|RedirectResponse
    {
        try {
            $nuevoEstado = $request->get('estado');
            
            switch ($nuevoEstado) {
                case PeriodoNomina::ESTADO_ABIERTO:
                    $periodo->abrir();
                    $message = 'Período abierto exitosamente.';
                    break;
                case PeriodoNomina::ESTADO_LIQUIDADO:
                    $periodo->liquidar();
                    $message = 'Período liquidado exitosamente.';
                    break;
                case PeriodoNomina::ESTADO_CERRADO:
                    $periodo->cerrar();
                    $message = 'Período cerrado exitosamente.';
                    break;
                default:
                    throw new \Exception('Estado no válido.');
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => $periodo->fresh()->load(['empresa', 'liquidaciones', 'novedades']),
                ]);
            }

            return redirect()
                ->back()
                ->with('success', $message);

        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Crear períodos anuales para una empresa.
     */
    public function createAnnual(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $empresaId = $request->get('empresa_id');
            $anio = $request->get('anio', date('Y'));

            if (!$empresaId) {
                throw new \Exception('El ID de la empresa es obligatorio.');
            }

            $periodosCreados = PeriodoNomina::crearPeriodosAnuales($empresaId, $anio);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Períodos anuales creados exitosamente.',
                    'data' => $periodosCreados,
                ]);
            }

            return redirect()
                ->route('periodos-nomina.index')
                ->with('success', 'Períodos anuales creados exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error al crear períodos anuales', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear los períodos anuales.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al crear los períodos anuales.');
        }
    }

    /**
     * Obtener períodos por empresa para select.
     */
    public function options(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        $soloAbiertos = $request->get('solo_abiertos', false);
        
        if (!$empresaId) {
            return response()->json([
                'success' => false,
                'message' => 'El ID de la empresa es obligatorio.',
            ], 422);
        }

        $query = PeriodoNomina::porEmpresa($empresaId);
        
        if ($soloAbiertos) {
            $query->abiertos();
        }

        $periodos = $query->ordenadosPorFecha()->get();
        $opciones = $periodos->map(function ($periodo) {
            return [
                'id' => $periodo->id,
                'descripcion' => $periodo->descripcion_completa,
                'dias_periodo' => $periodo->dias_periodo,
                'estado' => $periodo->estado,
                'esta_vencido' => $periodo->esta_vencido,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $opciones,
        ]);
    }

    /**
     * Obtener estadísticas de períodos.
     */
    public function statistics(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        $anio = $request->get('anio');
        
        if ($empresaId) {
            $stats = PeriodoNomina::getEstadisticasPorEmpresa($empresaId, $anio);
        } else {
            $stats = [
                'total' => PeriodoNomina::count(),
                'abiertos' => PeriodoNomina::abiertos()->count(),
                'liquidados' => PeriodoNomina::liquidados()->count(),
                'cerrados' => PeriodoNomina::cerrados()->count(),
                'vencidos' => PeriodoNomina::where('estado', PeriodoNomina::ESTADO_ABIERTO)
                    ->where('fecha_fin', '<', now())
                    ->count(),
                'proximos' => PeriodoNomina::abiertos()
                    ->where('fecha_fin', '>', now())
                    ->where('fecha_fin', '<=', now()->addDays(7))
                    ->count(),
                'por_tipo' => PeriodoNomina::selectRaw('tipo, COUNT(*) as count')
                    ->groupBy('tipo')
                    ->orderBy('count', 'desc')
                    ->get(),
                'por_empresa' => PeriodoNomina::selectRaw('empresa_id, COUNT(*) as count')
                    ->with('empresa:id,razon_social')
                    ->groupBy('empresa_id')
                    ->orderBy('count', 'desc')
                    ->get(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Obtener dashboard de períodos.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        
        $query = PeriodoNomina::query();
        if ($empresaId) {
            $query->porEmpresa($empresaId);
        }

        $periodos = $query->ordenadosPorFecha()->limit(10)->get();
        
        $dashboard = [
            'total_periodos' => $query->count(),
            'abiertos' => $query->abiertos()->count(),
            'liquidados' => $query->liquidados()->count(),
            'cerrados' => $query->cerrados()->count(),
            'vencidos' => $query->abiertos()->where('fecha_fin', '<', now())->count(),
            'proximos' => $query->abiertos()
                ->where('fecha_fin', '>', now())
                ->where('fecha_fin', '<=', now()->addDays(7))
                ->count(),
            'periodos_recientes' => $periodos->map(function ($periodo) {
                return [
                    'id' => $periodo->id,
                    'descripcion' => $periodo->descripcion_completa,
                    'estado' => $periodo->estado,
                    'dias_restantes' => $periodo->dias_restantes,
                    'porcentaje_avance' => $periodo->porcentaje_avance,
                    'esta_vencido' => $periodo->esta_vencido,
                    'esta_proximo' => $periodo->esta_proximo,
                ];
            }),
        ];

        return response()->json([
            'success' => true,
            'data' => $dashboard,
        ]);
    }

    /**
     * Obtener reglas de validación.
     */
    private function getValidationRules(?int $periodoId = null): array
    {
        $periodo = new PeriodoNomina();
        return $periodo->getReglasValidacion();
    }

    /**
     * Obtener mensajes de validación.
     */
    private function getValidationMessages(): array
    {
        $periodo = new PeriodoNomina();
        return $periodo->getMensajesValidacion();
    }

    /**
     * Obtener lista de tipos.
     */
    private function getTipos(): array
    {
        return [
            ['value' => PeriodoNomina::TIPO_MENSUAL, 'label' => 'Mensual'],
            ['value' => PeriodoNomina::TIPO_QUINCENAL, 'label' => 'Quincenal'],
            ['value' => PeriodoNomina::TIPO_SEMANAL, 'label' => 'Semanal'],
        ];
    }

    /**
     * Obtener lista de estados.
     */
    private function getEstados(): array
    {
        return [
            ['value' => PeriodoNomina::ESTADO_ABIERTO, 'label' => 'Abierto'],
            ['value' => PeriodoNomina::ESTADO_LIQUIDADO, 'label' => 'Liquidado'],
            ['value' => PeriodoNomina::ESTADO_CERRADO, 'label' => 'Cerrado'],
        ];
    }

    /**
     * Obtener años disponibles.
     */
    private function getAniosDisponibles(): array
    {
        $anios = PeriodoNomina::selectRaw('DISTINCT EXTRACT(YEAR FROM fecha_inicio) as anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio')
            ->toArray();

        // Agregar años actuales si no existen
        $anioActual = (int) date('Y');
        $anioAnterior = $anioActual - 1;
        $anioSiguiente = $anioActual + 1;

        foreach ([$anioActual, $anioAnterior, $anioSiguiente] as $anio) {
            if (!in_array($anio, $anios)) {
                $anios[] = $anio;
            }
        }

        sort($anios, SORT_DESC);
        
        return array_map(function ($anio) {
            return ['value' => $anio, 'label' => (string)$anio];
        }, $anios);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\TablaParametro;
use App\Http\Requests\TablaParametro\StoreTablaParametroRequest;
use App\Http\Requests\TablaParametro\UpdateTablaParametroRequest;
use App\Http\Requests\TablaParametro\SearchTablaParametroRequest;
use App\Services\ParametroService;
use App\ValueObjects\ParametroType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder;
use Exception;

class TablaParametroController extends Controller
{
    /**
     * Servicio de parámetros para lógica de negocio.
     */
    protected ParametroService $parametroService;

    /**
     * Constructor con inyección de dependencias.
     */
    public function __construct(ParametroService $parametroService)
    {
        $this->parametroService = $parametroService;

        // Middleware para protección de rutas
        $this->middleware('auth');
        $this->middleware('permission:per_crear,Parametrización')->only(['create', 'store']);
        $this->middleware('permission:per_editar,Parametrización')->only(['edit', 'update']);
        $this->middleware('permission:per_eliminar,Parametrización')->only(['destroy']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        try {
            $parametros = $this->getParametrosConFiltros($request);
            $estadisticas = $this->parametroService->getEstadisticas();
            $tiposParametros = ParametroType::getOpciones();

            return Inertia::render('Parametros/Index', [
                'parametros' => $parametros->items(),
                'pagination' => [
                    'current_page' => $parametros->currentPage(),
                    'last_page' => $parametros->lastPage(),
                    'per_page' => $parametros->perPage(),
                    'total' => $parametros->total(),
                    'from' => $parametros->firstItem(),
                    'to' => $parametros->lastItem(),
                ],
                'filters' => $request->only(['search', 'clave', 'estado', 'vigencia']),
                'estadisticas' => $estadisticas,
                'tiposParametros' => $tiposParametros,
                'auth' => [
                    'user' => auth()->user(),
                    'permissions' => $this->getUserPermissions(),
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@index', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return Inertia::render('Parametros/Index', [
                'parametros' => [],
                'pagination' => [],
                'filters' => [],
                'estadisticas' => [],
                'tiposParametros' => [],
                'error' => 'Error al cargar los parámetros. Por favor, intenta nuevamente.',
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        try {
            $tiposParametros = ParametroType::getOpciones();
            $reglasValidacion = $this->getReglasValidacion();

            return Inertia::render('Parametros/Create', [
                'tiposParametros' => $tiposParametros,
                'reglasValidacion' => $reglasValidacion,
                'auth' => [
                    'user' => auth()->user(),
                    'permissions' => $this->getUserPermissions(),
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@create', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Inertia::render('Parametros/Create', [
                'error' => 'Error al cargar el formulario. Por favor, intenta nuevamente.',
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTablaParametroRequest $request): RedirectResponse
    {
        try {
            $validated = $request->sanitized();

            $parametro = TablaParametro::create($validated);

            Log::info('Parámetro creado exitosamente', [
                'parametro_id' => $parametro->id,
                'clave' => $parametro->clave,
                'usuario_id' => auth()->id(),
            ]);

            return redirect()
                ->route('parametros.index')
                ->with('success', 'Parámetro creado exitosamente.');

        } catch (ParametroException $e) {
            // La excepción ya está manejada y logueada
            throw $e;
        } catch (Exception $e) {
            Log::error('Error inesperado en TablaParametroController@store', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
                'usuario_id' => auth()->id(),
            ]);

            throw ParametroException::sistema(
                'Error al crear el parámetro. Por favor, intenta nuevamente.',
                ['request_data' => $request->all()],
                $e
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(TablaParametro $parametro): Response
    {
        try {
            $parametro->load(['auditoria' => function ($query) {
                $query->latest()->limit(10);
            }]);

            $historial = $this->parametroService->getHistorialParametro($parametro->clave);

            return Inertia::render('Parametros/Show', [
                'parametro' => $parametro,
                'historial' => $historial,
                'auth' => [
                    'user' => auth()->user(),
                    'permissions' => $this->getUserPermissions(),
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@show', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'parametro_id' => $parametro->id,
            ]);

            return Inertia::render('Parametros/Show', [
                'error' => 'Error al cargar el parámetro. Por favor, intenta nuevamente.',
            ]);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TablaParametro $parametro): Response
    {
        try {
            $tiposParametros = ParametroType::getOpciones();
            $reglasValidacion = $this->getReglasValidacion();

            return Inertia::render('Parametros/Edit', [
                'parametro' => $parametro,
                'tiposParametros' => $tiposParametros,
                'reglasValidacion' => $reglasValidacion,
                'auth' => [
                    'user' => auth()->user(),
                    'permissions' => $this->getUserPermissions(),
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@edit', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'parametro_id' => $parametro->id,
            ]);

            return Inertia::render('Parametros/Edit', [
                'error' => 'Error al cargar el formulario. Por favor, intenta nuevamente.',
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTablaParametroRequest $request, TablaParametro $parametro): RedirectResponse
    {
        try {
            $validated = $request->sanitized();

            $parametro->update($validated);

            Log::info('Parámetro actualizado exitosamente', [
                'parametro_id' => $parametro->id,
                'clave' => $parametro->clave,
                'usuario_id' => auth()->id(),
            ]);

            return redirect()
                ->route('parametros.index')
                ->with('success', 'Parámetro actualizado exitosamente.');

        } catch (ParametroException $e) {
            // La excepción ya está manejada y logueada
            throw $e;
        } catch (Exception $e) {
            Log::error('Error inesperado en TablaParametroController@update', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
                'parametro_id' => $parametro->id,
                'usuario_id' => auth()->id(),
            ]);

            throw ParametroException::sistema(
                'Error al actualizar el parámetro. Por favor, intenta nuevamente.',
                [
                    'parametro_id' => $parametro->id,
                    'request_data' => $request->all(),
                ],
                $e
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TablaParametro $parametro): RedirectResponse
    {
        try {
            // Verificar si el parámetro puede ser eliminado
            if ($this->parametroService->tieneDependencias($parametro)) {
                throw ParametroException::dependencias(
                    'No se puede eliminar el parámetro porque tiene dependencias asociadas.',
                    ['parametro_id' => $parametro->id, 'dependencias' => $this->parametroService->getDependencias($parametro)]
                );
            }

            $parametro->delete();

            Log::info('Parámetro eliminado exitosamente', [
                'parametro_id' => $parametro->id,
                'clave' => $parametro->clave,
                'usuario_id' => auth()->id(),
            ]);

            return redirect()
                ->route('parametros.index')
                ->with('success', 'Parámetro eliminado exitosamente.');

        } catch (ParametroException $e) {
            // La excepción ya está manejada y logueada
            throw $e;
        } catch (Exception $e) {
            Log::error('Error inesperado en TablaParametroController@destroy', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'parametro_id' => $parametro->id,
                'usuario_id' => auth()->id(),
            ]);

            throw ParametroException::sistema(
                'Error al eliminar el parámetro. Por favor, intenta nuevamente.',
                ['parametro_id' => $parametro->id],
                $e
            );
        }
    }

    /**
     * API endpoint para búsqueda de parámetros.
     */
    public function apiSearch(SearchTablaParametroRequest $request): JsonResponse
    {
        try {
            $termino = $request->input('q', '');
            $limit = min($request->input('limit', 10), 50);

            $parametros = TablaParametro::busqueda($termino)
                ->limit($limit)
                ->get(['id', 'clave', 'valor', 'vigencia_ini', 'vigencia_fin']);

            return response()->json([
                'success' => true,
                'data' => $parametros,
            ]);

        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@apiSearch', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            throw ParametroException::sistema(
                'Error al buscar parámetros.',
                ['request_data' => $request->all()],
                $e
            );
        }
    }

    /**
     * API endpoint para obtener parámetros vigentes.
     */
    public function apiVigentes(Request $request): JsonResponse
    {
        try {
            $fecha = $request->input('fecha', now()->toDateString());
            $clave = $request->input('clave');

            $query = TablaParametro::vigentes($fecha);

            if ($clave) {
                $query->where('clave', $clave);
            }

            $parametros = $query->get();

            return response()->json([
                'success' => true,
                'data' => $parametros,
                'fecha' => $fecha,
            ]);

        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@apiVigentes', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            throw ParametroException::sistema(
                'Error al obtener parámetros vigentes.',
                ['request_data' => $request->all()],
                $e
            );
        }
    }

            /**
     * API endpoint para obtener estadísticas.
     */
    public function apiEstadisticas(): JsonResponse
    {
        try {
            $estadisticas = $this->parametroService->getEstadisticas();

            return response()->json([
                'success' => true,
                'data' => $estadisticas,
            ]);

        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@apiEstadisticas', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw ParametroException::sistema(
                'Error al obtener estadísticas.',
                [],
                $e
            );
        }
    }

    /**
     * API endpoint para obtener parámetros por vencer.
     */
    public function apiPorVencer(Request $request): JsonResponse
    {
        try {
            $dias = min($request->input('dias', 30), 365);
            $parametros = $this->parametroService->getParametrosPorVencer($dias);

            return response()->json([
                'success' => true,
                'data' => $parametros,
                'dias' => $dias,
            ]);

        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@apiPorVencer', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            throw ParametroException::sistema(
                'Error al obtener parámetros por vencer.',
                ['request_data' => $request->all()],
                $e
            );
        }
    }

    /**
     * Obtiene parámetros con filtros aplicados.
     */
    protected function getParametrosConFiltros(Request $request): Builder
    {
        $query = TablaParametro::with('auditoria');

        // Filtro de búsqueda
        if ($request->filled('search')) {
            $query->busqueda($request->input('search'));
        }

        // Filtro por clave
        if ($request->filled('clave')) {
            $query->porClave($request->input('clave'));
        }

        // Filtro por estado de vigencia
        if ($request->filled('estado')) {
            match ($request->input('estado')) {
                'vigente' => $query->vigentes(),
                'futuro' => $query->conVigenciaFutura(),
                'vencido' => $query->conVigenciaVencida(),
                default => $query,
            };
        }

        // Filtro por tipo de vigencia
        if ($request->filled('vigencia')) {
            match ($request->input('vigencia')) {
                'indefinida' => $query->sinVigenciaFin(),
                'definida' => $query->whereNotNull('vigencia_fin'),
                default => $query,
            };
        }

        // Ordenamiento
        $sortBy = $request->input('sort_by', 'vigencia_ini');
        $sortDirection = $request->input('sort_direction', 'desc');

        $query->orderBy($sortBy, $sortDirection);

        return $query;
    }

    /**
     * API endpoint para obtener historial de un parámetro.
     */
    public function apiHistorial(Request $request, string $clave): JsonResponse
    {
        try {
            $historial = $this->parametroService->getHistorialParametro($clave);

            return response()->json([
                'success' => true,
                'data' => $historial,
                'clave' => $clave,
            ]);

        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@apiHistorial', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'clave' => $clave,
            ]);

            throw ParametroException::sistema(
                'Error al obtener historial del parámetro.',
                ['clave' => $clave],
                $e
            );
        }
    }

    /**
     * API endpoint para exportar parámetros.
     */
    public function apiExport(Request $request): JsonResponse
    {
        try {
            $format = $request->input('format', 'json');
            $claves = $request->input('claves', []);
            $fecha = $request->input('fecha', now()->toDateString());

            $query = TablaParametro::vigentes($fecha);

            if (!empty($claves)) {
                $query->whereIn('clave', $claves);
            }

            $parametros = $query->get();

            $data = match ($format) {
                'csv' => $this->formatToCsv($parametros),
                'excel' => $this->formatToExcel($parametros),
                'json' => $parametros->toArray(),
                default => $parametros->toArray(),
            };

            return response()->json([
                'success' => true,
                'data' => $data,
                'format' => $format,
                'count' => $parametros->count(),
            ]);

        } catch (Exception $e) {
            Log::error('Error en TablaParametroController@apiExport', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            throw ParametroException::sistema(
                'Error al exportar parámetros.',
                ['request_data' => $request->all()],
                $e
            );
        }
    }

    /**
     * Formatea datos para CSV.
     */
    protected function formatToCsv($parametros): array
    {
        $csv = [];
        $csv[] = ['Clave', 'Valor', 'Vigencia Inicio', 'Vigencia Fin', 'Descripción'];

        foreach ($parametros as $parametro) {
            $csv[] = [
                $parametro->clave,
                $parametro->valor_formateado,
                $parametro->vigencia_ini->format('Y-m-d'),
                $parametro->vigencia_fin?->format('Y-m-d') ?? '',
                $parametro->descripcion ?? '',
            ];
        }

        return $csv;
    }

    /**
     * Formatea datos para Excel.
     */
    protected function formatToExcel($parametros): array
    {
        return [
            'headers' => ['Clave', 'Valor', 'Vigencia Inicio', 'Vigencia Fin', 'Descripción', 'Estado'],
            'data' => $parametros->map(function ($parametro) {
                return [
                    'clave' => $parametro->clave,
                    'valor' => $parametro->valor_formateado,
                    'vigencia_ini' => $parametro->vigencia_ini->format('Y-m-d'),
                    'vigencia_fin' => $parametro->vigencia_fin?->format('Y-m-d') ?? '',
                    'descripcion' => $parametro->descripcion ?? '',
                    'estado' => $parametro->estado_vigencia,
                ];
            })->toArray(),
        ];
    }

    /**
     * Obtiene las reglas de validación para todos los tipos.
     */
    protected function getReglasValidacion(): array
    {
        $reglas = [];

        foreach (ParametroType::getAll() as $tipo) {
            $reglas[$tipo] = ParametroType::getReglas($tipo);
        }

        return $reglas;
    }

    /**
     * Obtiene los permisos del usuario actual.
     */
    protected function getUserPermissions(): array
    {
        $user = auth()->user();

        return [
            'can_create' => $user->can('per_crear', 'Parametrización'),
            'can_edit' => $user->can('per_editar', 'Parametrización'),
            'can_delete' => $user->can('per_eliminar', 'Parametrización'),
        ];
    }
}

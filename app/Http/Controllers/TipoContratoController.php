<?php

namespace App\Http\Controllers;

use App\Models\TipoContrato;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;

class TipoContratoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = TipoContrato::with([
            'contratosActivos'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function (Builder $q) use ($search) {
                $q->conCodigo($search)
                  ->orConNombre($search);
            });
        }

        if ($request->filled('aplica_prestaciones')) {
            $query->where('aplica_prestaciones', $request->get('aplica_prestaciones'));
        }

        if ($request->filled('aplica_seguridad')) {
            $query->where('aplica_seguridad', $request->get('aplica_seguridad'));
        }

        if ($request->filled('tipo')) {
            switch ($request->get('tipo')) {
                case 'laboral':
                    $query->laborales();
                    break;
                case 'no_laboral':
                    $query->noLaborales();
                    break;
                case 'prestacion_servicios':
                    $query->prestacionServicios();
                    break;
                case 'termino_indefinido':
                    $query->terminoIndefinido();
                    break;
                case 'termino_fijo':
                    $query->terminoFijo();
                    break;
            }
        }

        if ($request->filled('con_contratos')) {
            if ($request->get('con_contratos')) {
                $query->conContratos();
            } else {
                $query->whereDoesntHave('contratos');
            }
        }

        if ($request->filled('ordenar_por')) {
            $direccion = $request->get('direccion', 'asc');
            switch ($request->get('ordenar_por')) {
                case 'codigo':
                    $query->orderBy('codigo', $direccion);
                    break;
                case 'nombre':
                    $query->orderBy('nombre', $direccion);
                    break;
                case 'contratos':
                    $query->withCount('contratos')->orderBy('contratos_count', $direccion);
                    break;
                case 'uso':
                    $query->withCount('contratos')->orderBy('contratos_count', $direccion);
                    break;
                default:
                    $query->orderBy('nombre', $direccion);
            }
        } else {
            $query->orderBy('nombre');
        }

        $tiposContrato = $query->paginate(15);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $tiposContrato->items(),
                'meta' => [
                    'current_page' => $tiposContrato->currentPage(),
                    'last_page' => $tiposContrato->lastPage(),
                    'per_page' => $tiposContrato->perPage(),
                    'total' => $tiposContrato->total(),
                ],
            ]);
        }

        return Inertia::render('TiposContrato/Index', [
            'tiposContrato' => $tiposContrato,
            'filters' => $request->only(['search', 'aplica_prestaciones', 'aplica_seguridad', 'tipo', 'con_contratos', 'ordenar_por', 'direccion']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('TiposContrato/Create', [
            'tiposPorDefecto' => $this->getTiposPorDefecto(),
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
            
            $tipoContrato = TipoContrato::create($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tipo de contrato creado exitosamente.',
                    'data' => $tipoContrato->load(['contratosActivos']),
                ], 201);
            }

            return redirect()
                ->route('tipos-contrato.index')
                ->with('success', 'Tipo de contrato creado exitosamente.');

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
            \Log::error('Error al crear tipo de contrato', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear el tipo de contrato.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al crear el tipo de contrato.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(TipoContrato $tipoContrato, Request $request): Response|JsonResponse
    {
        $tipoContrato->load([
            'contratosActivos.empleado',
            'contratosActivos.empresa'
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $tipoContrato,
                'resumen' => $tipoContrato->getResumen(),
                'configuracion_prestaciones' => $tipoContrato->getConfiguracionPrestaciones(),
                'analisis_uso' => $tipoContrato->getAnalisisUso(),
            ]);
        }

        return Inertia::render('TiposContrato/Show', [
            'tipoContrato' => $tipoContrato,
            'resumen' => $tipoContrato->getResumen(),
            'configuracionPrestaciones' => $tipoContrato->getConfiguracionPrestaciones(),
            'analisisUso' => $tipoContrato->getAnalisisUso(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TipoContrato $tipoContrato): Response
    {
        return Inertia::render('TiposContrato/Edit', [
            'tipoContrato' => $tipoContrato,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TipoContrato $tipoContrato): JsonResponse|RedirectResponse
    {
        try {
            $validator = Validator::make($request->all(), $this->getValidationRules($tipoContrato->id), $this->getValidationMessages());

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $data = $validator->validated();
            
            $tipoContrato->update($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tipo de contrato actualizado exitosamente.',
                    'data' => $tipoContrato->fresh()->load(['contratosActivos']),
                ]);
            }

            return redirect()
                ->route('tipos-contrato.index')
                ->with('success', 'Tipo de contrato actualizado exitosamente.');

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
            \Log::error('Error al actualizar tipo de contrato', [
                'error' => $e->getMessage(),
                'tipo_contrato_id' => $tipoContrato->id,
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar el tipo de contrato.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al actualizar el tipo de contrato.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TipoContrato $tipoContrato, Request $request): JsonResponse|RedirectResponse
    {
        try {
            if (!$tipoContrato->puedeSerEliminado()) {
                $message = 'No se puede eliminar el tipo de contrato. Tiene contratos asociados.';
                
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

            $tipoContrato->delete();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tipo de contrato eliminado exitosamente.',
                ]);
            }

            return redirect()
                ->route('tipos-contrato.index')
                ->with('success', 'Tipo de contrato eliminado exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error al eliminar tipo de contrato', [
                'error' => $e->getMessage(),
                'tipo_contrato_id' => $tipoContrato->id,
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar el tipo de contrato.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al eliminar el tipo de contrato.');
        }
    }

    /**
     * Obtener opciones para select de tipos de contrato.
     */
    public function options(Request $request): JsonResponse
    {
        $soloLaborales = $request->get('solo_laborales');
        
        if ($soloLaborales !== null) {
            $soloLaborales = filter_var($soloLaborales, FILTER_VALIDATE_BOOLEAN);
        }

        $opciones = TipoContrato::getOpcionesSelect($soloLaborales);

        return response()->json([
            'success' => true,
            'data' => $opciones,
        ]);
    }

    /**
     * Obtener configuración de prestaciones de un tipo de contrato.
     */
    public function prestaciones(TipoContrato $tipoContrato, Request $request): JsonResponse
    {
        $configuracion = $tipoContrato->getConfiguracionPrestaciones();

        return response()->json([
            'success' => true,
            'data' => $configuracion,
        ]);
    }

    /**
     * Obtener estadísticas de tipos de contrato.
     */
    public function statistics(Request $request): JsonResponse
    {
        $stats = TipoContrato::getEstadisticas();

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Obtener análisis de uso de tipos de contrato.
     */
    public function usageAnalysis(Request $request): JsonResponse
    {
        $tiposContrato = TipoContrato::withCount('contratos')
            ->withCount('contratosActivos')
            ->get();

        $analisis = $tiposContrato->map(function ($tipo) {
            return [
                'id' => $tipo->id,
                'nombre' => $tipo->nombre,
                'codigo' => $tipo->codigo,
                'total_contratos' => $tipo->contratos_count,
                'contratos_activos' => $tipo->contratos_activos_count,
                'porcentaje_uso' => $tipo->porcentaje_uso,
                'es_laboral' => $tipo->esLaboral(),
                'configuracion_prestaciones' => $tipo->getConfiguracionPrestaciones(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $analisis,
        ]);
    }

    /**
     * Crear tipos de contrato por defecto.
     */
    public function createDefaults(Request $request): JsonResponse|RedirectResponse
    {
        try {
            TipoContrato::crearTiposPorDefecto();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tipos de contrato por defecto creados exitosamente.',
                ]);
            }

            return redirect()
                ->route('tipos-contrato.index')
                ->with('success', 'Tipos de contrato por defecto creados exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error al crear tipos de contrato por defecto', [
                'error' => $e->getMessage(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear los tipos de contrato por defecto.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al crear los tipos de contrato por defecto.');
        }
    }

    /**
     * Obtener resumen de tipos de contrato para dashboard.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $stats = TipoContrato::getEstadisticas();
        
        $dashboard = [
            'total_tipos' => $stats['total'],
            'laborales' => $stats['laborales'],
            'no_laborales' => $stats['no_laborales'],
            'con_prestaciones' => $stats['con_prestaciones'],
            'sin_prestaciones' => $stats['sin_prestaciones'],
            'con_seguridad' => $stats['con_seguridad'],
            'sin_seguridad' => $stats['sin_seguridad'],
            'con_contratos' => $stats['con_contratos'],
            'mas_usados' => $stats['distribucion']->take(5),
            'porcentaje_con_contratos' => $stats['porcentaje_con_contratos'],
        ];

        return response()->json([
            'success' => true,
            'data' => $dashboard,
        ]);
    }

    /**
     * Obtener reglas de validación.
     */
    private function getValidationRules(?int $tipoContratoId = null): array
    {
        $tipoContrato = new TipoContrato();
        return $tipoContrato->getReglasValidacion();
    }

    /**
     * Obtener mensajes de validación.
     */
    private function getValidationMessages(): array
    {
        $tipoContrato = new TipoContrato();
        return $tipoContrato->getMensajesValidacion();
    }

    /**
     * Obtener tipos por defecto para formulario.
     */
    private function getTiposPorDefecto(): array
    {
        return [
            [
                'codigo' => 'INDEF',
                'nombre' => 'Contrato a término indefinido',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
                'descripcion' => 'Contrato laboral sin fecha de finalización definida',
            ],
            [
                'codigo' => 'FIJO',
                'nombre' => 'Contrato a término fijo',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
                'descripcion' => 'Contrato laboral con fecha de finalización definida',
            ],
            [
                'codigo' => 'PREST',
                'nombre' => 'Prestación de servicios',
                'aplica_prestaciones' => false,
                'aplica_seguridad' => false,
                'descripcion' => 'Contrato civil o comercial para servicios específicos',
            ],
            [
                'codigo' => 'PRACT',
                'nombre' => 'Contrato de práctica',
                'aplica_prestaciones' => false,
                'aplica_seguridad' => true,
                'descripcion' => 'Contrato para estudiantes en práctica profesional',
            ],
            [
                'codigo' => 'APREN',
                'nombre' => 'Contrato de aprendizaje',
                'aplica_prestaciones' => false,
                'aplica_seguridad' => true,
                'descripcion' => 'Contrato para programas de aprendizaje y formación',
            ],
            [
                'codigo' => 'OBRA',
                'nombre' => 'Contrato de obra',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
                'descripcion' => 'Contrato para ejecución de obra o labor específica',
            ],
        ];
    }
}

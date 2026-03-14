<?php

namespace App\Http\Controllers;

use App\Models\CentroCosto;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;

class CentroCostoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = CentroCosto::with([
            'empresa',
            'padre',
            'hijos' => fn($q) => $q->where('activo', true),
            'contratosActivos'
        ]);

        // Filtros
        if ($request->filled('empresa_id')) {
            $query->porEmpresa($request->get('empresa_id'));
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('nombre', 'like', "%{$search}%");
            });
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->get('activo'));
        }

        if ($request->filled('padre_id')) {
            if ($request->get('padre_id') === 'null') {
                $query->raices();
            } else {
                $query->dePadre($request->get('padre_id'));
            }
        }

        $centrosCosto = $query->orderBy('codigo')->paginate(15);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $centrosCosto->items(),
                'meta' => [
                    'current_page' => $centrosCosto->currentPage(),
                    'last_page' => $centrosCosto->lastPage(),
                    'per_page' => $centrosCosto->perPage(),
                    'total' => $centrosCosto->total(),
                ],
            ]);
        }

        return Inertia::render('CentrosCosto/Index', [
            'centrosCosto' => $centrosCosto,
            'filters' => $request->only(['search', 'empresa_id', 'activo', 'padre_id']),
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $empresaId = $request->get('empresa_id');
        $opcionesPadre = [];

        if ($empresaId) {
            $opcionesPadre = CentroCosto::getOpcionesPadre($empresaId);
        }

        return Inertia::render('CentrosCosto/Create', [
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'empresaSeleccionada' => $empresaId ? Empresa::find($empresaId) : null,
            'opcionesPadre' => $opcionesPadre,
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
            
            $centroCosto = CentroCosto::create($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Centro de costo creado exitosamente.',
                    'data' => $centroCosto->load(['empresa', 'padre', 'hijos']),
                ], 201);
            }

            return redirect()
                ->route('centros-costo.index')
                ->with('success', 'Centro de costo creado exitosamente.');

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
            \Log::error('Error al crear centro de costo', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear el centro de costo.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al crear el centro de costo.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(CentroCosto $centroCosto, Request $request): Response|JsonResponse
    {
        $centroCosto->load([
            'empresa',
            'padre',
            'hijos' => fn($q) => $q->with('contratosActivos')->orderBy('nombre'),
            'contratosActivos.empleado',
            'todosHijos'
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $centroCosto,
                'resumen' => $centroCosto->getResumen(),
                'arbol_completo' => $centroCosto->getArbolCompleto(),
            ]);
        }

        return Inertia::render('CentrosCosto/Show', [
            'centroCosto' => $centroCosto,
            'resumen' => $centroCosto->getResumen(),
            'arbol' => $centroCosto->getArbolCompleto(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CentroCosto $centroCosto): Response
    {
        $centroCosto->load(['empresa', 'padre']);

        $opcionesPadre = CentroCosto::getOpcionesPadre($centroCosto->empresa_id, $centroCosto->id);

        return Inertia::render('CentrosCosto/Edit', [
            'centroCosto' => $centroCosto,
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'opcionesPadre' => $opcionesPadre,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CentroCosto $centroCosto): JsonResponse|RedirectResponse
    {
        try {
            $validator = Validator::make($request->all(), $this->getValidationRules($centroCosto->id), $this->getValidationMessages());

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $data = $validator->validated();
            
            $centroCosto->update($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Centro de costo actualizado exitosamente.',
                    'data' => $centroCosto->fresh()->load(['empresa', 'padre', 'hijos']),
                ]);
            }

            return redirect()
                ->route('centros-costo.index')
                ->with('success', 'Centro de costo actualizado exitosamente.');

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
            \Log::error('Error al actualizar centro de costo', [
                'error' => $e->getMessage(),
                'centro_costo_id' => $centroCosto->id,
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar el centro de costo.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al actualizar el centro de costo.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CentroCosto $centroCosto, Request $request): JsonResponse|RedirectResponse
    {
        try {
            if (!$centroCosto->puedeSerEliminado()) {
                $message = 'No se puede eliminar el centro de costo. Tiene centros hijos o contratos asociados.';
                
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

            $centroCosto->delete();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Centro de costo eliminado exitosamente.',
                ]);
            }

            return redirect()
                ->route('centros-costo.index')
                ->with('success', 'Centro de costo eliminado exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error al eliminar centro de costo', [
                'error' => $e->getMessage(),
                'centro_costo_id' => $centroCosto->id,
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar el centro de costo.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al eliminar el centro de costo.');
        }
    }

    /**
     * Activar o desactivar un centro de costo.
     */
    public function toggleStatus(CentroCosto $centroCosto, Request $request): JsonResponse|RedirectResponse
    {
        try {
            $action = $request->get('action', 'toggle');
            
            if ($action === 'activate') {
                $centroCosto->activar();
                $message = 'Centro de costo activado exitosamente.';
            } elseif ($action === 'deactivate') {
                $centroCosto->desactivar();
                $message = 'Centro de costo desactivado exitosamente.';
            } else {
                $centroCosto->activo ? $centroCosto->desactivar() : $centroCosto->activar();
                $message = $centroCosto->activo ? 'Centro de costo activado exitosamente.' : 'Centro de costo desactivado exitosamente.';
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => $centroCosto->fresh(),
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
     * Mover un centro de costo a un nuevo padre.
     */
    public function move(CentroCosto $centroCosto, Request $request): JsonResponse|RedirectResponse
    {
        try {
            $nuevoPadreId = $request->get('padre_id');
            
            $centroCosto->moverHaciaPadre($nuevoPadreId);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Centro de costo movido exitosamente.',
                    'data' => $centroCosto->fresh()->load(['empresa', 'padre', 'hijos']),
                ]);
            }

            return redirect()
                ->back()
                ->with('success', 'Centro de costo movido exitosamente.');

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
     * Obtener el árbol jerárquico de centros de costo por empresa.
     */
    public function tree(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        
        if (!$empresaId) {
            return response()->json([
                'success' => false,
                'message' => 'El ID de la empresa es obligatorio.',
            ], 422);
        }

        $arbol = CentroCosto::getArbolPorEmpresa($empresaId);

        return response()->json([
            'success' => true,
            'data' => $arbol->map->getArbolCompleto(),
        ]);
    }

    /**
     * Obtener opciones para select de padres.
     */
    public function parentOptions(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        $excludeId = $request->get('exclude_id');
        
        if (!$empresaId) {
            return response()->json([
                'success' => false,
                'message' => 'El ID de la empresa es obligatorio.',
            ], 422);
        }

        $opciones = CentroCosto::getOpcionesPadre($empresaId, $excludeId);

        return response()->json([
            'success' => true,
            'data' => $opciones,
        ]);
    }

    /**
     * Obtener estadísticas de centros de costo.
     */
    public function statistics(Request $request): JsonResponse
    {
        $query = CentroCosto::query();

        if ($request->filled('empresa_id')) {
            $query->porEmpresa($request->get('empresa_id'));
        }

        $stats = [
            'total' => $query->count(),
            'activos' => $query->activos()->count(),
            'inactivos' => $query->inactivos()->count(),
            'raices' => $query->raices()->count(),
            'con_contratos' => $query->conContratos()->count(),
            'con_contratos_activos' => $query->conContratosActivos()->count(),
            'por_empresa' => CentroCosto::selectRaw('empresa_id, COUNT(*) as count')
                ->with('empresa:id,razon_social')
                ->groupBy('empresa_id')
                ->orderBy('count', 'desc')
                ->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Obtener reglas de validación.
     */
    private function getValidationRules(?int $centroCostoId = null): array
    {
        $empresaId = request()->get('empresa_id');
        $centroCosto = new CentroCosto();
        
        return $centroCosto->getReglasValidacion($empresaId);
    }

    /**
     * Obtener mensajes de validación.
     */
    private function getValidationMessages(): array
    {
        $centroCosto = new CentroCosto();
        return $centroCosto->getMensajesValidacion();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;

class CargoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = Cargo::with([
            'empresa',
            'contratosActivos'
        ]);

        // Filtros
        if ($request->filled('empresa_id')) {
            $query->porEmpresa($request->get('empresa_id'));
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function (Builder $q) use ($search) {
                $q->conCodigo($search)
                  ->orConNombre($search);
            });
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->get('activo'));
        }

        if ($request->filled('nivel')) {
            $query->porNivel($request->get('nivel'));
        }

        if ($request->filled('ordenar_por')) {
            $direccion = $request->get('direccion', 'asc');
            switch ($request->get('ordenar_por')) {
                case 'nivel':
                    $query->orderBy('nivel', $direccion);
                    break;
                case 'codigo':
                    $query->orderBy('codigo', $direccion);
                    break;
                case 'nombre':
                    $query->orderBy('nombre', $direccion);
                    break;
                case 'empleados':
                    $query->withCount('contratosActivos')->orderBy('contratos_activos_count', $direccion);
                    break;
                default:
                    $query->ordenadosPorNivel($direccion);
            }
        } else {
            $query->ordenadosPorNivel();
        }

        $cargos = $query->paginate(15);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $cargos->items(),
                'meta' => [
                    'current_page' => $cargos->currentPage(),
                    'last_page' => $cargos->lastPage(),
                    'per_page' => $cargos->perPage(),
                    'total' => $cargos->total(),
                ],
            ]);
        }

        return Inertia::render('Cargos/Index', [
            'cargos' => $cargos,
            'filters' => $request->only(['search', 'empresa_id', 'activo', 'nivel', 'ordenar_por', 'direccion']),
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'niveles' => $this->getNiveles(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $empresaId = $request->get('empresa_id');

        return Inertia::render('Cargos/Create', [
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'empresaSeleccionada' => $empresaId ? Empresa::find($empresaId) : null,
            'niveles' => $this->getNiveles(),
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
            
            $cargo = Cargo::create($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Cargo creado exitosamente.',
                    'data' => $cargo->load(['empresa', 'contratosActivos']),
                ], 201);
            }

            return redirect()
                ->route('cargos.index')
                ->with('success', 'Cargo creado exitosamente.');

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
            \Log::error('Error al crear cargo', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear el cargo.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al crear el cargo.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Cargo $cargo, Request $request): Response|JsonResponse
    {
        $cargo->load([
            'empresa',
            'contratosActivos.empleado',
            'contratosActivos.centroCosto'
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $cargo,
                'resumen' => $cargo->getResumen(),
                'jerarquia' => $cargo->getJerarquia(),
                'analisis_salarial' => $cargo->getAnalisisSalarial(),
            ]);
        }

        return Inertia::render('Cargos/Show', [
            'cargo' => $cargo,
            'resumen' => $cargo->getResumen(),
            'jerarquia' => $cargo->getJerarquia(),
            'analisisSalarial' => $cargo->getAnalisisSalarial(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Cargo $cargo): Response
    {
        $cargo->load('empresa');

        return Inertia::render('Cargos/Edit', [
            'cargo' => $cargo,
            'empresas' => Empresa::activos()->orderBy('razon_social')->get(),
            'niveles' => $this->getNiveles(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Cargo $cargo): JsonResponse|RedirectResponse
    {
        try {
            $validator = Validator::make($request->all(), $this->getValidationRules($cargo->id), $this->getValidationMessages());

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $data = $validator->validated();
            
            $cargo->update($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Cargo actualizado exitosamente.',
                    'data' => $cargo->fresh()->load(['empresa', 'contratosActivos']),
                ]);
            }

            return redirect()
                ->route('cargos.index')
                ->with('success', 'Cargo actualizado exitosamente.');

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
            \Log::error('Error al actualizar cargo', [
                'error' => $e->getMessage(),
                'cargo_id' => $cargo->id,
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar el cargo.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al actualizar el cargo.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Cargo $cargo, Request $request): JsonResponse|RedirectResponse
    {
        try {
            if (!$cargo->puedeSerEliminado()) {
                $message = 'No se puede eliminar el cargo. Tiene contratos asociados.';
                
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

            $cargo->delete();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Cargo eliminado exitosamente.',
                ]);
            }

            return redirect()
                ->route('cargos.index')
                ->with('success', 'Cargo eliminado exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error al eliminar cargo', [
                'error' => $e->getMessage(),
                'cargo_id' => $cargo->id,
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar el cargo.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al eliminar el cargo.');
        }
    }

    /**
     * Activar o desactivar un cargo.
     */
    public function toggleStatus(Cargo $cargo, Request $request): JsonResponse|RedirectResponse
    {
        try {
            $action = $request->get('action', 'toggle');
            
            if ($action === 'activate') {
                $cargo->activar();
                $message = 'Cargo activado exitosamente.';
            } elseif ($action === 'deactivate') {
                $cargo->desactivar();
                $message = 'Cargo desactivado exitosamente.';
            } else {
                $cargo->activo ? $cargo->desactivar() : $cargo->activar();
                $message = $cargo->activo ? 'Cargo activado exitosamente.' : 'Cargo desactivado exitosamente.';
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => $cargo->fresh(),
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
     * Cambiar el nivel de un cargo.
     */
    public function changeLevel(Cargo $cargo, Request $request): JsonResponse|RedirectResponse
    {
        try {
            $nuevoNivel = $request->get('nivel');
            
            $cargo->cambiarNivel($nuevoNivel);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Nivel del cargo actualizado exitosamente.',
                    'data' => $cargo->fresh()->load(['empresa', 'contratosActivos']),
                ]);
            }

            return redirect()
                ->back()
                ->with('success', 'Nivel del cargo actualizado exitosamente.');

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
     * Obtener opciones para select de cargos por empresa.
     */
    public function options(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        
        if (!$empresaId) {
            return response()->json([
                'success' => false,
                'message' => 'El ID de la empresa es obligatorio.',
            ], 422);
        }

        $opciones = Cargo::getOpcionesSelect($empresaId);

        return response()->json([
            'success' => true,
            'data' => $opciones,
        ]);
    }

    /**
     * Obtener jerarquía de cargos por empresa.
     */
    public function hierarchy(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        
        if (!$empresaId) {
            return response()->json([
                'success' => false,
                'message' => 'El ID de la empresa es obligatorio.',
            ], 422);
        }

        $cargos = Cargo::getPorEmpresa($empresaId);
        $jerarquia = [];

        foreach ($cargos as $cargo) {
            $jerarquia[] = [
                'id' => $cargo->id,
                'nombre' => $cargo->nombre_completo,
                'nivel' => $cargo->nivel,
                'nivel_nombre' => $cargo->nivel_nombre,
                'total_empleados' => $cargo->total_empleados,
                'jerarquia_info' => $cargo->getJerarquia(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $jerarquia,
        ]);
    }

    /**
     * Obtener estadísticas de cargos.
     */
    public function statistics(Request $request): JsonResponse
    {
        $empresaId = $request->get('empresa_id');
        
        if ($empresaId) {
            $stats = Cargo::getEstadisticasPorEmpresa($empresaId);
        } else {
            $stats = [
                'total' => Cargo::count(),
                'activos' => Cargo::activos()->count(),
                'inactivos' => Cargo::inactivos()->count(),
                'por_empresa' => Cargo::selectRaw('empresa_id, COUNT(*) as count')
                    ->with('empresa:id,razon_social')
                    ->groupBy('empresa_id')
                    ->orderBy('count', 'desc')
                    ->get(),
                'por_nivel' => Cargo::activos()
                    ->selectRaw('nivel, COUNT(*) as count')
                    ->groupBy('nivel')
                    ->orderBy('nivel')
                    ->get(),
                'con_contratos' => Cargo::conContratosActivos()->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Obtener análisis salarial de un cargo.
     */
    public function salaryAnalysis(Cargo $cargo, Request $request): JsonResponse
    {
        $analisis = $cargo->getAnalisisSalarial();

        return response()->json([
            'success' => true,
            'data' => $analisis,
        ]);
    }

    /**
     * Obtener reglas de validación.
     */
    private function getValidationRules(?int $cargoId = null): array
    {
        $empresaId = request()->get('empresa_id');
        $cargo = new Cargo();
        
        return $cargo->getReglasValidacion($empresaId);
    }

    /**
     * Obtener mensajes de validación.
     */
    private function getValidationMessages(): array
    {
        $cargo = new Cargo();
        return $cargo->getMensajesValidacion();
    }

    /**
     * Obtener lista de niveles.
     */
    private function getNiveles(): array
    {
        return [
            ['value' => 1, 'label' => 'Nivel 1 - Operativo'],
            ['value' => 2, 'label' => 'Nivel 2 - Operativo'],
            ['value' => 3, 'label' => 'Nivel 3 - Táctico'],
            ['value' => 4, 'label' => 'Nivel 4 - Directivo'],
            ['value' => 5, 'label' => 'Nivel 5 - Ejecutivo'],
            ['value' => 6, 'label' => 'Nivel 6 - Estratégico'],
            ['value' => 7, 'label' => 'Nivel 7 - Estratégico'],
            ['value' => 8, 'label' => 'Nivel 8 - Estratégico'],
            ['value' => 9, 'label' => 'Nivel 9 - Estratégico'],
            ['value' => 10, 'label' => 'Nivel 10 - Estratégico'],
        ];
    }
}

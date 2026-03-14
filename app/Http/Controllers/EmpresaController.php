<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;

class EmpresaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = Empresa::with([
            'centrosCosto' => fn($q) => $q->where('activo', true),
            'cargos' => fn($q) => $q->where('activo', true),
            'periodosNomina' => fn($q) => $q->where('estado', 'ABIERTO')
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('nit', 'like', "%{$search}%")
                  ->orWhere('razon_social', 'like', "%{$search}%");
            });
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->get('activo'));
        }

        if ($request->filled('codigo_pais')) {
            $query->where('codigo_pais', $request->get('codigo_pais'));
        }

        $empresas = $query->orderBy('razon_social')->paginate(15);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $empresas->items(),
                'meta' => [
                    'current_page' => $empresas->currentPage(),
                    'last_page' => $empresas->lastPage(),
                    'per_page' => $empresas->perPage(),
                    'total' => $empresas->total(),
                ],
            ]);
        }

        return Inertia::render('Empresas/Index', [
            'empresas' => $empresas,
            'filters' => $request->only(['search', 'activo', 'codigo_pais']),
            'paises' => $this->getPaises(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Empresas/Create', [
            'paises' => $this->getPaises(),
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
            
            // Formatear NIT (eliminar caracteres no numéricos excepto guion)
            $data['nit'] = preg_replace('/[^0-9-]/', '', $data['nit']);
            
            $empresa = Empresa::create($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Empresa creada exitosamente.',
                    'data' => $empresa->load(['centrosCosto', 'cargos', 'periodosNomina']),
                ], 201);
            }

            return redirect()
                ->route('empresas.index')
                ->with('success', 'Empresa creada exitosamente.');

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
            \Log::error('Error al crear empresa', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al crear la empresa.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al crear la empresa.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Empresa $empresa, Request $request): Response|JsonResponse
    {
        $empresa->load([
            'centrosCosto' => fn($q) => $q->where('activo', true)->orderBy('nombre'),
            'cargos' => fn($q) => $q->where('activo', true)->orderBy('nombre'),
            'periodosNomina' => fn($q) => $q->orderBy('fecha_inicio', 'desc'),
            'contratos' => fn($q) => $q->where('estado', 'ACTIVO')->with('empleado'),
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $empresa,
                'resumen' => $empresa->getResumenFinanciero(),
            ]);
        }

        return Inertia::render('Empresas/Show', [
            'empresa' => $empresa,
            'resumen' => $empresa->getResumenFinanciero(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Empresa $empresa): Response
    {
        return Inertia::render('Empresas/Edit', [
            'empresa' => $empresa,
            'paises' => $this->getPaises(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Empresa $empresa): JsonResponse|RedirectResponse
    {
        try {
            $validator = Validator::make($request->all(), $this->getValidationRules($empresa->id), $this->getValidationMessages());

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $data = $validator->validated();
            
            // Formatear NIT
            $data['nit'] = preg_replace('/[^0-9-]/', '', $data['nit']);
            
            $empresa->update($data);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Empresa actualizada exitosamente.',
                    'data' => $empresa->fresh()->load(['centrosCosto', 'cargos', 'periodosNomina']),
                ]);
            }

            return redirect()
                ->route('empresas.index')
                ->with('success', 'Empresa actualizada exitosamente.');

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
            \Log::error('Error al actualizar empresa', [
                'error' => $e->getMessage(),
                'empresa_id' => $empresa->id,
                'request' => $request->all(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar la empresa.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al actualizar la empresa.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Empresa $empresa, Request $request): JsonResponse|RedirectResponse
    {
        try {
            if (!$empresa->puedeSerEliminada()) {
                $message = 'No se puede eliminar la empresa. Tiene contratos activos o períodos abiertos.';
                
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

            $empresa->delete();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Empresa eliminada exitosamente.',
                ]);
            }

            return redirect()
                ->route('empresas.index')
                ->with('success', 'Empresa eliminada exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error al eliminar empresa', [
                'error' => $e->getMessage(),
                'empresa_id' => $empresa->id,
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al eliminar la empresa.',
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', 'Error al eliminar la empresa.');
        }
    }

    /**
     * Activar o desactivar una empresa.
     */
    public function toggleStatus(Empresa $empresa, Request $request): JsonResponse|RedirectResponse
    {
        try {
            $action = $request->get('action', 'toggle');
            
            if ($action === 'activate') {
                $empresa->activar();
                $message = 'Empresa activada exitosamente.';
            } elseif ($action === 'deactivate') {
                if ($empresa->tieneContratosActivos()) {
                    throw new \Exception('No se puede desactivar una empresa con contratos activos.');
                }
                $empresa->desactivar();
                $message = 'Empresa desactivada exitosamente.';
            } else {
                $empresa->activo ? $empresa->desactivar() : $empresa->activar();
                $message = $empresa->activo ? 'Empresa activada exitosamente.' : 'Empresa desactivada exitosamente.';
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => $empresa->fresh(),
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
     * Obtener estadísticas de empresas.
     */
    public function statistics(Request $request): JsonResponse
    {
        $stats = [
            'total' => Empresa::count(),
            'activas' => Empresa::where('activo', true)->count(),
            'inactivas' => Empresa::where('activo', false)->count(),
            'por_pais' => Empresa::selectRaw('codigo_pais, COUNT(*) as count')
                ->groupBy('codigo_pais')
                ->orderBy('count', 'desc')
                ->get(),
            'con_contratos_activos' => Empresa::conContratosActivos()->count(),
            'con_periodos_abiertos' => Empresa::conPeriodosAbiertos()->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Validar NIT.
     */
    public function validarNit(Request $request): JsonResponse
    {
        $nit = $request->get('nit');
        $empresa = new Empresa();
        
        $isValid = $empresa->validarNit($nit);
        $formatted = $empresa->formatearNit($nit);

        return response()->json([
            'success' => true,
            'valid' => $isValid,
            'formatted' => $formatted,
            'message' => $isValid ? 'NIT válido' : 'NIT inválido',
        ]);
    }

    /**
     * Obtener reglas de validación.
     */
    private function getValidationRules(?int $empresaId = null): array
    {
        $empresa = new Empresa();
        $rules = $empresa->getReglasValidacion();
        
        if ($empresaId) {
            $rules['nit'] = str_replace(
                'Rule::unique(\'empresa\')->ignore($this->id)',
                'Rule::unique(\'empresa\')->ignore(' . $empresaId . ')',
                $rules['nit'][4] ?? ''
            );
        }

        return $rules;
    }

    /**
     * Obtener mensajes de validación.
     */
    private function getValidationMessages(): array
    {
        $empresa = new Empresa();
        return $empresa->getMensajesValidacion();
    }

    /**
     * Obtener lista de países.
     */
    private function getPaises(): array
    {
        return [
            ['code' => 'CO', 'name' => 'Colombia'],
            ['code' => 'US', 'name' => 'Estados Unidos'],
            ['code' => 'MX', 'name' => 'México'],
            ['code' => 'ES', 'name' => 'España'],
            ['code' => 'PE', 'name' => 'Perú'],
            ['code' => 'AR', 'name' => 'Argentina'],
            ['code' => 'CL', 'name' => 'Chile'],
            ['code' => 'EC', 'name' => 'Ecuador'],
            ['code' => 'VE', 'name' => 'Venezuela'],
            ['code' => 'BO', 'name' => 'Bolivia'],
            ['code' => 'PY', 'name' => 'Paraguay'],
            ['code' => 'UY', 'name' => 'Uruguay'],
            ['code' => 'PA', 'name' => 'Panamá'],
            ['code' => 'CR', 'name' => 'Costa Rica'],
            ['code' => 'GT', 'name' => 'Guatemala'],
            ['code' => 'SV', 'name' => 'El Salvador'],
            ['code' => 'HN', 'name' => 'Honduras'],
            ['code' => 'NI', 'name' => 'Nicaragua'],
            ['code' => 'DO', 'name' => 'República Dominicana'],
        ];
    }
}

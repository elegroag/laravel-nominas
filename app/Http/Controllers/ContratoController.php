<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Cargo;
use App\Models\CentroCosto;
use App\Models\TipoContrato;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class ContratoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = Contrato::with([
            'empleado',
            'empresa',
            'cargo',
            'centroCosto',
            'tipoContrato'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('empleado', function (Builder $subQ) use ($search) {
                    $subQ->where('primer_nombre', 'like', "%{$search}%")
                          ->orWhere('segundo_nombre', 'like', "%{$search}%")
                          ->orWhere('primer_apellido', 'like', "%{$search}%")
                          ->orWhere('segundo_apellido', 'like', "%{$search}%")
                          ->orWhere('num_doc', 'like', "%{$search}%");
                })
                ->orWhereHas('empresa', function (Builder $subQ) use ($search) {
                    $subQ->where('razon_social', 'like', "%{$search}%");
                })
                ->orWhereHas('cargo', function (Builder $subQ) use ($search) {
                    $subQ->where('nombre', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('empresa_id')) {
            $query->where('empresa_id', $request->get('empresa_id'));
        }

        if ($request->filled('cargo_id')) {
            $query->where('cargo_id', $request->get('cargo_id'));
        }

        if ($request->filled('centro_costo_id')) {
            $query->where('centro_costo_id', $request->get('centro_costo_id'));
        }

        if ($request->filled('tipo_contrato_id')) {
            $query->where('tipo_contrato_id', $request->get('tipo_contrato_id'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        if ($request->filled('tipo_salario')) {
            $query->where('tipo_salario', $request->get('tipo_salario'));
        }

        if ($request->filled('fecha_ingreso_desde')) {
            $query->where('fecha_ingreso', '>=', $request->get('fecha_ingreso_desde'));
        }

        if ($request->filled('fecha_ingreso_hasta')) {
            $query->where('fecha_ingreso', '<=', $request->get('fecha_ingreso_hasta'));
        }

        if ($request->filled('salario_min')) {
            $query->where('salario_base', '>=', $request->get('salario_min'));
        }

        if ($request->filled('salario_max')) {
            $query->where('salario_base', '<=', $request->get('salario_max'));
        }

        if ($request->filled('vigentes')) {
            if ($request->get('vigentes') === 'si') {
                $query->where(function (Builder $q) {
                    $q->whereNull('fecha_fin')
                      ->orWhere('fecha_fin', '>=', now());
                });
            } else {
                $query->whereNotNull('fecha_fin')
                      ->where('fecha_fin', '<', now());
            }
        }

        $contratos = $query->orderBy('fecha_ingreso', 'desc')
                          ->paginate(15);

        // Cargar datos adicionales para filtros
        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $cargos = Cargo::where('activo', true)->orderBy('nombre')->get();
        $centrosCosto = CentroCosto::where('activo', true)->orderBy('nombre')->get();
        $tiposContrato = TipoContrato::orderBy('nombre')->get();

        // Estadísticas
        $estadisticas = [
            'total_contratos' => Contrato::count(),
            'activos' => Contrato::where('estado', 'ACTIVO')->count(),
            'suspendidos' => Contrato::where('estado', 'SUSPENDIDO')->count(),
            'retirados' => Contrato::where('estado', 'RETIRADO')->count(),
            'vigentes' => Contrato::where('estado', 'ACTIVO')
                                ->where(function (Builder $q) {
                                    $q->whereNull('fecha_fin')
                                      ->orWhere('fecha_fin', '>=', now());
                                })->count(),
            'salario_promedio' => Contrato::where('estado', 'ACTIVO')->avg('salario_base'),
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $contratos->items(),
                'meta' => [
                    'current_page' => $contratos->currentPage(),
                    'last_page' => $contratos->lastPage(),
                    'per_page' => $contratos->perPage(),
                    'total' => $contratos->total(),
                    'from' => $contratos->firstItem(),
                    'to' => $contratos->lastItem(),
                ],
                'links' => $contratos->linkCollection(),
                'estadisticas' => $estadisticas,
            ]);
        }

        return Inertia::render('Contratos/Index', [
            'contratos' => $contratos,
            'filters' => $request->only([
                'search', 'empresa_id', 'cargo_id', 'centro_costo_id', 
                'tipo_contrato_id', 'estado', 'tipo_salario', 
                'fecha_ingreso_desde', 'fecha_ingreso_hasta', 
                'salario_min', 'salario_max', 'vigentes'
            ]),
            'empresas' => $empresas,
            'cargos' => $cargos,
            'centrosCosto' => $centrosCosto,
            'tiposContrato' => $tiposContrato,
            'estadisticas' => $estadisticas,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $empleados = Empleado::orderBy('primer_apellido')
                             ->orderBy('primer_nombre')
                             ->get();
        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $cargos = Cargo::where('activo', true)->orderBy('nombre')->get();
        $centrosCosto = CentroCosto::where('activo', true)->orderBy('nombre')->get();
        $tiposContrato = TipoContrato::orderBy('nombre')->get();

        return Inertia::render('Contratos/Create', [
            'empleados' => $empleados,
            'empresas' => $empresas,
            'cargos' => $cargos,
            'centrosCosto' => $centrosCosto,
            'tiposContrato' => $tiposContrato,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'empleado_id' => 'required|exists:empleado,id',
            'empresa_id' => 'required|exists:empresa,id',
            'cargo_id' => 'required|exists:cargo,id',
            'centro_costo_id' => 'nullable|exists:centro_costo,id',
            'tipo_contrato_id' => 'required|exists:tipo_contrato,id',
            'fecha_ingreso' => 'required|date|before_or_equal:today',
            'fecha_fin' => 'nullable|date|after:fecha_ingreso',
            'salario_base' => 'required|numeric|min:0',
            'tipo_salario' => 'required|string|in:ORDINARIO,INTEGRAL',
            'estado' => 'required|string|in:ACTIVO,SUSPENDIDO,RETIRADO',
        ], [
            'empleado_id.required' => 'Debe seleccionar un empleado',
            'empresa_id.required' => 'Debe seleccionar una empresa',
            'cargo_id.required' => 'Debe seleccionar un cargo',
            'tipo_contrato_id.required' => 'Debe seleccionar un tipo de contrato',
            'fecha_ingreso.before_or_equal' => 'La fecha de ingreso debe ser anterior o igual a hoy',
            'fecha_fin.after' => 'La fecha de fin debe ser posterior a la fecha de ingreso',
            'salario_base.min' => 'El salario debe ser un valor positivo',
            'tipo_salario.in' => 'El tipo de salario debe ser Ordinario o Integral',
            'estado.in' => 'El estado debe ser Activo, Suspendido o Retirado',
        ]);

        try {
            \DB::beginTransaction();

            // Validar que el empleado no tenga un contrato activo
            $empleado = Empleado::find($validated['empleado_id']);
            if ($empleado->tieneContratoActivo() && $validated['estado'] === 'ACTIVO') {
                throw new \Exception('El empleado ya tiene un contrato activo');
            }

            // Si se está creando un contrato activo, suspender los contratos anteriores del empleado
            if ($validated['estado'] === 'ACTIVO') {
                Contrato::where('empleado_id', $validated['empleado_id'])
                        ->where('estado', 'ACTIVO')
                        ->update(['estado' => 'SUSPENDIDO']);
            }

            // Crear contrato
            $contrato = Contrato::create($validated);

            \DB::commit();

            return redirect()
                ->route('contratos.show', $contrato)
                ->with('success', 'Contrato creado exitosamente');

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el contrato: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Contrato $contrato): Response
    {
        $contrato->load([
            'empleado',
            'empresa',
            'cargo',
            'centroCosto',
            'tipoContrato',
            'liquidacionesEmpleado',
            'novedades',
            'afiliacionesSS',
            'deduccionesEmpleado'
        ]);

        // Estadísticas del contrato
        $estadisticas = [
            'antiguedad_dias' => $contrato->antiguedad_dias,
            'antiguedad_meses' => $contrato->antiguedad_meses,
            'antiguedad_anios' => $contrato->antiguedad_anios,
            'esta_vigente' => $contrato->estaVigente(),
            'tiene_fecha_fin' => $contrato->tieneFechaFin(),
            'dias_para_vencer' => $contrato->tieneFechaFin() ? $contrato->fecha_fin->diffInDays(now(), false) : null,
            'total_liquidaciones' => $contrato->liquidacionesEmpleado->count(),
            'total_novedades' => $contrato->novedades->count(),
            'total_afiliaciones' => $contrato->afiliacionesSS->count(),
            'total_deducciones' => $contrato->deduccionesEmpleado->count(),
        ];

        return Inertia::render('Contratos/Show', [
            'contrato' => $contrato,
            'estadisticas' => $estadisticas,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Contrato $contrato): Response
    {
        $contrato->load(['empleado']);

        $empleados = Empleado::orderBy('primer_apellido')
                             ->orderBy('primer_nombre')
                             ->get();
        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $cargos = Cargo::where('activo', true)->orderBy('nombre')->get();
        $centrosCosto = CentroCosto::where('activo', true)->orderBy('nombre')->get();
        $tiposContrato = TipoContrato::orderBy('nombre')->get();

        return Inertia::render('Contratos/Edit', [
            'contrato' => $contrato,
            'empleados' => $empleados,
            'empresas' => $empresas,
            'cargos' => $cargos,
            'centrosCosto' => $centrosCosto,
            'tiposContrato' => $tiposContrato,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Contrato $contrato): RedirectResponse
    {
        $validated = $request->validate([
            'empleado_id' => 'required|exists:empleado,id',
            'empresa_id' => 'required|exists:empresa,id',
            'cargo_id' => 'required|exists:cargo,id',
            'centro_costo_id' => 'nullable|exists:centro_costo,id',
            'tipo_contrato_id' => 'required|exists:tipo_contrato,id',
            'fecha_ingreso' => 'required|date|before_or_equal:today',
            'fecha_fin' => 'nullable|date|after:fecha_ingreso',
            'salario_base' => 'required|numeric|min:0',
            'tipo_salario' => 'required|string|in:ORDINARIO,INTEGRAL',
            'estado' => 'required|string|in:ACTIVO,SUSPENDIDO,RETIRADO',
        ], [
            'empleado_id.required' => 'Debe seleccionar un empleado',
            'empresa_id.required' => 'Debe seleccionar una empresa',
            'cargo_id.required' => 'Debe seleccionar un cargo',
            'tipo_contrato_id.required' => 'Debe seleccionar un tipo de contrato',
            'fecha_ingreso.before_or_equal' => 'La fecha de ingreso debe ser anterior o igual a hoy',
            'fecha_fin.after' => 'La fecha de fin debe ser posterior a la fecha de ingreso',
            'salario_base.min' => 'El salario debe ser un valor positivo',
            'tipo_salario.in' => 'El tipo de salario debe ser Ordinario o Integral',
            'estado.in' => 'El estado debe ser Activo, Suspendido o Retirado',
        ]);

        try {
            \DB::beginTransaction();

            // Validar cambio de empleado
            if ($contrato->empleado_id != $validated['empleado_id']) {
                $nuevoEmpleado = Empleado::find($validated['empleado_id']);
                if ($nuevoEmpleado->tieneContratoActivo() && $validated['estado'] === 'ACTIVO') {
                    throw new \Exception('El nuevo empleado ya tiene un contrato activo');
                }
            }

            // Validar cambio de estado
            if ($contrato->estado != $validated['estado']) {
                if ($validated['estado'] === 'ACTIVO') {
                    // Suspender otros contratos activos del empleado
                    Contrato::where('empleado_id', $validated['empleado_id'])
                            ->where('id', '!=', $contrato->id)
                            ->where('estado', 'ACTIVO')
                            ->update(['estado' => 'SUSPENDIDO']);
                }
            }

            $contrato->update($validated);

            \DB::commit();

            return redirect()
                ->route('contratos.show', $contrato)
                ->with('success', 'Contrato actualizado exitosamente');

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el contrato: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Contrato $contrato): RedirectResponse
    {
        try {
            // Validar que no se puedan eliminar contratos con liquidaciones
            if ($contrato->liquidacionesEmpleado()->count() > 0) {
                return redirect()
                    ->back()
                    ->withErrors(['error' => 'No se puede eliminar un contrato con liquidaciones asociadas']);
            }

            // Validar que no se puedan eliminar contratos con novedades
            if ($contrato->novedades()->count() > 0) {
                return redirect()
                    ->back()
                    ->withErrors(['error' => 'No se puede eliminar un contrato con novedades asociadas']);
            }

            $contrato->delete();

            return redirect()
                ->route('contratos.index')
                ->with('success', 'Contrato eliminado exitosamente');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['error' => 'Error al eliminar el contrato: ' . $e->getMessage()]);
        }
    }

    /**
     * Cambiar estado de un contrato
     */
    public function cambiarEstado(Request $request, Contrato $contrato): RedirectResponse
    {
        $validated = $request->validate([
            'estado' => 'required|string|in:ACTIVO,SUSPENDIDO,RETIRADO',
            'motivo' => 'nullable|string|max:500',
        ]);

        try {
            \DB::beginTransaction();

            if ($validated['estado'] === 'ACTIVO') {
                // Suspender otros contratos activos del empleado
                Contrato::where('empleado_id', $contrato->empleado_id)
                        ->where('id', '!=', $contrato->id)
                        ->where('estado', 'ACTIVO')
                        ->update(['estado' => 'SUSPENDIDO']);
            }

            $contrato->estado = $validated['estado'];
            $contrato->save();

            \DB::commit();

            return redirect()
                ->route('contratos.show', $contrato)
                ->with('success', 'Estado del contrato actualizado exitosamente');

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return redirect()
                ->back()
                ->withErrors(['error' => 'Error al cambiar el estado del contrato: ' . $e->getMessage()]);
        }
    }

    /**
     * API endpoint para buscar contratos
     */
    public function search(Request $request): JsonResponse
    {
        $search = $request->get('q');
        
        if (empty($search) || strlen($search) < 3) {
            return response()->json(['data' => []]);
        }

        $contratos = Contrato::where(function (Builder $q) use ($search) {
                $q->whereHas('empleado', function (Builder $subQ) use ($search) {
                    $subQ->where('primer_nombre', 'like', "%{$search}%")
                          ->orWhere('segundo_nombre', 'like', "%{$search}%")
                          ->orWhere('primer_apellido', 'like', "%{$search}%")
                          ->orWhere('segundo_apellido', 'like', "%{$search}%")
                          ->orWhere('num_doc', 'like', "%{$search}%");
                })
                ->orWhereHas('empresa', function (Builder $subQ) use ($search) {
                    $subQ->where('razon_social', 'like', "%{$search}%");
                });
            })
            ->with(['empleado', 'empresa', 'cargo'])
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $contratos->map(function ($contrato) {
                return [
                    'id' => $contrato->id,
                    'empleado_nombre' => $contrato->empleado->nombre_completo,
                    'empleado_documento' => $contrato->empleado->num_doc,
                    'empresa' => $contrato->empresa->razon_social,
                    'cargo' => $contrato->cargo->nombre,
                    'estado' => $contrato->estado,
                    'estado_texto' => $contrato->estado_texto,
                    'salario' => $contrato->salario_formateado,
                    'fecha_ingreso' => $contrato->fecha_ingreso->format('Y-m-d'),
                    'antiguedad_dias' => $contrato->antiguedad_dias,
                ];
            })
        ]);
    }

    /**
     * API endpoint para obtener contratos por empleado
     */
    public function porEmpleado(Request $request, Empleado $empleado): JsonResponse
    {
        $contratos = Contrato::where('empleado_id', $empleado->id)
            ->with(['empresa', 'cargo', 'tipoContrato'])
            ->orderBy('fecha_ingreso', 'desc')
            ->get();

        return response()->json([
            'data' => $contratos->map(function ($contrato) {
                return [
                    'id' => $contrato->id,
                    'empresa' => $contrato->empresa->razon_social,
                    'cargo' => $contrato->cargo->nombre,
                    'tipo_contrato' => $contrato->tipoContrato->nombre,
                    'estado' => $contrato->estado,
                    'estado_texto' => $contrato->estado_texto,
                    'salario' => $contrato->salario_formateado,
                    'fecha_ingreso' => $contrato->fecha_ingreso->format('Y-m-d'),
                    'fecha_fin' => $contrato->fecha_fin?->format('Y-m-d'),
                    'antiguedad_dias' => $contrato->antiguedad_dias,
                    'esta_vigente' => $contrato->estaVigente(),
                ];
            })
        ]);
    }

    /**
     * API endpoint para obtener contratos por empresa
     */
    public function porEmpresa(Request $request, Empresa $empresa): JsonResponse
    {
        $contratos = Contrato::where('empresa_id', $empresa->id)
            ->with(['empleado', 'cargo'])
            ->orderBy('fecha_ingreso', 'desc')
            ->get();

        return response()->json([
            'data' => $contratos->map(function ($contrato) {
                return [
                    'id' => $contrato->id,
                    'empleado' => $contrato->empleado->nombre_completo,
                    'empleado_documento' => $contrato->empleado->num_doc,
                    'cargo' => $contrato->cargo->nombre,
                    'estado' => $contrato->estado,
                    'estado_texto' => $contrato->estado_texto,
                    'salario' => $contrato->salario_formateado,
                    'fecha_ingreso' => $contrato->fecha_ingreso->format('Y-m-d'),
                    'antiguedad_dias' => $contrato->antiguedad_dias,
                ];
            })
        ]);
    }
}

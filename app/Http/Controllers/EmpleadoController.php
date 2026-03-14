<?php

namespace App\Http\Controllers;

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

class EmpleadoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = Empleado::with([
            'contratoActivo.empresa',
            'contratoActivo.cargo',
            'contratoActivo.centroCosto',
            'contratoActivo.tipoContrato',
            'bancoPrincipal'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('primer_nombre', 'like', "%{$search}%")
                  ->orWhere('segundo_nombre', 'like', "%{$search}%")
                  ->orWhere('primer_apellido', 'like', "%{$search}%")
                  ->orWhere('segundo_apellido', 'like', "%{$search}%")
                  ->orWhere('num_doc', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tipo_doc')) {
            $query->where('tipo_doc', $request->get('tipo_doc'));
        }

        if ($request->filled('genero')) {
            $query->where('genero', $request->get('genero'));
        }

        if ($request->filled('empresa_id')) {
            $query->whereHas('contratoActivo', function (Builder $q) use ($request) {
                $q->where('empresa_id', $request->get('empresa_id'));
            });
        }

        if ($request->filled('cargo_id')) {
            $query->whereHas('contratoActivo', function (Builder $q) use ($request) {
                $q->where('cargo_id', $request->get('cargo_id'));
            });
        }

        if ($request->filled('tiene_contrato')) {
            if ($request->get('tiene_contrato') === 'con') {
                $query->whereHas('contratoActivo');
            } else {
                $query->whereDoesntHave('contratoActivo');
            }
        }

        if ($request->filled('con_email')) {
            if ($request->get('con_email') === 'si') {
                $query->conEmail();
            } else {
                $query->where(function (Builder $q) {
                    $q->whereNull('email')->orWhere('email', '');
                });
            }
        }

        $empleados = $query->orderBy('primer_apellido')
                          ->orderBy('primer_nombre')
                          ->paginate(15);

        // Cargar datos adicionales para filtros
        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $cargos = Cargo::where('activo', true)->orderBy('nombre')->get();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $empleados->items(),
                'meta' => [
                    'current_page' => $empleados->currentPage(),
                    'last_page' => $empleados->lastPage(),
                    'per_page' => $empleados->perPage(),
                    'total' => $empleados->total(),
                    'from' => $empleados->firstItem(),
                    'to' => $empleados->lastItem(),
                ],
                'links' => $empleados->linkCollection(),
            ]);
        }

        return Inertia::render('Empleados/Index', [
            'empleados' => $empleados,
            'filters' => $request->only(['search', 'tipo_doc', 'genero', 'empresa_id', 'cargo_id', 'tiene_contrato', 'con_email']),
            'empresas' => $empresas,
            'cargos' => $cargos,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $cargos = Cargo::where('activo', true)->orderBy('nombre')->get();
        $centrosCosto = CentroCosto::where('activo', true)->orderBy('nombre')->get();
        $tiposContrato = TipoContrato::orderBy('nombre')->get();

        return Inertia::render('Empleados/Create', [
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
            'tipo_doc' => 'required|string|max:10',
            'num_doc' => 'required|string|max:20|unique:empleado,num_doc',
            'primer_nombre' => 'required|string|max:50',
            'segundo_nombre' => 'nullable|string|max:50',
            'primer_apellido' => 'required|string|max:50',
            'segundo_apellido' => 'nullable|string|max:50',
            'fecha_nacimiento' => 'nullable|date|before:today',
            'genero' => 'nullable|string|in:M,F,N',
            'email' => 'nullable|email|max:100',
            'telefono' => 'nullable|string|max:20',
            'contrato' => 'nullable|array',
            'contrato.empresa_id' => 'required_with:contrato|exists:empresa,id',
            'contrato.cargo_id' => 'required_with:contrato|exists:cargo,id',
            'contrato.centro_costo_id' => 'nullable|required_with:contrato|exists:centro_costo,id',
            'contrato.tipo_contrato_id' => 'required_with:contrato|exists:tipo_contrato,id',
            'contrato.fecha_ingreso' => 'required_with:contrato|date|before_or_equal:today',
            'contrato.fecha_fin' => 'nullable|required_with:contrato|date|after:contrato.fecha_ingreso',
            'contrato.salario_base' => 'required_with:contrato|numeric|min:0',
            'contrato.tipo_salario' => 'required_with:contrato|string|in:ORDINARIO,INTEGRAL',
        ], [
            'num_doc.unique' => 'El número de documento ya está registrado',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy',
            'contrato.fecha_ingreso.before_or_equal' => 'La fecha de ingreso debe ser anterior o igual a hoy',
            'contrato.fecha_fin.after' => 'La fecha de fin debe ser posterior a la fecha de ingreso',
            'contrato.salario_base.min' => 'El salario debe ser un valor positivo',
        ]);

        try {
            \DB::beginTransaction();

            // Crear empleado
            $empleado = Empleado::create($validated);

            // Crear contrato si se proporcionaron datos
            if (!empty($validated['contrato'])) {
                $contratoData = array_merge($validated['contrato'], [
                    'empleado_id' => $empleado->id,
                    'estado' => 'ACTIVO',
                ]);
                
                $empleado->contratos()->create($contratoData);
            }

            \DB::commit();

            return redirect()
                ->route('empleados.show', $empleado)
                ->with('success', 'Empleado creado exitosamente');

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el empleado: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Empleado $empleado): Response
    {
        $empleado->load([
            'contratos.empresa',
            'contratos.cargo',
            'contratos.centroCosto',
            'contratos.tipoContrato',
            'bancos',
            'usuario'
        ]);

        // Estadísticas
        $estadisticas = [
            'total_contratos' => $empleado->contratos->count(),
            'contrato_activo' => $empleado->contratoActivo ? $empleado->contratoActivo : null,
            'total_cuentas_bancarias' => $empleado->bancos->count(),
            'cuenta_principal' => $empleado->bancoPrincipal,
            'tiene_usuario' => $empleado->usuario ? true : false,
            'edad' => $empleado->fecha_nacimiento ? $empleado->edad : null,
        ];

        return Inertia::render('Empleados/Show', [
            'empleado' => $empleado,
            'estadisticas' => $estadisticas,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Empleado $empleado): Response
    {
        $empleado->load(['contratoActivo', 'bancos']);

        $empresas = Empresa::where('activo', true)->orderBy('razon_social')->get();
        $cargos = Cargo::where('activo', true)->orderBy('nombre')->get();
        $centrosCosto = CentroCosto::where('activo', true)->orderBy('nombre')->get();
        $tiposContrato = TipoContrato::orderBy('nombre')->get();

        return Inertia::render('Empleados/Edit', [
            'empleado' => $empleado,
            'empresas' => $empresas,
            'cargos' => $cargos,
            'centrosCosto' => $centrosCosto,
            'tiposContrato' => $tiposContrato,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Empleado $empleado): RedirectResponse
    {
        $validated = $request->validate([
            'tipo_doc' => 'required|string|max:10',
            'num_doc' => 'required|string|max:20|unique:empleado,num_doc,' . $empleado->id,
            'primer_nombre' => 'required|string|max:50',
            'segundo_nombre' => 'nullable|string|max:50',
            'primer_apellido' => 'required|string|max:50',
            'segundo_apellido' => 'nullable|string|max:50',
            'fecha_nacimiento' => 'nullable|date|before:today',
            'genero' => 'nullable|string|in:M,F,N',
            'email' => 'nullable|email|max:100',
            'telefono' => 'nullable|string|max:20',
        ], [
            'num_doc.unique' => 'El número de documento ya está registrado',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy',
        ]);

        try {
            $empleado->update($validated);

            return redirect()
                ->route('empleados.show', $empleado)
                ->with('success', 'Empleado actualizado exitosamente');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el empleado: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Empleado $empleado): RedirectResponse
    {
        try {
            // Verificar si tiene contratos activos
            if ($empleado->tieneContratoActivo()) {
                return redirect()
                    ->back()
                    ->withErrors(['error' => 'No se puede eliminar un empleado con contrato activo']);
            }

            // Eliminar cuentas bancarias
            $empleado->bancos()->delete();

            // Eliminar usuario si existe
            if ($empleado->usuario) {
                $empleado->usuario->delete();
            }

            $empleado->delete();

            return redirect()
                ->route('empleados.index')
                ->with('success', 'Empleado eliminado exitosamente');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['error' => 'Error al eliminar el empleado: ' . $e->getMessage()]);
        }
    }

    /**
     * API endpoint para buscar empleados
     */
    public function search(Request $request): JsonResponse
    {
        $search = $request->get('q');
        
        if (empty($search) || strlen($search) < 3) {
            return response()->json(['data' => []]);
        }

        $empleados = Empleado::where(function (Builder $q) use ($search) {
                $q->where('primer_nombre', 'like', "%{$search}%")
                  ->orWhere('segundo_nombre', 'like', "%{$search}%")
                  ->orWhere('primer_apellido', 'like', "%{$search}%")
                  ->orWhere('segundo_apellido', 'like', "%{$search}%")
                  ->orWhere('num_doc', 'like', "%{$search}%");
            })
            ->with(['contratoActivo.empresa', 'contratoActivo.cargo'])
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $empleados->map(function ($empleado) {
                return [
                    'id' => $empleado->id,
                    'nombre_completo' => $empleado->nombre_completo,
                    'nombre_con_documento' => $empleado->nombre_con_documento,
                    'documento' => $empleado->num_doc,
                    'email' => $empleado->email,
                    'telefono' => $empleado->telefono,
                    'empresa_actual' => $empleado->getEmpresaActual()?->razon_social,
                    'cargo_actual' => $empleado->getCargoActual()?->nombre,
                    'tiene_contrato_activo' => $empleado->tieneContratoActivo(),
                ];
            })
        ]);
    }

    /**
     * API endpoint para obtener empleados por empresa
     */
    public function porEmpresa(Request $request, Empresa $empresa): JsonResponse
    {
        $empleados = Empleado::whereHas('contratoActivo', function (Builder $q) use ($empresa) {
                $q->where('empresa_id', $empresa->id);
            })
            ->with(['contratoActivo.cargo'])
            ->orderBy('primer_apellido')
            ->orderBy('primer_nombre')
            ->get();

        return response()->json([
            'data' => $empleados->map(function ($empleado) {
                return [
                    'id' => $empleado->id,
                    'nombre_completo' => $empleado->nombre_completo,
                    'documento' => $empleado->num_doc,
                    'cargo_actual' => $empleado->getCargoActual()?->nombre,
                ];
            })
        ]);
    }
}

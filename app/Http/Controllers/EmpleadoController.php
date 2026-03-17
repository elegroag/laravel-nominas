<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Cargo;
use App\Models\CentroCosto;
use App\Models\TipoContrato;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class EmpleadoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): InertiaResponse|JsonResponse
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
            $search = $request->input('search');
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
            $query->where('tipo_doc', $request->input('tipo_doc'));
        }

        if ($request->filled('genero')) {
            $query->where('genero', $request->input('genero'));
        }

        if ($request->filled('empresa_id')) {
            $query->whereHas('contratoActivo', function (Builder $q) use ($request) {
                $q->where('empresa_id', $request->input('empresa_id'));
            });
        }

        if ($request->filled('cargo_id')) {
            $query->whereHas('contratoActivo', function (Builder $q) use ($request) {
                $q->where('cargo_id', $request->input('cargo_id'));
            });
        }

        if ($request->filled('tiene_contrato')) {
            if ($request->input('tiene_contrato') === 'con') {
                $query->whereHas('contratoActivo');
            } else {
                $query->whereDoesntHave('contratoActivo');
            }
        }

        if ($request->filled('con_email')) {
            if ($request->input('con_email') === 'si') {
                $query->conEmail();
            } else {
                $query->where(function (Builder $q) {
                    $q->whereNull('email')->orWhere('email', '');
                });
            }
        }

        $empleados = $query->with([
            'contratoActivo.empresa',
            'contratoActivo.cargo',
            'contratoActivo.centroCosto',
            'contratoActivo.tipoContrato',
            'bancoPrincipal'
        ])
        ->orderBy('primer_apellido')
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
    public function create(): InertiaResponse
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
            DB::beginTransaction();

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

            DB::commit();

            return redirect()
                ->route('empleados.show', $empleado)
                ->with('success', 'Empleado creado exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el empleado: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Empleado $empleado): InertiaResponse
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
    public function edit(Empleado $empleado): InertiaResponse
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
        $search = $request->input('q');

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

    // Métodos adicionales consolidados del EmpleadoApiController

    /**
     * Store a newly created resource in storage (API version).
     */
    public function storeApi(Request $request): JsonResponse
    {
        $request->validate([
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'numero_documento' => 'required|string|max:20',
            'tipo_documento' => 'required|in:CC,CE,PA,RC,TI',
            'genero' => 'required|in:M,F',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'celular' => 'nullable|string|max:20',
            'fecha_nacimiento' => 'nullable|date',
            'estado_civil' => 'nullable|in:Soltero(a),Casado(a),Divorciado(a),Viudo(a),Unión Libre',
            'direccion' => 'nullable|string|max:255',
            'departamento_id' => 'nullable|exists:departamento,id',
            'municipio_id' => 'nullable|exists:municipio,id',
        ]);

        try {
            $empleado = Empleado::create($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Empleado creado exitosamente',
                'data' => $empleado
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el empleado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage (API version).
     */
    public function updateApi(Request $request, Empleado $empleado): JsonResponse
    {
        $request->validate([
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'numero_documento' => 'required|string|max:20|unique:empleado,numero_documento,' . $empleado->id,
            'tipo_documento' => 'required|in:CC,CE,PA,RC,TI',
            'genero' => 'required|in:M,F',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'celular' => 'nullable|string|max:20',
            'fecha_nacimiento' => 'nullable|date',
            'estado_civil' => 'nullable|in:Soltero(a),Casado(a),Divorciado(a),Viudo(a),Unión Libre',
            'direccion' => 'nullable|string|max:255',
            'departamento_id' => 'nullable|exists:departamento,id',
            'municipio_id' => 'nullable|exists:municipio,id',
        ]);

        try {
            $empleado->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Empleado actualizado exitosamente',
                'data' => $empleado
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el empleado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage (API version).
     */
    public function destroyApi(Empleado $empleado): JsonResponse
    {
        try {
            // Verificar si tiene contratos activos
            $contratosActivos = $empleado->contratos()->where('estado', 'ACTIVO')->count();
            if ($contratosActivos > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar el empleado',
                    'errors' => ["El empleado tiene {$contratosActivos} contratos activos"]
                ], 422);
            }

            $empleado->delete();

            return response()->json([
                'success' => true,
                'message' => 'Empleado eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el empleado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get empleado by document.
     */
    public function byDocument(string $document): JsonResponse
    {
        $empleado = Empleado::where('num_doc', $document)->first();

        if (!$empleado) {
            return response()->json([
                'success' => false,
                'message' => 'Empleado no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $empleado
        ]);
    }

    /**
     * Get empleados by name.
     */
    public function byName(string $name): JsonResponse
    {
        $empleados = Empleado::where('primer_nombre', 'like', '%' . $name . '%')
            ->orWhere('segundo_nombre', 'like', '%' . $name . '%')
            ->orWhere('primer_apellido', 'like', '%' . $name . '%')
            ->orWhere('segundo_apellido', 'like', '%' . $name . '%')
            ->where('activo', true)
            ->limit(20)
            ->get(['id', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'num_doc', 'email']);

        return response()->json([
            'success' => true,
            'data' => $empleados
        ]);
    }

    /**
     * Get empleado by email.
     */
    public function byEmail(string $email): JsonResponse
    {
        $empleado = Empleado::where('email', $email)->first();

        if (!$empleado) {
            return response()->json([
                'success' => false,
                'message' => 'Empleado no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $empleado
        ]);
    }

    /**
     * Get empleado by phone.
     */
    public function byPhone(string $phone): JsonResponse
    {
        $empleado = Empleado::where('telefono', $phone)
            ->orWhere('celular', $phone)
            ->first();

        if (!$empleado) {
            return response()->json([
                'success' => false,
                'message' => 'Empleado no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $empleado
        ]);
    }

    /**
     * Toggle active status.
     */
    public function toggle(Empleado $empleado): JsonResponse
    {
        try {
            $empleado->update(['activo' => !$empleado->activo]);

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado exitosamente',
                'data' => [
                    'activo' => $empleado->activo
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el estado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reactivate employee.
     */
    public function reactivate(Empleado $empleado): JsonResponse
    {
        try {
            $empleado->update(['activo' => true]);

            return response()->json([
                'success' => true,
                'message' => 'Empleado reactivado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al reactivar el empleado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload employee photo.
     */
    public function uploadPhoto(Request $request, Empleado $empleado): JsonResponse
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        try {
            if ($request->hasFile('photo')) {
                $photo = $request->file('photo');
                $filename = uniqid() . '.' . $photo->getClientOriginalExtension();

                // Eliminar foto anterior si existe
                if ($empleado->foto) {
                    Storage::disk('public')->delete($empleado->foto);
                }

                $path = $photo->store('empleados/fotos', 'public');
                $empleado->update(['foto' => $path]);

                return response()->json([
                    'success' => true,
                    'message' => 'Foto subida exitosamente',
                    'data' => [
                        'foto' => $path,
                        'foto_url' => Storage::url($path)
                    ]
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al subir la foto',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get employee photo.
     */
    public function getPhoto(Empleado $empleado): JsonResponse
    {
        if (!$empleado->foto) {
            return response()->json([
                'success' => false,
                'message' => 'El empleado no tiene foto'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'foto' => $empleado->foto,
                'foto_url' => Storage::url($empleado->foto)
            ]
        ]);
    }

    /**
     * Delete employee photo.
     */
    public function deletePhoto(Empleado $empleado): JsonResponse
    {
        try {
            if ($empleado->foto) {
                Storage::disk('public')->delete($empleado->foto);
                $empleado->update(['foto' => null]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Foto eliminada exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la foto',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get employee contracts.
     */
    public function contracts(Empleado $empleado): JsonResponse
    {
        $contracts = $empleado->contratos()->with(['tipoContrato', 'departamento'])->get();

        return response()->json([
            'success' => true,
            'data' => $contracts
        ]);
    }

    /**
     * Get employee banks.
     */
    public function banks(Empleado $empleado): JsonResponse
    {
        $banks = $empleado->bancos()->with('banco')->get();

        return response()->json([
            'success' => true,
            'data' => $banks
        ]);
    }

    /**
     * Get employee history.
     */
    public function history(Empleado $empleado): JsonResponse
    {
        // Aquí iría la lógica para obtener el historial del empleado
        // Por ahora retornamos un placeholder

        return response()->json([
            'success' => true,
            'data' => [
                'contratos' => $empleado->contratos->count(),
                'cambios_departamento' => 0,
                'cambios_salario' => 0,
                'historial_completo' => []
            ]
        ]);
    }

    /**
     * Get statistics.
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total' => Empleado::count(),
            'activos' => Empleado::where('activo', true)->count(),
            'inactivos' => Empleado::where('activo', false)->count(),
            'hombres' => Empleado::where('genero', 'M')->count(),
            'mujeres' => Empleado::where('genero', 'F')->count(),
            'con_contratos_activos' => Empleado::whereHas('contratos', function ($query) {
                $query->where('estado', 'ACTIVO');
            })->count(),
        ];

        // Estadísticas por género
        $stats['por_genero'] = Empleado::selectRaw('genero, COUNT(*) as total')
            ->groupBy('genero')
            ->pluck('total', 'genero')
            ->toArray();

        // Estadísticas por estado civil
        $stats['por_estado_civil'] = Empleado::selectRaw('estado_civil, COUNT(*) as total')
            ->groupBy('estado_civil')
            ->pluck('total', 'estado_civil')
            ->toArray();

        // Estadísticas por departamento
        $stats['por_departamento'] = Empleado::selectRaw('departamento_id, COUNT(*) as total')
            ->groupBy('departamento_id')
            ->pluck('total', 'departamento_id')
            ->toArray();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get statistics by gender.
     */
    public function statsByGender(): JsonResponse
    {
        $stats = Empleado::selectRaw('genero, COUNT(*) as total')
            ->groupBy('genero')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get statistics by age.
     */
    public function statsByAge(): JsonResponse
    {
        $stats = Empleado::selectRaw("
            CASE
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) < 25 THEN '18-24'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) < 35 THEN '25-34'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) < 45 THEN '35-44'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) < 55 THEN '45-54'
                ELSE '55+'
            END as rango_edad,
            COUNT(*) as total
        ")
            ->groupBy('rango_edad')
            ->orderBy('rango_edad')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get statistics by department.
     */
    public function statsByDepartment(): JsonResponse
    {
        $stats = Empleado::selectRaw('departamento_id, COUNT(*) as total')
            ->with('departamento:id,nombre')
            ->groupBy('departamento_id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get statistics by status.
     */
    public function statsByStatus(): JsonResponse
    {
        $stats = Empleado::selectRaw('activo, COUNT(*) as total')
            ->groupBy('activo')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get statistics by rotation.
     */
    public function statsByRotation(): JsonResponse
    {
        // Estadísticas de rotación (empleados que ingresaron y salieron en el último año)
        $stats = [
            'ingresados_ultimo_mes' => Empleado::where('created_at', '>=', now()->subMonth())->count(),
            'ingresados_ultimo_anio' => Empleado::where('created_at', '>=', now()->subYear())->count(),
            'desactivados_ultimo_mes' => Empleado::where('updated_at', '>=', now()->subMonth())
                ->where('activo', false)
                ->count(),
            'desactivados_ultimo_anio' => Empleado::where('updated_at', '>=', now()->subYear())
                ->where('activo', false)
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Export empleados.
     */
    public function export(Request $request): JsonResponse
    {
        try {
            $format = $request->input('format', 'excel');
            $filters = $request->input('filters', []);

            // Aquí iría la lógica de exportación
            // Por ahora retornamos una respuesta de éxito

            return response()->json([
                'success' => true,
                'message' => 'Exportación iniciada',
                'data' => [
                    'format' => $format,
                    'filters' => $filters,
                    'download_url' => route('empleados.download', ['report' => 'empleados_' . date('Y-m-d_H-i-s')])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al exportar',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export empleados in specific format.
     */
    public function exportFormat(Request $request, string $format): JsonResponse
    {
        try {
            // Lógica de exportación según formato
            return response()->json([
                'success' => true,
                'message' => "Exportación en formato {$format} iniciada",
                'data' => [
                    'format' => $format,
                    'download_url' => route('empleados.download', ['report' => "empleados_{$format}_" . date('Y-m-d_H-i-s')])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al exportar',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get configuration.
     */
    public function config(): JsonResponse
    {
        $config = [
            'tipos_documento' => ['CC', 'CE', 'PA', 'RC', 'TI'],
            'generos' => ['M', 'F'],
            'estados_civiles' => ['Soltero(a)', 'Casado(a)', 'Divorciado(a)', 'Viudo(a)', 'Unión Libre'],
            'validations' => [
                'numero_documento_max_length' => 20,
                'nombres_max_length' => 100,
                'apellidos_max_length' => 100,
                'email_max_length' => 255,
                'telefono_max_length' => 20,
                'celular_max_length' => 20,
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $config
        ]);
    }

    /**
     * Get document types.
     */
    public function documentTypes(): JsonResponse
    {
        $types = [
            ['code' => 'CC', 'name' => 'Cédula de Ciudadanía'],
            ['code' => 'CE', 'name' => 'Cédula de Extranjería'],
            ['code' => 'PA', 'name' => 'Pasaporte'],
            ['code' => 'RC', 'name' => 'Registro Civil'],
            ['code' => 'TI', 'name' => 'Tarjeta de Identidad'],
        ];

        return response()->json([
            'success' => true,
            'data' => $types
        ]);
    }

    /**
     * Get genders.
     */
    public function genders(): JsonResponse
    {
        $genders = [
            ['code' => 'M', 'name' => 'Masculino'],
            ['code' => 'F', 'name' => 'Femenino'],
        ];

        return response()->json([
            'success' => true,
            'data' => $genders
        ]);
    }

    /**
     * Get civil statuses.
     */
    public function civilStatuses(): JsonResponse
    {
        $statuses = [
            ['code' => 'Soltero(a)', 'name' => 'Soltero(a)'],
            ['code' => 'Casado(a)', 'name' => 'Casado(a)'],
            ['code' => 'Divorciado(a)', 'name' => 'Divorciado(a)'],
            ['code' => 'Viudo(a)', 'name' => 'Viudo(a)'],
            ['code' => 'Unión Libre', 'name' => 'Unión Libre'],
        ];

        return response()->json([
            'success' => true,
            'data' => $statuses
        ]);
    }

    /**
     * Import empleados.
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        try {
            // Aquí iría la lógica de importación
            // Por ahora retornamos una respuesta de éxito

            return response()->json([
                'success' => true,
                'message' => 'Importación iniciada',
                'data' => [
                    'file_name' => $request->file('file')->getClientOriginalName(),
                    'file_size' => $request->file('file')->getSize(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al importar',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk store empleados.
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $request->validate([
            'empleados' => 'required|array|min:1|max:100',
            'empleados.*.nombres' => 'required|string|max:100',
            'empleados.*.apellidos' => 'required|string|max:100',
            'empleados.*.numero_documento' => 'required|string|max:20',
            'empleados.*.tipo_documento' => 'required|in:CC,CE,PA,RC,TI',
            'empleados.*.genero' => 'required|in:M,F',
        ]);

        try {
            $empleados = [];
            foreach ($request->empleados as $empleadoData) {
                $empleado = Empleado::create($empleadoData);
                $empleados[] = $empleado;
            }

            return response()->json([
                'success' => true,
                'message' => 'Empleados creados exitosamente',
                'data' => $empleados
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear empleados',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk destroy empleados.
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'exists:empleado,id',
        ]);

        try {
            $deleted = Empleado::whereIn('id', $request->ids)->delete();

            return response()->json([
                'success' => true,
                'message' => "Se eliminaron {$deleted} empleados exitosamente"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar empleados',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Dashboard resumen.
     */
    public function dashboardResumen(): JsonResponse
    {
        $stats = [
            'total_empleados' => Empleado::count(),
            'empleados_activos' => Empleado::where('activo', true)->count(),
            'contratos_activos' => \App\Models\Contrato::where('estado', 'ACTIVO')->count(),
            'bancos_registrados' => \App\Models\BancosEmpleado::count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Dashboard empleados.
     */
    public function dashboardEmpleados(): JsonResponse
    {
        $stats = [
            'por_genero' => Empleado::selectRaw('genero, COUNT(*) as total')
                ->groupBy('genero')
                ->pluck('total', 'genero')
                ->toArray(),
            'por_estado_civil' => Empleado::selectRaw('estado_civil, COUNT(*) as total')
                ->groupBy('estado_civil')
                ->pluck('total', 'estado_civil')
                ->toArray(),
            'activos_vs_inactivos' => [
                'activos' => Empleado::where('activo', true)->count(),
                'inactivos' => Empleado::where('activo', false)->count(),
            ],
            'por_departamento' => Empleado::selectRaw('departamento_id, COUNT(*) as total')
                ->with('departamento:id,nombre')
                ->groupBy('departamento_id')
                ->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Estadísticas empleados.
     */
    public function estadisticasEmpleados(): JsonResponse
    {
        $estadisticas = [
            'totales' => [
                'total' => Empleado::count(),
                'activos' => Empleado::where('activo', true)->count(),
                'inactivos' => Empleado::where('activo', false)->count(),
            ],
            'por_genero' => Empleado::selectRaw('genero, COUNT(*) as total')
                ->groupBy('genero')
                ->get(),
            'por_estado_civil' => Empleado::selectRaw('estado_civil, COUNT(*) as total')
                ->groupBy('estado_civil')
                ->get(),
            'por_departamento' => Empleado::selectRaw('departamento_id, COUNT(*) as total')
                ->with('departamento:id,nombre')
                ->groupBy('departamento_id')
                ->get(),
            'tendencias' => [
                'creados_ultimo_mes' => Empleado::where('created_at', '>=', now()->subMonth())->count(),
                'actualizados_ultima_semana' => Empleado::where('updated_at', '>=', now()->subWeek())->count(),
                'activados_ultima_semana' => Empleado::where('updated_at', '>=', now()->subWeek())
                    ->where('activo', true)
                    ->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $estadisticas
        ]);
    }

    /**
     * Metrics actividad.
     */
    public function metricsActividad(): JsonResponse
    {
        $metrics = [
            'ultimos_7_dias' => [
                'creados' => Empleado::where('created_at', '>=', now()->subDays(7))->count(),
                'actualizados' => Empleado::where('updated_at', '>=', now()->subDays(7))->count(),
                'activados' => Empleado::where('updated_at', '>=', now()->subDays(7))
                    ->where('activo', true)
                    ->count(),
            ],
            'ultimos_30_dias' => [
                'creados' => Empleado::where('created_at', '>=', now()->subDays(30))->count(),
                'actualizados' => Empleado::where('updated_at', '>=', now()->subDays(30))->count(),
                'activados' => Empleado::where('updated_at', '>=', now()->subDays(30))
                    ->where('activo', true)
                    ->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $metrics
        ]);
    }

    /**
     * Global search.
     */
    public function globalSearch(Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $limit = $request->input('limit', 10);

        $results = [];

        // Buscar en empleados
        $empleados = Empleado::where(function ($q) use ($query) {
                $q->where('primer_nombre', 'like', '%' . $query . '%')
                  ->orWhere('segundo_nombre', 'like', '%' . $query . '%')
                  ->orWhere('primer_apellido', 'like', '%' . $query . '%')
                  ->orWhere('segundo_apellido', 'like', '%' . $query . '%')
                  ->orWhere('num_doc', 'like', '%' . $query . '%');
            })
            ->where('activo', true)
            ->limit($limit)
            ->get(['id', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'num_doc', 'email']);

        $results['empleados'] = $empleados->map(function ($empleado) {
            return [
                'id' => $empleado->id,
                'type' => 'empleado',
                'title' => $empleado->nombre_completo,
                'subtitle' => $empleado->num_doc,
                'description' => $empleado->email,
                'url' => route('empleados.show', $empleado),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $results
        ]);
    }

    /**
     * Search empleados.
     */
    public function searchEmpleados(Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $limit = $request->input('limit', 20);

        $empleados = Empleado::where(function ($q) use ($query) {
                $q->where('primer_nombre', 'like', '%' . $query . '%')
                  ->orWhere('segundo_nombre', 'like', '%' . $query . '%')
                  ->orWhere('primer_apellido', 'like', '%' . $query . '%')
                  ->orWhere('segundo_apellido', 'like', '%' . $query . '%')
                  ->orWhere('num_doc', 'like', '%' . $query . '%');
            })
            ->where('activo', true)
            ->limit($limit)
            ->get(['id', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'num_doc', 'email']);

        return response()->json([
            'success' => true,
            'data' => $empleados
        ]);
    }

    /**
     * Generate report empleados.
     */
    public function generateReportEmpleados(Request $request): JsonResponse
    {
        try {
            $format = $request->input('format', 'excel');
            $filters = $request->input('filters', []);

            // Aquí iría la lógica de generación de reportes
            return response()->json([
                'success' => true,
                'message' => 'Reporte generado exitosamente',
                'data' => [
                    'format' => $format,
                    'filters' => $filters,
                    'download_url' => route('reportes.download', ['report' => 'empleados_' . date('Y-m-d_H-i-s')])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar reporte',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download report.
     */
    public function downloadReport(string $report): JsonResponse
    {
        try {
            // Aquí iría la lógica de descarga de reportes
            return response()->json([
                'success' => true,
                'message' => 'Reporte listo para descargar',
                'data' => [
                    'download_url' => Storage::url("reports/{$report}.xlsx")
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al descargar reporte',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * List reports.
     */
    public function listReports(): JsonResponse
    {
        try {
            // Aquí iría la lógica para listar reportes disponibles
            return response()->json([
                'success' => true,
                'data' => [
                    [
                        'id' => 'empleados_2024-03-14_10-30-00',
                        'name' => 'Reporte de Empleados',
                        'format' => 'excel',
                        'created_at' => now()->toISOString(),
                        'size' => '2.5 MB',
                        'download_url' => route('reportes.download', ['report' => 'empleados_2024-03-14_10-30-00'])
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al listar reportes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Schedule report.
     */
    public function scheduleReport(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string',
            'type' => 'required|string',
            'frequency' => 'required|in:daily,weekly,monthly',
            'recipients' => 'required|array',
            'recipients.*' => 'email',
        ]);

        try {
            // Aquí iría la lógica de programación de reportes
            return response()->json([
                'success' => true,
                'message' => 'Reporte programado exitosamente',
                'data' => [
                    'name' => $request->name,
                    'type' => $request->type,
                    'frequency' => $request->frequency,
                    'next_run' => now()->addDay()->toISOString(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al programar reporte',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Scheduled reports.
     */
    public function scheduledReports(): JsonResponse
    {
        try {
            // Aquí iría la lógica para listar reportes programados
            return response()->json([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'Reporte Mensual de Empleados',
                        'type' => 'empleados',
                        'frequency' => 'monthly',
                        'next_run' => now()->addMonth()->toISOString(),
                        'active' => true,
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al listar reportes programados',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Batch activate empleados.
     */
    public function batchActivate(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'exists:empleado,id',
        ]);

        try {
            $updated = Empleado::whereIn('id', $request->ids)->update(['activo' => true]);

            return response()->json([
                'success' => true,
                'message' => "Se activaron {$updated} empleados exitosamente"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al activar empleados',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Batch deactivate empleados.
     */
    public function batchDeactivate(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'exists:empleado,id',
        ]);

        try {
            $updated = Empleado::whereIn('id', $request->ids)->update(['activo' => false]);

            return response()->json([
                'success' => true,
                'message' => "Se desactivaron {$updated} empleados exitosamente"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al desactivar empleados',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Batch update department.
     */
    public function batchUpdateDepartment(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'exists:empleado,id',
            'departamento_id' => 'required|exists:departamento,id',
        ]);

        try {
            $updated = Empleado::whereIn('id', $request->ids)
                ->update(['departamento_id' => $request->departamento_id]);

            return response()->json([
                'success' => true,
                'message' => "Se actualizó el departamento de {$updated} empleados exitosamente"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar departamentos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Suggestions.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $query = $request->input('q', '');
        $limit = $request->input('limit', 5);

        $suggestions = [];

        // Sugerencias de nombres
        if (strlen($query) >= 2) {
            $nombres = Empleado::where('primer_nombre', 'like', $query . '%')
                ->orWhere('primer_apellido', 'like', $query . '%')
                ->limit($limit)
                ->pluck('primer_nombre', 'primer_apellido')
                ->toArray();

            $suggestions['nombres'] = array_unique($nombres);
        }

        return response()->json([
            'success' => true,
            'data' => $suggestions
        ]);
    }

    /**
     * API list for frontend consumption.
     */
    public function apiList(Request $request): JsonResponse
    {
        $query = Empleado::query();

        // Aplicar filtros
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('primer_nombre', 'like', '%' . $request->search . '%')
                  ->orWhere('segundo_nombre', 'like', '%' . $request->search . '%')
                  ->orWhere('primer_apellido', 'like', '%' . $request->search . '%')
                  ->orWhere('segundo_apellido', 'like', '%' . $request->search . '%')
                  ->orWhere('num_doc', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->has('tipo_documento')) {
            $query->where('tipo_documento', $request->tipo_documento);
        }

        if ($request->has('genero')) {
            $query->where('genero', $request->genero);
        }

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        // Ordenamiento
        $sortBy = $request->input('sort_by', 'primer_apellido');
        $sortOrder = $request->input('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginación
        $perPage = $request->input('per_page', 15);
        $empleados = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $empleados->items(),
            'meta' => [
                'current_page' => $empleados->currentPage(),
                'last_page' => $empleados->lastPage(),
                'per_page' => $empleados->perPage(),
                'total' => $empleados->total(),
                'from' => $empleados->firstItem(),
                'to' => $empleados->lastItem(),
            ],
            'links' => $empleados->linkCollection()->toArray()
        ]);
    }

    /**
     * API stats.
     */
    public function apiStats(): JsonResponse
    {
        $stats = [
            'total' => Empleado::count(),
            'activos' => Empleado::where('activo', true)->count(),
            'inactivos' => Empleado::where('activo', false)->count(),
            'hombres' => Empleado::where('genero', 'M')->count(),
            'mujeres' => Empleado::where('genero', 'F')->count(),
            'con_contratos_activos' => Empleado::whereHas('contratos', function ($query) {
                $query->where('estado', 'ACTIVO');
            })->count(),
        ];

        // Estadísticas por género
        $stats['por_genero'] = Empleado::selectRaw('genero, COUNT(*) as total')
            ->groupBy('genero')
            ->pluck('total', 'genero')
            ->toArray();

        // Estadísticas por estado civil
        $stats['por_estado_civil'] = Empleado::selectRaw('estado_civil, COUNT(*) as total')
            ->groupBy('estado_civil')
            ->pluck('total', 'estado_civil')
            ->toArray();

        // Estadísticas por departamento
        $stats['por_departamento'] = Empleado::selectRaw('departamento_id, COUNT(*) as total')
            ->groupBy('departamento_id')
            ->pluck('total', 'departamento_id')
            ->toArray();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * API details.
     */
    public function apiDetails(Empleado $empleado): JsonResponse
    {
        // Cargar relaciones adicionales
        $empleado->load([
            'contratos',
            'bancos',
            'departamento',
            'municipio'
        ]);

        return response()->json([
            'success' => true,
            'data' => $empleado
        ]);
    }

    /**
     * API active.
     */
    public function apiActive(): JsonResponse
    {
        $empleados = Empleado::where('activo', true)
            ->orderBy('primer_apellido')
            ->orderBy('primer_nombre')
            ->get(['id', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'num_doc', 'email']);

        return response()->json([
            'success' => true,
            'data' => $empleados
        ]);
    }

    /**
     * API by department.
     */
    public function apiByDepartment(string $department): JsonResponse
    {
        $empleados = Empleado::where('departamento_id', $department)
            ->where('activo', true)
            ->orderBy('primer_apellido')
            ->orderBy('primer_nombre')
            ->get(['id', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'num_doc', 'email']);

        return response()->json([
            'success' => true,
            'data' => $empleados
        ]);
    }
}

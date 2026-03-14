<?php

namespace App\Http\Controllers;

use App\Models\BancoEmpleado;
use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;

class BancoEmpleadoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $query = BancoEmpleado::with(['empleado']);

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
                ->orWhere('banco_codigo', 'like', "%{$search}%")
                ->orWhere('num_cuenta', 'like', "%{$search}%");
            });
        }

        if ($request->filled('empleado_id')) {
            $query->where('empleado_id', $request->get('empleado_id'));
        }

        if ($request->filled('banco_codigo')) {
            $query->where('banco_codigo', $request->get('banco_codigo'));
        }

        if ($request->filled('tipo_cuenta')) {
            $query->where('tipo_cuenta', $request->get('tipo_cuenta'));
        }

        if ($request->filled('principal')) {
            $query->where('principal', $request->get('principal'));
        }

        $bancosEmpleado = $query->orderBy('empleado_id')
                                ->orderBy('principal', 'desc')
                                ->orderBy('created_at', 'desc')
                                ->paginate(15);

        // Cargar datos adicionales para filtros
        $empleados = Empleado::orderBy('primer_apellido')
                              ->orderBy('primer_nombre')
                              ->get();

        // Lista de bancos disponibles
        $bancosDisponibles = [
            '001' => 'Banco de Bogotá',
            '002' => 'Banco de Occidente',
            '007' => 'Bancolombia',
            '010' => 'Citibank',
            '012' => 'Banco Popular',
            '013' => 'Banco GNB Sudameris',
            '019' => 'Banco de Crédito',
            '023' => 'Banco Santander',
            '028' => 'Banco Davivienda',
            '031' => 'Banco Caja Social',
            '032' => 'Banco Agrario',
            '044' => 'Banco CorpBanca',
            '053' => 'Banco Tequendama',
            '057' => 'Banco Falabella',
            '060' => 'Banco Pichincha',
            '062' => 'Banco AV Villas',
            '067' => 'Banco WWB',
            '072' => 'Banco Finandina',
            '077' => 'Banco ProCredit',
            '081' => 'Banco Citi',
            '086' => 'Banco Serfinanza',
            '092' => 'Banco Mundo Mujer',
            '100' => 'Banco Daviplata',
            '106' => 'Banco W',
            '130' => 'Banco DAVIVIENDA',
            '150' => 'Banco Pichincha',
            '162' => 'Banco Caja Social',
            '164' => 'Banco Agrario',
            '168' => 'Banco Serfinanza',
            '172' => 'Banco ProCredit',
            '176' => 'Banco WWB',
            '180' => 'Banco Mundo Mujer',
            '184' => 'Banco Finandina',
            '188' => 'Banco Pichincha',
        ];

        // Estadísticas
        $estadisticas = [
            'total_cuentas' => BancoEmpleado::count(),
            'cuentas_principales' => BancoEmpleado::where('principal', true)->count(),
            'cuentas_ahorros' => BancoEmpleado::where('tipo_cuenta', 'AHORROS')->count(),
            'cuentas_corriente' => BancoEmpleado::where('tipo_cuenta', 'CORRIENTE')->count(),
            'empleados_con_cuentas' => BancoEmpleado::distinct('empleado_id')->count(),
            'bancos_mas_usados' => BancoEmpleado::selectRaw('banco_codigo, COUNT(*) as total')
                                        ->groupBy('banco_codigo')
                                        ->orderBy('total', 'desc')
                                        ->limit(5)
                                        ->get(),
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'data' => $bancosEmpleado->items(),
                'meta' => [
                    'current_page' => $bancosEmpleado->currentPage(),
                    'last_page' => $bancosEmpleado->lastPage(),
                    'per_page' => $bancosEmpleado->perPage(),
                    'total' => $bancosEmpleado->total(),
                    'from' => $bancosEmpleado->firstItem(),
                    'to' => $bancosEmpleado->lastItem(),
                ],
                'links' => $bancosEmpleado->linkCollection(),
                'estadisticas' => $estadisticas,
            ]);
        }

        return Inertia::render('BancosEmpleado/Index', [
            'bancosEmpleado' => $bancosEmpleado,
            'filters' => $request->only(['search', 'empleado_id', 'banco_codigo', 'tipo_cuenta', 'principal']),
            'empleados' => $empleados,
            'bancosDisponibles' => $bancosDisponibles,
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

        // Lista de bancos disponibles
        $bancosDisponibles = [
            '001' => 'Banco de Bogotá',
            '002' => 'Banco de Occidente',
            '007' => 'Bancolombia',
            '010' => 'Citibank',
            '012' => 'Banco Popular',
            '013' => 'Banco GNB Sudameris',
            '019' => 'Banco de Crédito',
            '023' => 'Banco Santander',
            '028' => 'Banco Davivienda',
            '031' => 'Banco Caja Social',
            '032' => 'Banco Agrario',
            '044' => 'Banco CorpBanca',
            '053' => 'Banco Tequendama',
            '057' => 'Banco Falabella',
            '060' => 'Banco Pichincha',
            '062' => 'Banco AV Villas',
            '067' => 'Banco WWB',
            '072' => 'Banco Finandina',
            '077' => 'Banco ProCredit',
            '081' => 'Banco Citi',
            '086' => 'Banco Serfinanza',
            '092' => 'Banco Mundo Mujer',
            '100' => 'Banco Daviplata',
            '106' => 'Banco W',
            '130' => 'Banco DAVIVIENDA',
            '150' => 'Banco Pichincha',
            '162' => 'Banco Caja Social',
            '164' => 'Banco Agrario',
            '168' => 'Banco Serfinanza',
            '172' => 'Banco ProCredit',
            '176' => 'Banco WWB',
            '180' => 'Banco Mundo Mujer',
            '184' => 'Banco Finandina',
            '188' => 'Banco Pichincha',
        ];

        return Inertia::render('BancosEmpleado/Create', [
            'empleados' => $empleados,
            'bancosDisponibles' => $bancosDisponibles,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'empleado_id' => 'required|exists:empleado,id',
            'banco_codigo' => 'required|string|max:10',
            'tipo_cuenta' => 'required|string|in:AHORROS,CORRIENTE',
            'num_cuenta' => 'required|string|max:30',
            'principal' => 'boolean',
        ], [
            'empleado_id.required' => 'Debe seleccionar un empleado',
            'empleado_id.exists' => 'El empleado seleccionado no existe',
            'banco_codigo.required' => 'Debe seleccionar un banco',
            'tipo_cuenta.required' => 'Debe seleccionar un tipo de cuenta',
            'tipo_cuenta.in' => 'El tipo de cuenta debe ser Ahorros o Corriente',
            'num_cuenta.required' => 'El número de cuenta es obligatorio',
        ]);

        try {
            \DB::beginTransaction();

            // Validar que el número de cuenta no exista para el mismo empleado
            $existe = BancoEmpleado::where('empleado_id', $validated['empleado_id'])
                                  ->where('num_cuenta', $validated['num_cuenta'])
                                  ->exists();

            if ($existe) {
                throw new \Exception('El empleado ya tiene una cuenta con este número');
            }

            // Si se marca como principal, desmarcar las demás cuentas del empleado
            if ($validated['principal']) {
                BancoEmpleado::where('empleado_id', $validated['empleado_id'])
                            ->update(['principal' => false]);
            }

            // Crear cuenta bancaria
            $bancoEmpleado = BancoEmpleado::create($validated);

            \DB::commit();

            return redirect()
                ->route('bancos-empleado.show', $bancoEmpleado)
                ->with('success', 'Cuenta bancaria creada exitosamente');

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear la cuenta bancaria: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(BancoEmpleado $bancoEmpleado): Response
    {
        $bancoEmpleado->load(['empleado']);

        // Estadísticas de la cuenta
        $estadisticas = [
            'es_principal' => $bancoEmpleado->principal,
            'tipo_cuenta_texto' => $bancoEmpleado->tipo_cuenta_texto,
            'nombre_banco' => $bancoEmpleado->nombre_banco,
            'numero_enmascarado' => $bancoEmpleado->numero_cuenta_enmascarado,
            'descripcion_completa' => $bancoEmpleado->descripcion_completa,
            'total_cuentas_empleado' => BancoEmpleado::where('empleado_id', $bancoEmpleado->empleado_id)->count(),
            'otras_cuentas' => BancoEmpleado::where('empleado_id', $bancoEmpleado->empleado_id)
                                              ->where('id', '!=', $bancoEmpleado->id)
                                              ->get(),
        ];

        return Inertia::render('BancosEmpleado/Show', [
            'bancoEmpleado' => $bancoEmpleado,
            'estadisticas' => $estadisticas,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BancoEmpleado $bancoEmpleado): Response
    {
        $bancoEmpleado->load(['empleado']);

        $empleados = Empleado::orderBy('primer_apellido')
                             ->orderBy('primer_nombre')
                             ->get();

        // Lista de bancos disponibles
        $bancosDisponibles = [
            '001' => 'Banco de Bogotá',
            '002' => 'Banco de Occidente',
            '007' => 'Bancolombia',
            '010' => 'Citibank',
            '012' => 'Banco Popular',
            '013' => 'Banco GNB Sudameris',
            '019' => 'Banco de Crédito',
            '023' => 'Banco Santander',
            '028' => 'Banco Davivienda',
            '031' => 'Banco Caja Social',
            '032' => 'Banco Agrario',
            '044' => 'Banco CorpBanca',
            '053' => 'Banco Tequendama',
            '057' => 'Banco Falabella',
            '060' => 'Banco Pichincha',
            '062' => 'Banco AV Villas',
            '067' => 'Banco WWB',
            '072' => 'Banco Finandina',
            '077' => 'Banco ProCredit',
            '081' => 'Banco Citi',
            '086' => 'Banco Serfinanza',
            '092' => 'Banco Mundo Mujer',
            '100' => 'Banco Daviplata',
            '106' => 'Banco W',
            '130' => 'Banco DAVIVIENDA',
            '150' => 'Banco Pichincha',
            '162' => 'Banco Caja Social',
            '164' => 'Banco Agrario',
            '168' => 'Banco Serfinanza',
            '172' => 'Banco ProCredit',
            '176' => 'Banco WWB',
            '180' => 'Banco Mundo Mujer',
            '184' => 'Banco Finandina',
            '188' => 'Banco Pichincha',
        ];

        return Inertia::render('BancosEmpleado/Edit', [
            'bancoEmpleado' => $bancoEmpleado,
            'empleados' => $empleados,
            'bancosDisponibles' => $bancosDisponibles,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BancoEmpleado $bancoEmpleado): RedirectResponse
    {
        $validated = $request->validate([
            'empleado_id' => 'required|exists:empleado,id',
            'banco_codigo' => 'required|string|max:10',
            'tipo_cuenta' => 'required|string|in:AHORROS,CORRIENTE',
            'num_cuenta' => 'required|string|max:30',
            'principal' => 'boolean',
        ], [
            'empleado_id.required' => 'Debe seleccionar un empleado',
            'empleado_id.exists' => 'El empleado seleccionado no existe',
            'banco_codigo.required' => 'Debe seleccionar un banco',
            'tipo_cuenta.required' => 'Debe seleccionar un tipo de cuenta',
            'tipo_cuenta.in' => 'El tipo de cuenta debe ser Ahorros o Corriente',
            'num_cuenta.required' => 'El número de cuenta es obligatorio',
        ]);

        try {
            \DB::beginTransaction();

            // Validar cambio de empleado
            if ($bancoEmpleado->empleado_id != $validated['empleado_id']) {
                // Validar que el número de cuenta no exista para el nuevo empleado
                $existe = BancoEmpleado::where('empleado_id', $validated['empleado_id'])
                                      ->where('num_cuenta', $validated['num_cuenta'])
                                      ->exists();

                if ($existe) {
                    throw new \Exception('El nuevo empleado ya tiene una cuenta con este número');
                }
            } else {
                // Validar que el número de cuenta no exista para otras cuentas del mismo empleado
                $existe = BancoEmpleado::where('empleado_id', $validated['empleado_id'])
                                      ->where('num_cuenta', $validated['num_cuenta'])
                                      ->where('id', '!=', $bancoEmpleado->id)
                                      ->exists();

                if ($existe) {
                    throw new \Exception('El empleado ya tiene otra cuenta con este número');
                }
            }

            // Si se marca como principal, desmarcar las demás cuentas del empleado
            if ($validated['principal']) {
                BancoEmpleado::where('empleado_id', $validated['empleado_id'])
                            ->where('id', '!=', $bancoEmpleado->id)
                            ->update(['principal' => false]);
            }

            $bancoEmpleado->update($validated);

            \DB::commit();

            return redirect()
                ->route('bancos-empleado.show', $bancoEmpleado)
                ->with('success', 'Cuenta bancaria actualizada exitosamente');

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar la cuenta bancaria: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BancoEmpleado $bancoEmpleado): RedirectResponse
    {
        try {
            // Validar si es cuenta principal
            if ($bancoEmpleado->principal) {
                $otrasCuentas = BancoEmpleado::where('empleado_id', $bancoEmpleado->empleado_id)
                                           ->where('id', '!=', $bancoEmpleado->id)
                                           ->count();

                if ($otrasCuentas > 0) {
                    return redirect()
                        ->back()
                        ->withErrors(['error' => 'No se puede eliminar la cuenta principal. Primero asigne otra cuenta como principal.']);
                } else {
                    return redirect()
                        ->back()
                        ->withErrors(['error' => 'No se puede eliminar la única cuenta del empleado.']);
                }
            }

            $bancoEmpleado->delete();

            return redirect()
                ->route('bancos-empleado.index')
                ->with('success', 'Cuenta bancaria eliminada exitosamente');

        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['error' => 'Error al eliminar la cuenta bancaria: ' . $e->getMessage()]);
        }
    }

    /**
     * Marcar cuenta como principal
     */
    public function marcarComoPrincipal(Request $request, BancoEmpleado $bancoEmpleado): RedirectResponse
    {
        try {
            \DB::beginTransaction();

            // Desmarcar otras cuentas del empleado
            BancoEmpleado::where('empleado_id', $bancoEmpleado->empleado_id)
                        ->where('id', '!=', $bancoEmpleado->id)
                        ->update(['principal' => false]);

            // Marcar esta como principal
            $bancoEmpleado->marcarComoPrincipal();

            \DB::commit();

            return redirect()
                ->route('bancos-empleado.show', $bancoEmpleado)
                ->with('success', 'Cuenta marcada como principal exitosamente');

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return redirect()
                ->back()
                ->withErrors(['error' => 'Error al marcar la cuenta como principal: ' . $e->getMessage()]);
        }
    }

    /**
     * API endpoint para buscar cuentas bancarias
     */
    public function search(Request $request): JsonResponse
    {
        $search = $request->get('q');
        
        if (empty($search) || strlen($search) < 3) {
            return response()->json(['data' => []]);
        }

        $cuentas = BancoEmpleado::where(function (Builder $q) use ($search) {
                $q->whereHas('empleado', function (Builder $subQ) use ($search) {
                    $subQ->where('primer_nombre', 'like', "%{$search}%")
                          ->orWhere('segundo_nombre', 'like', "%{$search}%")
                          ->orWhere('primer_apellido', 'like', "%{$search}%")
                          ->orWhere('segundo_apellido', 'like', "%{$search}%")
                          ->orWhere('num_doc', 'like', "%{$search}%");
                })
                ->orWhere('banco_codigo', 'like', "%{$search}%")
                ->orWhere('num_cuenta', 'like', "%{$search}%");
            })
            ->with(['empleado'])
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $cuentas->map(function ($cuenta) {
                return [
                    'id' => $cuenta->id,
                    'empleado_nombre' => $cuenta->empleado->nombre_completo,
                    'empleado_documento' => $cuenta->empleado->num_doc,
                    'banco_codigo' => $cuenta->banco_codigo,
                    'nombre_banco' => $cuenta->nombre_banco,
                    'tipo_cuenta' => $cuenta->tipo_cuenta,
                    'tipo_cuenta_texto' => $cuenta->tipo_cuenta_texto,
                    'num_cuenta' => $cuenta->num_cuenta,
                    'num_cuenta_enmascarado' => $cuenta->numero_cuenta_enmascarado,
                    'principal' => $cuenta->principal,
                    'descripcion_completa' => $cuenta->descripcion_completa,
                ];
            })
        ]);
    }

    /**
     * API endpoint para obtener cuentas por empleado
     */
    public function porEmpleado(Request $request, Empleado $empleado): JsonResponse
    {
        $cuentas = BancoEmpleado::where('empleado_id', $empleado->id)
            ->orderBy('principal', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $cuentas->map(function ($cuenta) {
                return [
                    'id' => $cuenta->id,
                    'banco_codigo' => $cuenta->banco_codigo,
                    'nombre_banco' => $cuenta->nombre_banco,
                    'tipo_cuenta' => $cuenta->tipo_cuenta,
                    'tipo_cuenta_texto' => $cuenta->tipo_cuenta_texto,
                    'num_cuenta' => $cuenta->num_cuenta,
                    'num_cuenta_enmascarado' => $cuenta->numero_cuenta_enmascarado,
                    'principal' => $cuenta->principal,
                    'descripcion_completa' => $cuenta->descripcion_completa,
                ];
            })
        ]);
    }

    /**
     * API endpoint para obtener cuenta principal de un empleado
     */
    public function cuentaPrincipal(Request $request, Empleado $empleado): JsonResponse
    {
        $cuentaPrincipal = BancoEmpleado::where('empleado_id', $empleado->id)
                                        ->where('principal', true)
                                        ->first();

        if (!$cuentaPrincipal) {
            return response()->json([
                'data' => null,
                'message' => 'El empleado no tiene cuenta principal'
            ]);
        }

        return response()->json([
            'data' => [
                'id' => $cuentaPrincipal->id,
                'banco_codigo' => $cuentaPrincipal->banco_codigo,
                'nombre_banco' => $cuentaPrincipal->nombre_banco,
                'tipo_cuenta' => $cuentaPrincipal->tipo_cuenta,
                'tipo_cuenta_texto' => $cuentaPrincipal->tipo_cuenta_texto,
                'num_cuenta' => $cuentaPrincipal->num_cuenta,
                'num_cuenta_enmascarado' => $cuentaPrincipal->numero_cuenta_enmascarado,
                'descripcion_completa' => $cuentaPrincipal->descripcion_completa,
            ]
        ]);
    }
}

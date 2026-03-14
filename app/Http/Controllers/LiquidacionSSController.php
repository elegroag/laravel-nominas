<?php

namespace App\Http\Controllers;

use App\Models\LiquidacionSS;
use App\Models\LiquidacionSSDetalle;
use App\Models\Empresa;
use App\Models\PeriodoNomina;
use App\Models\Contrato;
use App\Models\AfiliacionSS;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;
use DB;

class LiquidacionSSController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = LiquidacionSS::with([
            'empresa',
            'periodo'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->whereHas('empresa', function ($q) use ($search) {
                $q->where('razon_social', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        if ($request->filled('empresa_id')) {
            $query->where('empresa_id', $request->get('empresa_id'));
        }

        if ($request->filled('periodo_id')) {
            $query->where('periodo_id', $request->get('periodo_id'));
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereHas('periodo', function ($q) use ($request) {
                $q->whereDate('fecha_inicio', '>=', $request->get('fecha_inicio'));
            });
        }

        if ($request->filled('fecha_fin')) {
            $query->whereHas('periodo', function ($q) use ($request) {
                $q->whereDate('fecha_fin', '<=', $request->get('fecha_fin'));
            });
        }

        $liquidaciones = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('LiquidacionesSS/Index', [
            'liquidaciones' => $liquidaciones,
            'filters' => $request->only(['search', 'estado', 'empresa_id', 'periodo_id', 'fecha_inicio', 'fecha_fin']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $empresa = null;
        $periodo = null;
        
        if ($request->filled('empresa_id')) {
            $empresa = Empresa::find($request->get('empresa_id'));
        }
        
        if ($request->filled('periodo_id')) {
            $periodo = PeriodoNomina::find($request->get('periodo_id'));
        }

        return Inertia::render('LiquidacionesSS/Create', [
            'empresa' => $empresa,
            'periodo' => $periodo,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'empresa_id' => 'required|exists:empresa,id',
            'periodo_id' => 'required|exists:periodo_nomina,id',
        ]);

        // Verificar que no exista una liquidación SS para esta empresa y período
        $existente = LiquidacionSS::where('empresa_id', $validated['empresa_id'])
            ->where('periodo_id', $validated['periodo_id'])
            ->first();

        if ($existente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una liquidación de seguridad social para esta empresa y período'
            ], 422);
        }

        $validated['estado'] = 'BORRADOR';
        $validated['total_salud'] = 0;
        $validated['total_pension'] = 0;
        $validated['total_arl'] = 0;
        $validated['total_parafiscal'] = 0;

        $liquidacion = LiquidacionSS::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Liquidación de seguridad social creada exitosamente',
                'data' => $liquidacion->load(['empresa', 'periodo'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Liquidación de seguridad social creada exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(LiquidacionSS $liquidacionSS): Response
    {
        $liquidacionSS->load([
            'empresa',
            'periodo',
            'detalles' => function ($query) {
                $query->with(['contrato.empleado', 'contrato.cargo']);
            }
        ]);

        return Inertia::render('LiquidacionesSS/Show', [
            'liquidacion' => $liquidacionSS
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(LiquidacionSS $liquidacionSS): Response
    {
        if ($liquidacionSS->estado !== 'BORRADOR') {
            abort(403, 'Solo se pueden editar liquidaciones en estado BORRADOR');
        }

        $liquidacionSS->load(['empresa', 'periodo']);

        return Inertia::render('LiquidacionesSS/Edit', [
            'liquidacion' => $liquidacionSS
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LiquidacionSS $liquidacionSS): JsonResponse
    {
        if ($liquidacionSS->estado !== 'BORRADOR') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden editar liquidaciones en estado BORRADOR'
            ], 422);
        }

        $validated = $request->validate([
            'estado' => 'required|string|in:BORRADOR,CALCULADA,APROBADA',
        ]);

        $liquidacionSS->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Liquidación de seguridad social actualizada exitosamente',
                'data' => $liquidacionSS->load(['empresa', 'periodo'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Liquidación de seguridad social actualizada exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LiquidacionSS $liquidacionSS): JsonResponse
    {
        if ($liquidacionSS->estado !== 'BORRADOR') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden eliminar liquidaciones en estado BORRADOR'
            ], 422);
        }

        // Eliminar detalles primero
        $liquidacionSS->detalles()->delete();
        $liquidacionSS->delete();

        return response()->json([
            'success' => true,
            'message' => 'Liquidación de seguridad social eliminada exitosamente'
        ]);
    }

    /**
     * API: Calcular liquidación de seguridad social
     */
    public function apiCalcular(Request $request, LiquidacionSS $liquidacionSS): JsonResponse
    {
        if ($liquidacionSS->estado !== 'BORRADOR') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden calcular liquidaciones en estado BORRADOR'
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Eliminar detalles existentes
            $liquidacionSS->detalles()->delete();

            // Obtener contratos activos de la empresa en el período
            $contratos = Contrato::with(['empleado', 'afiliacionesSS.operadorSS'])
                ->where('empresa_id', $liquidacionSS->empresa_id)
                ->where('estado', 'ACTIVO')
                ->where('fecha_ingreso', '<=', $liquidacionSS->periodo->fecha_fin)
                ->where(function ($query) use ($liquidacionSS) {
                    $query->whereNull('fecha_retiro')
                          ->orWhere('fecha_retiro', '>=', $liquidacionSS->periodo->fecha_inicio);
                })
                ->get();

            $totalSalud = 0;
            $totalPension = 0;
            $totalARL = 0;
            $totalParafiscal = 0;
            $detalles = [];

            foreach ($contratos as $contrato) {
                // Calcular días cotizados en el período
                $inicioPeriodo = max($contrato->fecha_ingreso, $liquidacionSS->periodo->fecha_inicio);
                $finPeriodo = min($contrato->fecha_retiro ?? $liquidacionSS->periodo->fecha_fin, $liquidacionSS->periodo->fecha_fin);
                $diasCotizados = Carbon::parse($inicioPeriodo)->diffInDays($finPeriodo) + 1;

                if ($diasCotizados <= 0) continue;

                // Obtener IBC (Ingreso Base de Cotización)
                $ibc = $contrato->salario_base; // Simplificado, debería calcularse según reglas

                // Calcular aportes
                $aporteSaludEmp = round($ibc * 0.04 * $diasCotizados / 30, 2); // 4% empleado
                $aporteSaludEmp_ = round($ibc * 0.085 * $diasCotizados / 30, 2); // 8.5% empleador
                $aportePensionEmp = round($ibc * 0.04 * $diasCotizados / 30, 2); // 4% empleado
                $aportePensionEmp_ = round($ibc * 0.12 * $diasCotizados / 30, 2); // 12% empleador
                $aporteARL = round($ibc * 0.00522 * $diasCotizados / 30, 2); // 0.522% empleador (tasa promedio)

                // Calcular parafiscales (Caja, SENA, ICBF)
                $cajaCompensacion = round($ibc * 0.04 * $diasCotizados / 30, 2);
                $aporteSENA = round($ibc * 0.02 * $diasCotizados / 30, 2);
                $aporteICBF = round($ibc * 0.03 * $diasCotizados / 30, 2);
                $totalParafiscalEmpleado = $cajaCompensacion + $aporteSENA + $aporteICBF;

                // Crear detalle
                $detalle = LiquidacionSSDetalle::create([
                    'liquidacion_ss_id' => $liquidacionSS->id,
                    'contrato_id' => $contrato->id,
                    'ibc' => $ibc,
                    'aporte_salud_emp' => $aporteSaludEmp,
                    'aporte_salud_emp_' => $aporteSaludEmp_,
                    'aporte_pension_emp' => $aportePensionEmp,
                    'aporte_pension_emp_' => $aportePensionEmp_,
                    'aporte_arl' => $aporteARL,
                    'dias_cotizados' => $diasCotizados,
                ]);

                // Acumular totales
                $totalSalud += $aporteSaludEmp + $aporteSaludEmp_;
                $totalPension += $aportePensionEmp + $aportePensionEmp_;
                $totalARL += $aporteARL;
                $totalParafiscal += $totalParafiscalEmpleado;

                $detalles[] = $detalle;
            }

            // Actualizar liquidación
            $liquidacionSS->update([
                'estado' => 'CALCULADA',
                'total_salud' => $totalSalud,
                'total_pension' => $totalPension,
                'total_arl' => $totalARL,
                'total_parafiscal' => $totalParafiscal,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Liquidación de seguridad social calculada exitosamente',
                'data' => [
                    'liquidacion' => $liquidacionSS->load(['empresa', 'periodo']),
                    'totales' => [
                        'total_salud' => $totalSalud,
                        'total_pension' => $totalPension,
                        'total_arl' => $totalARL,
                        'total_parafiscal' => $totalParafiscal,
                        'total_general' => $totalSalud + $totalPension + $totalARL + $totalParafiscal,
                    ],
                    'detalles_count' => count($detalles),
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al calcular liquidación: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Generar archivo PILA
     */
    public function apiGenerarPILA(Request $request, LiquidacionSS $liquidacionSS): JsonResponse
    {
        if ($liquidacionSS->estado !== 'CALCULADA') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden generar archivos PILA para liquidaciones en estado CALCULADA'
            ], 422);
        }

        $contenidoPILA = $this->generarContenidoPILA($liquidacionSS);
        
        // Guardar el archivo PILA
        $nombreArchivo = 'PILA_' . $liquidacionSS->empresa_id . '_' . $liquidacionSS->periodo_id . '_' . date('YmdHis') . '.txt';
        $rutaArchivo = storage_path('app/archivos/pila/' . $nombreArchivo);
        
        // Asegurar que el directorio exista
        if (!is_dir(dirname($rutaArchivo))) {
            mkdir(dirname($rutaArchivo), 0755, true);
        }
        
        file_put_contents($rutaArchivo, $contenidoPILA);

        // Actualizar la liquidación
        $liquidacionSS->update([
            'archivo_pila' => $nombreArchivo,
            'estado' => 'APROBADA'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Archivo PILA generado exitosamente',
            'data' => [
                'archivo' => $nombreArchivo,
                'ruta' => $rutaArchivo,
                'contenido' => $contenidoPILA
            ]
        ]);
    }

    /**
     * API: Obtener estadísticas de liquidaciones SS
     */
    public function apiStats(): JsonResponse
    {
        $total = LiquidacionSS::count();
        $borrador = LiquidacionSS::where('estado', 'BORRADOR')->count();
        $calculadas = LiquidacionSS::where('estado', 'CALCULADA')->count();
        $aprobadas = LiquidacionSS::where('estado', 'APROBADA')->count();

        $totales = LiquidacionSS::selectRaw('
            SUM(total_salud) as total_salud,
            SUM(total_pension) as total_pension,
            SUM(total_arl) as total_arl,
            SUM(total_parafiscal) as total_parafiscal
        ')->first();

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'borrador' => $borrador,
                'calculadas' => $calculadas,
                'aprobadas' => $aprobadas,
                'totales' => [
                    'total_salud' => $totales->total_salud ?? 0,
                    'total_pension' => $totales->total_pension ?? 0,
                    'total_arl' => $totales->total_arl ?? 0,
                    'total_parafiscal' => $totales->total_parafiscal ?? 0,
                    'total_general' => ($totales->total_salud ?? 0) + ($totales->total_pension ?? 0) + ($totales->total_arl ?? 0) + ($totales->total_parafiscal ?? 0),
                ]
            ]
        ]);
    }

    /**
     * API: Descargar archivo PILA
     */
    public function apiDescargarPILA(LiquidacionSS $liquidacionSS): JsonResponse
    {
        if (!$liquidacionSS->archivo_pila) {
            return response()->json([
                'success' => false,
                'message' => 'No hay archivo PILA disponible para esta liquidación'
            ], 404);
        }

        $rutaArchivo = storage_path('app/archivos/pila/' . $liquidacionSS->archivo_pila);
        
        if (!file_exists($rutaArchivo)) {
            return response()->json([
                'success' => false,
                'message' => 'El archivo PILA no existe'
            ], 404);
        }

        $contenido = file_get_contents($rutaArchivo);

        return response()->json([
            'success' => true,
            'data' => [
                'nombre_archivo' => $liquidacionSS->archivo_pila,
                'contenido' => $contenido,
                'tamano' => filesize($rutaArchivo),
                'fecha_generacion' => date('Y-m-d H:i:s', filemtime($rutaArchivo))
            ]
        ]);
    }

    /**
     * Generar contenido del archivo PILA
     */
    private function generarContenidoPILA(LiquidacionSS $liquidacionSS): string
    {
        $contenido = '';
        $fechaProceso = Carbon::now()->format('Ymd');
        $secuencial = 1;

        // Header del archivo PILA
        $contenido .= sprintf('1%09d%08d%010d%s%s%s',
            $secuencial++,
            $liquidacionSS->id,
            $liquidacionSS->empresa->nit ?? '900000000',
            str_pad(substr($liquidacionSS->empresa->razon_social ?? '', 0, 30), 30),
            $fechaProceso,
            "\n"
        );

        // Detalle de liquidaciones
        foreach ($liquidacionSS->detalles as $detalle) {
            $contenido .= sprintf('6%09d%016d%016d%s%s%s',
                $secuencial++,
                $detalle->ibc * 100, // Convertir a centavos
                $detalle->dias_cotizados,
                str_pad($detalle->contrato->empleado->num_doc ?? '', 20),
                str_pad(substr($detalle->contrato->empleado->primer_nombre ?? '', 0, 15), 15),
                "\n"
            );
        }

        // Trailer del archivo
        $contenido .= sprintf('9%09d%09d%s',
            $secuencial - 1,
            $liquidacionSS->detalles->count(),
            "\n"
        );

        return $contenido;
    }
}

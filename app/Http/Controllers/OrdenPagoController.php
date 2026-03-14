<?php

namespace App\Http\Controllers;

use App\Models\OrdenPago;
use App\Models\Liquidacion;
use App\Models\PagoEmpleado;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class OrdenPagoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = OrdenPago::with([
            'liquidacion.empresa',
            'liquidacion.periodo',
            'pagosEmpleado' => function ($query) {
                $query->with(['liquidacionEmpleado.contrato.empleado', 'bancoEmpleado']);
            }
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->whereHas('liquidacion', function ($q) use ($search) {
                $q->where('id', 'ilike', "%{$search}%")
                  ->orWhereHas('empresa', function ($subQ) use ($search) {
                      $subQ->where('razon_social', 'ilike', "%{$search}%");
                  });
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        if ($request->filled('empresa_id')) {
            $query->whereHas('liquidacion', function ($q) use ($request) {
                $q->where('empresa_id', $request->get('empresa_id'));
            });
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha_pago', '>=', $request->get('fecha_inicio'));
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha_pago', '<=', $request->get('fecha_fin'));
        }

        if ($request->filled('liquidacion_id')) {
            $query->where('liquidacion_id', $request->get('liquidacion_id'));
        }

        $ordenes = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('OrdenesPago/Index', [
            'ordenes' => $ordenes,
            'filters' => $request->only(['search', 'estado', 'empresa_id', 'fecha_inicio', 'fecha_fin', 'liquidacion_id']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $liquidacion = null;
        if ($request->filled('liquidacion_id')) {
            $liquidacion = Liquidacion::with(['empresa', 'periodo', 'liquidacionesEmpleado'])
                ->find($request->get('liquidacion_id'));
        }

        return Inertia::render('OrdenesPago/Create', [
            'liquidacion' => $liquidacion,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'liquidacion_id' => 'required|exists:liquidacion,id',
            'fecha_pago' => 'required|date|after_or_equal:today',
        ]);

        // Verificar que la liquidación no tenga ya una orden de pago
        $ordenExistente = OrdenPago::where('liquidacion_id', $validated['liquidacion_id'])->first();
        if ($ordenExistente) {
            return response()->json([
                'success' => false,
                'message' => 'Esta liquidación ya tiene una orden de pago asociada'
            ], 422);
        }

        // Verificar que la liquidación esté en estado APROBADO
        $liquidacion = Liquidacion::find($validated['liquidacion_id']);
        if ($liquidacion->estado !== 'APROBADO') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden generar órdenes de pago para liquidaciones aprobadas'
            ], 422);
        }

        // Calcular total de la orden de pago
        $total = $liquidacion->total_neto;

        $validated['total'] = $total;
        $validated['estado'] = 'GENERADA';

        $ordenPago = OrdenPago::create($validated);

        // Generar pagos individuales para cada empleado
        $this->generarPagosEmpleado($ordenPago, $liquidacion);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Orden de pago generada exitosamente',
                'data' => $ordenPago->load(['liquidacion.empresa', 'liquidacion.periodo', 'pagosEmpleado'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Orden de pago generada exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(OrdenPago $ordenPago): Response
    {
        $ordenPago->load([
            'liquidacion.empresa',
            'liquidacion.periodo',
            'pagosEmpleado' => function ($query) {
                $query->with(['liquidacionEmpleado.contrato.empleado', 'bancoEmpleado']);
            }
        ]);

        return Inertia::render('OrdenesPago/Show', [
            'orden' => $ordenPago
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(OrdenPago $ordenPago): Response
    {
        if ($ordenPago->estado !== 'GENERADA') {
            abort(403, 'Solo se pueden editar órdenes de pago en estado GENERADA');
        }

        $ordenPago->load(['liquidacion.empresa', 'liquidacion.periodo']);

        return Inertia::render('OrdenesPago/Edit', [
            'orden' => $ordenPago
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, OrdenPago $ordenPago): JsonResponse
    {
        if ($ordenPago->estado !== 'GENERADA') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden editar órdenes de pago en estado GENERADA'
            ], 422);
        }

        $validated = $request->validate([
            'fecha_pago' => 'required|date|after_or_equal:today',
        ]);

        $ordenPago->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Orden de pago actualizada exitosamente',
                'data' => $ordenPago->load(['liquidacion.empresa', 'liquidacion.periodo'])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Orden de pago actualizada exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(OrdenPago $ordenPago): JsonResponse
    {
        if ($ordenPago->estado !== 'GENERADA') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden eliminar órdenes de pago en estado GENERADA'
            ], 422);
        }

        // Eliminar pagos asociados
        $ordenPago->pagosEmpleado()->delete();
        
        $ordenPago->delete();

        return response()->json([
            'success' => true,
            'message' => 'Orden de pago eliminada exitosamente'
        ]);
    }

    /**
     * API: Generar archivo ACH
     */
    public function apiGenerarACH(Request $request, OrdenPago $ordenPago): JsonResponse
    {
        if ($ordenPago->estado !== 'GENERADA') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden generar archivos ACH para órdenes en estado GENERADA'
            ], 422);
        }

        $contenidoACH = $this->generarContenidoACH($ordenPago);
        
        // Guardar el archivo ACH
        $nombreArchivo = 'ACH_' . $ordenPago->id . '_' . date('YmdHis') . '.txt';
        $rutaArchivo = storage_path('app/archivos/ach/' . $nombreArchivo);
        
        // Asegurar que el directorio exista
        if (!is_dir(dirname($rutaArchivo))) {
            mkdir(dirname($rutaArchivo), 0755, true);
        }
        
        file_put_contents($rutaArchivo, $contenidoACH);

        // Actualizar la orden de pago
        $ordenPago->update([
            'archivo_ach' => $nombreArchivo,
            'estado' => 'PROCESADA'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Archivo ACH generado exitosamente',
            'data' => [
                'archivo' => $nombreArchivo,
                'ruta' => $rutaArchivo,
                'contenido' => $contenidoACH
            ]
        ]);
    }

    /**
     * API: Obtener estadísticas de órdenes de pago
     */
    public function apiStats(): JsonResponse
    {
        $total = OrdenPago::count();
        $generadas = OrdenPago::where('estado', 'GENERADA')->count();
        $procesadas = OrdenPago::where('estado', 'PROCESADA')->count();
        $pagadas = OrdenPago::where('estado', 'PAGADA')->count();

        $totalProcesado = OrdenPago::whereIn('estado', ['PROCESADA', 'PAGADA'])->sum('total');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'generadas' => $generadas,
                'procesadas' => $procesadas,
                'pagadas' => $pagadas,
                'total_procesado' => $totalProcesado,
                'promedio_pago' => ($procesadas + $pagadas) > 0 ? round($totalProcesado / ($procesadas + $pagadas), 2) : 0,
            ]
        ]);
    }

    /**
     * API: Descargar archivo ACH
     */
    public function apiDescargarACH(OrdenPago $ordenPago): JsonResponse
    {
        if (!$ordenPago->archivo_ach) {
            return response()->json([
                'success' => false,
                'message' => 'No hay archivo ACH disponible para esta orden'
            ], 404);
        }

        $rutaArchivo = storage_path('app/archivos/ach/' . $ordenPago->archivo_ach);
        
        if (!file_exists($rutaArchivo)) {
            return response()->json([
                'success' => false,
                'message' => 'El archivo ACH no existe'
            ], 404);
        }

        $contenido = file_get_contents($rutaArchivo);

        return response()->json([
            'success' => true,
            'data' => [
                'nombre_archivo' => $ordenPago->archivo_ach,
                'contenido' => $contenido,
                'tamano' => filesize($rutaArchivo),
                'fecha_generacion' => date('Y-m-d H:i:s', filemtime($rutaArchivo))
            ]
        ]);
    }

    /**
     * Generar pagos individuales para una orden de pago
     */
    private function generarPagosEmpleado(OrdenPago $ordenPago, Liquidacion $liquidacion): void
    {
        $liquidacionesEmpleado = $liquidacion->liquidacionesEmpleado()
            ->with(['contrato.empleado', 'contrato.bancoEmpleado'])
            ->get();

        foreach ($liquidacionesEmpleado as $liquidacionEmpleado) {
            // Buscar banco del empleado
            $bancoEmpleado = $liquidacionEmpleado->contrato->bancoEmpleado()
                ->where('principal', true)
                ->first();

            if (!$bancoEmpleado) {
                continue; // Omitir si no tiene banco principal
            }

            PagoEmpleado::create([
                'orden_pago_id' => $ordenPago->id,
                'liquidacion_empleado_id' => $liquidacionEmpleado->id,
                'banco_empleado_id' => $bancoEmpleado->id,
                'valor' => $liquidacionEmpleado->neto_pagar,
                'estado' => 'PENDIENTE',
            ]);
        }
    }

    /**
     * Generar contenido del archivo ACH
     */
    private function generarContenidoACH(OrdenPago $ordenPago): string
    {
        $contenido = '';
        $fechaProceso = Carbon::now()->format('Ymd');
        $secuencial = 1;

        // Header del archivo
        $contenido .= sprintf('1%09d%08d%010d%s%s%s',
            $secuencial++,
            $ordenPago->id,
            $ordenPago->liquidacion->empresa->id ?? 1,
            str_pad(substr($ordenPago->liquidacion->empresa->razon_social ?? '', 0, 30), 30),
            $fechaProceso,
            "\n"
        );

        // Detalle de pagos
        foreach ($ordenPago->pagosEmpleado as $pago) {
            $contenido .= sprintf('6%09d%016d%016d%s%s%s',
                $secuencial++,
                $pago->valor * 100, // Convertir a centavos
                0, // Valor de comisiones (si aplica)
                str_pad($pago->bancoEmpleado->numero_cuenta ?? '', 20),
                str_pad(substr($pago->liquidacionEmpleado->contrato->empleado->primer_nombre ?? '', 0, 15), 15),
                "\n"
            );
        }

        // Trailer del archivo
        $contenido .= sprintf('9%09d%09d%s',
            $secuencial - 1,
            $ordenPago->pagosEmpleado->count(),
            "\n"
        );

        return $contenido;
    }
}

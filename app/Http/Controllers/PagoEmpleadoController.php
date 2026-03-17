<?php

namespace App\Http\Controllers;

use App\Models\PagoEmpleado;
use App\Models\OrdenPago;
use App\Models\BancoEmpleado;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class PagoEmpleadoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = PagoEmpleado::with([
            'ordenPago.liquidacion.empresa',
            'ordenPago.liquidacion.periodo',
            'liquidacionEmpleado.contrato.empleado',
            'bancoEmpleado.banco'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('liquidacionEmpleado.contrato.empleado', function ($q) use ($search) {
                $q->where('primer_nombre', 'ilike', "%{$search}%")
                  ->orWhere('primer_apellido', 'ilike', "%{$search}%")
                  ->orWhere('num_doc', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('orden_pago_id')) {
            $query->where('orden_pago_id', $request->input('orden_pago_id'));
        }

        if ($request->filled('empresa_id')) {
            $query->whereHas('ordenPago.liquidacion', function ($q) use ($request) {
                $q->where('empresa_id', $request->input('empresa_id'));
            });
        }

        if ($request->filled('banco_id')) {
            $query->whereHas('bancoEmpleado', function ($q) use ($request) {
                $q->where('banco_id', $request->input('banco_id'));
            });
        }

        $pagos = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('PagosEmpleado/Index', [
            'pagos' => $pagos,
            'filters' => $request->only(['search', 'estado', 'orden_pago_id', 'empresa_id', 'banco_id']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        $ordenPago = null;
        if ($request->filled('orden_pago_id')) {
            $ordenPago = OrdenPago::with(['liquidacion.empresa', 'liquidacion.periodo'])
                ->find($request->input('orden_pago_id'));
        }

        return Inertia::render('PagosEmpleado/Create', [
            'ordenPago' => $ordenPago,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'orden_pago_id' => 'required|exists:orden_pago,id',
            'liquidacion_empleado_id' => 'required|exists:liquidacion_empleado,id',
            'banco_empleado_id' => 'required|exists:banco_empleado,id',
            'valor' => 'required|numeric|min:0',
        ]);

        // Verificar que la orden de pago esté en estado GENERADA o PROCESADA
        $ordenPago = OrdenPago::find($validated['orden_pago_id']);
        if (!in_array($ordenPago->estado, ['GENERADA', 'PROCESADA'])) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden crear pagos para órdenes en estado GENERADA o PROCESADA'
            ], 422);
        }

        // Verificar que no exista un pago para el mismo empleado y orden
        $pagoExistente = PagoEmpleado::where('orden_pago_id', $validated['orden_pago_id'])
            ->where('liquidacion_empleado_id', $validated['liquidacion_empleado_id'])
            ->first();

        if ($pagoExistente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un pago para este empleado en esta orden'
            ], 422);
        }

        $validated['estado'] = 'PENDIENTE';

        $pago = PagoEmpleado::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pago creado exitosamente',
                'data' => $pago->load([
                    'ordenPago.liquidacion.empresa',
                    'liquidacionEmpleado.contrato.empleado',
                    'bancoEmpleado.banco'
                ])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pago creado exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(PagoEmpleado $pagoEmpleado): Response
    {
        $pagoEmpleado->load([
            'ordenPago.liquidacion.empresa',
            'ordenPago.liquidacion.periodo',
            'liquidacionEmpleado.contrato.empleado',
            'liquidacionEmpleado.contrato.cargo',
            'bancoEmpleado.banco'
        ]);

        return Inertia::render('PagosEmpleado/Show', [
            'pago' => $pagoEmpleado
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PagoEmpleado $pagoEmpleado): Response
    {
        if ($pagoEmpleado->estado !== 'PENDIENTE') {
            abort(403, 'Solo se pueden editar pagos en estado PENDIENTE');
        }

        $pagoEmpleado->load([
            'ordenPago.liquidacion',
            'liquidacionEmpleado.contrato.empleado'
        ]);

        return Inertia::render('PagosEmpleado/Edit', [
            'pago' => $pagoEmpleado
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PagoEmpleado $pagoEmpleado): JsonResponse
    {
        if ($pagoEmpleado->estado !== 'PENDIENTE') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden editar pagos en estado PENDIENTE'
            ], 422);
        }

        $validated = $request->validate([
            'banco_empleado_id' => 'required|exists:banco_empleado,id',
            'valor' => 'required|numeric|min:0',
        ]);

        $pagoEmpleado->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pago actualizado exitosamente',
                'data' => $pagoEmpleado->load([
                    'ordenPago.liquidacion.empresa',
                    'liquidacionEmpleado.contrato.empleado',
                    'bancoEmpleado.banco'
                ])
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pago actualizado exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PagoEmpleado $pagoEmpleado): JsonResponse
    {
        if ($pagoEmpleado->estado !== 'PENDIENTE') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden eliminar pagos en estado PENDIENTE'
            ], 422);
        }

        $pagoEmpleado->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pago eliminado exitosamente'
        ]);
    }

    /**
     * API: Obtener pagos por orden de pago
     */
    public function apiByOrden(Request $request, $ordenPagoId): JsonResponse
    {
        $pagos = PagoEmpleado::with([
            'liquidacionEmpleado.contrato.empleado',
            'bancoEmpleado.banco'
        ])
            ->where('orden_pago_id', $ordenPagoId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pagos
        ]);
    }

    /**
     * API: Procesar pago (marcar como procesado)
     */
    public function apiProcesar(Request $request, PagoEmpleado $pagoEmpleado): JsonResponse
    {
        if ($pagoEmpleado->estado !== 'PENDIENTE') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden procesar pagos en estado PENDIENTE'
            ], 422);
        }

        $validated = $request->validate([
            'ref_transaccion' => 'nullable|string|max:100',
        ]);

        $pagoEmpleado->update([
            'estado' => 'PROCESADO',
            'ref_transaccion' => $validated['ref_transaccion'] ?? null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pago procesado exitosamente',
            'data' => $pagoEmpleado
        ]);
    }

    /**
     * API: Confirmar pago (marcar como pagado)
     */
    public function apiConfirmar(Request $request, PagoEmpleado $pagoEmpleado): JsonResponse
    {
        if ($pagoEmpleado->estado !== 'PROCESADO') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden confirmar pagos en estado PROCESADO'
            ], 422);
        }

        $validated = $request->validate([
            'ref_transaccion' => 'required|string|max:100',
        ]);

        $pagoEmpleado->update([
            'estado' => 'PAGADO',
            'ref_transaccion' => $validated['ref_transaccion']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pago confirmado exitosamente',
            'data' => $pagoEmpleado
        ]);
    }

    /**
     * API: Rechazar pago
     */
    public function apiRechazar(Request $request, PagoEmpleado $pagoEmpleado): JsonResponse
    {
        if (!in_array($pagoEmpleado->estado, ['PENDIENTE', 'PROCESADO'])) {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden rechazar pagos en estado PENDIENTE o PROCESADO'
            ], 422);
        }

        $validated = $request->validate([
            'motivo_rechazo' => 'required|string|max:500',
        ]);

        $pagoEmpleado->update([
            'estado' => 'RECHAZADO',
            'ref_transaccion' => 'RECHAZADO: ' . $validated['motivo_rechazo']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pago rechazado exitosamente',
            'data' => $pagoEmpleado
        ]);
    }

    /**
     * API: Obtener estadísticas de pagos
     */
    public function apiStats(): JsonResponse
    {
        $total = PagoEmpleado::count();
        $pendientes = PagoEmpleado::where('estado', 'PENDIENTE')->count();
        $procesados = PagoEmpleado::where('estado', 'PROCESADO')->count();
        $pagados = PagoEmpleado::where('estado', 'PAGADO')->count();
        $rechazados = PagoEmpleado::where('estado', 'RECHAZADO')->count();

        $totalPagado = PagoEmpleado::where('estado', 'PAGADO')->sum('valor');
        $totalPendiente = PagoEmpleado::where('estado', 'PENDIENTE')->sum('valor');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'pendientes' => $pendientes,
                'procesados' => $procesados,
                'pagados' => $pagados,
                'rechazados' => $rechazados,
                'total_pagado' => $totalPagado,
                'total_pendiente' => $totalPendiente,
                'promedio_pago' => $pagados > 0 ? round($totalPagado / $pagados, 2) : 0,
                'tasa_exito' => ($pendientes + $procesados + $pagados + $rechazados) > 0
                    ? round(($pagados / ($pendientes + $procesados + $pagados + $rechazados)) * 100, 2)
                    : 0,
            ]
        ]);
    }

    /**
     * API: Procesar pagos masivos
     */
    public function apiProcesarMasivo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pago_ids' => 'required|array',
            'pago_ids.*' => 'exists:pago_empleado,id',
            'ref_transaccion' => 'nullable|string|max:100',
        ]);

        $pagos = PagoEmpleado::whereIn('id', $validated['pago_ids'])
            ->where('estado', 'PENDIENTE')
            ->get();

        $procesados = 0;
        foreach ($pagos as $pago) {
            $pago->update([
                'estado' => 'PROCESADO',
                'ref_transaccion' => $validated['ref_transaccion'] ?? null
            ]);
            $procesados++;
        }

        return response()->json([
            'success' => true,
            'message' => "Se procesaron {$procesados} pagos exitosamente",
            'data' => [
                'procesados' => $procesados,
                'total_solicitados' => count($validated['pago_ids'])
            ]
        ]);
    }

    /**
     * API: Confirmar pagos masivos
     */
    public function apiConfirmarMasivo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pago_ids' => 'required|array',
            'pago_ids.*' => 'exists:pago_empleado,id',
            'ref_transaccion' => 'required|string|max:100',
        ]);

        $pagos = PagoEmpleado::whereIn('id', $validated['pago_ids'])
            ->where('estado', 'PROCESADO')
            ->get();

        $confirmados = 0;
        foreach ($pagos as $pago) {
            $pago->update([
                'estado' => 'PAGADO',
                'ref_transaccion' => $validated['ref_transaccion']
            ]);
            $confirmados++;
        }

        return response()->json([
            'success' => true,
            'message' => "Se confirmaron {$confirmados} pagos exitosamente",
            'data' => [
                'confirmados' => $confirmados,
                'total_solicitados' => count($validated['pago_ids'])
            ]
        ]);
    }
}

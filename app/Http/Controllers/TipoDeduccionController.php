<?php

namespace App\Http\Controllers;

use App\Models\TipoDeduccion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class TipoDeduccionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = TipoDeduccion::query();

        // Filtros
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'ilike', "%{$search}%")
                  ->orWhere('nombre', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('es_ley')) {
            $query->where('es_ley', $request->boolean('es_ley'));
        }

        $tiposDeduccion = $query->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('TiposDeduccion/Index', [
            'tiposDeduccion' => $tiposDeduccion,
            'filters' => $request->only(['search', 'es_ley']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('TiposDeduccion/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'codigo' => 'required|string|max:30|unique:tipo_deduccion,codigo',
            'nombre' => 'required|string|max:150',
            'es_ley' => 'required|boolean',
            'tope_pct' => 'nullable|numeric|min:0|max:100',
        ]);

        $tipoDeduccion = TipoDeduccion::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tipo de deducción creado exitosamente',
                'data' => $tipoDeduccion
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tipo de deducción creado exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(TipoDeduccion $tipoDeduccion): Response
    {
        $tipoDeduccion->load('deduccionesEmpleado');

        return Inertia::render('TiposDeduccion/Show', [
            'tipoDeduccion' => $tipoDeduccion
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TipoDeduccion $tipoDeduccion): Response
    {
        return Inertia::render('TiposDeduccion/Edit', [
            'tipoDeduccion' => $tipoDeduccion
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TipoDeduccion $tipoDeduccion): JsonResponse
    {
        $validated = $request->validate([
            'codigo' => 'required|string|max:30|unique:tipo_deduccion,codigo,' . $tipoDeduccion->id,
            'nombre' => 'required|string|max:150',
            'es_ley' => 'required|boolean',
            'tope_pct' => 'nullable|numeric|min:0|max:100',
        ]);

        $tipoDeduccion->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tipo de deducción actualizado exitosamente',
                'data' => $tipoDeduccion
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tipo de deducción actualizado exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TipoDeduccion $tipoDeduccion): JsonResponse
    {
        // Verificar si tiene deducciones asociadas
        if ($tipoDeduccion->deduccionesEmpleado()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar el tipo de deducción porque tiene deducciones asociadas'
            ], 422);
        }

        $tipoDeduccion->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tipo de deducción eliminado exitosamente'
        ]);
    }

    /**
     * API: Obtener lista de tipos de deducción para select
     */
    public function apiList(Request $request): JsonResponse
    {
        $query = TipoDeduccion::query();

        if ($request->filled('es_ley')) {
            $query->where('es_ley', $request->boolean('es_ley'));
        }

        $tiposDeduccion = $query->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'es_ley', 'tope_pct']);

        return response()->json([
            'success' => true,
            'data' => $tiposDeduccion
        ]);
    }

    /**
     * API: Obtener detalles de un tipo de deducción
     */
    public function apiShow(TipoDeduccion $tipoDeduccion): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $tipoDeduccion
        ]);
    }

    /**
     * API: Obtener estadísticas de tipos de deducción
     */
    public function apiStats(): JsonResponse
    {
        $total = TipoDeduccion::count();
        $deLey = TipoDeduccion::where('es_ley', true)->count();
        $voluntarias = TipoDeduccion::where('es_ley', false)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'de_ley' => $deLey,
                'voluntarias' => $voluntarias,
                'porcentaje_ley' => $total > 0 ? round(($deLey / $total) * 100, 2) : 0,
                'porcentaje_voluntarias' => $total > 0 ? round(($voluntarias / $total) * 100, 2) : 0,
            ]
        ]);
    }
}

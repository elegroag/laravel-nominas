<?php

namespace App\Http\Controllers;

use App\Models\OperadorSS;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class OperadorSSController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = OperadorSS::query();

        // Filtros
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'ilike', "%{$search}%")
                  ->orWhere('nombre', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->get('tipo'));
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        $operadores = $query->orderBy('tipo')
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('OperadoresSS/Index', [
            'operadores' => $operadores,
            'filters' => $request->only(['search', 'tipo', 'activo']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('OperadoresSS/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipo' => 'required|string|in:EPS,AFP,ARL,CCF,OTRO',
            'codigo' => 'required|string|max:10|unique:operador_ss,codigo',
            'nombre' => 'required|string|max:200',
            'activo' => 'required|boolean',
        ]);

        $operador = OperadorSS::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Operador de seguridad social creado exitosamente',
                'data' => $operador
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operador de seguridad social creado exitosamente'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(OperadorSS $operadorSS): Response
    {
        $operadorSS->load('afiliaciones');

        return Inertia::render('OperadoresSS/Show', [
            'operador' => $operadorSS
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(OperadorSS $operadorSS): Response
    {
        return Inertia::render('OperadoresSS/Edit', [
            'operador' => $operadorSS
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, OperadorSS $operadorSS): JsonResponse
    {
        $validated = $request->validate([
            'tipo' => 'required|string|in:EPS,AFP,ARL,CCF,OTRO',
            'codigo' => 'required|string|max:10|unique:operador_ss,codigo,' . $operadorSS->id,
            'nombre' => 'required|string|max:200',
            'activo' => 'required|boolean',
        ]);

        $operadorSS->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Operador de seguridad social actualizado exitosamente',
                'data' => $operadorSS
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Operador de seguridad social actualizado exitosamente'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(OperadorSS $operadorSS): JsonResponse
    {
        // Verificar si tiene afiliaciones activas
        if ($operadorSS->afiliaciones()->whereNull('fecha_fin')->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar el operador porque tiene afiliaciones activas'
            ], 422);
        }

        $operadorSS->delete();

        return response()->json([
            'success' => true,
            'message' => 'Operador de seguridad social eliminado exitosamente'
        ]);
    }

    /**
     * API: Obtener lista de operadores por tipo
     */
    public function apiByTipo(Request $request, $tipo): JsonResponse
    {
        $operadores = OperadorSS::where('tipo', $tipo)
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre']);

        return response()->json([
            'success' => true,
            'data' => $operadores
        ]);
    }

    /**
     * API: Obtener todos los operadores activos
     */
    public function apiActivos(Request $request): JsonResponse
    {
        $query = OperadorSS::where('activo', true);

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->get('tipo'));
        }

        $operadores = $query->orderBy('tipo')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'tipo']);

        return response()->json([
            'success' => true,
            'data' => $operadores
        ]);
    }

    /**
     * API: Obtener estadísticas de operadores
     */
    public function apiStats(): JsonResponse
    {
        $total = OperadorSS::count();
        $activos = OperadorSS::where('activo', true)->count();
        $inactivos = OperadorSS::where('activo', false)->count();

        $eps = OperadorSS::where('tipo', 'EPS')->count();
        $afp = OperadorSS::where('tipo', 'AFP')->count();
        $arl = OperadorSS::where('tipo', 'ARL')->count();
        $ccf = OperadorSS::where('tipo', 'CCF')->count();
        $otros = OperadorSS::where('tipo', 'OTRO')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'activos' => $activos,
                'inactivos' => $inactivos,
                'por_tipo' => [
                    'EPS' => $eps,
                    'AFP' => $afp,
                    'ARL' => $arl,
                    'CCF' => $ccf,
                    'OTRO' => $otros,
                ],
                'porcentaje_activos' => $total > 0 ? round(($activos / $total) * 100, 2) : 0,
            ]
        ]);
    }

    /**
     * API: Activar/Desactivar operador
     */
    public function apiToggleStatus(Request $request, OperadorSS $operadorSS): JsonResponse
    {
        $nuevoEstado = !$operadorSS->activo;
        
        // Si se intenta desactivar, verificar afiliaciones activas
        if (!$nuevoEstado && $operadorSS->afiliaciones()->whereNull('fecha_fin')->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede desactivar el operador porque tiene afiliaciones activas'
            ], 422);
        }

        $operadorSS->update(['activo' => $nuevoEstado]);

        return response()->json([
            'success' => true,
            'message' => $nuevoEstado ? 'Operador activado exitosamente' : 'Operador desactivado exitosamente',
            'data' => $operadorSS
        ]);
    }

    /**
     * API: Importar operadores desde archivo CSV
     */
    public function apiImportar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'archivo' => 'required|file|mimes:csv,txt|max:1024', // Max 1MB
        ]);

        $archivo = $request->file('archivo');
        $contenido = file_get_contents($archivo->getPathname());
        $lineas = explode("\n", $contenido);

        $importados = 0;
        $errores = [];

        // Omitir primera línea (encabezado)
        for ($i = 1; $i < count($lineas); $i++) {
            $linea = trim($lineas[$i]);
            if (empty($linea)) continue;

            $datos = str_getcsv($linea);
            
            if (count($datos) < 3) {
                $errores[] = "Línea " . ($i + 1) . ": Formato incorrecto (se requieren tipo, código, nombre)";
                continue;
            }

            try {
                OperadorSS::create([
                    'tipo' => strtoupper(trim($datos[0])),
                    'codigo' => trim($datos[1]),
                    'nombre' => trim($datos[2]),
                    'activo' => true,
                ]);
                $importados++;
            } catch (\Exception $e) {
                $errores[] = "Línea " . ($i + 1) . ": " . $e->getMessage();
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Se importaron {$importados} operadores exitosamente",
            'data' => [
                'importados' => $importados,
                'errores' => $errores,
                'total_lineas' => count($lineas) - 1
            ]
        ]);
    }

    /**
     * API: Exportar operadores a CSV
     */
    public function apiExportar(Request $request): JsonResponse
    {
        $query = OperadorSS::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->get('tipo'));
        }

        $operadores = $query->orderBy('tipo')->orderBy('nombre')->get();

        $csv = "tipo,codigo,nombre,activo\n";
        
        foreach ($operadores as $operador) {
            $csv .= sprintf("%s,%s,%s,%s\n",
                $operador->tipo,
                $operador->codigo,
                $operador->nombre,
                $operador->activo ? 'true' : 'false'
            );
        }

        $nombreArchivo = 'operadores_ss_' . date('YmdHis') . '.csv';
        $rutaArchivo = storage_path('app/exports/' . $nombreArchivo);
        
        // Asegurar que el directorio exista
        if (!is_dir(dirname($rutaArchivo))) {
            mkdir(dirname($rutaArchivo), 0755, true);
        }
        
        file_put_contents($rutaArchivo, $csv);

        return response()->json([
            'success' => true,
            'message' => 'Operadores exportados exitosamente',
            'data' => [
                'archivo' => $nombreArchivo,
                'ruta' => $rutaArchivo,
                'contenido' => $csv,
                'total_registros' => $operadores->count()
            ]
        ]);
    }
}

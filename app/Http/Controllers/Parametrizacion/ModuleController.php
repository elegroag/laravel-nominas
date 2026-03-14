<?php

namespace App\Http\Controllers\Parametrizacion;

use App\Http\Controllers\Controller;
use App\Models\Modulo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ModuleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Modulo::withCount(['menuItems', 'menuItems' => function ($q) {
                    $q->where('activo', true);
                }])
                    ->orderBy('orden');

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('icono', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%");
            });
        }

        // Filtro por estado
        if ($request->filled('estado')) {
            $estado = $request->input('estado');
            if ($estado === 'activo') {
                $query->where('activo', true);
            } elseif ($estado === 'inactivo') {
                $query->where('activo', false);
            }
        }

        // Paginación
        $modulos = $query->paginate(10)
                        ->withQueryString()
                        ->through(function ($modulo) {
                            return [
                                'id' => $modulo->id,
                                'nombre' => $modulo->nombre,
                                'icono' => $modulo->icono,
                                'color' => $modulo->color,
                                'orden' => $modulo->orden,
                                'activo' => $modulo->activo,
                                'nombre_con_icono' => $modulo->nombre_con_icono,
                                'total_items' => $modulo->total_items,
                                'total_items_activos' => $modulo->total_items_activos,
                                'estilo_color' => $modulo->estilo_color,
                                'tiene_icono' => $modulo->tieneIcono(),
                                'tiene_color' => $modulo->tieneColor(),
                                'tiene_items' => $modulo->tieneItems(),
                                'tiene_items_activos' => $modulo->tieneItemsActivos(),
                                'es_activo' => $modulo->esActivo(),
                                'es_inactivo' => $modulo->esInactivo(),
                                'created_at' => $modulo->created_at?->format('Y-m-d H:i:s'),
                                'updated_at' => $modulo->updated_at?->format('Y-m-d H:i:s'),
                            ];
                        });

        return Inertia::render('Parametrizacion/Modulos/Index', [
            'modulos' => $modulos,
            'filters' => $request->only(['search', 'estado']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        // Obtener el siguiente orden disponible
        $siguienteOrden = Modulo::max('orden') + 1;

        return Inertia::render('Parametrizacion/Modulos/Create', [
            'siguienteOrden' => $siguienteOrden,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:50|unique:modulo,nombre',
            'icono' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:20',
            'orden' => 'required|integer|min:1',
            'activo' => 'boolean',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.unique' => 'Este nombre de módulo ya está en uso',
            'nombre.max' => 'El nombre no puede superar 50 caracteres',
            'icono.max' => 'El icono no puede superar 50 caracteres',
            'color.max' => 'El color no puede superar 20 caracteres',
            'orden.required' => 'El orden es obligatorio',
            'orden.min' => 'El orden debe ser como mínimo 1',
        ]);

        try {
            DB::beginTransaction();

            $modulo = Modulo::create($validated);

            DB::commit();

            return redirect()
                ->route('parametrizacion.modulos.index')
                ->with('success', 'Módulo creado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el módulo: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Modulo $modulo): Response
    {
        $modulo->load([
            'menuItems' => function ($q) {
                $q->with(['padre:id,etiqueta', 'hijos'])
                  ->orderBy('orden');
            }
        ]);

        $moduloData = [
            'id' => $modulo->id,
            'nombre' => $modulo->nombre,
            'icono' => $modulo->icono,
            'color' => $modulo->color,
            'orden' => $modulo->orden,
            'activo' => $modulo->activo,
            'nombre_con_icono' => $modulo->nombre_con_icono,
            'total_items' => $modulo->total_items,
            'total_items_activos' => $modulo->total_items_activos,
            'estilo_color' => $modulo->estilo_color,
            'tiene_icono' => $modulo->tieneIcono(),
            'tiene_color' => $modulo->tieneColor(),
            'tiene_items' => $modulo->tieneItems(),
            'tiene_items_activos' => $modulo->tieneItemsActivos(),
            'es_activo' => $modulo->esActivo(),
            'es_inactivo' => $modulo->esInactivo(),
            'arbol_items' => $modulo->getArbolItems(),
            'created_at' => $modulo->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $modulo->updated_at?->format('Y-m-d H:i:s'),
            'menu_items' => $modulo->menuItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'etiqueta' => $item->etiqueta,
                    'descripcion' => $item->descripcion,
                    'ruta_url' => $item->ruta_url,
                    'icono' => $item->icono,
                    'es_cabecera' => $item->es_cabecera,
                    'orden' => $item->orden,
                    'activo' => $item->activo,
                    'padre_etiqueta' => $item->padre?->etiqueta,
                    'tiene_hijos' => $item->tiene_hijos,
                    'es_hoja' => $item->es_hoja,
                    'nivel' => $item->nivel,
                    'ruta_completa_jerarquia' => $item->ruta_completa_jerarquia,
                    'hijos_count' => $item->hijos->count(),
                ];
            }),
        ];

        return Inertia::render('Parametrizacion/Modulos/Show', [
            'modulo' => $moduloData,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Modulo $modulo): Response
    {
        return Inertia::render('Parametrizacion/Modulos/Edit', [
            'modulo' => [
                'id' => $modulo->id,
                'nombre' => $modulo->nombre,
                'icono' => $modulo->icono,
                'color' => $modulo->color,
                'orden' => $modulo->orden,
                'activo' => $modulo->activo,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Modulo $modulo)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:50|unique:modulo,nombre,' . $modulo->id,
            'icono' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:20',
            'orden' => 'required|integer|min:1',
            'activo' => 'boolean',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.unique' => 'Este nombre de módulo ya está en uso',
            'nombre.max' => 'El nombre no puede superar 50 caracteres',
            'icono.max' => 'El icono no puede superar 50 caracteres',
            'color.max' => 'El color no puede superar 20 caracteres',
            'orden.required' => 'El orden es obligatorio',
            'orden.min' => 'El orden debe ser como mínimo 1',
        ]);

        try {
            DB::beginTransaction();

            $modulo->update($validated);

            DB::commit();

            return redirect()
                ->route('parametrizacion.modulos.index')
                ->with('success', 'Módulo actualizado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el módulo: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Modulo $modulo)
    {
        try {
            DB::beginTransaction();

            // Verificar si tiene menús asignados
            if ($modulo->menuItems()->exists()) {
                return back()->withErrors([
                    'error' => 'No se puede eliminar el módulo porque tiene menús asignados'
                ]);
            }

            $modulo->delete();

            DB::commit();

            return redirect()
                ->route('parametrizacion.modulos.index')
                ->with('success', 'Módulo eliminado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al eliminar el módulo: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Toggle active status
     */
    public function toggleStatus(Modulo $modulo)
    {
        try {
            $modulo->activo = !$modulo->activo;
            $modulo->save();

            $status = $modulo->activo ? 'activado' : 'desactivado';

            return back()->with('success', "Módulo {$status} correctamente");

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Error al cambiar estado del módulo: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Reorganize order
     */
    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'modulos' => 'required|array',
            'modulos.*.id' => 'required|exists:modulo,id',
            'modulos.*.orden' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            foreach ($validated['modulos'] as $moduloData) {
                Modulo::where('id', $moduloData['id'])
                      ->update(['orden' => $moduloData['orden']]);
            }

            DB::commit();

            return back()->with('success', 'Orden de módulos actualizado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al reorganizar módulos: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get modules for API/Select
     */
    public function apiIndex(Request $request)
    {
        $modulos = Modulo::orderBy('orden')
                     ->when($request->filled('search'), function ($query) use ($request) {
                         $search = $request->input('search');
                         $query->where('nombre', 'like', "%{$search}%");
                     })
                     ->when($request->filled('activos'), function ($query) {
                         $query->where('activo', true);
                     })
                     ->limit(50)
                     ->get(['id', 'nombre', 'icono', 'color', 'activo']);

        return response()->json($modulos);
    }
}

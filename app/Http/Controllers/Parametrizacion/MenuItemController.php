<?php

namespace App\Http\Controllers\Parametrizacion;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Modulo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MenuItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = MenuItem::with(['modulo:id,nombre', 'padre:id,etiqueta'])
                       ->withCount(['hijos', 'rolMenuItems']);

        // Filtro por módulo
        if ($request->filled('modulo_id')) {
            $query->where('modulo_id', $request->input('modulo_id'));
        }

        // Filtro por estado
        if ($request->filled('activo')) {
            $activo = $request->input('activo');
            if ($activo === '1') {
                $query->where('activo', true);
            } elseif ($activo === '0') {
                $query->where('activo', false);
            }
        }

        // Filtro por tipo
        if ($request->filled('tipo')) {
            $tipo = $request->input('tipo');
            if ($tipo === 'cabecera') {
                $query->where('es_cabecera', true);
            } elseif ($tipo === 'item') {
                $query->where('es_cabecera', false);
            }
        }

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('etiqueta', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%")
                  ->orWhere('ruta_url', 'like', "%{$search}%")
                  ->orWhere('controller', 'like', "%{$search}%");
            });
        }

        // Ordenamiento
        $query->orderBy('modulo_id')
              ->orderBy('padre_id')
              ->orderBy('orden');

        $menuItems = $query->paginate(15)
                          ->withQueryString()
                          ->through(function ($item) {
                              return [
                                  'id' => $item->id,
                                  'modulo_id' => $item->modulo_id,
                                  'modulo_nombre' => $item->modulo?->nombre,
                                  'padre_id' => $item->padre_id,
                                  'padre_etiqueta' => $item->padre?->etiqueta,
                                  'etiqueta' => $item->etiqueta,
                                  'descripcion' => $item->descripcion,
                                  'controller' => $item->controller,
                                  'action' => $item->action,
                                  'ruta_url' => $item->ruta_url,
                                  'icono' => $item->icono,
                                  'es_cabecera' => $item->es_cabecera,
                                  'orden' => $item->orden,
                                  'activo' => $item->activo,
                                  'etiqueta_con_icono' => $item->etiqueta_con_icono,
                                  'ruta_completa' => $item->ruta_completa,
                                  'nivel' => $item->nivel,
                                  'es_hoja' => $item->es_hoja,
                                  'tiene_hijos' => $item->tiene_hijos,
                                  'es_raiz' => $item->es_raiz,
                                  'tiene_icono' => $item->tieneIcono(),
                                  'tiene_ruta' => $item->tieneRuta(),
                                  'total_hijos' => $item->hijos_count,
                                  'total_permisos' => $item->rol_menu_items_count,
                                  'created_at' => $item->created_at?->format('Y-m-d H:i:s'),
                                  'updated_at' => $item->updated_at?->format('Y-m-d H:i:s'),
                              ];
                          });

        // Obtener módulos para filtros
        $modulos = Modulo::orderBy('orden')
                        ->activos()
                        ->get(['id', 'nombre', 'icono']);

        return Inertia::render('Parametrizacion/MenuItems/Index', [
            'menuItems' => $menuItems,
            'modulos' => $modulos,
            'filters' => $request->only(['search', 'modulo_id', 'activo', 'tipo']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        // Obtener módulos activos
        $modulos = Modulo::orderBy('orden')
                        ->activos()
                        ->get(['id', 'nombre', 'icono']);

        // Obtener posibles padres
        $padresQuery = MenuItem::select('id', 'etiqueta', 'modulo_id', 'nivel')
                              ->with('modulo:id,nombre')
                              ->orderBy('modulo_id')
                              ->orderBy('orden');

        // Filtrar por módulo si se especifica
        if ($request->filled('modulo_id')) {
            $padresQuery->where('modulo_id', $request->input('modulo_id'));
        }

        $padres = $padresQuery->get();

        // Obtener siguiente orden
        $siguienteOrden = 1;
        if ($request->filled('modulo_id')) {
            $siguienteOrden = MenuItem::where('modulo_id', $request->input('modulo_id'))
                                   ->max('orden') + 1;
        }

        return Inertia::render('Parametrizacion/MenuItems/Create', [
            'modulos' => $modulos,
            'padres' => $padres,
            'siguienteOrden' => $siguienteOrden,
            'moduloIdSeleccionado' => $request->input('modulo_id'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'modulo_id' => 'required|exists:modulo,id',
            'padre_id' => 'nullable|exists:menu_item,id',
            'etiqueta' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:255',
            'controller' => 'nullable|string|max:100',
            'action' => 'nullable|string|max:100',
            'ruta_url' => 'nullable|string|max:200',
            'icono' => 'nullable|string|max:50',
            'es_cabecera' => 'boolean',
            'orden' => 'required|integer|min:1',
            'activo' => 'boolean',
        ], [
            'modulo_id.required' => 'El módulo es obligatorio',
            'modulo_id.exists' => 'El módulo seleccionado no es válido',
            'padre_id.exists' => 'El padre seleccionado no es válido',
            'etiqueta.required' => 'La etiqueta es obligatoria',
            'etiqueta.max' => 'La etiqueta no puede superar 100 caracteres',
            'descripcion.max' => 'La descripción no puede superar 255 caracteres',
            'controller.max' => 'El controller no puede superar 100 caracteres',
            'action.max' => 'La acción no puede superar 100 caracteres',
            'ruta_url.max' => 'La ruta URL no puede superar 200 caracteres',
            'icono.max' => 'El icono no puede superar 50 caracteres',
            'orden.required' => 'El orden es obligatorio',
            'orden.min' => 'El orden debe ser como mínimo 1',
        ]);

        // Validar que el padre pertenezca al mismo módulo
        if ($validated['padre_id']) {
            $padre = MenuItem::find($validated['padre_id']);
            if ($padre && $padre->modulo_id != $validated['modulo_id']) {
                return back()
                    ->withInput()
                    ->withErrors(['padre_id' => 'El padre seleccionado no pertenece al módulo especificado']);
            }
        }

        try {
            DB::beginTransaction();

            $menuItem = MenuItem::create($validated);

            // Reorganizar orden si es necesario
            $modulo = Modulo::find($validated['modulo_id']);
            $modulo->reorganizarOrden();

            DB::commit();

            return redirect()
                ->route('parametrizacion.menu-items.index')
                ->with('success', 'Item de menú creado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el item de menú: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(MenuItem $menuItem): Response
    {
        $menuItem->load([
            'modulo:id,nombre,icono,color',
            'padre:id,etiqueta,modulo_id',
            'hijos' => function ($query) {
                $query->orderBy('orden');
            },
            'rolMenuItems.rol:id,nombre',
            'rolMenuItems' => function ($query) {
                $query->with('rol:id,nombre');
            }
        ]);

        $menuItemData = [
            'id' => $menuItem->id,
            'modulo_id' => $menuItem->modulo_id,
            'modulo' => $menuItem->modulo,
            'padre_id' => $menuItem->padre_id,
            'padre' => $menuItem->padre,
            'etiqueta' => $menuItem->etiqueta,
            'descripcion' => $menuItem->descripcion,
            'controller' => $menuItem->controller,
            'action' => $menuItem->action,
            'ruta_url' => $menuItem->ruta_url,
            'icono' => $menuItem->icono,
            'es_cabecera' => $menuItem->es_cabecera,
            'orden' => $menuItem->orden,
            'activo' => $menuItem->activo,
            'etiqueta_con_icono' => $menuItem->etiqueta_con_icono,
            'ruta_completa' => $menuItem->ruta_completa,
            'nivel' => $menuItem->nivel,
            'es_hoja' => $menuItem->es_hoja,
            'tiene_hijos' => $menuItem->tiene_hijos,
            'es_raiz' => $menuItem->es_raiz,
            'tiene_icono' => $menuItem->tieneIcono(),
            'tiene_ruta' => $menuItem->tieneRuta(),
            'ruta_completa_jerarquia' => $menuItem->ruta_completa_jerarquia,
            'hijos' => $menuItem->hijos->map(function ($hijo) {
                return [
                    'id' => $hijo->id,
                    'etiqueta' => $hijo->etiqueta,
                    'descripcion' => $hijo->descripcion,
                    'ruta_url' => $hijo->ruta_url,
                    'icono' => $hijo->icono,
                    'orden' => $hijo->orden,
                    'activo' => $hijo->activo,
                    'es_cabecera' => $hijo->es_cabecera,
                    'etiqueta_con_icono' => $hijo->etiqueta_con_icono,
                ];
            }),
            'permisos' => $menuItem->rolMenuItems->map(function ($rolMenuItem) {
                return [
                    'rol_id' => $rolMenuItem->rol_id,
                    'rol_nombre' => $rolMenuItem->rol->nombre,
                    'per_crear' => $rolMenuItem->per_crear,
                    'per_editar' => $rolMenuItem->per_editar,
                    'per_eliminar' => $rolMenuItem->per_eliminar,
                    'permisos_texto' => $rolMenuItem->permisos_texto,
                ];
            }),
            'created_at' => $menuItem->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $menuItem->updated_at?->format('Y-m-d H:i:s'),
        ];

        return Inertia::render('Parametrizacion/MenuItems/Show', [
            'menuItem' => $menuItemData,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(MenuItem $menuItem, Request $request): Response
    {
        // Obtener módulos activos
        $modulos = Modulo::orderBy('orden')
                        ->activos()
                        ->get(['id', 'nombre', 'icono']);

        // Obtener posibles padres (excluyendo el item actual y sus hijos)
        $padresQuery = MenuItem::select('id', 'etiqueta', 'modulo_id', 'nivel')
                              ->with('modulo:id,nombre')
                              ->where('id', '!=', $menuItem->id)
                              ->whereNotIn('id', $menuItem->getAllDescendants()->pluck('id'))
                              ->orderBy('modulo_id')
                              ->orderBy('orden');

        // Filtrar por módulo si se especifica
        if ($request->filled('modulo_id')) {
            $padresQuery->where('modulo_id', $request->input('modulo_id'));
        }

        $padres = $padresQuery->get();

        return Inertia::render('Parametrizacion/MenuItems/Edit', [
            'menuItem' => [
                'id' => $menuItem->id,
                'modulo_id' => $menuItem->modulo_id,
                'padre_id' => $menuItem->padre_id,
                'etiqueta' => $menuItem->etiqueta,
                'descripcion' => $menuItem->descripcion,
                'controller' => $menuItem->controller,
                'action' => $menuItem->action,
                'ruta_url' => $menuItem->ruta_url,
                'icono' => $menuItem->icono,
                'es_cabecera' => $menuItem->es_cabecera,
                'orden' => $menuItem->orden,
                'activo' => $menuItem->activo,
            ],
            'modulos' => $modulos,
            'padres' => $padres,
            'moduloIdSeleccionado' => $request->input('modulo_id'),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MenuItem $menuItem)
    {
        $validated = $request->validate([
            'modulo_id' => 'required|exists:modulo,id',
            'padre_id' => 'nullable|exists:menu_item,id',
            'etiqueta' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:255',
            'controller' => 'nullable|string|max:100',
            'action' => 'nullable|string|max:100',
            'ruta_url' => 'nullable|string|max:200',
            'icono' => 'nullable|string|max:50',
            'es_cabecera' => 'boolean',
            'orden' => 'required|integer|min:1',
            'activo' => 'boolean',
        ], [
            'modulo_id.required' => 'El módulo es obligatorio',
            'modulo_id.exists' => 'El módulo seleccionado no es válido',
            'padre_id.exists' => 'El padre seleccionado no es válido',
            'etiqueta.required' => 'La etiqueta es obligatoria',
            'etiqueta.max' => 'La etiqueta no puede superar 100 caracteres',
            'descripcion.max' => 'La descripción no puede superar 255 caracteres',
            'controller.max' => 'El controller no puede superar 100 caracteres',
            'action.max' => 'La acción no puede superar 100 caracteres',
            'ruta_url.max' => 'La ruta URL no puede superar 200 caracteres',
            'icono.max' => 'El icono no puede superar 50 caracteres',
            'orden.required' => 'El orden es obligatorio',
            'orden.min' => 'El orden debe ser como mínimo 1',
        ]);

        // Validar que el padre pertenezca al mismo módulo
        if ($validated['padre_id']) {
            $padre = MenuItem::find($validated['padre_id']);
            if ($padre && $padre->modulo_id != $validated['modulo_id']) {
                return back()
                    ->withInput()
                    ->withErrors(['padre_id' => 'El padre seleccionado no pertenece al módulo especificado']);
            }
        }

        // Evitar que un item sea su propio padre o descendiente
        if ($validated['padre_id']) {
            if ($validated['padre_id'] == $menuItem->id) {
                return back()
                    ->withInput()
                    ->withErrors(['padre_id' => 'Un item no puede ser su propio padre']);
            }

            if ($menuItem->getAllDescendants()->contains($validated['padre_id'])) {
                return back()
                    ->withInput()
                    ->withErrors(['padre_id' => 'No se puede asignar un descendiente como padre']);
            }
        }

        try {
            DB::beginTransaction();

            $menuItem->update($validated);

            // Reorganizar orden si es necesario
            $modulo = Modulo::find($validated['modulo_id']);
            $modulo->reorganizarOrden();

            DB::commit();

            return redirect()
                ->route('parametrizacion.menu-items.index')
                ->with('success', 'Item de menú actualizado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el item de menú: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MenuItem $menuItem)
    {
        try {
            DB::beginTransaction();

            // Verificar si tiene hijos
            if ($menuItem->hijos()->exists()) {
                return back()->withErrors([
                    'error' => 'No se puede eliminar el item porque tiene items hijos'
                ]);
            }

            // Verificar si tiene permisos asignados
            if ($menuItem->rolMenuItems()->exists()) {
                return back()->withErrors([
                    'error' => 'No se puede eliminar el item porque tiene permisos asignados'
                ]);
            }

            $menuItem->delete();

            DB::commit();

            return redirect()
                ->route('parametrizacion.menu-items.index')
                ->with('success', 'Item de menú eliminado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al eliminar el item de menú: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Toggle active status
     */
    public function toggleStatus(MenuItem $menuItem)
    {
        try {
            $menuItem->activo = !$menuItem->activo;
            $menuItem->save();

            $status = $menuItem->activo ? 'activado' : 'desactivado';

            return back()->with('success', "Item de menú {$status} correctamente");

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Error al cambiar estado del item de menú: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get menu items for API/Select
     */
    public function apiIndex(Request $request)
    {
        $query = MenuItem::with('modulo:id,nombre')
                     ->orderBy('modulo_id')
                     ->orderBy('orden');

        // Filtrar por módulo
        if ($request->filled('modulo_id')) {
            $query->where('modulo_id', $request->input('modulo_id'));
        }

        // Filtrar solo activos
        if ($request->filled('activos')) {
            $query->where('activo', true);
        }

        // Filtrar solo raíces
        if ($request->filled('raices')) {
            $query->whereNull('padre_id');
        }

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('etiqueta', 'like', "%{$search}%");
        }

        $menuItems = $query->limit(100)->get();

        return response()->json($menuItems);
    }

    /**
     * Get tree structure for a module
     */
    public function tree(Modulo $modulo)
    {
        $tree = MenuItem::getArbolPorModulo($modulo->id);

        return response()->json($tree);
    }
}

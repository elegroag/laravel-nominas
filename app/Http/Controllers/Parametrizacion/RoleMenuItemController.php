<?php

namespace App\Http\Controllers\Parametrizacion;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\MenuItem;
use App\Models\RolMenuItem;
use App\Models\Modulo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RoleMenuItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Rol::withCount(['menuItems', 'menuItems' => function ($q) {
                    $q->where('per_crear', true)
                      ->orWhere('per_editar', true)
                      ->orWhere('per_eliminar', true);
                }])
                    ->with(['menuItems' => function ($q) {
                        $q->with('menuItem:id,etiqueta,ruta_url,icono,es_cabecera')
                          ->orderBy('created_at', 'desc');
                    }])
                    ->orderBy('nombre');

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('codigo', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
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

        // Filtro por tipo de rol
        if ($request->filled('tipo')) {
            $tipo = $request->input('tipo');
            if ($tipo === 'admin') {
                $query->where('es_admin', true);
            } elseif ($tipo === 'contador') {
                $query->where('es_contador', true);
            } elseif ($tipo === 'empleado') {
                $query->where('es_empleado', true);
            }
        }

        $roles = $query->paginate(10)
                    ->withQueryString()
                    ->through(function ($rol) {
                        return [
                            'id' => $rol->id,
                            'codigo' => $rol->codigo,
                            'nombre' => $rol->nombre,
                            'descripcion' => $rol->descripcion,
                            'nombre_con_codigo' => $rol->nombre_con_codigo,
                            'es_admin' => $rol->es_admin,
                            'es_contador' => $rol->es_contador,
                            'es_empleado' => $rol->es_empleado,
                            'activo' => $rol->activo,
                            'total_usuarios' => $rol->total_usuarios,
                            'total_permisos' => $rol->total_permisos,
                            'total_permisos_activos' => $rol->total_permisos_activos,
                            'menu_items' => $rol->menuItems->map(function ($rolMenuItem) {
                                return [
                                    'id' => $rolMenuItem->id,
                                    'menu_item_id' => $rolMenuItem->menu_item_id,
                                    'per_crear' => $rolMenuItem->per_crear,
                                    'per_editar' => $rolMenuItem->per_editar,
                                    'per_eliminar' => $rolMenuItem->per_eliminar,
                                    'permisos_texto' => $rolMenuItem->permisos_texto,
                                    'menu_item' => [
                                        'id' => $rolMenuItem->menuItem->id,
                                        'etiqueta' => $rolMenuItem->menuItem->etiqueta,
                                        'ruta_url' => $rolMenuItem->menuItem->ruta_url,
                                        'icono' => $rolMenuItem->menuItem->icono,
                                        'es_cabecera' => $rolMenuItem->menuItem->es_cabecera,
                                    ],
                                    'created_at' => $rolMenuItem->created_at?->format('Y-m-d H:i:s'),
                                ];
                            }),
                            'created_at' => $rol->created_at?->format('Y-m-d H:i:s'),
                            'updated_at' => $rol->updated_at?->format('Y-m-d H:i:s'),
                        ];
                    });

        // Estadísticas generales
        $stats = [
            'total_roles' => Rol::count(),
            'roles_activos' => Rol::where('activo', true)->count(),
            'total_permisos' => RolMenuItem::count(),
            'permisos_activos' => RolMenuItem::where(function ($q) {
                $q->where('per_crear', true)
                  ->orWhere('per_editar', true)
                  ->orWhere('per_eliminar', true);
            })->count(),
        ];

        return Inertia::render('Parametrizacion/RoleMenuItems/Index', [
            'roles' => $roles,
            'stats' => $stats,
            'filters' => $request->only(['search', 'activo', 'tipo']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): Response
    {
        // Obtener roles
        $rolesQuery = Rol::orderBy('nombre');

        // Filtro por estado
        if ($request->filled('activo')) {
            $activo = $request->input('activo');
            if ($activo === '1') {
                $rolesQuery->where('activo', true);
            } elseif ($activo === '0') {
                $rolesQuery->where('activo', false);
            }
        }

        $roles = $rolesQuery->get(['id', 'codigo', 'nombre', 'es_admin', 'es_contador', 'es_empleado']);

        // Obtener menús organizados por módulo
        $modulos = Modulo::with(['menuItems' => function ($q) {
            $q->where('activo', true)
              ->orderBy('orden');
        }])
        ->where('activo', true)
        ->orderBy('orden')
        ->get(['id', 'nombre', 'icono', 'color']);

        $menuItemsPorModulo = $modulos->map(function ($modulo) {
            return [
                'id' => $modulo->id,
                'nombre' => $modulo->nombre,
                'icono' => $modulo->icono,
                'color' => $modulo->color,
                'menu_items' => $modulo->menuItems->map(function ($menuItem) {
                    return [
                        'id' => $menuItem->id,
                        'etiqueta' => $menuItem->etiqueta,
                        'ruta_url' => $menuItem->ruta_url,
                        'icono' => $menuItem->icono,
                        'es_cabecera' => $menuItem->es_cabecera,
                        'nivel' => $menuItem->nivel,
                        'tiene_hijos' => $menuItem->tiene_hijos,
                        'ruta_completa_jerarquia' => $menuItem->ruta_completa_jerarquia,
                    ];
                }),
            ];
        });

        return Inertia::render('Parametrizacion/RoleMenuItems/Create', [
            'roles' => $roles,
            'menuItemsPorModulo' => $menuItemsPorModulo,
            'rolIdSeleccionado' => $request->input('rol_id'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'rol_id' => 'required|exists:rol,id',
            'permisos' => 'required|array',
            'permisos.*.menu_item_id' => 'required|exists:menu_item,id',
            'permisos.*.per_crear' => 'boolean',
            'permisos.*.per_editar' => 'boolean',
            'permisos.*.per_eliminar' => 'boolean',
        ], [
            'rol_id.required' => 'El rol es obligatorio',
            'rol_id.exists' => 'El rol seleccionado no es válido',
            'permisos.required' => 'Debe especificar al menos un permiso',
            'permisos.array' => 'Los permisos deben ser un arreglo',
            'permisos.*.menu_item_id.required' => 'El item de menú es obligatorio',
            'permisos.*.menu_item_id.exists' => 'El item de menú seleccionado no es válido',
            'permisos.*.per_crear.boolean' => 'El permiso de crear debe ser booleano',
            'permisos.*.per_editar.boolean' => 'El permiso de editar debe ser booleano',
            'permisos.*.per_eliminar.boolean' => 'El permiso de eliminar debe ser booleano',
        ]);

        try {
            DB::beginTransaction();

            $rol = Rol::find($validated['rol_id']);

            // Eliminar permisos existentes para este rol
            RolMenuItem::where('rol_id', $validated['rol_id'])->delete();

            // Crear nuevos permisos
            $permisosCreados = [];
            foreach ($validated['permisos'] as $permiso) {
                // Solo crear si al menos un permiso está activo
                if ($permiso['per_crear'] || $permiso['per_editar'] || $permiso['per_eliminar']) {
                    $permisosCreados[] = [
                        'rol_id' => $validated['rol_id'],
                        'menu_item_id' => $permiso['menu_item_id'],
                        'per_crear' => $permiso['per_crear'],
                        'per_editar' => $permiso['per_editar'],
                        'per_eliminar' => $permiso['per_eliminar'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (!empty($permisosCreados)) {
                RolMenuItem::insert($permisosCreados);
            }

            DB::commit();

            return redirect()
                ->route('parametrizacion.role-menu-items.index')
                ->with('success', "Permisos asignados correctamente al rol {$rol->nombre}");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al asignar permisos: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Rol $rol): Response
    {
        $rol->load([
            'menuItems.menuItem:id,etiqueta,ruta_url,icono,es_cabecera,modulo_id',
            'menuItems.menuItem.modulo:id,nombre,icono,color',
            'usuarios:id,nombre,email'
        ]);

        $rolData = [
            'id' => $rol->id,
            'codigo' => $rol->codigo,
            'nombre' => $rol->nombre,
            'descripcion' => $rol->descripcion,
            'nombre_con_codigo' => $rol->nombre_con_codigo,
            'es_admin' => $rol->es_admin,
            'es_contador' => $rol->es_contador,
            'es_empleado' => $rol->es_empleado,
            'activo' => $rol->activo,
            'total_usuarios' => $rol->total_usuarios,
            'total_permisos' => $rol->total_permisos,
            'total_permisos_activos' => $rol->total_permisos_activos,
            'menu_items' => $rol->menuItems->map(function ($rolMenuItem) {
                return [
                    'id' => $rolMenuItem->id,
                    'menu_item_id' => $rolMenuItem->menu_item_id,
                    'per_crear' => $rolMenuItem->per_crear,
                    'per_editar' => $rolMenuItem->per_editar,
                    'per_eliminar' => $rolMenuItem->per_eliminar,
                    'permisos_texto' => $rolMenuItem->permisos_texto,
                    'menu_item' => [
                        'id' => $rolMenuItem->menuItem->id,
                        'etiqueta' => $rolMenuItem->menuItem->etiqueta,
                        'ruta_url' => $rolMenuItem->menuItem->ruta_url,
                        'icono' => $rolMenuItem->menuItem->icono,
                        'es_cabecera' => $rolMenuItem->menuItem->es_cabecera,
                        'modulo' => $rolMenuItem->menuItem->modulo,
                    ],
                    'created_at' => $rolMenuItem->created_at?->format('Y-m-d H:i:s'),
                ];
            }),
            'usuarios' => $rol->usuarios->map(function ($usuario) {
                return [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'email' => $usuario->email,
                ];
            }),
            'created_at' => $rol->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $rol->updated_at?->format('Y-m-d H:i:s'),
        ];

        // Agrupar permisos por módulo
        $permisosPorModulo = collect($rolData['menu_items'])
            ->groupBy(function ($item) {
                return $item['menu_item']['modulo']['nombre'] ?? 'Sin módulo';
            })
            ->map(function ($items, $moduloNombre) {
                return [
                    'modulo' => $moduloNombre,
                    'items' => $items->toArray(),
                ];
            })
            ->values()
            ->toArray();

        return Inertia::render('Parametrizacion/RoleMenuItems/Show', [
            'rol' => $rolData,
            'permisosPorModulo' => $permisosPorModulo,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Rol $rol, Request $request): Response
    {
        // Obtener roles para selector
        $roles = Rol::orderBy('nombre')->get(['id', 'codigo', 'nombre', 'es_admin', 'es_contador', 'es_empleado']);

        // Obtener menús organizados por módulo
        $modulos = Modulo::with(['menuItems' => function ($q) {
            $q->where('activo', true)
              ->orderBy('orden');
        }])
        ->where('activo', true)
        ->orderBy('orden')
        ->get(['id', 'nombre', 'icono', 'color']);

        // Obtener permisos existentes del rol
        $permisosExistentes = RolMenuItem::where('rol_id', $rol->id)
            ->get(['menu_item_id', 'per_crear', 'per_editar', 'per_eliminar'])
            ->keyBy('menu_item_id');

        $menuItemsPorModulo = $modulos->map(function ($modulo) use ($permisosExistentes) {
            return [
                'id' => $modulo->id,
                'nombre' => $modulo->nombre,
                'icono' => $modulo->icono,
                'color' => $modulo->color,
                'menu_items' => $modulo->menuItems->map(function ($menuItem) use ($permisosExistentes) {
                    $permisoExistente = $permisosExistentes->get($menuItem->id);
                    return [
                        'id' => $menuItem->id,
                        'etiqueta' => $menuItem->etiqueta,
                        'ruta_url' => $menuItem->ruta_url,
                        'icono' => $menuItem->icono,
                        'es_cabecera' => $menuItem->es_cabecera,
                        'nivel' => $menuItem->nivel,
                        'tiene_hijos' => $menuItem->tiene_hijos,
                        'ruta_completa_jerarquia' => $menuItem->ruta_completa_jerarquia,
                        'per_crear' => $permisoExistente?->per_crear ?? false,
                        'per_editar' => $permisoExistente?->per_editar ?? false,
                        'per_eliminar' => $permisoExistente?->per_eliminar ?? false,
                    ];
                }),
            ];
        });

        return Inertia::render('Parametrizacion/RoleMenuItems/Edit', [
            'rol' => [
                'id' => $rol->id,
                'codigo' => $rol->codigo,
                'nombre' => $rol->nombre,
                'descripcion' => $rol->descripcion,
                'es_admin' => $rol->es_admin,
                'es_contador' => $rol->es_contador,
                'es_empleado' => $rol->es_empleado,
            ],
            'roles' => $roles,
            'menuItemsPorModulo' => $menuItemsPorModulo,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Rol $rol)
    {
        $validated = $request->validate([
            'permisos' => 'required|array',
            'permisos.*.menu_item_id' => 'required|exists:menu_item,id',
            'permisos.*.per_crear' => 'boolean',
            'permisos.*.per_editar' => 'boolean',
            'permisos.*.per_eliminar' => 'boolean',
        ], [
            'permisos.required' => 'Debe especificar al menos un permiso',
            'permisos.array' => 'Los permisos deben ser un arreglo',
            'permisos.*.menu_item_id.required' => 'El item de menú es obligatorio',
            'permisos.*.menu_item_id.exists' => 'El item de menú seleccionado no es válido',
            'permisos.*.per_crear.boolean' => 'El permiso de crear debe ser booleano',
            'permisos.*.per_editar.boolean' => 'El permiso de editar debe ser booleano',
            'permisos.*.per_eliminar.boolean' => 'El permiso de eliminar debe ser booleano',
        ]);

        try {
            DB::beginTransaction();

            // Eliminar permisos existentes para este rol
            RolMenuItem::where('rol_id', $rol->id)->delete();

            // Crear nuevos permisos
            $permisosCreados = [];
            foreach ($validated['permisos'] as $permiso) {
                // Solo crear si al menos un permiso está activo
                if ($permiso['per_crear'] || $permiso['per_editar'] || $permiso['per_eliminar']) {
                    $permisosCreados[] = [
                        'rol_id' => $rol->id,
                        'menu_item_id' => $permiso['menu_item_id'],
                        'per_crear' => $permiso['per_crear'],
                        'per_editar' => $permiso['per_editar'],
                        'per_eliminar' => $permiso['per_eliminar'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (!empty($permisosCreados)) {
                RolMenuItem::insert($permisosCreados);
            }

            DB::commit();

            return redirect()
                ->route('parametrizacion.role-menu-items.index')
                ->with('success', "Permisos actualizados correctamente para el rol {$rol->nombre}");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar permisos: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Rol $rol)
    {
        try {
            DB::beginTransaction();

            // Eliminar todos los permisos del rol
            $cantidadEliminada = RolMenuItem::where('rol_id', $rol->id)->delete();

            DB::commit();

            return redirect()
                ->route('parametrizacion.role-menu-items.index')
                ->with('success', "Se eliminaron {$cantidadEliminada} permisos del rol {$rol->nombre}");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al eliminar permisos: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Assign permissions to a role
     */
    public function assign(Request $request, Rol $rol)
    {
        $validated = $request->validate([
            'menu_item_id' => 'required|exists:menu_item,id',
            'per_crear' => 'boolean',
            'per_editar' => 'boolean',
            'per_eliminar' => 'boolean',
        ]);

        try {
            DB::beginTransaction();

            // Verificar si ya existe el permiso
            $rolMenuItem = RolMenuItem::where('rol_id', $rol->id)
                                   ->where('menu_item_id', $validated['menu_item_id'])
                                   ->first();

            if ($rolMenuItem) {
                // Actualizar permiso existente
                $rolMenuItem->update([
                    'per_crear' => $validated['per_crear'],
                    'per_editar' => $validated['per_editar'],
                    'per_eliminar' => $validated['per_eliminar'],
                ]);
            } else {
                // Crear nuevo permiso
                RolMenuItem::create([
                    'rol_id' => $rol->id,
                    'menu_item_id' => $validated['menu_item_id'],
                    'per_crear' => $validated['per_crear'],
                    'per_editar' => $validated['per_editar'],
                    'per_eliminar' => $validated['per_eliminar'],
                ]);
            }

            DB::commit();

            return back()->with('success', 'Permiso asignado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al asignar permiso: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Revoke permission from a role
     */
    public function revoke(Rol $rol, MenuItem $menuItem)
    {
        try {
            DB::beginTransaction();

            $eliminado = RolMenuItem::where('rol_id', $rol->id)
                                   ->where('menu_item_id', $menuItem->id)
                                   ->delete();

            DB::commit();

            if ($eliminado) {
                return back()->with('success', 'Permiso revocado correctamente');
            } else {
                return back()->with('info', 'El permiso no existía');
            }

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al revocar permiso: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get permissions for API
     */
    public function apiIndex(Request $request)
    {
        $query = RolMenuItem::with(['rol:id,nombre', 'menuItem:id,etiqueta']);

        // Filtrar por rol
        if ($request->filled('rol_id')) {
            $query->where('rol_id', $request->input('rol_id'));
        }

        // Filtrar por menu item
        if ($request->filled('menu_item_id')) {
            $query->where('menu_item_id', $request->input('menu_item_id'));
        }

        // Filtrar solo permisos activos
        if ($request->filled('activos')) {
            $query->where(function ($q) {
                $q->where('per_crear', true)
                  ->orWhere('per_editar', true)
                  ->orWhere('per_eliminar', true);
            });
        }

        $permissions = $query->limit(100)->get();

        return response()->json($permissions);
    }
}

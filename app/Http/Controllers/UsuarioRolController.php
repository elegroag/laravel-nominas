<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\UsuarioRol;
use App\Models\Rol;
use App\Models\Modulo;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UsuarioRolController extends Controller
{
    /**
     * Display a listing of user roles by module.
     */
    public function index(Request $request): Response
    {
        $query = UsuarioRol::with(['usuario', 'rol', 'menuItem.modulo'])
                          ->orderBy('created_at', 'desc');

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('usuario', function ($subQ) use ($search) {
                    $subQ->where('username', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                })
                ->orWhereHas('rol', function ($subQ) use ($search) {
                    $subQ->where('nombre', 'like', "%{$search}%")
                      ->orWhere('codigo', 'like', "%{$search}%");
                })
                ->orWhereHas('menuItem', function ($subQ) use ($search) {
                    $subQ->where('etiqueta', 'like', "%{$search}%")
                      ->orWhere('ruta_url', 'like', "%{$search}%");
                })
                ->orWhereHas('menuItem.modulo', function ($subQ) use ($search) {
                    $subQ->where('nombre', 'like', "%{$search}%");
                });
            });
        }

        // Filtro por usuario
        if ($request->filled('usuario_id')) {
            $query->where('usuario_id', $request->input('usuario_id'));
        }

        // Filtro por rol
        if ($request->filled('rol_id')) {
            $query->where('rol_id', $request->input('rol_id'));
        }

        // Filtro por módulo
        if ($request->filled('modulo_id')) {
            $query->whereHas('menuItem', function ($q) use ($request) {
                $q->where('modulo_id', $request->input('modulo_id'));
            });
        }

        // Filtro por permisos específicos
        if ($request->filled('permiso')) {
            $permiso = $request->input('permiso');
            $query->where($permiso, true);
        }

        $usuarioRoles = $query->paginate(20)
                            ->withQueryString()
                            ->through(function ($usuarioRol) {
                                return [
                                    'id' => $usuarioRol->id,
                                    'usuario' => [
                                        'id' => $usuarioRol->usuario->id,
                                        'username' => $usuarioRol->usuario->username,
                                        'email' => $usuarioRol->usuario->email,
                                        'nombre_completo' => $usuarioRol->usuario->empleado?->nombre_completo ?? 'Sin empleado',
                                    ],
                                    'rol' => [
                                        'id' => $usuarioRol->rol->id,
                                        'nombre' => $usuarioRol->rol->nombre,
                                        'codigo' => $usuarioRol->rol->codigo,
                                        'es_admin' => $usuarioRol->rol->esAdmin(),
                                        'es_contador' => $usuarioRol->rol->esContador(),
                                        'es_empleado' => $usuarioRol->rol->esEmpleado(),
                                    ],
                                    'menu_item' => [
                                        'id' => $usuarioRol->menuItem->id,
                                        'etiqueta' => $usuarioRol->menuItem->etiqueta,
                                        'ruta_url' => $usuarioRol->menuItem->ruta_url,
                                        'icono' => $usuarioRol->menuItem->icono,
                                        'es_cabecera' => $usuarioRol->menuItem->es_cabecera,
                                    ],
                                    'modulo' => [
                                        'id' => $usuarioRol->menuItem->modulo->id,
                                        'nombre' => $usuarioRol->menuItem->modulo->nombre,
                                        'icono' => $usuarioRol->menuItem->modulo->icono,
                                        'color' => $usuarioRol->menuItem->modulo->color,
                                    ],
                                    'permisos' => [
                                        'per_crear' => $usuarioRol->per_crear,
                                        'per_editar' => $usuarioRol->per_editar,
                                        'per_eliminar' => $usuarioRol->per_eliminar,
                                        'permisos_texto' => $usuarioRol->permisos_texto,
                                        'tiene_permisos' => $usuarioRol->tiene_permisos,
                                        'todos_los_permisos' => $usuarioRol->todos_los_permisos,
                                    ],
                                    'fecha_asignacion' => $usuarioRol->created_at->format('Y-m-d H:i:s'),
                                ];
                            });

        // Obtener datos para filtros
        $usuarios = Usuario::orderBy('username')->get(['id', 'username', 'email']);
        $roles = Rol::orderBy('nombre')->get(['id', 'nombre', 'codigo']);
        $modulos = Modulo::orderBy('nombre')->get(['id', 'nombre', 'icono']);

        // Estadísticas
        $stats = [
            'total_asignaciones' => UsuarioRol::count(),
            'asignaciones_con_permisos' => UsuarioRol::where(function ($q) {
                $q->where('per_crear', true)
                  ->orWhere('per_editar', true)
                  ->orWhere('per_eliminar', true);
            })->count(),
            'usuarios_con_roles' => UsuarioRol::distinct('usuario_id')->count('usuario_id'),
            'modulos_utilizados' => UsuarioRol::whereHas('menuItem.modulo')
                                       ->distinct('menu_item.modulo_id')
                                       ->count('menu_item.modulo_id'),
            'permisos_crear' => UsuarioRol::where('per_crear', true)->count(),
            'permisos_editar' => UsuarioRol::where('per_editar', true)->count(),
            'permisos_eliminar' => UsuarioRol::where('per_eliminar', true)->count(),
        ];

        return Inertia::render('UsuarioRoles/Index', [
            'usuarioRoles' => $usuarioRoles,
            'usuarios' => $usuarios,
            'roles' => $roles,
            'modulos' => $modulos,
            'stats' => $stats,
            'filters' => $request->only(['search', 'usuario_id', 'rol_id', 'modulo_id', 'permiso']),
        ]);
    }

    /**
     * Show the form for creating a new user role assignment.
     */
    public function create(): Response
    {
        // Obtener usuarios disponibles
        $usuarios = Usuario::with(['empleado', 'rol'])
                          ->orderBy('username')
                          ->get();

        // Obtener roles disponibles
        $roles = Rol::orderBy('nombre')->get();

        // Obtener módulos con sus menu items
        $modulos = Modulo::with(['menuItems' => function ($q) {
                    $q->where('activo', true)
                      ->where('es_cabecera', false)
                      ->orderBy('orden');
                }])
                ->where('activo', true)
                ->orderBy('nombre')
                ->get();

        return Inertia::render('UsuarioRoles/Create', [
            'usuarios' => $usuarios,
            'roles' => $roles,
            'modulos' => $modulos,
        ]);
    }

    /**
     * Store a newly created user role assignment in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'usuario_id' => 'required|exists:usuario,id',
            'rol_id' => 'required|exists:rol,id',
            'menu_item_id' => 'required|exists:menu_item,id',
            'per_crear' => 'boolean',
            'per_editar' => 'boolean',
            'per_eliminar' => 'boolean',
        ], [
            'usuario_id.required' => 'El usuario es obligatorio',
            'usuario_id.exists' => 'El usuario seleccionado no es válido',
            'rol_id.required' => 'El rol es obligatorio',
            'rol_id.exists' => 'El rol seleccionado no es válido',
            'menu_item_id.required' => 'El ítem de menú es obligatorio',
            'menu_item_id.exists' => 'El ítem de menú seleccionado no es válido',
        ]);

        // Validar que al menos un permiso esté activo
        if (!$validated['per_crear'] && !$validated['per_editar'] && !$validated['per_eliminar']) {
            return back()
                ->withInput()
                ->withErrors(['permisos' => 'Debe seleccionar al menos un permiso (crear, editar o eliminar)']);
        }

        try {
            DB::beginTransaction();

            // Verificar si ya existe una asignación similar
            $existente = UsuarioRol::where('usuario_id', $validated['usuario_id'])
                                  ->where('rol_id', $validated['rol_id'])
                                  ->where('menu_item_id', $validated['menu_item_id'])
                                  ->first();

            if ($existente) {
                return back()
                    ->withInput()
                    ->withErrors(['error' => 'Esta asignación de rol ya existe para este usuario y menú.']);
            }

            // Crear la asignación
            $usuarioRol = UsuarioRol::create([
                'usuario_id' => $validated['usuario_id'],
                'rol_id' => $validated['rol_id'],
                'menu_item_id' => $validated['menu_item_id'],
                'per_crear' => $validated['per_crear'] ?? false,
                'per_editar' => $validated['per_editar'] ?? false,
                'per_eliminar' => $validated['per_eliminar'] ?? false,
            ]);

            DB::commit();

            return redirect()
                ->route('usuario-roles.index')
                ->with('success', 'Asignación de rol creada correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear la asignación de rol: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified user role assignment.
     */
    public function show(UsuarioRol $usuarioRol): Response
    {
        $usuarioRol->load(['usuario.empleado', 'rol', 'menuItem.modulo']);

        $usuarioRolData = [
            'id' => $usuarioRol->id,
            'usuario' => [
                'id' => $usuarioRol->usuario->id,
                'username' => $usuarioRol->usuario->username,
                'email' => $usuarioRol->usuario->email,
                'activo' => $usuarioRol->usuario->activo,
                'ultimo_acceso' => $usuarioRol->usuario->ultimo_acceso?->format('Y-m-d H:i:s'),
                'empleado' => $usuarioRol->usuario->empleado ? [
                    'id' => $usuarioRol->usuario->empleado->id,
                    'nombre_completo' => $usuarioRol->usuario->empleado->nombre_completo,
                    'tipo_documento' => $usuarioRol->usuario->empleado->tipo_documento,
                    'numero_documento' => $usuarioRol->usuario->empleado->num_doc,
                ] : null,
            ],
            'rol' => [
                'id' => $usuarioRol->rol->id,
                'nombre' => $usuarioRol->rol->nombre,
                'codigo' => $usuarioRol->rol->codigo,
                'descripcion' => $usuarioRol->rol->descripcion,
                'es_admin' => $usuarioRol->rol->esAdmin(),
                'es_contador' => $usuarioRol->rol->esContador(),
                'es_empleado' => $usuarioRol->rol->esEmpleado(),
            ],
            'menu_item' => [
                'id' => $usuarioRol->menuItem->id,
                'etiqueta' => $usuarioRol->menuItem->etiqueta,
                'descripcion' => $usuarioRol->menuItem->descripcion,
                'ruta_url' => $usuarioRol->menuItem->ruta_url,
                'icono' => $usuarioRol->menuItem->icono,
                'es_cabecera' => $usuarioRol->menuItem->es_cabecera,
                'orden' => $usuarioRol->menuItem->orden,
            ],
            'modulo' => [
                'id' => $usuarioRol->menuItem->modulo->id,
                'nombre' => $usuarioRol->menuItem->modulo->nombre,
                'icono' => $usuarioRol->menuItem->modulo->icono,
                'color' => $usuarioRol->menuItem->modulo->color,
                'descripcion' => $usuarioRol->menuItem->modulo->descripcion,
            ],
            'permisos' => [
                'per_crear' => $usuarioRol->per_crear,
                'per_editar' => $usuarioRol->per_editar,
                'per_eliminar' => $usuarioRol->per_eliminar,
                'permisos_texto' => $usuarioRol->permisos_texto,
                'tiene_permisos' => $usuarioRol->tiene_permisos,
                'todos_los_permisos' => $usuarioRol->todos_los_permisos,
            ],
            'fecha_asignacion' => $usuarioRol->created_at->format('Y-m-d H:i:s'),
            'fecha_actualizacion' => $usuarioRol->updated_at->format('Y-m-d H:i:s'),
        ];

        return Inertia::render('UsuarioRoles/Show', [
            'usuarioRol' => $usuarioRolData,
        ]);
    }

    /**
     * Show the form for editing the specified user role assignment.
     */
    public function edit(UsuarioRol $usuarioRol): Response
    {
        $usuarioRol->load(['usuario.empleado', 'rol', 'menuItem.modulo']);

        // Obtener usuarios disponibles
        $usuarios = Usuario::with(['empleado', 'rol'])
                          ->orderBy('username')
                          ->get();

        // Obtener roles disponibles
        $roles = Rol::orderBy('nombre')->get();

        // Obtener módulos con sus menu items
        $modulos = Modulo::with(['menuItems' => function ($q) {
                    $q->where('activo', true)
                      ->where('es_cabecera', false)
                      ->orderBy('orden');
                }])
                ->where('activo', true)
                ->orderBy('nombre')
                ->get();

        return Inertia::render('UsuarioRoles/Edit', [
            'usuarioRol' => [
                'id' => $usuarioRol->id,
                'usuario_id' => $usuarioRol->usuario_id,
                'rol_id' => $usuarioRol->rol_id,
                'menu_item_id' => $usuarioRol->menu_item_id,
                'per_crear' => $usuarioRol->per_crear,
                'per_editar' => $usuarioRol->per_editar,
                'per_eliminar' => $usuarioRol->per_eliminar,
                'usuario' => [
                    'id' => $usuarioRol->usuario->id,
                    'username' => $usuarioRol->usuario->username,
                    'email' => $usuarioRol->usuario->email,
                    'nombre_completo' => $usuarioRol->usuario->empleado?->nombre_completo ?? 'Sin empleado',
                ],
                'rol' => [
                    'id' => $usuarioRol->rol->id,
                    'nombre' => $usuarioRol->rol->nombre,
                    'codigo' => $usuarioRol->rol->codigo,
                ],
                'menu_item' => [
                    'id' => $usuarioRol->menuItem->id,
                    'etiqueta' => $usuarioRol->menuItem->etiqueta,
                    'modulo_nombre' => $usuarioRol->menuItem->modulo->nombre,
                ],
                'fecha_asignacion' => $usuarioRol->created_at->format('Y-m-d H:i:s'),
            ],
            'usuarios' => $usuarios,
            'roles' => $roles,
            'modulos' => $modulos,
        ]);
    }

    /**
     * Update the specified user role assignment in storage.
     */
    public function update(Request $request, UsuarioRol $usuarioRol)
    {
        $validated = $request->validate([
            'usuario_id' => 'required|exists:usuario,id',
            'rol_id' => 'required|exists:rol,id',
            'menu_item_id' => 'required|exists:menu_item,id',
            'per_crear' => 'boolean',
            'per_editar' => 'boolean',
            'per_eliminar' => 'boolean',
        ], [
            'usuario_id.required' => 'El usuario es obligatorio',
            'usuario_id.exists' => 'El usuario seleccionado no es válido',
            'rol_id.required' => 'El rol es obligatorio',
            'rol_id.exists' => 'El rol seleccionado no es válido',
            'menu_item_id.required' => 'El ítem de menú es obligatorio',
            'menu_item_id.exists' => 'El ítem de menú seleccionado no es válido',
        ]);

        // Validar que al menos un permiso esté activo
        if (!$validated['per_crear'] && !$validated['per_editar'] && !$validated['per_eliminar']) {
            return back()
                ->withInput()
                ->withErrors(['permisos' => 'Debe seleccionar al menos un permiso (crear, editar o eliminar)']);
        }

        try {
            DB::beginTransaction();

            // Verificar si ya existe una asignación similar (excluyendo la actual)
            $existente = UsuarioRol::where('usuario_id', $validated['usuario_id'])
                                  ->where('rol_id', $validated['rol_id'])
                                  ->where('menu_item_id', $validated['menu_item_id'])
                                  ->where('id', '!=', $usuarioRol->id)
                                  ->first();

            if ($existente) {
                return back()
                    ->withInput()
                    ->withErrors(['error' => 'Esta asignación de rol ya existe para este usuario y menú.']);
            }

            // Actualizar la asignación
            $usuarioRol->update([
                'usuario_id' => $validated['usuario_id'],
                'rol_id' => $validated['rol_id'],
                'menu_item_id' => $validated['menu_item_id'],
                'per_crear' => $validated['per_crear'] ?? false,
                'per_editar' => $validated['per_editar'] ?? false,
                'per_eliminar' => $validated['per_eliminar'] ?? false,
            ]);

            DB::commit();

            return redirect()
                ->route('usuario-roles.index')
                ->with('success', 'Asignación de rol actualizada correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar la asignación de rol: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified user role assignment from storage.
     */
    public function destroy(UsuarioRol $usuarioRol)
    {
        try {
            DB::beginTransaction();

            $usuarioRol->delete();

            DB::commit();

            return redirect()
                ->route('usuario-roles.index')
                ->with('success', 'Asignación de rol eliminada correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al eliminar la asignación de rol: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Toggle specific permission
     */
    public function togglePermission(Request $request, UsuarioRol $usuarioRol)
    {
        $validated = $request->validate([
            'permiso' => 'required|in:per_crear,per_editar,per_eliminar',
        ]);

        try {
            $usuarioRol->update([$validated['permiso'] => !$usuarioRol->{$validated['permiso']}]);

            return back()->with('success', 'Permiso actualizado correctamente');

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Error al actualizar el permiso: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get user roles for API
     */
    public function apiIndex(Request $request)
    {
        $query = UsuarioRol::with(['usuario', 'rol', 'menuItem.modulo']);

        // Filtro por usuario
        if ($request->filled('usuario_id')) {
            $query->where('usuario_id', $request->input('usuario_id'));
        }

        // Filtro por módulo
        if ($request->filled('modulo_id')) {
            $query->whereHas('menuItem', function ($q) use ($request) {
                $q->where('modulo_id', $request->input('modulo_id'));
            });
        }

        $usuarioRoles = $query->limit(50)->get()->map(function ($usuarioRol) {
            return [
                'id' => $usuarioRol->id,
                'usuario' => [
                    'id' => $usuarioRol->usuario->id,
                    'username' => $usuarioRol->usuario->username,
                ],
                'rol' => [
                    'id' => $usuarioRol->rol->id,
                    'nombre' => $usuarioRol->rol->nombre,
                ],
                'menu_item' => [
                    'id' => $usuarioRol->menuItem->id,
                    'etiqueta' => $usuarioRol->menuItem->etiqueta,
                    'modulo' => $usuarioRol->menuItem->modulo->nombre,
                ],
                'permisos' => [
                    'per_crear' => $usuarioRol->per_crear,
                    'per_editar' => $usuarioRol->per_editar,
                    'per_eliminar' => $usuarioRol->per_eliminar,
                ],
            ];
        });

        return response()->json($usuarioRoles);
    }

    /**
     * Get available menu items for a module
     */
    public function getMenuItemsByModule($moduloId)
    {
        $menuItems = MenuItem::where('modulo_id', $moduloId)
                             ->where('activo', true)
                             ->where('es_cabecera', false)
                             ->orderBy('orden')
                             ->get(['id', 'etiqueta', 'ruta_url', 'icono']);

        return response()->json($menuItems);
    }

    /**
     * Get user roles by user
     */
    public function getRolesByUser($usuarioId)
    {
        $usuarioRoles = UsuarioRol::where('usuario_id', $usuarioId)
                                 ->with(['rol', 'menuItem.modulo'])
                                 ->get()
                                 ->map(function ($usuarioRol) {
                                     return [
                                         'id' => $usuarioRol->id,
                                         'rol' => [
                                             'id' => $usuarioRol->rol->id,
                                             'nombre' => $usuarioRol->rol->nombre,
                                         ],
                                         'menu_item' => [
                                             'id' => $usuarioRol->menuItem->id,
                                             'etiqueta' => $usuarioRol->menuItem->etiqueta,
                                             'modulo' => [
                                                 'id' => $usuarioRol->menuItem->modulo->id,
                                                 'nombre' => $usuarioRol->menuItem->modulo->nombre,
                                             ],
                                         ],
                                         'permisos' => [
                                             'per_crear' => $usuarioRol->per_crear,
                                             'per_editar' => $usuarioRol->per_editar,
                                             'per_eliminar' => $usuarioRol->per_eliminar,
                                         ],
                                     ];
                                 });

        return response()->json($usuarioRoles);
    }
}

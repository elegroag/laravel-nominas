<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Empleado;
use App\Models\Rol;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UsuariosController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Usuario::with(['empleado', 'rol'])
                        ->withCount(['usuarioRoles', 'auditLogs']);

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('empleado', function ($subQ) use ($search) {
                      $subQ->where('primer_nombre', 'like', "%{$search}%")
                        ->orWhere('segundo_nombre', 'like', "%{$search}%")
                        ->orWhere('primer_apellido', 'like', "%{$search}%")
                        ->orWhere('segundo_apellido', 'like', "%{$search}%")
                        ->orWhere('num_doc', 'like', "%{$search}%");
                  });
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

        // Filtro por rol principal
        if ($request->filled('rol_id')) {
            $query->where('rol_id', $request->input('rol_id'));
        }

        // Filtro por empresa (a través de roles)
        if ($request->filled('empresa_id')) {
            $query->whereHas('usuarioRoles', function ($q) use ($request) {
                $q->where('empresa_id', $request->input('empresa_id'));
            });
        }

        // Ordenamiento
        $query->orderBy('created_at', 'desc');

        $usuarios = $query->paginate(15)
                        ->withQueryString()
                        ->through(function ($usuario) {
                            return [
                                'id' => $usuario->id,
                                'username' => $usuario->username,
                                'email' => $usuario->email,
                                'activo' => $usuario->activo,
                                'ultimo_acceso' => $usuario->ultimo_acceso?->format('Y-m-d H:i:s'),
                                'nombre_completo' => $usuario->empleado?->nombre_completo ?? 'Sin empleado asignado',
                                'tipo_documento' => $usuario->empleado?->tipo_documento,
                                'numero_documento' => $usuario->empleado?->num_doc,
                                'email_empleado' => $usuario->empleado?->email,
                                'telefono' => $usuario->empleado?->telefono,
                                'rol_principal' => [
                                    'id' => $usuario->rol?->id,
                                    'nombre' => $usuario->rol?->nombre,
                                    'codigo' => $usuario->rol?->codigo,
                                    'es_admin' => $usuario->rol?->esAdmin(),
                                    'es_contador' => $usuario->rol?->esContador(),
                                    'es_empleado' => $usuario->rol?->esEmpleado(),
                                ],
                                'total_roles' => $usuario->usuario_roles_count,
                                'total_auditorias' => $usuario->audit_logs_count,
                                'tiene_empleado' => !is_null($usuario->empleado),
                                'es_activo' => $usuario->activo,
                                'es_inactivo' => !$usuario->activo,
                                'tiene_acceso_reciente' => $usuario->ultimo_acceso && $usuario->ultimo_acceso->gt(now()->subDays(7)),
                                'created_at' => $usuario->created_at?->format('Y-m-d H:i:s'),
                                'updated_at' => $usuario->updated_at?->format('Y-m-d H:i:s'),
                            ];
                        });

        // Obtener datos para filtros
        $roles = Rol::orderBy('nombre')->get(['id', 'nombre', 'codigo']);
        $empresas = Empresa::orderBy('razon_social')->get(['id', 'razon_social']);

        // Estadísticas
        $stats = [
            'total_usuarios' => Usuario::count(),
            'usuarios_activos' => Usuario::where('activo', true)->count(),
            'usuarios_inactivos' => Usuario::where('activo', false)->count(),
            'usuarios_con_acceso_reciente' => Usuario::where('ultimo_acceso', '>=', now()->subDays(7))->count(),
            'usuarios_sin_empleado' => Usuario::whereNull('empleado_id')->count(),
            'usuarios_sin_rol' => Usuario::whereNull('rol_id')->count(),
        ];

        return Inertia::render('Usuarios/Index', [
            'usuarios' => $usuarios,
            'roles' => $roles,
            'empresas' => $empresas,
            'stats' => $stats,
            'filters' => $request->only(['search', 'activo', 'rol_id', 'empresa_id']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        // Obtener empleados sin usuario asignado
        $empleadosDisponibles = Empleado::whereDoesntHave('usuario')
                                    ->orderBy('primer_apellido')
                                    ->orderBy('segundo_apellido')
                                    ->orderBy('primer_nombre')
                                    ->get(['id', 'tipo_doc', 'num_doc', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'email']);

        // Obtener roles disponibles
        $roles = Rol::orderBy('nombre')->get(['id', 'nombre', 'codigo', 'es_admin', 'es_contador', 'es_empleado']);

        // Obtener empresas disponibles
        $empresas = Empresa::where('activo', true)
                            ->orderBy('razon_social')
                            ->get(['id', 'razon_social']);

        return Inertia::render('Usuarios/Create', [
            'empleados' => $empleadosDisponibles,
            'roles' => $roles,
            'empresas' => $empresas,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'empleado_id' => 'nullable|exists:empleado,id',
            'username' => 'required|string|max:80|unique:usuario,username',
            'email' => 'required|string|email|max:150|unique:usuario,email',
            'password' => ['required', 'confirmed', Password::defaults()],
            'rol_id' => 'required|exists:rol,id',
            'activo' => 'boolean',
            'empresas' => 'nullable|array',
            'empresas.*' => 'exists:empresa,id',
        ], [
            'username.required' => 'El nombre de usuario es obligatorio',
            'username.unique' => 'El nombre de usuario ya está en uso',
            'email.required' => 'El correo electrónico es obligatorio',
            'email.email' => 'El correo electrónico debe ser válido',
            'email.unique' => 'El correo electrónico ya está en uso',
            'password.required' => 'La contraseña es obligatoria',
            'password.confirmed' => 'La confirmación de la contraseña no coincide',
            'rol_id.required' => 'El rol principal es obligatorio',
            'rol_id.exists' => 'El rol seleccionado no es válido',
            'empleado_id.exists' => 'El empleado seleccionado no es válido',
            'empresas.*.exists' => 'Una de las empresas seleccionadas no es válida',
        ]);

        try {
            DB::beginTransaction();

            // Crear usuario
            $usuario = Usuario::create([
                'empleado_id' => $validated['empleado_id'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'rol_id' => $validated['rol_id'],
                'activo' => $validated['activo'] ?? true,
            ]);

            // Asignar roles adicionales por empresa si se especificaron
            if (!empty($validated['empresas'])) {
                foreach ($validated['empresas'] as $empresaId) {
                    // Evitar duplicar el rol principal
                    if ($empresaId !== 1) { // Asumiendo que empresa 1 es la principal
                        $usuario->usuarioRoles()->create([
                            'rol_id' => $validated['rol_id'],
                            'empresa_id' => $empresaId,
                            'created_at' => now(),
                        ]);
                    }
                }
            }

            DB::commit();

            return redirect()
                ->route('usuarios.index')
                ->with('success', 'Usuario creado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el usuario: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Usuario $usuario): Response
    {
        $usuario->load([
            'empleado',
            'rol',
            'usuarioRoles.rol',
            'usuarioRoles.empresa',
            'auditLogs' => function ($q) {
                $q->latest()->limit(10);
            }
        ]);

        $usuarioData = [
            'id' => $usuario->id,
            'username' => $usuario->username,
            'email' => $usuario->email,
            'activo' => $usuario->activo,
            'ultimo_acceso' => $usuario->ultimo_acceso?->format('Y-m-d H:i:s'),
            'empleado' => $usuario->empleado ? [
                'id' => $usuario->empleado->id,
                'tipo_documento' => $usuario->empleado->tipo_documento,
                'numero_documento' => $usuario->empleado->num_doc,
                'nombre_completo' => $usuario->empleado->nombre_completo,
                'primer_nombre' => $usuario->empleado->primer_nombre,
                'segundo_nombre' => $usuario->empleado->segundo_nombre,
                'primer_apellido' => $usuario->empleado->primer_apellido,
                'segundo_apellido' => $usuario->empleado->segundo_apellido,
                'email' => $usuario->empleado->email,
                'telefono' => $usuario->empleado->telefono,
                'fecha_nacimiento' => $usuario->empleado->fecha_nacimiento?->format('Y-m-d'),
                'genero' => $usuario->empleado->genero,
            ] : null,
            'rol_principal' => [
                'id' => $usuario->rol?->id,
                'nombre' => $usuario->rol?->nombre,
                'codigo' => $usuario->rol?->codigo,
                'es_admin' => $usuario->rol?->esAdmin(),
                'es_contador' => $usuario->rol?->esContador(),
                'es_empleado' => $usuario->rol?->esEmpleado(),
            ],
            'roles_por_empresa' => $usuario->usuarioRoles->map(function ($usuarioRol) {
                return [
                    'id' => $usuarioRol->id,
                    'rol' => [
                        'id' => $usuarioRol->rol->id,
                        'nombre' => $usuarioRol->rol->nombre,
                        'codigo' => $usuarioRol->rol->codigo,
                    ],
                    'empresa' => [
                        'id' => $usuarioRol->empresa->id,
                        'razon_social' => $usuarioRol->empresa->razon_social,
                    ],
                    'fecha_asignacion' => $usuarioRol->created_at->format('Y-m-d H:i:s'),
                ];
            }),
            'auditorias_recientes' => $usuario->auditLogs->map(function ($audit) {
                return [
                    'id' => $audit->id,
                    'accion' => $audit->accion,
                    'entidad' => $audit->entidad,
                    'entidad_id' => $audit->entidad_id,
                    'ip_address' => $audit->ip_address,
                    'user_agent' => $audit->user_agent,
                    'created_at' => $audit->created_at->format('Y-m-d H:i:s'),
                ];
            }),
            'created_at' => $usuario->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $usuario->updated_at->format('Y-m-d H:i:s'),
        ];

        return Inertia::render('Usuarios/Show', [
            'usuario' => $usuarioData,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Usuario $usuario): Response
    {
        $usuario->load(['empleado', 'rol']);

        // Obtener todos los empleados (incluyendo el actual)
        $empleados = Empleado::orderBy('primer_apellido')
                            ->orderBy('segundo_apellido')
                            ->orderBy('primer_nombre')
                            ->get(['id', 'tipo_doc', 'num_doc', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'email']);

        // Obtener roles disponibles
        $roles = Rol::orderBy('nombre')->get(['id', 'nombre', 'codigo', 'es_admin', 'es_contador', 'es_empleado']);

        return Inertia::render('Usuarios/Edit', [
            'usuario' => [
                'id' => $usuario->id,
                'empleado_id' => $usuario->empleado_id,
                'username' => $usuario->username,
                'email' => $usuario->email,
                'rol_id' => $usuario->rol_id,
                'activo' => $usuario->activo,
                'empleado' => $usuario->empleado ? [
                    'id' => $usuario->empleado->id,
                    'nombre_completo' => $usuario->empleado->nombre_completo,
                    'tipo_documento' => $usuario->empleado->tipo_documento,
                    'numero_documento' => $usuario->empleado->num_doc,
                ] : null,
                'rol_principal' => [
                    'id' => $usuario->rol?->id,
                    'nombre' => $usuario->rol?->nombre,
                    'codigo' => $usuario->rol?->codigo,
                ],
                'ultimo_acceso' => $usuario->ultimo_acceso?->format('Y-m-d H:i:s'),
                'created_at' => $usuario->created_at->format('Y-m-d H:i:s'),
            ],
            'empleados' => $empleados,
            'roles' => $roles,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Usuario $usuario)
    {
        $validated = $request->validate([
            'empleado_id' => 'nullable|exists:empleado,id',
            'username' => 'required|string|max:80|unique:usuario,username,' . $usuario->id,
            'email' => 'required|string|email|max:150|unique:usuario,email,' . $usuario->id,
            'rol_id' => 'required|exists:rol,id',
            'activo' => 'boolean',
        ], [
            'username.required' => 'El nombre de usuario es obligatorio',
            'username.unique' => 'El nombre de usuario ya está en uso',
            'email.required' => 'El correo electrónico es obligatorio',
            'email.email' => 'El correo electrónico debe ser válido',
            'email.unique' => 'El correo electrónico ya está en uso',
            'rol_id.required' => 'El rol principal es obligatorio',
            'rol_id.exists' => 'El rol seleccionado no es válido',
            'empleado_id.exists' => 'El empleado seleccionado no es válido',
        ]);

        try {
            DB::beginTransaction();

            // Actualizar usuario
            $usuario->update([
                'empleado_id' => $validated['empleado_id'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'rol_id' => $validated['rol_id'],
                'activo' => $validated['activo'],
            ]);

            DB::commit();

            return redirect()
                ->route('usuarios.index')
                ->with('success', 'Usuario actualizado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el usuario: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Usuario $usuario)
    {
        try {
            DB::beginTransaction();

            // Eliminar roles asignados
            $usuario->usuarioRoles()->delete();

            // Eliminar auditorías del usuario
            $usuario->auditLogs()->delete();

            // Eliminar usuario
            $usuario->delete();

            DB::commit();

            return redirect()
                ->route('usuarios.index')
                ->with('success', 'Usuario eliminado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al eliminar el usuario: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Toggle user status
     */
    public function toggleStatus(Usuario $usuario)
    {
        try {
            $usuario->update(['activo' => !$usuario->activo]);

            $status = $usuario->activo ? 'activado' : 'desactivado';

            return back()->with('success', "Usuario {$status} correctamente");

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Error al cambiar el estado del usuario: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Reset user password
     */
    public function resetPassword(Request $request, Usuario $usuario)
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'password.required' => 'La contraseña es obligatoria',
            'password.confirmed' => 'La confirmación de la contraseña no coincide',
        ]);

        try {
            $usuario->update([
                'password' => Hash::make($validated['password']),
            ]);

            return back()->with('success', 'Contraseña restablecida correctamente');

        } catch (\Exception $e) {
            return back()->withErrors([
                'error' => 'Error al restablecer la contraseña: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get users for API (select2, etc.)
     */
    public function apiIndex(Request $request)
    {
        $query = Usuario::with(['empleado', 'rol']);

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('empleado', function ($subQ) use ($search) {
                      $subQ->where('primer_nombre', 'like', "%{$search}%")
                        ->orWhere('primer_apellido', 'like', "%{$search}%");
                  });
            });
        }

        // Filtro por estado
        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        // Filtro por rol
        if ($request->filled('rol_id')) {
            $query->where('rol_id', $request->input('rol_id'));
        }

        $usuarios = $query->limit(50)->get()->map(function ($usuario) {
            return [
                'id' => $usuario->id,
                'username' => $usuario->username,
                'email' => $usuario->email,
                'nombre_completo' => $usuario->empleado?->nombre_completo ?? 'Sin empleado',
                'rol' => $usuario->rol?->nombre,
                'activo' => $usuario->activo,
            ];
        });

        return response()->json($usuarios);
    }
}

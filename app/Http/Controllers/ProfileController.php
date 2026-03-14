<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Empleado;
use App\Models\UsuarioRol;
use App\Models\Rol;
use App\Models\Modulo;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Display the user's profile.
     */
    public function index(): Response
    {
        $usuario = Auth::user();
        
        if (!$usuario) {
            return redirect()->route('login');
        }

        // Cargar datos completos del usuario
        $usuario->load(['empleado', 'rol', 'usuarioRoles.rol', 'usuarioRoles.menuItem.modulo']);

        // Obtener roles asignados por módulo
        $rolesPorModulo = [];
        foreach ($usuario->usuarioRoles as $usuarioRol) {
            $moduloId = $usuarioRol->menuItem->modulo->id;
            $moduloNombre = $usuarioRol->menuItem->modulo->nombre;
            
            if (!isset($rolesPorModulo[$moduloId])) {
                $rolesPorModulo[$moduloId] = [
                    'modulo' => $usuarioRol->menuItem->modulo,
                    'roles' => []
                ];
            }
            
            $rolesPorModulo[$moduloId]['roles'][] = [
                'id' => $usuarioRol->id,
                'rol' => $usuarioRol->rol,
                'menu_item' => $usuarioRol->menuItem,
                'permisos' => [
                    'per_crear' => $usuarioRol->per_crear,
                    'per_editar' => $usuarioRol->per_editar,
                    'per_eliminar' => $usuarioRol->per_eliminar,
                    'permisos_texto' => $usuarioRol->permisos_texto,
                ],
                'fecha_asignacion' => $usuarioRol->created_at->format('Y-m-d H:i:s'),
            ];
        }

        // Estadísticas del usuario
        $stats = [
            'total_roles' => $usuario->usuarioRoles->count(),
            'modulos_acceso' => $usuario->usuarioRoles->pluck('menuItem.modulo.id')->unique()->count(),
            'permisos_crear' => $usuario->usuarioRoles->where('per_crear', true)->count(),
            'permisos_editar' => $usuario->usuarioRoles->where('per_editar', true)->count(),
            'permisos_eliminar' => $usuario->usuarioRoles->where('per_eliminar', true)->count(),
            'dias_ultimo_acceso' => $usuario->ultimo_acceso ? 
                now()->diffInDays($usuario->ultimo_acceso) : null,
        ];

        // Historial de accesos recientes (simulado - en producción sería de tabla de logs)
        $accesosRecientes = [
            [
                'id' => 1,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'fecha_acceso' => now()->format('Y-m-d H:i:s'),
                'exitoso' => true,
            ]
        ];

        return Inertia::render('Profile/Index', [
            'usuario' => [
                'id' => $usuario->id,
                'username' => $usuario->username,
                'email' => $usuario->email,
                'activo' => $usuario->activo,
                'ultimo_acceso' => $usuario->ultimo_acceso?->format('Y-m-d H:i:s'),
                'created_at' => $usuario->created_at->format('Y-m-d H:i:s'),
                'email_verified_at' => $usuario->email_verified_at?->format('Y-m-d H:i:s'),
                'profile_photo_url' => $usuario->profile_photo_url,
                'empleado' => $usuario->empleado ? [
                    'id' => $usuario->empleado->id,
                    'nombre_completo' => $usuario->empleado->nombre_completo,
                    'tipo_documento' => $usuario->empleado->tipo_documento,
                    'numero_documento' => $usuario->empleado->num_doc,
                    'primer_nombre' => $usuario->empleado->primer_nombre,
                    'segundo_nombre' => $usuario->empleado->segundo_nombre,
                    'primer_apellido' => $usuario->empleado->primer_apellido,
                    'segundo_apellido' => $usuario->empleado->segundo_apellido,
                    'email' => $usuario->empleado->email,
                    'telefono' => $usuario->empleado->telefono,
                    'fecha_nacimiento' => $usuario->empleado->fecha_nacimiento,
                    'genero' => $usuario->empleado->genero,
                ] : null,
                'rol_principal' => $usuario->rol ? [
                    'id' => $usuario->rol->id,
                    'nombre' => $usuario->rol->nombre,
                    'codigo' => $usuario->rol->codigo,
                    'es_admin' => $usuario->rol->esAdmin(),
                    'es_contador' => $usuario->rol->esContador(),
                    'es_empleado' => $usuario->rol->esEmpleado(),
                ] : null,
            ],
            'rolesPorModulo' => array_values($rolesPorModulo),
            'stats' => $stats,
            'accesosRecientes' => $accesosRecientes,
        ]);
    }

    /**
     * Show the form for editing the user's profile.
     */
    public function edit(): Response
    {
        $usuario = Auth::user();
        
        if (!$usuario) {
            return redirect()->route('login');
        }

        $usuario->load(['empleado', 'rol']);

        return Inertia::render('Profile/Edit', [
            'usuario' => [
                'id' => $usuario->id,
                'username' => $usuario->username,
                'email' => $usuario->email,
                'empleado' => $usuario->empleado ? [
                    'id' => $usuario->empleado->id,
                    'nombre_completo' => $usuario->empleado->nombre_completo,
                    'tipo_documento' => $usuario->empleado->tipo_documento,
                    'numero_documento' => $usuario->empleado->num_doc,
                    'primer_nombre' => $usuario->empleado->primer_nombre,
                    'segundo_nombre' => $usuario->empleado->segundo_nombre,
                    'primer_apellido' => $usuario->empleado->primer_apellido,
                    'segundo_apellido' => $usuario->empleado->segundo_apellido,
                    'email' => $usuario->empleado->email,
                    'telefono' => $usuario->empleado->telefono,
                    'fecha_nacimiento' => $usuario->empleado->fecha_nacimiento,
                    'genero' => $usuario->empleado->genero,
                ] : null,
            ],
        ]);
    }

    /**
     * Update the user's profile.
     */
    public function update(Request $request)
    {
        $usuario = Auth::user();
        
        if (!$usuario) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'email' => 'required|string|email|max:255|unique:usuario,email,' . $usuario->id,
            'empleado' => 'nullable|array',
            'empleado.primer_nombre' => 'nullable|string|max:50',
            'empleado.segundo_nombre' => 'nullable|string|max:50',
            'empleado.primer_apellido' => 'nullable|string|max:50',
            'empleado.segundo_apellido' => 'nullable|string|max:50',
            'empleado.email' => 'nullable|string|email|max:150',
            'empleado.telefono' => 'nullable|string|max:20',
            'empleado.fecha_nacimiento' => 'nullable|date',
            'empleado.genero' => 'nullable|string|in:M,F,N',
        ], [
            'email.required' => 'El email es obligatorio',
            'email.email' => 'El email debe ser válido',
            'email.unique' => 'Este email ya está en uso',
            'empleado.primer_nombre.max' => 'El primer nombre no puede exceder 50 caracteres',
            'empleado.segundo_nombre.max' => 'El segundo nombre no puede exceder 50 caracteres',
            'empleado.primer_apellido.max' => 'El primer apellido no puede exceder 50 caracteres',
            'empleado.segundo_apellido.max' => 'El segundo apellido no puede exceder 50 caracteres',
            'empleado.email.email' => 'El email del empleado debe ser válido',
            'empleado.telefono.max' => 'El teléfono no puede exceder 20 caracteres',
            'empleado.fecha_nacimiento.date' => 'La fecha de nacimiento debe ser válida',
            'empleado.genero.in' => 'El género debe ser Masculino, Femenino o No Binario',
        ]);

        try {
            DB::beginTransaction();

            // Actualizar email del usuario
            $usuario->update([
                'email' => $validated['email'],
            ]);

            // Actualizar datos del empleado si existe
            if ($usuario->empleado && !empty($validated['empleado'])) {
                $empleadoData = array_filter($validated['empleado'], function ($value) {
                    return $value !== null && $value !== '';
                });

                if (!empty($empleadoData)) {
                    $usuario->empleado->update($empleadoData);
                }
            }

            DB::commit();

            return redirect()
                ->route('profile.index')
                ->with('success', 'Perfil actualizado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el perfil: ' . $e->getMessage()]);
        }
    }

    /**
     * Show the form for changing password.
     */
    public function showChangePassword(): Response
    {
        $usuario = Auth::user();
        
        if (!$usuario) {
            return redirect()->route('login');
        }

        return Inertia::render('Profile/ChangePassword', [
            'usuario' => [
                'id' => $usuario->id,
                'username' => $usuario->username,
                'email' => $usuario->email,
            ],
        ]);
    }

    /**
     * Change the user's password.
     */
    public function changePassword(Request $request)
    {
        $usuario = Auth::user();
        
        if (!$usuario) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
        ], [
            'current_password.required' => 'La contraseña actual es obligatoria',
            'password.required' => 'La nueva contraseña es obligatoria',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres',
            'password.confirmed' => 'La confirmación de contraseña no coincide',
            'password.regex' => 'La contraseña debe contener al menos una letra mayúscula, una minúscula, un número y un carácter especial',
        ]);

        // Verificar contraseña actual
        if (!Hash::check($validated['current_password'], $usuario->password)) {
            return back()
                ->withInput()
                ->withErrors(['current_password' => 'La contraseña actual es incorrecta']);
        }

        try {
            DB::beginTransaction();

            // Cambiar contraseña
            $usuario->update([
                'password' => Hash::make($validated['password']),
            ]);

            DB::commit();

            return redirect()
                ->route('profile.index')
                ->with('success', 'Contraseña cambiada correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al cambiar la contraseña: ' . $e->getMessage()]);
        }
    }

    /**
     * Show user's access history.
     */
    public function accessHistory(Request $request): Response
    {
        $usuario = Auth::user();
        
        if (!$usuario) {
            return redirect()->route('login');
        }

        // Simular historial de accesos (en producción sería de tabla de logs)
        $historial = [
            [
                'id' => 1,
                'ip_address' => '192.168.1.100',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'fecha_acceso' => now()->format('Y-m-d H:i:s'),
                'exitoso' => true,
                'session_duration' => '2h 30m',
            ],
            [
                'id' => 2,
                'ip_address' => '192.168.1.100',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'fecha_acceso' => now()->subDays(1)->format('Y-m-d H:i:s'),
                'exitoso' => true,
                'session_duration' => '1h 45m',
            ],
            [
                'id' => 3,
                'ip_address' => '192.168.1.101',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
                'fecha_acceso' => now()->subDays(2)->format('Y-m-d H:i:s'),
                'exitoso' => false,
                'session_duration' => null,
            ],
        ];

        // Paginación
        $perPage = $request->input('per_page', 10);
        $currentPage = $request->input('page', 1);
        $total = count($historial);
        $items = array_slice($historial, ($currentPage - 1) * $perPage, $perPage);

        return Inertia::render('Profile/AccessHistory', [
            'historial' => $items,
            'pagination' => [
                'current_page' => $currentPage,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * Show user's roles and permissions.
     */
    public function rolesAndPermissions(): Response
    {
        $usuario = Auth::user();
        
        if (!$usuario) {
            return redirect()->route('login');
        }

        $usuario->load(['rol', 'usuarioRoles.rol', 'usuarioRoles.menuItem.modulo']);

        // Agrupar roles por módulo
        $rolesPorModulo = [];
        foreach ($usuario->usuarioRoles as $usuarioRol) {
            $moduloId = $usuarioRol->menuItem->modulo->id;
            
            if (!isset($rolesPorModulo[$moduloId])) {
                $rolesPorModulo[$moduloId] = [
                    'modulo' => $usuarioRol->menuItem->modulo,
                    'roles' => [],
                    'permisos_totales' => [
                        'crear' => 0,
                        'editar' => 0,
                        'eliminar' => 0,
                    ],
                ];
            }
            
            $rolesPorModulo[$moduloId]['roles'][] = [
                'id' => $usuarioRol->id,
                'rol' => $usuarioRol->rol,
                'menu_item' => $usuarioRol->menuItem,
                'permisos' => [
                    'per_crear' => $usuarioRol->per_crear,
                    'per_editar' => $usuarioRol->per_editar,
                    'per_eliminar' => $usuarioRol->per_eliminar,
                    'permisos_texto' => $usuarioRol->permisos_texto,
                ],
                'fecha_asignacion' => $usuarioRol->created_at->format('Y-m-d H:i:s'),
            ];

            // Contar permisos totales por módulo
            if ($usuarioRol->per_crear) $rolesPorModulo[$moduloId]['permisos_totales']['crear']++;
            if ($usuarioRol->per_editar) $rolesPorModulo[$moduloId]['permisos_totales']['editar']++;
            if ($usuarioRol->per_eliminar) $rolesPorModulo[$moduloId]['permisos_totales']['eliminar']++;
        }

        return Inertia::render('Profile/RolesAndPermissions', [
            'usuario' => [
                'id' => $usuario->id,
                'username' => $usuario->username,
                'email' => $usuario->email,
                'rol_principal' => $usuario->rol ? [
                    'id' => $usuario->rol->id,
                    'nombre' => $usuario->rol->nombre,
                    'codigo' => $usuario->rol->codigo,
                    'es_admin' => $usuario->rol->esAdmin(),
                    'es_contador' => $usuario->rol->esContador(),
                    'es_empleado' => $usuario->rol->esEmpleado(),
                ] : null,
            ],
            'rolesPorModulo' => array_values($rolesPorModulo),
            'stats' => [
                'total_roles' => $usuario->usuarioRoles->count(),
                'modulos_acceso' => count($rolesPorModulo),
                'permisos_crear' => $usuario->usuarioRoles->where('per_crear', true)->count(),
                'permisos_editar' => $usuario->usuarioRoles->where('per_editar', true)->count(),
                'permisos_eliminar' => $usuario->usuarioRoles->where('per_eliminar', true)->count(),
            ],
        ]);
    }

    /**
     * Update user's last access time.
     */
    public function updateLastAccess()
    {
        $usuario = Auth::user();
        
        if ($usuario) {
            $usuario->update(['ultimo_acceso' => now()]);
        }

        return response()->json(['success' => true]);
    }
}

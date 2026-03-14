<?php

namespace App\Http\Controllers\Parametrizacion;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Rol::withCount(['usuarios', 'rolMenuItems'])
                    ->orderBy('codigo');

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('nombre', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        // Paginación
        $roles = $query->paginate(10)
                      ->withQueryString()
                      ->through(function ($rol) {
                          return [
                              'id' => $rol->id,
                              'codigo' => $rol->codigo,
                              'nombre' => $rol->nombre,
                              'descripcion' => $rol->descripcion,
                              'nombre_con_codigo' => $rol->nombre_con_codigo,
                              'descripcion_corta' => $rol->descripcion_corta,
                              'total_usuarios' => $rol->total_usuarios,
                              'total_permisos' => $rol->total_permisos,
                              'es_admin' => $rol->esAdmin(),
                              'es_contador' => $rol->esContador(),
                              'es_empleado' => $rol->esEmpleado(),
                              'created_at' => $rol->created_at?->format('Y-m-d H:i:s'),
                              'updated_at' => $rol->updated_at?->format('Y-m-d H:i:s'),
                          ];
                      });

        return Inertia::render('Parametrizacion/Roles/Index', [
            'roles' => $roles,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Parametrizacion/Roles/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'codigo' => 'required|string|max:20|unique:rol,codigo',
            'nombre' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:500',
        ], [
            'codigo.required' => 'El código es obligatorio',
            'codigo.unique' => 'Este código ya está en uso',
            'codigo.max' => 'El código no puede superar 20 caracteres',
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max' => 'El nombre no puede superar 100 caracteres',
            'descripcion.max' => 'La descripción no puede superar 500 caracteres',
        ]);

        try {
            DB::beginTransaction();

            $rol = Rol::create($validated);

            DB::commit();

            return redirect()
                ->route('parametrizacion.roles.index')
                ->with('success', 'Rol creado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al crear el rol: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Rol $rol): Response
    {
        $rol->load([
            'usuarios:id,nombre,email',
            'rolMenuItems.menuItem.modulo:id,nombre',
            'rolMenuItems.menuItem:id,etiqueta,ruta_url,icono'
        ]);

        $rolData = [
            'id' => $rol->id,
            'codigo' => $rol->codigo,
            'nombre' => $rol->nombre,
            'descripcion' => $rol->descripcion,
            'nombre_con_codigo' => $rol->nombre_con_codigo,
            'descripcion_corta' => $rol->descripcion_corta,
            'total_usuarios' => $rol->total_usuarios,
            'total_permisos' => $rol->total_permisos,
            'es_admin' => $rol->esAdmin(),
            'es_contador' => $rol->esContador(),
            'es_empleado' => $rol->esEmpleado(),
            'usuarios' => $rol->usuarios->map(function ($usuario) {
                return [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'email' => $usuario->email,
                ];
            }),
            'permisos_por_modulo' => $rol->getPermisosPorModulo(),
            'modulos_permitidos' => $rol->getModulosPermitidos(),
            'created_at' => $rol->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $rol->updated_at?->format('Y-m-d H:i:s'),
        ];

        return Inertia::render('Parametrizacion/Roles/Show', [
            'rol' => $rolData,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Rol $rol): Response
    {
        return Inertia::render('Parametrizacion/Roles/Edit', [
            'rol' => [
                'id' => $rol->id,
                'codigo' => $rol->codigo,
                'nombre' => $rol->nombre,
                'descripcion' => $rol->descripcion,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Rol $rol)
    {
        $validated = $request->validate([
            'codigo' => 'required|string|max:20|unique:rol,codigo,' . $rol->id,
            'nombre' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:500',
        ], [
            'codigo.required' => 'El código es obligatorio',
            'codigo.unique' => 'Este código ya está en uso',
            'codigo.max' => 'El código no puede superar 20 caracteres',
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max' => 'El nombre no puede superar 100 caracteres',
            'descripcion.max' => 'La descripción no puede superar 500 caracteres',
        ]);

        try {
            DB::beginTransaction();

            $rol->update($validated);

            DB::commit();

            return redirect()
                ->route('parametrizacion.roles.index')
                ->with('success', 'Rol actualizado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->withErrors(['error' => 'Error al actualizar el rol: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Rol $rol)
    {
        try {
            DB::beginTransaction();

            // Verificar si tiene usuarios asignados
            if ($rol->usuarios()->exists()) {
                return back()->withErrors([
                    'error' => 'No se puede eliminar el rol porque tiene usuarios asignados'
                ]);
            }

            // Verificar si tiene permisos asignados
            if ($rol->rolMenuItems()->exists()) {
                return back()->withErrors([
                    'error' => 'No se puede eliminar el rol porque tiene permisos asignados'
                ]);
            }

            $rol->delete();

            DB::commit();

            return redirect()
                ->route('parametrizacion.roles.index')
                ->with('success', 'Rol eliminado correctamente');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors([
                'error' => 'Error al eliminar el rol: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get roles for API/Select
     */
    public function apiIndex(Request $request)
    {
        $roles = Rol::orderBy('codigo')
                    ->when($request->filled('search'), function ($query) use ($request) {
                        $search = $request->input('search');
                        $query->where(function ($q) use ($search) {
                            $q->where('codigo', 'like', "%{$search}%")
                              ->orWhere('nombre', 'like', "%{$search}%");
                        });
                    })
                    ->limit(50)
                    ->get(['id', 'codigo', 'nombre', 'descripcion']);

        return response()->json($roles);
    }
}

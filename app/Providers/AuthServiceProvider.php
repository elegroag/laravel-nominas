<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Usuario;
use App\Models\Rol;
use App\Models\MenuItem;
use App\Models\UsuarioRol;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Definir Gates para permisos básicos
        $this->defineGates();
    }

    /**
     * Define the application's gates.
     */
    protected function defineGates(): void
    {
        // Gate para administradores
        Gate::define('admin', function (Usuario $user) {
            return $this->userIsAdmin($user);
        });

        // Gate para contadores
        Gate::define('contador', function (Usuario $user) {
            return $this->userHasRole($user, 'contador');
        });

        // Gate para empleados
        Gate::define('empleado', function (Usuario $user) {
            return $this->userHasRole($user, 'empleado');
        });

        // Gates para permisos específicos
        Gate::define('crear-usuarios', function (Usuario $user) {
            return $this->userHasPermission($user, 'per_crear', 'Usuarios');
        });

        Gate::define('editar-usuarios', function (Usuario $user) {
            return $this->userHasPermission($user, 'per_editar', 'Usuarios');
        });

        Gate::define('eliminar-usuarios', function (Usuario $user) {
            return $this->userHasPermission($user, 'per_eliminar', 'Usuarios');
        });

        // Gates para gestión de roles
        Gate::define('gestionar-roles', function (Usuario $user) {
            return $this->userHasPermission($user, 'per_crear', 'Parametrización') ||
                   $this->userHasPermission($user, 'per_editar', 'Parametrización');
        });

        // Gates para módulos específicos
        foreach ($this->getAvailableModules() as $module) {
            Gate::define("{$module}-access", function (Usuario $user) use ($module) {
                return $this->userHasModuleAccess($user, $module);
            });

            Gate::define("{$module}-create", function (Usuario $user) use ($module) {
                return $this->userHasPermission($user, 'per_crear', $module);
            });

            Gate::define("{$module}-edit", function (Usuario $user) use ($module) {
                return $this->userHasPermission($user, 'per_editar', $module);
            });

            Gate::define("{$module}-delete", function (Usuario $user) use ($module) {
                return $this->userHasPermission($user, 'per_eliminar', $module);
            });
        }

        // Gate para ver perfil propio
        Gate::define('view-own-profile', function (Usuario $user, $profileUser) {
            return $user->id === $profileUser->id;
        });

        // Gate para editar perfil propio
        Gate::define('edit-own-profile', function (Usuario $user, $profileUser) {
            return $user->id === $profileUser->id;
        });

        // Gate para acceso a dashboard
        Gate::define('dashboard-access', function (Usuario $user) {
            return $user->activo;
        });
    }

    /**
     * Check if user is admin.
     */
    protected function userIsAdmin(Usuario $user): bool
    {
        // Verificar rol principal
        if ($user->rol && $user->rol->esAdmin()) {
            return true;
        }

        // Verificar roles asignados
        foreach ($user->usuarioRoles as $usuarioRol) {
            if ($usuarioRol->rol->esAdmin()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has specific role.
     */
    protected function userHasRole(Usuario $user, string $roleCode): bool
    {
        // Verificar rol principal
        if ($user->rol && $user->rol->codigo === $roleCode) {
            return true;
        }

        // Verificar roles asignados
        foreach ($user->usuarioRoles as $usuarioRol) {
            if ($usuarioRol->rol->codigo === $roleCode) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has specific permission in a module.
     */
    protected function userHasPermission(Usuario $user, string $permission, string $module): bool
    {
        // Los administradores tienen todos los permisos
        if ($this->userIsAdmin($user)) {
            return true;
        }

        // Buscar el permiso específico en el módulo
        return $user->usuarioRoles()
            ->whereHas('menuItem.modulo', function ($query) use ($module) {
                $query->where('nombre', $module);
            })
            ->where($permission, true)
            ->exists();
    }

    /**
     * Check if user has access to a module.
     */
    protected function userHasModuleAccess(Usuario $user, string $module): bool
    {
        // Los administradores tienen acceso a todos los módulos
        if ($this->userIsAdmin($user)) {
            return true;
        }

        // Verificar si tiene cualquier permiso en el módulo
        return $user->usuarioRoles()
            ->whereHas('menuItem.modulo', function ($query) use ($module) {
                $query->where('nombre', $module);
            })
            ->where(function ($query) {
                $query->where('per_crear', true)
                      ->orWhere('per_editar', true)
                      ->orWhere('per_eliminar', true);
            })
            ->exists();
    }

    /**
     * Get available modules in the system.
     */
    protected function getAvailableModules(): array
    {
        // Esto podría venir de la base de datos o configuración
        return [
            'Usuarios',
            'Parametrización',
            'Nómina',
            'Reportes',
            'Contabilidad',
            'Tesorería',
        ];
    }

    /**
     * Define dynamic gates for menu items.
     */
    protected function defineMenuGates(): void
    {
        MenuItem::with('modulo')->chunk(100, function ($menuItems) {
            foreach ($menuItems as $menuItem) {
                $gateName = "menu-{$menuItem->id}";
                
                Gate::define($gateName, function (Usuario $user) use ($menuItem) {
                    return $this->userHasMenuItemAccess($user, $menuItem->id);
                });
            }
        });
    }

    /**
     * Check if user has access to a specific menu item.
     */
    protected function userHasMenuItemAccess(Usuario $user, int $menuItemId): bool
    {
        // Los administradores tienen acceso a todo
        if ($this->userIsAdmin($user)) {
            return true;
        }

        // Verificar acceso específico al menu item
        return $user->usuarioRoles()
            ->where('menu_item_id', $menuItemId)
            ->where(function ($query) {
                $query->where('per_crear', true)
                      ->orWhere('per_editar', true)
                      ->orWhere('per_eliminar', true);
            })
            ->exists();
    }
}

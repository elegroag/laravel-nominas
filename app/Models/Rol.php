<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Rol extends Model
{
    use HasFactory;

    protected $table = 'rol';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
    ];

    // Relationships
    public function usuarios()
    {
        return $this->belongsToMany(Usuario::class, 'usuario_rol')
                    ->withPivot('empresa_id', 'created_at');
    }

    public function usuarioRoles()
    {
        return $this->hasMany(UsuarioRol::class);
    }

    public function rolMenuItems()
    {
        return $this->hasMany(RolMenuItem::class);
    }

    public function menuItems()
    {
        return $this->belongsToMany(MenuItem::class, 'rol_menu_item')
                    ->withPivot('per_crear', 'per_editar', 'per_eliminar');
    }

    // Scopes
    public function scopePorCodigo($query, string $codigo)
    {
        return $query->where('codigo', $codigo);
    }

    // Accessors
    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getDescripcionCortaAttribute(): string
    {
        return \Illuminate\Support\Str::limit($this->descripcion ?? '', 50);
    }

    public function getTotalUsuariosAttribute(): int
    {
        return $this->usuarios()->count();
    }

    public function getTotalPermisosAttribute(): int
    {
        return $this->rolMenuItems()->count();
    }

    // Methods
    public function esAdmin(): bool
    {
        return $this->codigo === 'ADMIN';
    }

    public function esContador(): bool
    {
        return $this->codigo === 'CONTADOR';
    }

    public function esEmpleado(): bool
    {
        return $this->codigo === 'EMPLEADO';
    }

    public function tienePermiso(int $menuItemId, string $permiso): bool
    {
        return $this->rolMenuItems()
                   ->where('menu_item_id', $menuItemId)
                   ->where($permiso, true)
                   ->exists();
    }

    public function puedeCrear(int $menuItemId): bool
    {
        return $this->tienePermiso($menuItemId, 'per_crear');
    }

    public function puedeEditar(int $menuItemId): bool
    {
        return $this->tienePermiso($menuItemId, 'per_editar');
    }

    public function puedeEliminar(int $menuItemId): bool
    {
        return $this->tienePermiso($menuItemId, 'per_eliminar');
    }

    public function asignarPermiso(int $menuItemId, array $permisos): void
    {
        $rolMenuItem = $this->rolMenuItems()
                           ->firstOrNew(['menu_item_id' => $menuItemId]);

        $rolMenuItem->per_crear = $permisos['per_crear'] ?? false;
        $rolMenuItem->per_editar = $permisos['per_editar'] ?? false;
        $rolMenuItem->per_eliminar = $permisos['per_eliminar'] ?? false;
        $rolMenuItem->save();
    }

    public function revocarPermiso(int $menuItemId): void
    {
        $this->rolMenuItems()
             ->where('menu_item_id', $menuItemId)
             ->delete();
    }

    public function revocarTodosLosPermisos(): void
    {
        $this->rolMenuItems()->delete();
    }

    public function getPermisosPorModulo(): array
    {
        $permisos = [];
        
        $this->rolMenuItems()
             ->with('menuItem.modulo')
             ->get()
             ->each(function ($rolMenuItem) use (&$permisos) {
                 $moduloId = $rolMenuItem->menuItem->modulo_id;
                 $moduloNombre = $rolMenuItem->menuItem->modulo->nombre;
                 
                 if (!isset($permisos[$moduloId])) {
                     $permisos[$moduloId] = [
                         'modulo' => $moduloNombre,
                         'items' => []
                     ];
                 }
                 
                 $permisos[$moduloId]['items'][] = [
                     'menu_item_id' => $rolMenuItem->menu_item_id,
                     'etiqueta' => $rolMenuItem->menuItem->etiqueta,
                     'ruta_url' => $rolMenuItem->menuItem->ruta_url,
                     'per_crear' => $rolMenuItem->per_crear,
                     'per_editar' => $rolMenuItem->per_editar,
                     'per_eliminar' => $rolMenuItem->per_eliminar,
                 ];
             });
        
        return $permisos;
    }

    public function tieneAccesoAModulo(int $moduloId): bool
    {
        return $this->rolMenuItems()
                   ->whereHas('menuItem', function ($q) use ($moduloId) {
                       $q->where('modulo_id', $moduloId);
                   })
                   ->exists();
    }

    public function getModulosPermitidos(): array
    {
        return $this->rolMenuItems()
                   ->with('menuItem.modulo')
                   ->get()
                   ->pluck('menuItem.modulo')
                   ->unique('id')
                   ->values()
                   ->toArray();
    }
}

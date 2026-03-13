<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RolMenuItem extends Model
{
    use HasFactory;

    protected $table = 'rol_menu_item';

    protected $fillable = [
        'rol_id',
        'menu_item_id',
        'per_crear',
        'per_editar',
        'per_eliminar',
    ];

    protected $casts = [
        'per_crear' => 'boolean',
        'per_editar' => 'boolean',
        'per_eliminar' => 'boolean',
    ];

    public $timestamps = false;

    // Relationships
    public function rol()
    {
        return $this->belongsTo(Rol::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    // Scopes
    public function scopePorRol($query, int $rolId)
    {
        return $query->where('rol_id', $rolId);
    }

    public function scopePorMenuItem($query, int $menuItemId)
    {
        return $query->where('menu_item_id', $menuItemId);
    }

    public function scopeConPermisoCrear($query)
    {
        return $query->where('per_crear', true);
    }

    public function scopeConPermisoEditar($query)
    {
        return $query->where('per_editar', true);
    }

    public function scopeConPermisoEliminar($query)
    {
        return $query->where('per_eliminar', true);
    }

    public function scopeConCualquierPermiso($query)
    {
        return $query->where(function ($q) {
            $q->where('per_crear', true)
              ->orWhere('per_editar', true)
              ->orWhere('per_eliminar', true);
        });
    }

    // Accessors
    public function getDescripcionCompletaAttribute(): string
    {
        $rol = $this->rol->nombre;
        $item = $this->menuItem->etiqueta;
        $permisos = [];
        
        if ($this->per_crear) $permisos[] = 'Crear';
        if ($this->per_editar) $permisos[] = 'Editar';
        if ($this->per_eliminar) $permisos[] = 'Eliminar';
        
        $permisosTexto = empty($permisos) ? 'Sin permisos' : implode(', ', $permisos);
        
        return "{$rol} - {$item} [{$permisosTexto}]";
    }

    public function getPermisosTextoAttribute(): string
    {
        $permisos = [];
        
        if ($this->per_crear) $permisos[] = 'Crear';
        if ($this->per_editar) $permisos[] = 'Editar';
        if ($this->per_eliminar) $permisos[] = 'Eliminar';
        
        return empty($permisos) ? 'Ninguno' : implode(', ', $permisos);
    }

    public function getTienePermisosAttribute(): bool
    {
        return $this->per_crear || $this->per_editar || $this->per_eliminar;
    }

    public function getTodosLosPermisosAttribute(): bool
    {
        return $this->per_crear && $this->per_editar && $this->per_eliminar;
    }

    // Methods
    public function puedeCrear(): bool
    {
        return $this->per_crear;
    }

    public function puedeEditar(): bool
    {
        return $this->per_editar;
    }

    public function puedeEliminar(): bool
    {
        return $this->per_eliminar;
    }

    public function tieneCualquierPermiso(): bool
    {
        return $this->tiene_permisos;
    }

    public function tieneTodosLosPermisos(): bool
    {
        return $this->todos_los_permisos;
    }

    public function otorgarPermisoCrear(): void
    {
        $this->per_crear = true;
        $this->save();
    }

    public function otorgarPermisoEditar(): void
    {
        $this->per_editar = true;
        $this->save();
    }

    public function otorgarPermisoEliminar(): void
    {
        $this->per_eliminar = true;
        $this->save();
    }

    public function revocarPermisoCrear(): void
    {
        $this->per_crear = false;
        $this->save();
    }

    public function revocarPermisoEditar(): void
    {
        $this->per_editar = false;
        $this->save();
    }

    public function revocarPermisoEliminar(): void
    {
        $this->per_eliminar = false;
        $this->save();
    }

    public function otorgarTodosLosPermisos(): void
    {
        $this->per_crear = true;
        $this->per_editar = true;
        $this->per_eliminar = true;
        $this->save();
    }

    public function revocarTodosLosPermisos(): void
    {
        $this->per_crear = false;
        $this->per_editar = false;
        $this->per_eliminar = false;
        $this->save();
    }

    public function actualizarPermisos(array $permisos): void
    {
        $this->per_crear = $permisos['per_crear'] ?? false;
        $this->per_editar = $permisos['per_editar'] ?? false;
        $this->per_eliminar = $permisos['per_eliminar'] ?? false;
        $this->save();
    }

    public static function asignarPermisos(int $rolId, int $menuItemId, array $permisos): self
    {
        return static::updateOrCreate(
            ['rol_id' => $rolId, 'menu_item_id' => $menuItemId],
            [
                'per_crear' => $permisos['per_crear'] ?? false,
                'per_editar' => $permisos['per_editar'] ?? false,
                'per_eliminar' => $permisos['per_eliminar'] ?? false,
            ]
        );
    }

    public static function revocarPermisos(int $rolId, int $menuItemId): bool
    {
        return static::where('rol_id', $rolId)
                    ->where('menu_item_id', $menuItemId)
                    ->delete() > 0;
    }

    public static function rolTienePermiso(int $rolId, int $menuItemId, string $permiso): bool
    {
        return static::where('rol_id', $rolId)
                    ->where('menu_item_id', $menuItemId)
                    ->where($permiso, true)
                    ->exists();
    }

    public static function getPermisosDeRol(int $rolId): array
    {
        return static::porRol($rolId)
                   ->with(['menuItem' => function ($q) {
                       $q->with('modulo');
                   }])
                   ->get()
                   ->groupBy(function ($item) {
                       return $item->menuItem->modulo->nombre;
                   })
                   ->toArray();
    }

    public static function getItemsPermitidosPorRol(int $rolId): array
    {
        return static::porRol($rolId)
                   ->conCualquierPermiso()
                   ->with('menuItem')
                   ->get()
                   ->pluck('menuItem')
                   ->unique('id')
                   ->values()
                   ->toArray();
    }

    public static function getRolesConPermiso(int $menuItemId, string $permiso): array
    {
        return static::porMenuItem($menuItemId)
                   ->where($permiso, true)
                   ->with('rol')
                   ->get()
                   ->pluck('rol')
                   ->toArray();
    }
}

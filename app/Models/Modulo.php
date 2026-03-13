<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Modulo extends Model
{
    use HasFactory;

    protected $table = 'modulo';

    protected $fillable = [
        'nombre',
        'icono',
        'color',
        'orden',
        'activo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    // Relationships
    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }

    public function menuItemsRaices()
    {
        return $this->hasMany(MenuItem::class)->whereNull('padre_id');
    }

    public function rolMenuItems()
    {
        return $this->hasManyThrough(RolMenuItem::class, MenuItem::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeInactivos($query)
    {
        return $query->where('activo', false);
    }

    public function scopePorOrden($query)
    {
        return $query->orderBy('orden');
    }

    // Accessors
    public function getNombreConIconoAttribute(): string
    {
        if ($this->icono) {
            return "{$this->icono} {$this->nombre}";
        }
        
        return $this->nombre;
    }

    public function getTotalItemsAttribute(): int
    {
        return $this->menuItems()->count();
    }

    public function getTotalItemsActivosAttribute(): int
    {
        return $this->menuItems()->where('activo', true)->count();
    }

    public function getEstiloColorAttribute(): string
    {
        return $this->color ?? '#6c757d';
    }

    // Methods
    public function esActivo(): bool
    {
        return $this->activo;
    }

    public function esInactivo(): bool
    {
        return !$this->activo;
    }

    public function activar(): void
    {
        $this->activo = true;
        $this->save();
    }

    public function desactivar(): void
    {
        $this->activo = false;
        $this->save();
    }

    public function tieneIcono(): bool
    {
        return !empty($this->icono);
    }

    public function tieneColor(): bool
    {
        return !empty($this->color);
    }

    public function tieneItems(): bool
    {
        return $this->menuItems()->exists();
    }

    public function tieneItemsActivos(): bool
    {
        return $this->menuItems()->where('activo', true)->exists();
    }

    public function getArbolItems(): array
    {
        return $this->menuItemsRaices()
                   ->with('hijos.hijos')
                   ->orderBy('orden')
                   ->get()
                   ->toArray();
    }

    public function agregarItem(array $datos): MenuItem
    {
        $datos['modulo_id'] = $this->id;
        $datos['orden'] = $datos['orden'] ?? $this->getSiguienteOrden();
        
        return $this->menuItems()->create($datos);
    }

    public function getSiguienteOrden(): int
    {
        $ultimoOrden = $this->menuItems()->max('orden');
        return $ultimoOrden ? $ultimoOrden + 1 : 1;
    }

    public function reorganizarOrden(): void
    {
        $items = $this->menuItems()->orderBy('orden')->get();
        
        foreach ($items as $index => $item) {
            $item->update(['orden' => $index + 1]);
        }
    }

    public function getItemsPorRol(int $rolId): array
    {
        return $this->rolMenuItems()
                   ->where('rol_id', $rolId)
                   ->with('menuItem')
                   ->get()
                   ->pluck('menuItem')
                   ->toArray();
    }

    public function tieneAccesoPorRol(int $rolId): bool
    {
        return $this->rolMenuItems()
                   ->where('rol_id', $rolId)
                   ->exists();
    }

    public function getItemsAccesiblesPorUsuario(Usuario $usuario): array
    {
        $rolesIds = $usuario->roles()->pluck('id');
        
        return $this->rolMenuItems()
                   ->whereIn('rol_id', $rolesIds)
                   ->with('menuItem')
                   ->get()
                   ->pluck('menuItem')
                   ->unique('id')
                   ->values()
                   ->toArray();
    }

    public static function getModulosActivos(): array
    {
        return static::activos()
                   ->porOrden()
                   ->with(['menuItems' => function ($query) {
                       $query->activos()->orderBy('orden');
                   }])
                   ->get()
                   ->toArray();
    }

    public static function getModulosConAcceso(Usuario $usuario): array
    {
        $rolesIds = $usuario->roles()->pluck('id');
        
        return static::activos()
                   ->porOrden()
                   ->whereHas('rolMenuItems', function ($query) use ($rolesIds) {
                       $query->whereIn('rol_id', $rolesIds);
                   })
                   ->with(['menuItems' => function ($query) use ($rolesIds) {
                       $query->activos()
                             ->orderBy('orden')
                             ->whereHas('rolMenuItems', function ($q) use ($rolesIds) {
                                 $q->whereIn('rol_id', $rolesIds);
                             });
                   }])
                   ->get()
                   ->toArray();
    }
}

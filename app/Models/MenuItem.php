<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MenuItem extends Model
{
    use HasFactory;

    protected $table = 'menu_item';

    protected $fillable = [
        'modulo_id',
        'padre_id',
        'etiqueta',
        'descripcion',
        'controller',
        'action',
        'ruta_url',
        'icono',
        'es_cabecera',
        'orden',
        'activo',
    ];

    protected $casts = [
        'es_cabecera' => 'boolean',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    // Relationships
    public function modulo()
    {
        return $this->belongsTo(Modulo::class);
    }

    public function padre()
    {
        return $this->belongsTo(MenuItem::class, 'padre_id');
    }

    public function hijos()
    {
        return $this->hasMany(MenuItem::class, 'padre_id');
    }

    public function hijosActivos()
    {
        return $this->hasMany(MenuItem::class, 'padre_id')->where('activo', true);
    }

    public function rolMenuItems()
    {
        return $this->hasMany(RolMenuItem::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Rol::class, 'rol_menu_item')
                    ->withPivot('per_crear', 'per_editar', 'per_eliminar');
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeCabeceras($query)
    {
        return $query->where('es_cabecera', true);
    }

    public function scopeNoCabeceras($query)
    {
        return $query->where('es_cabecera', false);
    }

    public function scopeRaices($query)
    {
        return $query->whereNull('padre_id');
    }

    public function scopePorModulo($query, int $moduloId)
    {
        return $query->where('modulo_id', $moduloId);
    }

    public function scopePorPadre($query, ?int $padreId)
    {
        return $query->where('padre_id', $padreId);
    }

    public function scopePorOrden($query)
    {
        return $query->orderBy('orden');
    }

    // Accessors
    public function getEtiquetaConIconoAttribute(): string
    {
        if ($this->icono) {
            return "{$this->icono} {$this->etiqueta}";
        }
        
        return $this->etiqueta;
    }

    public function getRutaCompletaAttribute(): string
    {
        if ($this->ruta_url) {
            return $this->ruta_url;
        }
        
        if ($this->controller && $this->action) {
            return route("{$this->controller}.{$this->action}");
        }
        
        return '#';
    }

    public function getNivelAttribute(): int
    {
        $nivel = 0;
        $padre = $this->padre;
        
        while ($padre) {
            $nivel++;
            $padre = $padre->padre;
        }
        
        return $nivel;
    }

    public function getEsHojaAttribute(): bool
    {
        return $this->hijos()->count() === 0;
    }

    public function getTieneHijosAttribute(): bool
    {
        return $this->hijos()->count() > 0;
    }

    public function getTieneHijosActivosAttribute(): bool
    {
        return $this->hijosActivos()->count() > 0;
    }

    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->etiqueta;
        
        if ($this->descripcion) {
            $desc .= " - {$this->descripcion}";
        }
        
        if ($this->modulo) {
            $desc .= " [{$this->modulo->nombre}]";
        }
        
        return $desc;
    }

    // Methods
    public function esActivo(): bool
    {
        return $this->activo;
    }

    public function esCabecera(): bool
    {
        return $this->es_cabecera;
    }

    public function esRaiz(): bool
    {
        return is_null($this->padre_id);
    }

    public function esHoja(): bool
    {
        return $this->es_hoja;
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

    public function marcarComoCabecera(): void
    {
        $this->es_cabecera = true;
        $this->save();
    }

    public function desmarcarComoCabecera(): void
    {
        $this->es_cabecera = false;
        $this->save();
    }

    public function tieneIcono(): bool
    {
        return !empty($this->icono);
    }

    public function tieneRuta(): bool
    {
        return !empty($this->ruta_url) || (!empty($this->controller) && !empty($this->action));
    }

    public function getArbolHijos(): array
    {
        return $this->hijos()
                   ->activos()
                   ->with('hijosActivos')
                   ->porOrden()
                   ->get()
                   ->toArray();
    }

    public function getRutaCompletaJerarquia(): string
    {
        $ruta = [$this->etiqueta];
        $padre = $this->padre;
        
        while ($padre) {
            array_unshift($ruta, $padre->etiqueta);
            $padre = $padre->padre;
        }
        
        return implode(' > ', $ruta);
    }

    public function moverHijoDe(?int $nuevoPadreId): void
    {
        $this->padre_id = $nuevoPadreId;
        $this->save();
    }

    public function getSiguienteOrdenHermano(): int
    {
        $query = $this->newQuery();
        
        if ($this->padre_id) {
            $query->where('padre_id', $this->padre_id);
        } else {
            $query->whereNull('padre_id');
        }
        
        $ultimoOrden = $query->max('orden');
        return $ultimoOrden ? $ultimoOrden + 1 : 1;
    }

    public function tieneAccesoPorRol(int $rolId): bool
    {
        return $this->rolMenuItems()
                   ->where('rol_id', $rolId)
                   ->exists();
    }

    public function getPermisosPorRol(int $rolId): ?array
    {
        $rolMenuItem = $this->rolMenuItems()
                           ->where('rol_id', $rolId)
                           ->first();
        
        if (!$rolMenuItem) {
            return null;
        }
        
        return [
            'per_crear' => $rolMenuItem->per_crear,
            'per_editar' => $rolMenuItem->per_editar,
            'per_eliminar' => $rolMenuItem->per_eliminar,
        ];
    }

    public static function getArbolPorModulo(int $moduloId): array
    {
        return static::porModulo($moduloId)
                   ->activos()
                   ->raices()
                   ->with(['hijosActivos.hijosActivos'])
                   ->porOrden()
                   ->get()
                   ->toArray();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CentroCosto extends Model
{
    use HasFactory;

    protected $table = 'centro_costo';

    protected $fillable = [
        'empresa_id',
        'codigo',
        'nombre',
        'padre_id',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    // Relationships
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function padre()
    {
        return $this->belongsTo(CentroCosto::class, 'padre_id');
    }

    public function hijos()
    {
        return $this->hasMany(CentroCosto::class, 'padre_id');
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeRaices($query)
    {
        return $query->whereNull('padre_id');
    }

    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    // Accessors
    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getRutaCompletaAttribute(): string
    {
        $ruta = [$this->nombre];
        $padre = $this->padre;

        while ($padre) {
            array_unshift($ruta, $padre->nombre);
            $padre = $padre->padre;
        }

        return implode(' > ', $ruta);
    }

    // Methods
    public function esRaiz(): bool
    {
        return is_null($this->padre_id);
    }

    public function tieneHijos(): bool
    {
        return $this->hijos()->count() > 0;
    }

    public function getArbolHijos(): array
    {
        return $this->hijos()->with('hijos')->get()->toArray();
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
}

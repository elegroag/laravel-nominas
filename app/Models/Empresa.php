<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Empresa extends Model
{
    use HasFactory;

    protected $table = 'empresa';

    protected $fillable = [
        'nit',
        'razon_social',
        'codigo_pais',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'created_at' => 'datetime',
    ];

    protected $hidden = [
        'created_at',
    ];

    // Relationships
    public function centrosCosto()
    {
        return $this->hasMany(CentroCosto::class);
    }

    public function cargos()
    {
        return $this->hasMany(Cargo::class);
    }

    public function periodosNomina()
    {
        return $this->hasMany(PeriodoNomina::class);
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    public function liquidaciones()
    {
        return $this->hasMany(Liquidacion::class);
    }

    public function liquidacionesSS()
    {
        return $this->hasMany(LiquidacionSS::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopePorPais($query, string $pais)
    {
        return $query->where('codigo_pais', $pais);
    }

    // Accessors
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->razon_social} ({$this->nit})";
    }

    // Methods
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

    public function esActiva(): bool
    {
        return $this->activo;
    }
}

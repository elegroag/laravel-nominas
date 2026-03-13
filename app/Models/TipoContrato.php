<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TipoContrato extends Model
{
    use HasFactory;

    protected $table = 'tipo_contrato';

    protected $fillable = [
        'codigo',
        'nombre',
        'aplica_prestaciones',
        'aplica_seguridad',
    ];

    protected $casts = [
        'aplica_prestaciones' => 'boolean',
        'aplica_seguridad' => 'boolean',
    ];

    // Relationships
    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    // Scopes
    public function scopeConPrestaciones($query)
    {
        return $query->where('aplica_prestaciones', true);
    }

    public function scopeConSeguridad($query)
    {
        return $query->where('aplica_seguridad', true);
    }

    public function scopePrestacionServicios($query)
    {
        return $query->where('codigo', 'PREST');
    }

    // Accessors
    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->nombre;

        if (!$this->aplica_prestaciones) {
            $desc .= ' (Sin prestaciones)';
        }

        if (!$this->aplica_seguridad) {
            $desc .= ' (Sin seguridad social)';
        }

        return $desc;
    }

    // Methods
    public function esTerminoIndefinido(): bool
    {
        return $this->codigo === 'INDEF';
    }

    public function esTerminoFijo(): bool
    {
        return $this->codigo === 'FIJO';
    }

    public function esPrestacionServicios(): bool
    {
        return $this->codigo === 'PREST';
    }

    public function tienePrestaciones(): bool
    {
        return $this->aplica_prestaciones;
    }

    public function tieneSeguridadSocial(): bool
    {
        return $this->aplica_seguridad;
    }

    public function esLaboral(): bool
    {
        return $this->tienePrestaciones() || $this->tieneSeguridadSocial();
    }
}

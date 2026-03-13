<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Concepto extends Model
{
    use HasFactory;

    protected $table = 'concepto';

    protected $fillable = [
        'codigo',
        'nombre',
        'naturaleza',
        'tipo',
        'formula',
        'base_calculo',
        'afecta_ibc',
        'afecta_retfuente',
        'orden_calculo',
        'activo',
    ];

    protected $casts = [
        'afecta_ibc' => 'boolean',
        'afecta_retfuente' => 'boolean',
        'orden_calculo' => 'integer',
        'activo' => 'boolean',
    ];

    // Constants
    const NATURALEZA_DEVENGADO = 'DEVENGADO';
    const NATURALEZA_DEDUCCION = 'DEDUCCION';

    const TIPO_SALARIAL = 'SALARIAL';
    const TIPO_NO_SALARIAL = 'NO_SALARIAL';
    const TIPO_SEGURIDAD_SOCIAL = 'SEGURIDAD_SOCIAL';
    const TIPO_PRESTACION = 'PRESTACION';
    const TIPO_BONIFICACION = 'BONIFICACION';

    // Relationships
    public function conceptoEmpresas()
    {
        return $this->hasMany(ConceptoEmpresa::class);
    }

    public function tipoNovedades()
    {
        return $this->hasMany(TipoNovedad::class);
    }

    public function liquidacionDetalles()
    {
        return $this->hasMany(LiquidacionDetalle::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeDevengados($query)
    {
        return $query->where('naturaleza', self::NATURALEZA_DEVENGADO);
    }

    public function scopeDeducciones($query)
    {
        return $query->where('naturaleza', self::NATURALEZA_DEDUCCION);
    }

    public function scopePorTipo($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    public function scopeAfectanIBC($query)
    {
        return $query->where('afecta_ibc', true);
    }

    public function scopeAfectanRetfuente($query)
    {
        return $query->where('afecta_retfuente', true);
    }

    public function scopePorOrden($query)
    {
        return $query->orderBy('orden_calculo');
    }

    // Accessors
    public function getNaturalezaTextoAttribute(): string
    {
        return match($this->naturaleza) {
            self::NATURALEZA_DEVENGADO => 'Devengado',
            self::NATURALEZA_DEDUCCION => 'Deducción',
            default => 'No especificado',
        };
    }

    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getDescripcionCompletaAttribute(): string
    {
        $desc = "{$this->nombre_con_codigo} ({$this->naturaleza_texto})";
        
        if ($this->afecta_ibc) {
            $desc .= ' [Afecta IBC]';
        }
        
        if ($this->afecta_retfuente) {
            $desc .= ' [Afecta Retfuente]';
        }
        
        return $desc;
    }

    // Methods
    public function esDevengado(): bool
    {
        return $this->naturaleza === self::NATURALEZA_DEVENGADO;
    }

    public function esDeduccion(): bool
    {
        return $this->naturaleza === self::NATURALEZA_DEDUCCION;
    }

    public function esSalario(): bool
    {
        return $this->tipo === self::TIPO_SALARIAL;
    }

    public function esNoSalarial(): bool
    {
        return $this->tipo === self::TIPO_NO_SALARIAL;
    }

    public function esSeguridadSocial(): bool
    {
        return $this->tipo === self::TIPO_SEGURIDAD_SOCIAL;
    }

    public function esPrestacion(): bool
    {
        return $this->tipo === self::TIPO_PRESTACION;
    }

    public function esBonificacion(): bool
    {
        return $this->tipo === self::TIPO_BONIFICACION;
    }

    public function afectaIBC(): bool
    {
        return $this->afecta_ibc;
    }

    public function afectaRetfuente(): bool
    {
        return $this->afecta_retfuente;
    }

    public function tieneFormula(): bool
    {
        return !empty($this->formula);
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

    public function calcularValor(array $variables): float
    {
        if (!$this->tieneFormula()) {
            return 0.0;
        }

        // Implementar motor de fórmulas aquí
        // Por ahora retornar 0 como placeholder
        return 0.0;
    }
}

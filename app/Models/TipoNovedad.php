<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TipoNovedad extends Model
{
    use HasFactory;

    protected $table = 'tipo_novedad';

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria',
        'concepto_id',
        'requiere_soporte',
        'descuenta_dias',
    ];

    protected $casts = [
        'requiere_soporte' => 'boolean',
        'descuenta_dias' => 'boolean',
    ];

    // Constants
    const CATEGORIA_HE = 'HE';
    const CATEGORIA_AUSENTISMO = 'AUSENTISMO';
    const CATEGORIA_VACACIONES = 'VACACIONES';
    const CATEGORIA_BONIFICACION = 'BONIFICACION';
    const CATEGORIA_DESCUENTO = 'DESCUENTO';

    // Relationships
    public function concepto()
    {
        return $this->belongsTo(Concepto::class);
    }

    public function novedades()
    {
        return $this->hasMany(Novedad::class);
    }

    // Scopes
    public function scopePorCategoria($query, string $categoria)
    {
        return $query->where('categoria', $categoria);
    }

    public function scopeHorasExtras($query)
    {
        return $query->where('categoria', self::CATEGORIA_HE);
    }

    public function scopeAusentismos($query)
    {
        return $query->where('categoria', self::CATEGORIA_AUSENTISMO);
    }

    public function scopeVacaciones($query)
    {
        return $query->where('categoria', self::CATEGORIA_VACACIONES);
    }

    public function scopeBonificaciones($query)
    {
        return $query->where('categoria', self::CATEGORIA_BONIFICACION);
    }

    public function scopeDescuentos($query)
    {
        return $query->where('categoria', self::CATEGORIA_DESCUENTO);
    }

    public function scopeRequierenSoporte($query)
    {
        return $query->where('requiere_soporte', true);
    }

    public function scopeDescuentanDias($query)
    {
        return $query->where('descuenta_dias', true);
    }

    // Accessors
    public function getCategoriaTextoAttribute(): string
    {
        return match($this->categoria) {
            self::CATEGORIA_HE => 'Horas Extra',
            self::CATEGORIA_AUSENTISMO => 'Ausentismo',
            self::CATEGORIA_VACACIONES => 'Vacaciones',
            self::CATEGORIA_BONIFICACION => 'Bonificación',
            self::CATEGORIA_DESCUENTO => 'Descuento',
            default => 'No especificado',
        };
    }

    public function getNombreConCategoriaAttribute(): string
    {
        return "{$this->nombre} ({$this->categoria_texto})";
    }

    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->nombre_con_categoria;
        
        if ($this->requiere_soporte) {
            $desc .= ' [Requiere soporte]';
        }
        
        if ($this->descuenta_dias) {
            $desc .= ' [Descuenta días]';
        }
        
        if ($this->concepto) {
            $desc .= " -> {$this->concepto->nombre}";
        }
        
        return $desc;
    }

    // Methods
    public function esHoraExtra(): bool
    {
        return $this->categoria === self::CATEGORIA_HE;
    }

    public function esAusentismo(): bool
    {
        return $this->categoria === self::CATEGORIA_AUSENTISMO;
    }

    public function esVacacion(): bool
    {
        return $this->categoria === self::CATEGORIA_VACACIONES;
    }

    public function esBonificacion(): bool
    {
        return $this->categoria === self::CATEGORIA_BONIFICACION;
    }

    public function esDescuento(): bool
    {
        return $this->categoria === self::CATEGORIA_DESCUENTO;
    }

    public function requiereSoporte(): bool
    {
        return $this->requiere_soporte;
    }

    public function descuentaDias(): bool
    {
        return $this->descuenta_dias;
    }

    public function tieneConceptoAsociado(): bool
    {
        return !is_null($this->concepto_id);
    }

    public function esCalculable(): bool
    {
        return $this->tieneConceptoAsociado() || $this->esHoraExtra();
    }

    public function getConceptoCalculo(): ?Concepto
    {
        if ($this->tieneConceptoAsociado()) {
            return $this->concepto;
        }
        
        // Para horas extra, buscar concepto por defecto
        if ($this->esHoraExtra()) {
            return Concepto::where('tipo', Concepto::TIPO_SALARIAL)
                           ->where('naturaleza', Concepto::NATURALEZA_DEVENGADO)
                           ->first();
        }
        
        return null;
    }
}

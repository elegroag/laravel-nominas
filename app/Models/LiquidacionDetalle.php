<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiquidacionDetalle extends Model
{
    use HasFactory;

    protected $table = 'liquidacion_detalle';

    protected $fillable = [
        'liquidacion_empleado_id',
        'concepto_id',
        'cantidad',
        'valor_unitario',
        'valor_total',
        'formula_aplicada',
    ];

    protected $casts = [
        'cantidad' => 'decimal:4',
        'valor_unitario' => 'decimal:6',
        'valor_total' => 'decimal:2',
    ];

    // Relationships
    public function liquidacionEmpleado()
    {
        return $this->belongsTo(LiquidacionEmpleado::class);
    }

    public function concepto()
    {
        return $this->belongsTo(Concepto::class);
    }

    // Scopes
    public function scopePorLiquidacionEmpleado($query, int $liquidacionEmpleadoId)
    {
        return $query->where('liquidacion_empleado_id', $liquidacionEmpleadoId);
    }

    public function scopePorConcepto($query, int $conceptoId)
    {
        return $query->where('concepto_id', $conceptoId);
    }

    public function scopeDevengados($query)
    {
        return $query->whereHas('concepto', function ($q) {
            $q->where('naturaleza', Concepto::NATURALEZA_DEVENGADO);
        });
    }

    public function scopeDeducciones($query)
    {
        return $query->whereHas('concepto', function ($q) {
            $q->where('naturaleza', Concepto::NATURALEZA_DEDUCCION);
        });
    }

    // Accessors
    public function getValorUnitarioFormateadoAttribute(): string
    {
        return '$' . number_format($this->valor_unitario, 2, ',', '.');
    }

    public function getValorTotalFormateadoAttribute(): string
    {
        return '$' . number_format($this->valor_total, 2, ',', '.');
    }

    public function getCantidadFormateadaAttribute(): string
    {
        return number_format($this->cantidad, 2, ',', '.');
    }

    public function getDescripcionAttribute(): string
    {
        $desc = $this->concepto->nombre;
        
        if ($this->cantidad) {
            $desc .= " ({$this->cantidad_formateada})";
        }
        
        return $desc;
    }

    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->concepto->nombre_con_codigo;
        
        if ($this->cantidad) {
            $desc .= " - Cantidad: {$this->cantidad_formateada}";
        }
        
        $desc .= " - Valor: {$this->valor_total_formateado}";
        
        return $desc;
    }

    // Methods
    public function esDevengado(): bool
    {
        return $this->concepto->esDevengado();
    }

    public function esDeduccion(): bool
    {
        return $this->concepto->esDeduccion();
    }

    public function tieneCantidad(): bool
    {
        return !is_null($this->cantidad) && $this->cantidad > 0;
    }

    public function tieneFormula(): bool
    {
        return !empty($this->formula_aplicada);
    }

    public function getEmpleado(): ?Empleado
    {
        return $this->liquidacionEmpleado?->contrato?->empleado;
    }

    public function getNombreEmpleadoAttribute(): string
    {
        return $this->empleado?->nombre_completo ?? 'Empleado no encontrado';
    }

    public function actualizarValor(float $nuevoValor): void
    {
        $this->valor_total = $nuevoValor;
        
        if ($this->tieneCantidad() && $this->cantidad > 0) {
            $this->valor_unitario = $nuevoValor / $this->cantidad;
        } else {
            $this->valor_unitario = $nuevoValor;
        }
        
        $this->save();
    }

    public function actualizarCantidad(float $nuevaCantidad): void
    {
        $this->cantidad = $nuevaCantidad;
        
        if ($nuevaCantidad > 0) {
            $this->valor_unitario = $this->valor_total / $nuevaCantidad;
        }
        
        $this->save();
    }

    public function getValorCalculado(): float
    {
        if ($this->tieneFormula()) {
            // Implementar motor de fórmulas aquí
            return $this->valor_total;
        }
        
        if ($this->tieneCantidad()) {
            return $this->valor_unitario * $this->cantidad;
        }
        
        return $this->valor_total;
    }

    public function esEditable(): bool
    {
        $liquidacion = $this->liquidacionEmpleado->liquidacion;
        return $liquidacion->estaPre() || $liquidacion->estaEnRevision();
    }

    public function puedeEliminarse(): bool
    {
        return $this->esEditable();
    }

    public function getObservacionAttribute(): string
    {
        $obs = [];
        
        if ($this->tieneFormula()) {
            $obs[] = "Fórmula: {$this->formula_aplicada}";
        }
        
        if ($this->tieneCantidad()) {
            $obs[] = "Cantidad: {$this->cantidad_formateada}";
            $obs[] = "Valor unitario: {$this->valor_unitario_formateado}";
        }
        
        return implode(' | ', $obs);
    }
}

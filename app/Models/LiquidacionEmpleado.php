<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiquidacionEmpleado extends Model
{
    use HasFactory;

    protected $table = 'liquidacion_empleado';

    protected $fillable = [
        'liquidacion_id',
        'contrato_id',
        'dias_trabajados',
        'salario_base',
        'ibc',
        'total_devengado',
        'total_deduccion',
        'neto_pagar',
    ];

    protected $casts = [
        'dias_trabajados' => 'decimal:2',
        'salario_base' => 'decimal:2',
        'ibc' => 'decimal:2',
        'total_devengado' => 'decimal:2',
        'total_deduccion' => 'decimal:2',
        'neto_pagar' => 'decimal:2',
    ];

    // Relationships
    public function liquidacion()
    {
        return $this->belongsTo(Liquidacion::class);
    }

    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }

    public function liquidacionDetalles()
    {
        return $this->hasMany(LiquidacionDetalle::class);
    }

    public function pagosEmpleado()
    {
        return $this->hasMany(PagoEmpleado::class);
    }

    // Scopes
    public function scopePorLiquidacion($query, int $liquidacionId)
    {
        return $query->where('liquidacion_id', $liquidacionId);
    }

    public function scopePorContrato($query, int $contratoId)
    {
        return $query->where('contrato_id', $contratoId);
    }

    public function scopePorEmpleado($query, int $empleadoId)
    {
        return $query->whereHas('contrato', function ($q) use ($empleadoId) {
            $q->where('empleado_id', $empleadoId);
        });
    }

    // Accessors
    public function getSalarioBaseFormateadoAttribute(): string
    {
        return '$' . number_format($this->salario_base, 2, ',', '.');
    }

    public function getIbcFormateadoAttribute(): string
    {
        return '$' . number_format($this->ibc, 2, ',', '.');
    }

    public function getTotalDevengadoFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_devengado, 2, ',', '.');
    }

    public function getTotalDeduccionFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_deduccion, 2, ',', '.');
    }

    public function getNetoPagarFormateadoAttribute(): string
    {
        return '$' . number_format($this->neto_pagar, 2, ',', '.');
    }

    public function getEmpleadoAttribute(): ?Empleado
    {
        return $this->contrato?->empleado;
    }

    public function getNombreEmpleadoAttribute(): string
    {
        return $this->empleado?->nombre_completo ?? 'Empleado no encontrado';
    }

    public function getDescripcionAttribute(): string
    {
        return "{$this->nombre_empleado} - {$this->dias_trabajados} días";
    }

    // Methods
    public function getDevengados(): float
    {
        return $this->liquidacionDetalles()
                   ->whereHas('concepto', function ($q) {
                       $q->where('naturaleza', Concepto::NATURALEZA_DEVENGADO);
                   })
                   ->sum('valor_total');
    }

    public function getDeducciones(): float
    {
        return $this->liquidacionDetalles()
                   ->whereHas('concepto', function ($q) {
                       $q->where('naturaleza', Concepto::NATURALEZA_DEDUCCION);
                   })
                   ->sum('valor_total');
    }

    public function recalcularTotales(): void
    {
        $this->total_devengado = $this->getDevengados();
        $this->total_deduccion = $this->getDeducciones();
        $this->neto_pagar = $this->total_devengado - $this->total_deduccion;
        $this->save();
    }

    public function tienePagos(): bool
    {
        return $this->pagosEmpleado()->exists();
    }

    public function getTotalPagadoAttribute(): float
    {
        return $this->pagosEmpleado()
                   ->where('estado', PagoEmpleado::ESTADO_CONFIRMADO)
                   ->sum('valor');
    }

    public function getSaldoPagarAttribute(): float
    {
        return $this->neto_pagar - $this->total_pagado;
    }

    public function estaPagadoTotalmente(): bool
    {
        return $this->saldo_pagar <= 0;
    }

    public function tienePagosParciales(): bool
    {
        return $this->total_pagado > 0 && !$this->estaPagadoTotalmente();
    }

    public function agregarDetalle(Concepto $concepto, float $valor, ?float $cantidad = null, ?string $formula = null): LiquidacionDetalle
    {
        return $this->liquidacionDetalles()->create([
            'concepto_id' => $concepto->id,
            'cantidad' => $cantidad,
            'valor_unitario' => $cantidad ? $valor / $cantidad : $valor,
            'valor_total' => $valor,
            'formula_aplicada' => $formula,
        ]);
    }

    public function getDetallePorConcepto(int $conceptoId): ?LiquidacionDetalle
    {
        return $this->liquidacionDetalles()
                   ->where('concepto_id', $conceptoId)
                   ->first();
    }

    public function actualizarDetalle(int $conceptoId, float $nuevoValor): bool
    {
        $detalle = $this->getDetallePorConcepto($conceptoId);
        
        if ($detalle) {
            $detalle->valor_total = $nuevoValor;
            $detalle->valor_unitario = $detalle->cantidad ? $nuevoValor / $detalle->cantidad : $nuevoValor;
            $detalle->save();
            return true;
        }
        
        return false;
    }

    public function eliminarDetalle(int $conceptoId): bool
    {
        $detalle = $this->getDetallePorConcepto($conceptoId);
        
        if ($detalle) {
            $detalle->delete();
            return true;
        }
        
        return false;
    }
}

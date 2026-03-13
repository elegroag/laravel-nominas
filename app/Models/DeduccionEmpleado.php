<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeduccionEmpleado extends Model
{
    use HasFactory;

    protected $table = 'deduccion_empleado';

    protected $fillable = [
        'contrato_id',
        'tipo_deduccion_id',
        'valor_cuota',
        'num_cuotas',
        'cuotas_pagadas',
        'fecha_inicio',
        'fecha_fin',
        'activa',
        'descripcion',
    ];

    protected $casts = [
        'valor_cuota' => 'decimal:2',
        'num_cuotas' => 'integer',
        'cuotas_pagadas' => 'integer',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'activa' => 'boolean',
    ];

    // Relationships
    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }

    public function tipoDeduccion()
    {
        return $this->belongsTo(TipoDeduccion::class);
    }

    public function pagosEmpleado()
    {
        return $this->hasMany(PagoEmpleado::class);
    }

    // Scopes
    public function scopeActivas($query)
    {
        return $query->where('activa', true);
    }

    public function scopeInactivas($query)
    {
        return $query->where('activa', false);
    }

    public function scopePorContrato($query, int $contratoId)
    {
        return $query->where('contrato_id', $contratoId);
    }

    public function scopePorTipo($query, int $tipoDeduccionId)
    {
        return $query->where('tipo_deduccion_id', $tipoDeduccionId);
    }

    public function scopePorRangoFechas($query, string $fechaInicio, string $fechaFin)
    {
        return $query->where('fecha_inicio', '>=', $fechaInicio)
                    ->where('fecha_inicio', '<=', $fechaFin);
    }

    public function scopeVencidas($query)
    {
        return $query->where('fecha_fin', '<', now());
    }

    public function scopePorVencer($query, int $dias = 30)
    {
        return $query->where('fecha_fin', '<=', now()->addDays($dias))
                    ->where('fecha_fin', '>', now());
    }

    // Accessors
    public function getEstadoTextoAttribute(): string
    {
        return $this->activa ? 'Activa' : 'Inactiva';
    }

    public function getValorCuotaFormateadoAttribute(): string
    {
        return '$' . number_format($this->valor_cuota, 2, ',', '.');
    }

    public function getSaldoCuotasAttribute(): int
    {
        return $this->num_cuotas - $this->cuotas_pagadas;
    }

    public function getPorcentajePagadoAttribute(): float
    {
        if ($this->num_cuotas == 0) {
            return 0;
        }
        
        return ($this->cuotas_pagadas / $this->num_cuotas) * 100;
    }

    public function getPorcentajePagadoFormateadoAttribute(): string
    {
        return number_format($this->porcentaje_pagado, 1) . '%';
    }

    public function getValorTotalAttribute(): float
    {
        return $this->valor_cuota * $this->num_cuotas;
    }

    public function getValorTotalFormateadoAttribute(): string
    {
        return '$' . number_format($this->valor_total, 2, ',', '.');
    }

    public function getValorPagadoAttribute(): float
    {
        return $this->valor_cuota * $this->cuotas_pagadas;
    }

    public function getValorPagadoFormateadoAttribute(): string
    {
        return '$' . number_format($this->valor_pagado, 2, ',', '.');
    }

    public function getSaldoValorAttribute(): float
    {
        return $this->valor_cuota * $this->saldo_cuotas;
    }

    public function getSaldoValorFormateadoAttribute(): string
    {
        return '$' . number_format($this->saldo_valor, 2, ',', '.');
    }

    public function getEmpleadoAttribute(): ?Empleado
    {
        return $this->contrato?->empleado;
    }

    public function getNombreEmpleadoAttribute(): string
    {
        return $this->empleado?->nombre_completo ?? 'Empleado no encontrado';
    }

    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->tipoDeduccion->nombre;
        
        if ($this->descripcion) {
            $desc .= " - {$this->descripcion}";
        }
        
        $desc .= " ({$this->cuotas_pagadas}/{$this->num_cuotas})";
        
        return $desc;
    }

    public function getPeriodoAttribute(): string
    {
        if ($this->fecha_fin) {
            return "Del {$this->fecha_inicio->format('d/m/Y')} al {$this->fecha_fin->format('d/m/Y')}";
        }
        
        return "Desde {$this->fecha_inicio->format('d/m/Y')}";
    }

    // Methods
    public function estaActiva(): bool
    {
        return $this->activa;
    }

    public function estaInactiva(): bool
    {
        return !$this->activa;
    }

    public function estaVencida(): bool
    {
        return $this->fecha_fin && $this->fecha_fin->isPast();
    }

    public function estaPorVencer(int $dias = 30): bool
    {
        return $this->fecha_fin && 
               $this->fecha_fin->isFuture() && 
               $this->fecha_fin->diffInDays(now()) <= $dias;
    }

    public function estaCompleta(): bool
    {
        return $this->cuotas_pagadas >= $this->num_cuotas;
    }

    public function tieneCuotasPendientes(): bool
    {
        return $this->saldo_cuotas > 0;
    }

    public function esCuotaUnica(): bool
    {
        return $this->num_cuotas === 1;
    }

    public function esCuotasMultiples(): bool
    {
        return $this->num_cuotas > 1;
    }

    public function esDeLey(): bool
    {
        return $this->tipoDeduccion->esDeLey();
    }

    public function esRetencionFuente(): bool
    {
        return $this->tipoDeduccion->esRetencionFuente();
    }

    public function esLibranza(): bool
    {
        return $this->tipoDeduccion->esLibranza();
    }

    public function esEmbargo(): bool
    {
        return $this->tipoDeduccion->esEmbargo();
    }

    public function activar(): void
    {
        $this->activa = true;
        $this->save();
    }

    public function desactivar(): void
    {
        $this->activa = false;
        $this->save();
    }

    public function pagarCuota(): bool
    {
        if ($this->estaCompleta()) {
            return false;
        }
        
        $this->cuotas_pagadas++;
        
        if ($this->estaCompleta()) {
            $this->desactivar();
        }
        
        $this->save();
        return true;
    }

    public function pagarCuotas(int $cantidad): bool
    {
        if ($cantidad <= 0 || $this->estaCompleta()) {
            return false;
        }
        
        $cuotasAPagar = min($cantidad, $this->saldo_cuotas);
        $this->cuotas_pagadas += $cuotasAPagar;
        
        if ($this->estaCompleta()) {
            $this->desactivar();
        }
        
        $this->save();
        return true;
    }

    public function actualizarValorCuota(float $nuevoValor): void
    {
        $this->valor_cuota = $nuevoValor;
        $this->save();
    }

    public function actualizarDescripcion(string $descripcion): void
    {
        $this->descripcion = $descripcion;
        $this->save();
    }

    public function getProximaFechaPago(): ?string
    {
        if ($this->estaCompleta() || !$this->estaActiva()) {
            return null;
        }
        
        // TODO: Implementar lógica de próxima fecha de pago
        // Por ahora retornar fecha de fin si existe
        return $this->fecha_fin?->format('Y-m-d');
    }

    public function getDiasParaVencimiento(): ?int
    {
        if (!$this->fecha_fin) {
            return null;
        }
        
        return now()->diffInDays($this->fecha_fin);
    }

    public function puedeAplicarseEnLiquidacion(): bool
    {
        return $this->estaActiva() && 
               $this->tieneCuotasPendientes() && 
               !$this->estaVencida();
    }

    public function getValorAplicableEnLiquidacion(): float
    {
        if (!$this->puedeAplicarseEnLiquidacion()) {
            return 0;
        }
        
        return $this->valor_cuota;
    }

    public static function crearDeduccion(int $contratoId, int $tipoDeduccionId, float $valorCuota, int $numCuotas = 1, ?string $descripcion = null, ?string $fechaInicio = null, ?string $fechaFin = null): self
    {
        return static::create([
            'contrato_id' => $contratoId,
            'tipo_deduccion_id' => $tipoDeduccionId,
            'valor_cuota' => $valorCuota,
            'num_cuotas' => $numCuotas,
            'cuotas_pagadas' => 0,
            'fecha_inicio' => $fechaInicio ?? now()->toDateString(),
            'fecha_fin' => $fechaFin,
            'activa' => true,
            'descripcion' => $descripcion,
        ]);
    }

    public static function getDeduccionesActivasPorContrato(int $contratoId): array
    {
        return static::porContrato($contratoId)
                   ->activas()
                   ->with('tipoDeduccion')
                   ->get()
                   ->toArray();
    }

    public static function getDeduccionesVencidas(): array
    {
        return static::vencidas()
                   ->with(['contrato.empleado', 'tipoDeduccion'])
                   ->get()
                   ->toArray();
    }

    public static function getDeduccionesPorVencer(int $dias = 30): array
    {
        return static::porVencer($dias)
                   ->with(['contrato.empleado', 'tipoDeduccion'])
                   ->get()
                   ->toArray();
    }
}

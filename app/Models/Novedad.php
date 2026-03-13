<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Novedad extends Model
{
    use HasFactory;

    protected $table = 'novedad';

    protected $fillable = [
        'contrato_id',
        'periodo_id',
        'tipo_novedad_id',
        'fecha_inicio',
        'fecha_fin',
        'cantidad',
        'valor_manual',
        'estado',
        'observacion',
        'created_by',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'cantidad' => 'decimal:4',
        'valor_manual' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    // Constants
    const ESTADO_PENDIENTE = 'PENDIENTE';
    const ESTADO_APROBADO = 'APROBADO';
    const ESTADO_RECHAZADO = 'RECHAZADO';

    // Relationships
    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }

    public function periodo()
    {
        return $this->belongsTo(PeriodoNomina::class);
    }

    public function tipoNovedad()
    {
        return $this->belongsTo(TipoNovedad::class);
    }

    public function creador()
    {
        return $this->belongsTo(Usuario::class, 'created_by');
    }

    // Scopes
    public function scopePorContrato($query, int $contratoId)
    {
        return $query->where('contrato_id', $contratoId);
    }

    public function scopePorPeriodo($query, int $periodoId)
    {
        return $query->where('periodo_id', $periodoId);
    }

    public function scopePorTipo($query, int $tipoNovedadId)
    {
        return $query->where('tipo_novedad_id', $tipoNovedadId);
    }

    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopePendientes($query)
    {
        return $query->where('estado', self::ESTADO_PENDIENTE);
    }

    public function scopeAprobados($query)
    {
        return $query->where('estado', self::ESTADO_APROBADO);
    }

    public function scopePorRangoFechas($query, string $fechaInicio, string $fechaFin)
    {
        return $query->where('fecha_inicio', '>=', $fechaInicio)
                    ->where('fecha_fin', '<=', $fechaFin);
    }

    // Accessors
    public function getEstadoTextoAttribute(): string
    {
        return match($this->estado) {
            self::ESTADO_PENDIENTE => 'Pendiente',
            self::ESTADO_APROBADO => 'Aprobado',
            self::ESTADO_RECHAZADO => 'Rechazado',
            default => 'No especificado',
        };
    }

    public function getDiasDuracionAttribute(): int
    {
        return $this->fecha_inicio->diffInDays($this->fecha_fin) + 1;
    }

    public function getDescripcionAttribute(): string
    {
        return "{$this->tipo_novedad->nombre} - {$this->dias_duracion} días";
    }

    public function getValorCalculadoAttribute(): float
    {
        if ($this->valor_manual) {
            return (float) $this->valor_manual;
        }

        return $this->calcularValor();
    }

    // Methods
    public function esPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function esAprobado(): bool
    {
        return $this->estado === self::ESTADO_APROBADO;
    }

    public function esRechazado(): bool
    {
        return $this->estado === self::ESTADO_RECHAZADO;
    }

    public function tieneValorManual(): bool
    {
        return !is_null($this->valor_manual);
    }

    public function tieneCantidad(): bool
    {
        return !is_null($this->cantidad);
    }

    public function esHoraExtra(): bool
    {
        return $this->tipo_novedad->esHoraExtra();
    }

    public function esAusentismo(): bool
    {
        return $this->tipo_novedad->esAusentismo();
    }

    public function esVacacion(): bool
    {
        return $this->tipo_novedad->esVacacion();
    }

    public function calcularValor(): float
    {
        if ($this->tieneValorManual()) {
            return (float) $this->valor_manual;
        }

        if ($this->esHoraExtra() && $this->tieneCantidad()) {
            $salarioDiario = $this->contrato->salario_base / 30;
            $valorHora = $salarioDiario / 8;
            
            return $valorHora * (float) $this->cantidad * $this->getFactorHoraExtra();
        }

        return 0.0;
    }

    public function getFactorHoraExtra(): float
    {
        // Implementar lógica de factores según tipo de hora extra
        // Por ahora factor por defecto
        return 1.25;
    }

    public function aprobar(): void
    {
        $this->estado = self::ESTADO_APROBADO;
        $this->save();
    }

    public function rechazar(): void
    {
        $this->estado = self::ESTADO_RECHAZADO;
        $this->save();
    }

    public function estaEnPeriodo(string $fecha): bool
    {
        return $fecha >= $this->fecha_inicio->format('Y-m-d') && 
               $fecha <= $this->fecha_fin->format('Y-m-d');
    }
}

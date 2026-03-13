<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Liquidacion extends Model
{
    use HasFactory;

    protected $table = 'liquidacion';

    protected $fillable = [
        'empresa_id',
        'periodo_id',
        'tipo',
        'estado',
        'total_devengado',
        'total_deduccion',
        'total_neto',
        'aprobado_por',
        'fecha_aprobacion',
    ];

    protected $casts = [
        'total_devengado' => 'decimal:2',
        'total_deduccion' => 'decimal:2',
        'total_neto' => 'decimal:2',
        'fecha_aprobacion' => 'datetime',
        'created_at' => 'datetime',
    ];

    // Constants
    const TIPO_ORDINARIA = 'ORDINARIA';
    const TIPO_COMPLEMENTARIA = 'COMPLEMENTARIA';
    const TIPO_RETROACTIVA = 'RETROACTIVA';

    const ESTADO_PRE = 'PRE';
    const ESTADO_REVISION = 'REVISION';
    const ESTADO_APROBADO = 'APROBADO';
    const ESTADO_CERRADO = 'CERRADO';

    // Relationships
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function periodo()
    {
        return $this->belongsTo(PeriodoNomina::class);
    }

    public function liquidacionesEmpleado()
    {
        return $this->hasMany(LiquidacionEmpleado::class);
    }

    public function aprobador()
    {
        return $this->belongsTo(Usuario::class, 'aprobado_por');
    }

    public function ordenesPago()
    {
        return $this->hasMany(OrdenPago::class);
    }

    // Scopes
    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopePorPeriodo($query, int $periodoId)
    {
        return $query->where('periodo_id', $periodoId);
    }

    public function scopePorTipo($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopePreliquidacion($query)
    {
        return $query->where('estado', self::ESTADO_PRE);
    }

    public function scopeEnRevision($query)
    {
        return $query->where('estado', self::ESTADO_REVISION);
    }

    public function scopeAprobados($query)
    {
        return $query->where('estado', self::ESTADO_APROBADO);
    }

    public function scopeCerrados($query)
    {
        return $query->where('estado', self::ESTADO_CERRADO);
    }

    // Accessors
    public function getTipoTextoAttribute(): string
    {
        return match($this->tipo) {
            self::TIPO_ORDINARIA => 'Ordinaria',
            self::TIPO_COMPLEMENTARIA => 'Complementaria',
            self::TIPO_RETROACTIVA => 'Retroactiva',
            default => 'No especificado',
        };
    }

    public function getEstadoTextoAttribute(): string
    {
        return match($this->estado) {
            self::ESTADO_PRE => 'Pre-liquidación',
            self::ESTADO_REVISION => 'En revisión',
            self::ESTADO_APROBADO => 'Aprobado',
            self::ESTADO_CERRADO => 'Cerrado',
            default => 'No especificado',
        };
    }

    public function getTotalDevengadoFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_devengado, 2, ',', '.');
    }

    public function getTotalDeduccionFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_deduccion, 2, ',', '.');
    }

    public function getTotalNetoFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_neto, 2, ',', '.');
    }

    public function getDescripcionAttribute(): string
    {
        return "{$this->tipo_texto} - {$this->periodo->descripcion} ({$this->estado_texto})";
    }

    // Methods
    public function esOrdinaria(): bool
    {
        return $this->tipo === self::TIPO_ORDINARIA;
    }

    public function esComplementaria(): bool
    {
        return $this->tipo === self::TIPO_COMPLEMENTARIA;
    }

    public function esRetroactiva(): bool
    {
        return $this->tipo === self::TIPO_RETROACTIVA;
    }

    public function estaPre(): bool
    {
        return $this->estado === self::ESTADO_PRE;
    }

    public function estaEnRevision(): bool
    {
        return $this->estado === self::ESTADO_REVISION;
    }

    public function estaAprobado(): bool
    {
        return $this->estado === self::ESTADO_APROBADO;
    }

    public function estaCerrado(): bool
    {
        return $this->estado === self::ESTADO_CERRADO;
    }

    public function puedeRevisar(): bool
    {
        return $this->estaPre();
    }

    public function puedeAprobar(): bool
    {
        return $this->estaEnRevision();
    }

    public function puedeCerrar(): bool
    {
        return $this->estaAprobado();
    }

    public function tieneAprobador(): bool
    {
        return !is_null($this->aprobado_por);
    }

    public function getTotalEmpleadosAttribute(): int
    {
        return $this->liquidacionesEmpleado()->count();
    }

    public function pasarARevision(): void
    {
        $this->estado = self::ESTADO_REVISION;
        $this->save();
    }

    public function aprobar(int $aprobadorId): void
    {
        $this->estado = self::ESTADO_APROBADO;
        $this->aprobado_por = $aprobadorId;
        $this->fecha_aprobacion = now();
        $this->save();
    }

    public function cerrar(): void
    {
        $this->estado = self::ESTADO_CERRADO;
        $this->save();
    }

    public function recalcularTotales(): void
    {
        $totales = $this->liquidacionesEmpleado()
                       ->selectRaw('SUM(total_devengado) as total_devengado')
                       ->selectRaw('SUM(total_deduccion) as total_deduccion')
                       ->selectRaw('SUM(neto_pagar) as total_neto')
                       ->first();

        $this->total_devengado = $totales->total_devengado ?? 0;
        $this->total_deduccion = $totales->total_deduccion ?? 0;
        $this->total_neto = $totales->total_neto ?? 0;
        $this->save();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PeriodoNomina extends Model
{
    use HasFactory;

    protected $table = 'periodo_nomina';

    protected $fillable = [
        'empresa_id',
        'tipo',
        'fecha_inicio',
        'fecha_fin',
        'estado',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    // Constants
    const ESTADO_ABIERTO = 'ABIERTO';
    const ESTADO_LIQUIDADO = 'LIQUIDADO';
    const ESTADO_CERRADO = 'CERRADO';

    const TIPO_MENSUAL = 'MENSUAL';
    const TIPO_QUINCENAL = 'QUINCENAL';
    const TIPO_SEMANAL = 'SEMANAL';

    // Relationships
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function liquidaciones()
    {
        return $this->hasMany(Liquidacion::class);
    }

    public function liquidacionesSS()
    {
        return $this->hasMany(LiquidacionSS::class);
    }

    public function novedades()
    {
        return $this->hasMany(Novedad::class);
    }

    // Scopes
    public function scopeAbiertos($query)
    {
        return $query->where('estado', self::ESTADO_ABIERTO);
    }

    public function scopeLiquidados($query)
    {
        return $query->where('estado', self::ESTADO_LIQUIDADO);
    }

    public function scopeCerrados($query)
    {
        return $query->where('estado', self::ESTADO_CERRADO);
    }

    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopePorTipo($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    public function scopePorAnio($query, int $anio)
    {
        return $query->whereYear('fecha_inicio', $anio);
    }

    // Accessors
    public function getDescripcionAttribute(): string
    {
        return "{$this->tipo} - {$this->fecha_inicio->format('Y-m')} al {$this->fecha_fin->format('Y-m')}";
    }

    public function getDiasPeriodoAttribute(): int
    {
        return $this->fecha_inicio->diffInDays($this->fecha_fin) + 1;
    }

    // Methods
    public function estaAbierto(): bool
    {
        return $this->estado === self::ESTADO_ABIERTO;
    }

    public function estaLiquidado(): bool
    {
        return $this->estado === self::ESTADO_LIQUIDADO;
    }

    public function estaCerrado(): bool
    {
        return $this->estado === self::ESTADO_CERRADO;
    }

    public function puedeAbrir(): bool
    {
        return $this->estaCerrado();
    }

    public function puedeLiquidar(): bool
    {
        return $this->estaAbierto();
    }

    public function puedeCerrar(): bool
    {
        return $this->estaLiquidado();
    }

    public function abrir(): void
    {
        $this->estado = self::ESTADO_ABIERTO;
        $this->save();
    }

    public function liquidar(): void
    {
        $this->estado = self::ESTADO_LIQUIDADO;
        $this->save();
    }

    public function cerrar(): void
    {
        $this->estado = self::ESTADO_CERRADO;
        $this->save();
    }

    public function esMensual(): bool
    {
        return $this->tipo === self::TIPO_MENSUAL;
    }

    public function esQuincenal(): bool
    {
        return $this->tipo === self::TIPO_QUINCENAL;
    }

    public function esSemanal(): bool
    {
        return $this->tipo === self::TIPO_SEMANAL;
    }
}

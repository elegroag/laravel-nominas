<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OperadorSS extends Model
{
    use HasFactory;

    protected $table = 'operador_ss';

    protected $fillable = [
        'tipo',
        'codigo',
        'nombre',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    // Constants
    const TIPO_EPS = 'EPS';
    const TIPO_AFP = 'AFP';
    const TIPO_ARL = 'ARL';
    const TIPO_CAJA = 'CAJA';
    const TIPO_FONDO = 'FONDO';

    // Relationships
    public function afiliaciones()
    {
        return $this->hasMany(AfiliacionSS::class);
    }

    public function liquidacionesSSDetalles()
    {
        return $this->hasMany(LiquidacionSSDetalle::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeInactivos($query)
    {
        return $query->where('activo', false);
    }

    public function scopePorTipo($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    public function scopeEPS($query)
    {
        return $query->where('tipo', self::TIPO_EPS);
    }

    public function scopeAFP($query)
    {
        return $query->where('tipo', self::TIPO_AFP);
    }

    public function scopeARL($query)
    {
        return $query->where('tipo', self::TIPO_ARL);
    }

    public function scopePorCodigo($query, string $codigo)
    {
        return $query->where('codigo', $codigo);
    }

    // Accessors
    public function getTipoTextoAttribute(): string
    {
        return match($this->tipo) {
            self::TIPO_EPS => 'EPS',
            self::TIPO_AFP => 'AFP',
            self::TIPO_ARL => 'ARL',
            self::TIPO_CAJA => 'Caja de Compensación',
            self::TIPO_FONDO => 'Fondo de Pensiones',
            default => 'No especificado',
        };
    }

    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getDescripcionCompletaAttribute(): string
    {
        return "{$this->nombre_con_codigo} ({$this->tipo_texto})";
    }

    public function getEstadoTextoAttribute(): string
    {
        return $this->activo ? 'Activo' : 'Inactivo';
    }

    public function getTotalAfiliacionesAttribute(): int
    {
        return $this->afiliaciones()->count();
    }

    public function getAfiliacionesActivasAttribute(): int
    {
        return $this->afiliaciones()
                   ->whereNull('fecha_fin')
                   ->orWhere('fecha_fin', '>', now())
                   ->count();
    }

    // Methods
    public function esEPS(): bool
    {
        return $this->tipo === self::TIPO_EPS;
    }

    public function esAFP(): bool
    {
        return $this->tipo === self::TIPO_AFP;
    }

    public function esARL(): bool
    {
        return $this->tipo === self::TIPO_ARL;
    }

    public function esCaja(): bool
    {
        return $this->tipo === self::TIPO_CAJA;
    }

    public function esFondo(): bool
    {
        return $this->tipo === self::TIPO_FONDO;
    }

    public function esActivo(): bool
    {
        return $this->activo;
    }

    public function esInactivo(): bool
    {
        return !$this->activo;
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

    public function tieneAfiliaciones(): bool
    {
        return $this->afiliaciones()->exists();
    }

    public function tieneAfiliacionesActivas(): bool
    {
        return $this->afiliaciones_activas > 0;
    }

    public function getAportesPorPeriodo(int $periodoId): float
    {
        return $this->liquidacionesSSDetalles()
                   ->whereHas('liquidacionSS', function ($q) use ($periodoId) {
                       $q->where('periodo_id', $periodoId);
                   })
                   ->get()
                   ->sum(function ($detalle) {
                       return $detalle->aporte_salud_emp_ + 
                              $detalle->aporte_pension_emp_ + 
                              $detalle->aporte_arl;
                   });
    }

    public static function getOperadoresPorTipo(string $tipo): array
    {
        return static::porTipo($tipo)
                   ->activos()
                   ->orderBy('nombre')
                   ->get()
                   ->toArray();
    }

    public static function getOperadoresActivos(): array
    {
        return static::activos()
                   ->orderBy('tipo')
                   ->orderBy('nombre')
                   ->get()
                   ->toArray();
    }

    public static function buscarPorCodigo(string $codigo): ?self
    {
        return static::porCodigo($codigo)->first();
    }

    public static function getEPS(): array
    {
        return static::getOperadoresPorTipo(self::TIPO_EPS);
    }

    public static function getAFP(): array
    {
        return static::getOperadoresPorTipo(self::TIPO_AFP);
    }

    public static function getARL(): array
    {
        return static::getOperadoresPorTipo(self::TIPO_ARL);
    }

    public function getPorcentajesAporte(): array
    {
        return match($this->tipo) {
            self::TIPO_EPS => [
                'empleado' => 4.0,      // 4%
                'empleador' => 8.5,      // 8.5%
            ],
            self::TIPO_AFP => [
                'empleado' => 4.0,      // 4%
                'empleador' => 12.0,    // 12%
            ],
            self::TIPO_ARL => [
                'empleador' => 0.522,    // 0.522% (riesgo I)
            ],
            default => [
                'empleado' => 0,
                'empleador' => 0,
            ],
        };
    }

    public function getPorcentajeEmpleado(): float
    {
        return $this->getPorcentajesAporte()['empleado'];
    }

    public function getPorcentajeEmpleador(): float
    {
        return $this->getPorcentajesAporte()['empleador'];
    }
}

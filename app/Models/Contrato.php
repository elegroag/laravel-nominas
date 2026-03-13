<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Contrato extends Model
{
    use HasFactory;

    protected $table = 'contrato';

    protected $fillable = [
        'empleado_id',
        'empresa_id',
        'cargo_id',
        'centro_costo_id',
        'tipo_contrato_id',
        'fecha_ingreso',
        'fecha_fin',
        'salario_base',
        'tipo_salario',
        'estado',
    ];

    protected $casts = [
        'fecha_ingreso' => 'date',
        'fecha_fin' => 'date',
        'salario_base' => 'decimal:2',
    ];

    // Constants
    const ESTADO_ACTIVO = 'ACTIVO';
    const ESTADO_SUSPENDIDO = 'SUSPENDIDO';
    const ESTADO_RETIRADO = 'RETIRADO';

    const TIPO_SALARIO_ORDINARIO = 'ORDINARIO';
    const TIPO_SALARIO_INTEGRAL = 'INTEGRAL';

    // Relationships
    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function cargo()
    {
        return $this->belongsTo(Cargo::class);
    }

    public function centroCosto()
    {
        return $this->belongsTo(CentroCosto::class);
    }

    public function tipoContrato()
    {
        return $this->belongsTo(TipoContrato::class);
    }

    public function bancos()
    {
        return $this->hasMany(BancoEmpleado::class, 'empleado_id', 'empleado_id');
    }

    public function liquidacionesEmpleado()
    {
        return $this->hasMany(LiquidacionEmpleado::class);
    }

    public function novedades()
    {
        return $this->hasMany(Novedad::class);
    }

    public function afiliacionesSS()
    {
        return $this->hasMany(AfiliacionSS::class);
    }

    public function liquidacionDefinitiva()
    {
        return $this->hasOne(LiquidacionDefinitiva::class);
    }

    public function deduccionesEmpleado()
    {
        return $this->hasMany(DeduccionEmpleado::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('estado', self::ESTADO_ACTIVO);
    }

    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopePorEmpleado($query, int $empleadoId)
    {
        return $query->where('empleado_id', $empleadoId);
    }

    public function scopePorCargo($query, int $cargoId)
    {
        return $query->where('cargo_id', $cargoId);
    }

    public function scopePorCentroCosto($query, int $centroCostoId)
    {
        return $query->where('centro_costo_id', $centroCostoId);
    }

    public function scopePorTipoSalario($query, string $tipoSalario)
    {
        return $query->where('tipo_salario', $tipoSalario);
    }

    // Accessors
    public function getSalarioFormateadoAttribute(): string
    {
        return '$' . number_format($this->salario_base, 2, ',', '.');
    }

    public function getTipoSalarioTextoAttribute(): string
    {
        return match ($this->tipo_salario) {
            self::TIPO_SALARIO_ORDINARIO => 'Ordinario',
            self::TIPO_SALARIO_INTEGRAL => 'Integral',
            default => 'No especificado',
        };
    }

    public function getEstadoTextoAttribute(): string
    {
        return match ($this->estado) {
            self::ESTADO_ACTIVO => 'Activo',
            self::ESTADO_SUSPENDIDO => 'Suspendido',
            self::ESTADO_RETIRADO => 'Retirado',
            default => 'No especificado',
        };
    }

    public function getAntiguedadDiasAttribute(): int
    {
        return $this->fecha_ingreso->diffInDays(now());
    }

    public function getAntiguedadMesesAttribute(): int
    {
        return $this->fecha_ingreso->diffInMonths(now());
    }

    public function getAntiguedadAniosAttribute(): int
    {
        return $this->fecha_ingreso->diffInYears(now());
    }

    public function getDescripcionCompletaAttribute(): string
    {
        return "{$this->empleado->nombre_completo} - {$this->cargo->nombre} ({$this->empresa->razon_social})";
    }

    // Methods
    public function esActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    public function esSuspendido(): bool
    {
        return $this->estado === self::ESTADO_SUSPENDIDO;
    }

    public function esRetirado(): bool
    {
        return $this->estado === self::ESTADO_RETIRADO;
    }

    public function esSalarioOrdinario(): bool
    {
        return $this->tipo_salario === self::TIPO_SALARIO_ORDINARIO;
    }

    public function esSalarioIntegral(): bool
    {
        return $this->tipo_salario === self::TIPO_SALARIO_INTEGRAL;
    }

    public function esTerminoIndefinido(): bool
    {
        return $this->tipoContrato?->esTerminoIndefinido() ?? false;
    }

    public function esTerminoFijo(): bool
    {
        return $this->tipoContrato?->esTerminoFijo() ?? false;
    }

    public function esPrestacionServicios(): bool
    {
        return $this->tipoContrato?->esPrestacionServicios() ?? false;
    }

    public function tieneFechaFin(): bool
    {
        return !is_null($this->fecha_fin);
    }

    public function estaVigente(): bool
    {
        if (!$this->esActivo()) {
            return false;
        }

        if ($this->tieneFechaFin()) {
            return $this->fecha_fin->isFuture();
        }

        return true;
    }

    public function activar(): void
    {
        $this->estado = self::ESTADO_ACTIVO;
        $this->save();
    }

    public function suspender(): void
    {
        $this->estado = self::ESTADO_SUSPENDIDO;
        $this->save();
    }

    public function retirar(): void
    {
        $this->estado = self::ESTADO_RETIRADO;
        $this->save();
    }

    public function actualizarSalario(float $nuevoSalario): void
    {
        $this->salario_base = $nuevoSalario;
        $this->save();
    }

    public function cambiarCargo(int $nuevoCargoId): void
    {
        $this->cargo_id = $nuevoCargoId;
        $this->save();
    }

    public function cambiarCentroCosto(int $nuevoCentroCostoId): void
    {
        $this->centro_costo_id = $nuevoCentroCostoId;
        $this->save();
    }
}

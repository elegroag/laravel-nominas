<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiquidacionDefinitiva extends Model
{
    use HasFactory;

    protected $table = 'liquidacion_definitiva';

    protected $fillable = [
        'contrato_id',
        'causa_retiro',
        'fecha_retiro',
        'estado',
        'total_cesantias',
        'total_intereses',
        'total_prima',
        'total_vacaciones',
        'total_indemnizacion',
        'total_neto',
    ];

    protected $casts = [
        'fecha_retiro' => 'date',
        'total_cesantias' => 'decimal:2',
        'total_intereses' => 'decimal:2',
        'total_prima' => 'decimal:2',
        'total_vacaciones' => 'decimal:2',
        'total_indemnizacion' => 'decimal:2',
        'total_neto' => 'decimal:2',
    ];

    // Constants
    const CAUSA_RETIRO_VOLUNTARIO = 'VOLUNTARIO';
    const CAUSA_RETIRO_DESPIDO = 'DESPIDO';
    const CAUSA_RETIRO_JUSTA_CAUSA = 'JUSTA_CAUSA';
    const CAUSA_RETIRO_MUTUO_ACUERDO = 'MUTUO_ACUERDO';
    const CAUSA_RETIRO_FALLECIMIENTO = 'FALLECIMIENTO';
    const CAUSA_RETIRO_PENSION = 'PENSION';
    const CAUSA_RETIRO_TERMINACION_CONTRATO = 'TERMINACION_CONTRATO';

    const ESTADO_CALCULADA = 'CALCULADA';
    const ESTADO_APROBADA = 'APROBADA';
    const ESTADO_PAGADA = 'PAGADA';
    const ESTADO_ANULADA = 'ANULADA';

    // Relationships
    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }

    public function ordenesPago()
    {
        return $this->hasMany(OrdenPago::class);
    }

    // Scopes
    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeCalculadas($query)
    {
        return $query->where('estado', self::ESTADO_CALCULADA);
    }

    public function scopeAprobadas($query)
    {
        return $query->where('estado', self::ESTADO_APROBADA);
    }

    public function scopePagadas($query)
    {
        return $query->where('estado', self::ESTADO_PAGADA);
    }

    public function scopePorCausa($query, string $causa)
    {
        return $query->where('causa_retiro', $causa);
    }

    public function scopePorRangoFechas($query, string $fechaInicio, string $fechaFin)
    {
        return $query->whereBetween('fecha_retiro', [$fechaInicio, $fechaFin]);
    }

    // Accessors
    public function getCausaRetiroTextoAttribute(): string
    {
        return match($this->causa_retiro) {
            self::CAUSA_RETIRO_VOLUNTARIO => 'Retiro Voluntario',
            self::CAUSA_RETIRO_DESPIDO => 'Despido',
            self::CAUSA_RETIRO_JUSTA_CAUSA => 'Despido con Justa Causa',
            self::CAUSA_RETIRO_MUTUO_ACUERDO => 'Mutuo Acuerdo',
            self::CAUSA_RETIRO_FALLECIMIENTO => 'Fallecimiento',
            self::CAUSA_RETIRO_PENSION => 'Pensión',
            self::CAUSA_RETIRO_TERMINACION_CONTRATO => 'Terminación de Contrato',
            default => 'No especificado',
        };
    }

    public function getEstadoTextoAttribute(): string
    {
        return match($this->estado) {
            self::ESTADO_CALCULADA => 'Calculada',
            self::ESTADO_APROBADA => 'Aprobada',
            self::ESTADO_PAGADA => 'Pagada',
            self::ESTADO_ANULADA => 'Anulada',
            default => 'No especificado',
        };
    }

    public function getTotalPrestacionesAttribute(): float
    {
        return $this->total_cesantias + $this->total_intereses + $this->total_prima + $this->total_vacaciones;
    }

    public function getTotalPrestacionesFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_prestaciones, 2, ',', '.');
    }

    public function getTotalCesantiasFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_cesantias, 2, ',', '.');
    }

    public function getTotalInteresesFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_intereses, 2, ',', '.');
    }

    public function getTotalPrimaFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_prima, 2, ',', '.');
    }

    public function getTotalVacacionesFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_vacaciones, 2, ',', '.');
    }

    public function getTotalIndemnizacionFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_indemnizacion, 2, ',', '.');
    }

    public function getTotalNetoFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_neto, 2, ',', '.');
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
        return "{$this->nombre_empleado} - {$this->causa_retiro_texto} ({$this->estado_texto})";
    }

    public function getFechaRetiroFormateadaAttribute(): string
    {
        return $this->fecha_retiro->format('d/m/Y');
    }

    // Methods
    public function esCalculada(): bool
    {
        return $this->estado === self::ESTADO_CALCULADA;
    }

    public function esAprobada(): bool
    {
        return $this->estado === self::ESTADO_APROBADA;
    }

    public function esPagada(): bool
    {
        return $this->estado === self::ESTADO_PAGADA;
    }

    public function esAnulada(): bool
    {
        return $this->estado === self::ESTADO_ANULADA;
    }

    public function esRetiroVoluntario(): bool
    {
        return $this->causa_retiro === self::CAUSA_RETIRO_VOLUNTARIO;
    }

    public function esDespido(): bool
    {
        return $this->causa_retiro === self::CAUSA_RETIRO_DESPIDO;
    }

    public function esDespidoConJustaCausa(): bool
    {
        return $this->causa_retiro === self::CAUSA_RETIRO_JUSTA_CAUSA;
    }

    public function esMutuoAcuerdo(): bool
    {
        return $this->causa_retiro === self::CAUSA_RETIRO_MUTUO_ACUERDO;
    }

    public function tieneIndemnizacion(): bool
    {
        return $this->total_indemnizacion > 0;
    }

    public function puedeAprobar(): bool
    {
        return $this->esCalculada();
    }

    public function puedePagar(): bool
    {
        return $this->esAprobada();
    }

    public function puedeAnular(): bool
    {
        return $this->esCalculada() || $this->esAprobada();
    }

    public function aprobar(): void
    {
        $this->estado = self::ESTADO_APROBADA;
        $this->save();
    }

    public function pagar(): void
    {
        $this->estado = self::ESTADO_PAGADA;
        $this->save();
    }

    public function anular(): void
    {
        $this->estado = self::ESTADO_ANULADA;
        $this->save();
    }

    public function calcularPrestaciones(): void
    {
        $contrato = $this->contrato;
        $salario = $contrato->salario_base;
        $fechaIngreso = $contrato->fecha_ingreso;
        $fechaRetiro = $this->fecha_retiro;
        
        // Calcular días trabajados
        $diasTrabajados = $fechaIngreso->diffInDays($fechaRetiro);
        $aniosServicio = $diasTrabajados / 365.25;
        
        // Cesantías: 1 mes de salario por año trabajado
        $this->total_cesantias = round(($salario * $aniosServicio) / 12, 2);
        
        // Intereses sobre cesantías: 12% anual
        $this->total_intereses = round($this->total_cesantias * 0.12 * ($aniosServicio / 2), 2);
        
        // Prima de servicios: 1/2 mes de salario por semestre
        $semestresCompletos = floor($aniosServicio * 2);
        $this->total_prima = round(($salario / 2) * $semestresCompletos, 2);
        
        // Vacaciones: 15 días por año trabajado
        $diasVacacionesAcumulados = $aniosServicio * 15;
        $valorDiaVacaciones = $salario / 30;
        $this->total_vacaciones = round($diasVacacionesAcumulados * $valorDiaVacaciones, 2);
        
        // Calcular indemnización según causa
        $this->calcularIndemnizacion($aniosServicio, $salario);
        
        // Total neto
        $this->total_neto = $this->total_prestaciones + $this->total_indemnizacion;
        
        $this->save();
    }

    public function calcularIndemnizacion(float $aniosServicio, float $salario): void
    {
        switch ($this->causa_retiro) {
            case self::CAUSA_RETIRO_DESPIDO:
                // Despido sin justa causa: 30 días por año trabajado
                $this->total_indemnizacion = round(($salario * 30 / 30) * $aniosServicio, 2);
                break;
                
            case self::CAUSA_RETIRO_DESPIDO:
                // Despido con justa causa: sin indemnización
                $this->total_indemnizacion = 0;
                break;
                
            case self::CAUSA_RETIRO_VOLUNTARIO:
                // Retiro voluntario: sin indemnización
                $this->total_indemnizacion = 0;
                break;
                
            case self::CAUSA_RETIRO_MUTUO_ACUERDO:
                // Mutuo acuerdo: negociable, por defecto 15 días por año
                $this->total_indemnizacion = round(($salario * 15 / 30) * $aniosServicio, 2);
                break;
                
            default:
                $this->total_indemnizacion = 0;
                break;
        }
    }

    public function getResumenCalculo(): array
    {
        return [
            'empleado' => $this->nombre_empleado,
            'fecha_ingreso' => $this->contrato->fecha_ingreso->format('d/m/Y'),
            'fecha_retiro' => $this->fecha_retiro_formateada,
            'dias_trabajados' => $this->contrato->fecha_ingreso->diffInDays($this->fecha_retiro),
            'anios_servicio' => round($this->contrato->fecha_ingreso->diffInDays($this->fecha_retiro) / 365.25, 2),
            'salario_base' => $this->contrato->salario_base,
            'prestaciones' => [
                'cesantias' => $this->total_cesantias,
                'intereses' => $this->total_intereses,
                'prima' => $this->total_prima,
                'vacaciones' => $this->total_vacaciones,
                'total_prestaciones' => $this->total_prestaciones,
            ],
            'indemnizacion' => [
                'valor' => $this->total_indemnizacion,
                'causa' => $this->causa_retiro_texto,
            ],
            'total_neto' => $this->total_neto,
            'estado' => $this->estado_texto,
        ];
    }

    public static function crearParaContrato(int $contratoId, string $causaRetiro, string $fechaRetiro): self
    {
        $liquidacion = static::create([
            'contrato_id' => $contratoId,
            'causa_retiro' => $causaRetiro,
            'fecha_retiro' => $fechaRetiro,
            'estado' => self::ESTADO_CALCULADA,
        ]);
        
        $liquidacion->calcularPrestaciones();
        
        return $liquidacion;
    }
}

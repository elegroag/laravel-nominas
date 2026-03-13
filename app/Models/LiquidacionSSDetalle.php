<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiquidacionSSDetalle extends Model
{
    use HasFactory;

    protected $table = 'liquidacion_ss_detalle';

    protected $fillable = [
        'liquidacion_ss_id',
        'contrato_id',
        'ibc',
        'aporte_salud_emp',
        'aporte_salud_emp_',
        'aporte_pension_emp',
        'aporte_pension_emp_',
        'aporte_arl',
        'dias_cotizados',
    ];

    protected $casts = [
        'ibc' => 'decimal:2',
        'aporte_salud_emp' => 'decimal:2',
        'aporte_salud_emp_' => 'decimal:2',
        'aporte_pension_emp' => 'decimal:2',
        'aporte_pension_emp_' => 'decimal:2',
        'aporte_arl' => 'decimal:2',
        'dias_cotizados' => 'integer',
    ];

    // Relationships
    public function liquidacionSS()
    {
        return $this->belongsTo(LiquidacionSS::class);
    }

    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }

    // Scopes
    public function scopePorLiquidacionSS($query, int $liquidacionId)
    {
        return $query->where('liquidacion_ss_id', $liquidacionId);
    }

    public function scopePorContrato($query, int $contratoId)
    {
        return $query->where('contrato_id', $contratoId);
    }

    public function scopePorIBC($query, float $ibcMin, float $ibcMax = null)
    {
        $query->where('ibc', '>=', $ibcMin);
        
        if ($ibcMax !== null) {
            $query->where('ibc', '<=', $ibcMax);
        }
        
        return $query;
    }

    // Accessors
    public function getIBCFormateadoAttribute(): string
    {
        return '$' . number_format($this->ibc, 2, ',', '.');
    }

    public function getAporteSaludEmpleadoFormateadoAttribute(): string
    {
        return '$' . number_format($this->aporte_salud_emp, 2, ',', '.');
    }

    public function getAporteSaludEmpleadorFormateadoAttribute(): string
    {
        return '$' . number_format($this->aporte_salud_emp_, 2, ',', '.');
    }

    public function getAportePensionEmpleadoFormateadoAttribute(): string
    {
        return '$' . number_format($this->aporte_pension_emp, 2, ',', '.');
    }

    public function getAportePensionEmpleadorFormateadoAttribute(): string
    {
        return '$' . number_format($this->aporte_pension_emp_, 2, ',', '.');
    }

    public function getAporteARLFormateadoAttribute(): string
    {
        return '$' . number_format($this->aporte_arl, 2, ',', '.');
    }

    public function getTotalEmpleadoAttribute(): float
    {
        return $this->aporte_salud_emp + $this->aporte_pension_emp;
    }

    public function getTotalEmpleadoFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_empleado, 2, ',', '.');
    }

    public function getTotalEmpleadorAttribute(): float
    {
        return $this->aporte_salud_emp_ + $this->aporte_pension_emp_ + $this->aporte_arl;
    }

    public function getTotalEmpleadorFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_empleador, 2, ',', '.');
    }

    public function getTotalGeneralAttribute(): float
    {
        return $this->total_empleado + $this->total_empleador;
    }

    public function getTotalGeneralFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_general, 2, ',', '.');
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
        return "{$this->nombre_empleado} - IBC: {$this->ibc_formateado}";
    }

    public function getDiasCotizadosFormateadosAttribute(): string
    {
        return number_format($this->dias_cotizados) . ' días';
    }

    // Methods
    public function calcularAportes(float $ibc, int $diasCotizados = 30, float $porcentajeARL = 0.522): void
    {
        $this->ibc = $ibc;
        $this->dias_cotizados = $diasCotizados;
        
        // Salud: 4% empleado, 8.5% empleador
        $this->aporte_salud_emp = round($ibc * 0.04 * ($diasCotizados / 30), 2);
        $this->aporte_salud_emp_ = round($ibc * 0.085 * ($diasCotizados / 30), 2);
        
        // Pensión: 4% empleado, 12% empleador
        $this->aporte_pension_emp = round($ibc * 0.04 * ($diasCotizados / 30), 2);
        $this->aporte_pension_emp_ = round($ibc * 0.12 * ($diasCotizados / 30), 2);
        
        // ARL: Solo empleador
        $this->aporte_arl = round($ibc * ($porcentajeARL / 100) * ($diasCotizados / 30), 2);
        
        $this->save();
    }

    public function getAportesPorOperador(): array
    {
        return [
            'EPS' => [
                'empleado' => $this->aporte_salud_emp,
                'empleador' => $this->aporte_salud_emp_,
            ],
            'AFP' => [
                'empleado' => $this->aporte_pension_emp,
                'empleador' => $this->aporte_pension_emp_,
            ],
            'ARL' => [
                'empleado' => 0,
                'empleador' => $this->aporte_arl,
            ],
        ];
    }

    public function getResumenAportes(): array
    {
        return [
            'ibc' => $this->ibc,
            'dias_cotizados' => $this->dias_cotizados,
            'aportes_empleado' => $this->total_empleado,
            'aportes_empleador' => $this->total_empleador,
            'total_general' => $this->total_general,
            'desglose' => $this->getAportesPorOperador(),
        ];
    }

    public function tieneAportesSalud(): bool
    {
        return $this->aporte_salud_emp > 0 || $this->aporte_salud_emp_ > 0;
    }

    public function tieneAportesPension(): bool
    {
        return $this->aporte_pension_emp > 0 || $this->aporte_pension_emp_ > 0;
    }

    public function tieneAportesARL(): bool
    {
        return $this->aporte_arl > 0;
    }

    public function tieneAportes(): bool
    {
        return $this->tieneAportesSalud() || $this->tieneAportesPension() || $this->tieneAportesARL();
    }

    public function getPorcentajeARL(): float
    {
        if ($this->ibc == 0) {
            return 0;
        }
        
        return round(($this->aporte_arl / $this->ibc) * 100, 3);
    }

    public function getPorcentajeARLTextoAttribute(): string
    {
        return $this->getPorcentajeARL() . '%';
    }

    public static function crearParaContrato(int $liquidacionId, int $contratoId, float $ibc, int $diasCotizados = 30, ?float $porcentajeARL = null): self
    {
        $detalle = new static([
            'liquidacion_ss_id' => $liquidacionId,
            'contrato_id' => $contratoId,
            'ibc' => $ibc,
            'dias_cotizados' => $diasCotizados,
        ]);
        
        $detalle->calcularAportes($ibc, $diasCotizados, $porcentajeARL ?? 0.522);
        
        return $detalle;
    }

    public function actualizarIBC(float $nuevoIBC): void
    {
        $this->calcularAportes($nuevoIBC, $this->dias_cotizados, $this->getPorcentajeARL());
    }

    public function actualizarDiasCotizados(int $nuevosDias): void
    {
        $this->calcularAportes($this->ibc, $nuevosDias, $this->getPorcentajeARL());
    }

    public function actualizarPorcentajeARL(float $nuevoPorcentaje): void
    {
        $this->calcularAportes($this->ibc, $this->dias_cotizados, $nuevoPorcentaje);
    }

    public function getLineaPILA(): string
    {
        // TODO: Implementar formato de línea para archivo PILA
        // Formato según especificaciones de la PILA
        $empleado = $this->empleado;
        $periodo = $this->liquidacionSS->periodo;
        
        $linea = [
            $this->liquidacionSS->empresa->nit,
            $periodo->fecha_inicio->format('Ym'),
            $empleado->tipo_doc,
            $empleado->num_doc,
            $empleado->primer_apellido,
            $empleado->segundo_apellido ?? '',
            $empleado->primer_nombre,
            $empleado->segundo_nombre ?? '',
            $this->dias_cotizados,
            $this->ibc,
            // ... más campos según formato PILA
        ];
        
        return implode(';', $linea);
    }
}

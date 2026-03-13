<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiquidacionSS extends Model
{
    use HasFactory;

    protected $table = 'liquidacion_ss';

    protected $fillable = [
        'empresa_id',
        'periodo_id',
        'estado',
        'total_salud',
        'total_pension',
        'total_arl',
        'total_parafiscal',
        'archivo_pila',
    ];

    protected $casts = [
        'total_salud' => 'decimal:2',
        'total_pension' => 'decimal:2',
        'total_arl' => 'decimal:2',
        'total_parafiscal' => 'decimal:2',
    ];

    // Constants
    const ESTADO_BORRADOR = 'BORRADOR';
    const ESTADO_CALCULADO = 'CALCULADO';
    const ESTADO_APROBADO = 'APROBADO';
    const ESTADO_GENERADO = 'GENERADO';
    const ESTADO_ENVIADO = 'ENVIADO';

    // Relationships
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function periodo()
    {
        return $this->belongsTo(PeriodoNomina::class);
    }

    public function liquidacionesSSDetalles()
    {
        return $this->hasMany(LiquidacionSSDetalle::class);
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

    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeBorradores($query)
    {
        return $query->where('estado', self::ESTADO_BORRADOR);
    }

    public function scopeCalculados($query)
    {
        return $query->where('estado', self::ESTADO_CALCULADO);
    }

    public function scopeAprobados($query)
    {
        return $query->where('estado', self::ESTADO_APROBADO);
    }

    public function scopeGenerados($query)
    {
        return $query->where('estado', self::ESTADO_GENERADO);
    }

    // Accessors
    public function getEstadoTextoAttribute(): string
    {
        return match($this->estado) {
            self::ESTADO_BORRADOR => 'Borrador',
            self::ESTADO_CALCULADO => 'Calculado',
            self::ESTADO_APROBADO => 'Aprobado',
            self::ESTADO_GENERADO => 'Generado',
            self::ESTADO_ENVIADO => 'Enviado',
            default => 'No especificado',
        };
    }

    public function getDescripcionAttribute(): string
    {
        return "PILA {$this->periodo->descripcion} - {$this->empresa->razon_social}";
    }

    public function getTotalGeneralAttribute(): float
    {
        return $this->total_salud + $this->total_pension + $this->total_arl + $this->total_parafiscal;
    }

    public function getTotalGeneralFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_general, 2, ',', '.');
    }

    public function getTotalSaludFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_salud, 2, ',', '.');
    }

    public function getTotalPensionFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_pension, 2, ',', '.');
    }

    public function getTotalArlFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_arl, 2, ',', '.');
    }

    public function getTotalParafiscalFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_parafiscal, 2, ',', '.');
    }

    public function getTotalEmpleadosAttribute(): int
    {
        return $this->liquidacionesSSDetalles()->count();
    }

    public function tieneArchivoPila(): bool
    {
        return !empty($this->archivo_pila);
    }

    public function getNombreArchivoPilaAttribute(): string
    {
        if (!$this->tieneArchivoPila()) {
            return 'No generado';
        }
        
        return basename($this->archivo_pila);
    }

    // Methods
    public function esBorrador(): bool
    {
        return $this->estado === self::ESTADO_BORRADOR;
    }

    public function esCalculado(): bool
    {
        return $this->estado === self::ESTADO_CALCULADO;
    }

    public function esAprobado(): bool
    {
        return $this->estado === self::ESTADO_APROBADO;
    }

    public function esGenerado(): bool
    {
        return $this->estado === self::ESTADO_GENERADO;
    }

    public function esEnviado(): bool
    {
        return $this->estado === self::ESTADO_ENVIADO;
    }

    public function puedeCalcular(): bool
    {
        return $this->esBorrador();
    }

    public function puedeAprobar(): bool
    {
        return $this->esCalculado();
    }

    public function puedeGenerar(): bool
    {
        return $this->esAprobado();
    }

    public function puedeEnviar(): bool
    {
        return $this->esGenerado();
    }

    public function calcular(): void
    {
        $this->estado = self::ESTADO_CALCULADO;
        $this->recalcularTotales();
        $this->save();
    }

    public function aprobar(): void
    {
        $this->estado = self::ESTADO_APROBADO;
        $this->save();
    }

    public function generar(): void
    {
        $this->estado = self::ESTADO_GENERADO;
        $this->generarArchivoPila();
        $this->save();
    }

    public function enviar(): void
    {
        $this->estado = self::ESTADO_ENVIADO;
        $this->save();
    }

    public function recalcularTotales(): void
    {
        $totales = $this->liquidacionesSSDetalles()
                       ->selectRaw('SUM(aporte_salud_emp) as total_salud_emp')
                       ->selectRaw('SUM(aporte_salud_emp_) as total_salud_emp_')
                       ->selectRaw('SUM(aporte_pension_emp) as total_pension_emp')
                       ->selectRaw('SUM(aporte_pension_emp_) as total_pension_emp_')
                       ->selectRaw('SUM(aporte_arl) as total_arl')
                       ->first();

        $this->total_salud = ($totales->total_salud_emp ?? 0) + ($totales->total_salud_emp_ ?? 0);
        $this->total_pension = ($totales->total_pension_emp ?? 0) + ($totales->total_pension_emp_ ?? 0);
        $this->total_arl = $totales->total_arl ?? 0;
        $this->total_parafiscal = 0; // TODO: Implementar cálculo de parafiscales
        
        $this->save();
    }

    public function generarArchivoPila(): void
    {
        // TODO: Implementar generación de archivo PILA
        $nombreArchivo = "PILA_{$this->empresa->nit}_{$this->periodo->fecha_inicio->format('Ym')}.txt";
        $ruta = storage_path("app/pila/{$nombreArchivo}");
        
        // Lógica de generación del archivo
        $this->archivo_pila = $ruta;
    }

    public function agregarDetalle(int $contratoId, float $ibc): LiquidacionSSDetalle
    {
        return $this->liquidacionesSSDetalles()->create([
            'contrato_id' => $contratoId,
            'ibc' => $ibc,
            'dias_cotizados' => 30, // TODO: Calcular días reales
        ]);
    }

    public function getResumenPorOperador(): array
    {
        $resumen = [];
        
        $this->liquidacionesSSDetalles()
             ->with('contrato.afiliacionesSS.operadorSS')
             ->get()
             ->each(function ($detalle) use (&$resumen) {
                 $detalle->contrato->afiliacionesSS->each(function ($afiliacion) use ($detalle, &$resumen) {
                     $operador = $afiliacion->operadorSS;
                     $tipo = $operador->tipo;
                     
                     if (!isset($resumen[$tipo])) {
                         $resumen[$tipo] = [
                             'tipo' => $tipo,
                             'tipo_texto' => $operador->tipo_texto,
                             'operadores' => []
                         ];
                     }
                     
                     $codigo = $operador->codigo;
                     
                     if (!isset($resumen[$tipo]['operadores'][$codigo])) {
                         $resumen[$tipo]['operadores'][$codigo] = [
                             'nombre' => $operador->nombre,
                             'total_empleado' => 0,
                             'total_empleador' => 0,
                             'total_general' => 0,
                             'empleados' => []
                         ];
                     }
                     
                     $aporteEmpleado = 0;
                     $aporteEmpleador = 0;
                     
                     if ($operador->esEPS()) {
                         $aporteEmpleado = $detalle->aporte_salud_emp;
                         $aporteEmpleador = $detalle->aporte_salud_emp_;
                     } elseif ($operador->esAFP()) {
                         $aporteEmpleado = $detalle->aporte_pension_emp;
                         $aporteEmpleador = $detalle->aporte_pension_emp_;
                     } elseif ($operador->esARL()) {
                         $aporteEmpleador = $detalle->aporte_arl;
                     }
                     
                     $total = $aporteEmpleado + $aporteEmpleador;
                     
                     $resumen[$tipo]['operadores'][$codigo]['total_empleado'] += $aporteEmpleado;
                     $resumen[$tipo]['operadores'][$codigo]['total_empleador'] += $aporteEmpleador;
                     $resumen[$tipo]['operadores'][$codigo]['total_general'] += $total;
                 });
             });
        
        return $resumen;
    }
}

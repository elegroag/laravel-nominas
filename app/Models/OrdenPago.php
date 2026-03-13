<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrdenPago extends Model
{
    use HasFactory;

    protected $table = 'orden_pago';

    protected $fillable = [
        'liquidacion_id',
        'estado',
        'fecha_pago',
        'total',
        'archivo_ach',
    ];

    protected $casts = [
        'fecha_pago' => 'date',
        'total' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    // Constants
    const ESTADO_GENERADA = 'GENERADA';
    const ESTADO_APROBADA = 'APROBADA';
    const ESTADO_PROCESADA = 'PROCESADA';
    const ESTADO_RECHAZADA = 'RECHAZADA';
    const ESTADO_ANULADA = 'ANULADA';

    // Relationships
    public function liquidacion()
    {
        return $this->belongsTo(Liquidacion::class);
    }

    public function pagosEmpleado()
    {
        return $this->hasMany(PagoEmpleado::class);
    }

    public function liquidacionesSS()
    {
        return $this->hasMany(LiquidacionSS::class);
    }

    public function liquidacionesDefinitivas()
    {
        return $this->hasMany(LiquidacionDefinitiva::class);
    }

    // Scopes
    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeGeneradas($query)
    {
        return $query->where('estado', self::ESTADO_GENERADA);
    }

    public function scopeAprobadas($query)
    {
        return $query->where('estado', self::ESTADO_APROBADA);
    }

    public function scopeProcesadas($query)
    {
        return $query->where('estado', self::ESTADO_PROCESADA);
    }

    public function scopePorRangoFechas($query, string $fechaInicio, string $fechaFin)
    {
        return $query->whereBetween('fecha_pago', [$fechaInicio, $fechaFin]);
    }

    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->whereHas('liquidacion', function ($q) use ($empresaId) {
            $q->where('empresa_id', $empresaId);
        });
    }

    // Accessors
    public function getEstadoTextoAttribute(): string
    {
        return match($this->estado) {
            self::ESTADO_GENERADA => 'Generada',
            self::ESTADO_APROBADA => 'Aprobada',
            self::ESTADO_PROCESADA => 'Procesada',
            self::ESTADO_RECHAZADA => 'Rechazada',
            self::ESTADO_ANULADA => 'Anulada',
            default => 'No especificado',
        };
    }

    public function getTotalFormateadoAttribute(): string
    {
        return '$' . number_format($this->total, 2, ',', '.');
    }

    public function getFechaPagoFormateadaAttribute(): string
    {
        return $this->fecha_pago->format('d/m/Y');
    }

    public function getFechaCreacionFormateadaAttribute(): string
    {
        return $this->created_at->format('d/m/Y H:i:s');
    }

    public function getDescripcionAttribute(): string
    {
        $liquidacion = $this->liquidacion;
        return "OP-{$this->id} - {$liquidacion->descripcion} ({$this->estado_texto})";
    }

    public function getEmpresaAttribute(): ?Empresa
    {
        return $this->liquidacion?->empresa;
    }

    public function getNombreEmpresaAttribute(): string
    {
        return $this->empresa?->razon_social ?? 'Empresa no encontrada';
    }

    public function getTotalEmpleadosAttribute(): int
    {
        return $this->pagosEmpleado()->count();
    }

    public function getTotalPagadoAttribute(): float
    {
        return $this->pagosEmpleado()
                   ->where('estado', PagoEmpleado::ESTADO_CONFIRMADO)
                   ->sum('valor');
    }

    public function getTotalPagadoFormateadoAttribute(): string
    {
        return '$' . number_format($this->total_pagado, 2, ',', '.');
    }

    public function getSaldoPagarAttribute(): float
    {
        return $this->total - $this->total_pagado;
    }

    public function getSaldoPagarFormateadoAttribute(): string
    {
        return '$' . number_format($this->saldo_pagar, 2, ',', '.');
    }

    public function getPorcentajePagadoAttribute(): float
    {
        if ($this->total == 0) {
            return 0;
        }
        
        return ($this->total_pagado / $this->total) * 100;
    }

    public function getPorcentajePagadoFormateadoAttribute(): string
    {
        return number_format($this->porcentaje_pagado, 1) . '%';
    }

    public function tieneArchivoACH(): bool
    {
        return !empty($this->archivo_ach);
    }

    public function getNombreArchivoACHAttribute(): string
    {
        if (!$this->tieneArchivoACH()) {
            return 'No generado';
        }
        
        return basename($this->archivo_ach);
    }

    // Methods
    public function esGenerada(): bool
    {
        return $this->estado === self::ESTADO_GENERADA;
    }

    public function esAprobada(): bool
    {
        return $this->estado === self::ESTADO_APROBADA;
    }

    public function esProcesada(): bool
    {
        return $this->estado === self::ESTADO_PROCESADA;
    }

    public function esRechazada(): bool
    {
        return $this->estado === self::ESTADO_RECHAZADA;
    }

    public function esAnulada(): bool
    {
        return $this->estado === self::ESTADO_ANULADA;
    }

    public function estaPagadaTotalmente(): bool
    {
        return $this->saldo_pagar <= 0;
    }

    public function tienePagosParciales(): bool
    {
        return $this->total_pagado > 0 && !$this->estaPagadaTotalmente();
    }

    public function puedeAprobar(): bool
    {
        return $this->esGenerada();
    }

    public function puedeProcesar(): bool
    {
        return $this->esAprobada();
    }

    public function puedeAnular(): bool
    {
        return $this->esGenerada() || $this->esAprobada();
    }

    public function aprobar(): void
    {
        $this->estado = self::ESTADO_APROBADA;
        $this->save();
    }

    public function procesar(): void
    {
        $this->estado = self::ESTADO_PROCESADA;
        $this->generarArchivoACH();
        $this->save();
    }

    public function rechazar(): void
    {
        $this->estado = self::ESTADO_RECHAZADA;
        $this->save();
    }

    public function anular(): void
    {
        $this->estado = self::ESTADO_ANULADA;
        $this->save();
    }

    public function generarArchivoACH(): void
    {
        // TODO: Implementar generación de archivo ACH
        $nombreArchivo = "ACH_{$this->empresa->nit}_{$this->fecha_pago->format('Ymd')}.txt";
        $ruta = storage_path("app/ach/{$nombreArchivo}");
        
        // Lógica de generación del archivo ACH
        $this->archivo_ach = $ruta;
    }

    public function agregarPagoEmpleado(int $liquidacionEmpleadoId, int $bancoEmpleadoId, float $valor): PagoEmpleado
    {
        return $this->pagosEmpleado()->create([
            'liquidacion_empleado_id' => $liquidacionEmpleadoId,
            'banco_empleado_id' => $bancoEmpleadoId,
            'valor' => $valor,
            'estado' => PagoEmpleado::ESTADO_PENDIENTE,
        ]);
    }

    public function recalcularTotal(): void
    {
        $this->total = $this->pagosEmpleado()->sum('valor');
        $this->save();
    }

    public function getResumenPagos(): array
    {
        return [
            'total_empleados' => $this->total_empleados,
            'total_orden' => $this->total,
            'total_pagado' => $this->total_pagado,
            'saldo_pagar' => $this->saldo_pagar,
            'porcentaje_pagado' => $this->porcentaje_pagado,
            'pagos_confirmados' => $this->pagosEmpleado()->where('estado', PagoEmpleado::ESTADO_CONFIRMADO)->count(),
            'pagos_pendientes' => $this->pagosEmpleado()->where('estado', PagoEmpleado::ESTADO_PENDIENTE)->count(),
            'pagos_rechazados' => $this->pagosEmpleado()->where('estado', PagoEmpleado::ESTADO_RECHAZADO)->count(),
        ];
    }

    public function getLineasACH(): array
    {
        $lineas = [];
        
        $this->pagosEmpleado()
             ->with(['liquidacionEmpleado.contrato.empleado', 'bancoEmpleado'])
             ->get()
             ->each(function ($pago) use (&$lineas) {
                 $empleado = $pago->liquidacionEmpleado->contrato->empleado;
                 $banco = $pago->bancoEmpleado;
                 
                 $linea = [
                     'tipo_registro' => 'D', // Débito
                     'nit_empresa' => $this->empresa->nit,
                     'nombre_beneficiario' => $empleado->nombre_completo,
                     'tipo_documento' => $empleado->tipo_doc,
                     'numero_documento' => $empleado->num_doc,
                     'codigo_banco' => $banco->banco_codigo,
                     'tipo_cuenta' => $banco->tipo_cuenta,
                     'numero_cuenta' => $banco->num_cuenta,
                     'valor' => $pago->valor,
                     'referencia' => "OP-{$this->id}-{$pago->id}",
                 ];
                 
                 $lineas[] = $linea;
             });
        
        return $lineas;
    }

    public static function crearParaLiquidacion(int $liquidacionId, string $fechaPago): self
    {
        $liquidacion = Liquidacion::findOrFail($liquidacionId);
        
        $orden = static::create([
            'liquidacion_id' => $liquidacionId,
            'estado' => self::ESTADO_GENERADA,
            'fecha_pago' => $fechaPago,
            'total' => 0, // Se calculará al agregar los pagos
        ]);
        
        // TODO: Crear pagos de empleado automáticamente
        
        return $orden;
    }

    public static function getOrdenesPorEstado(string $estado): array
    {
        return static::porEstado($estado)
                   ->with(['liquidacion.empresa', 'pagosEmpleado'])
                   ->orderBy('created_at', 'desc')
                   ->get()
                   ->toArray();
    }

    public static function getOrdenesPorEmpresa(int $empresaId): array
    {
        return static::porEmpresa($empresaId)
                   ->with(['liquidacion', 'pagosEmpleado'])
                   ->orderBy('created_at', 'desc')
                   ->get()
                   ->toArray();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PagoEmpleado extends Model
{
    use HasFactory;

    protected $table = 'pago_empleado';

    protected $fillable = [
        'orden_pago_id',
        'liquidacion_empleado_id',
        'banco_empleado_id',
        'valor',
        'estado',
        'ref_transaccion',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
    ];

    // Constants
    const ESTADO_PENDIENTE = 'PENDIENTE';
    const ESTADO_PROCESADO = 'PROCESADO';
    const ESTADO_CONFIRMADO = 'CONFIRMADO';
    const ESTADO_RECHAZADO = 'RECHAZADO';
    const ESTADO_DEVUELTO = 'DEVUELTO';

    // Relationships
    public function ordenPago()
    {
        return $this->belongsTo(OrdenPago::class);
    }

    public function liquidacionEmpleado()
    {
        return $this->belongsTo(LiquidacionEmpleado::class);
    }

    public function bancoEmpleado()
    {
        return $this->belongsTo(BancoEmpleado::class);
    }

    // Scopes
    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopePendientes($query)
    {
        return $query->where('estado', self::ESTADO_PENDIENTE);
    }

    public function scopeProcesados($query)
    {
        return $query->where('estado', self::ESTADO_PROCESADO);
    }

    public function scopeConfirmados($query)
    {
        return $query->where('estado', self::ESTADO_CONFIRMADO);
    }

    public function scopeRechazados($query)
    {
        return $query->where('estado', self::ESTADO_RECHAZADO);
    }

    public function scopeDevueltos($query)
    {
        return $query->where('estado', self::ESTADO_DEVUELTO);
    }

    public function scopePorOrden($query, int $ordenId)
    {
        return $query->where('orden_pago_id', $ordenId);
    }

    public function scopePorLiquidacionEmpleado($query, int $liquidacionEmpleadoId)
    {
        return $query->where('liquidacion_empleado_id', $liquidacionEmpleadoId);
    }

    public function scopePorBanco($query, int $bancoId)
    {
        return $query->where('banco_empleado_id', $bancoId);
    }

    public function scopePorRangoValores($query, float $valorMin, float $valorMax = null)
    {
        $query->where('valor', '>=', $valorMin);
        
        if ($valorMax !== null) {
            $query->where('valor', '<=', $valorMax);
        }
        
        return $query;
    }

    // Accessors
    public function getEstadoTextoAttribute(): string
    {
        return match($this->estado) {
            self::ESTADO_PENDIENTE => 'Pendiente',
            self::ESTADO_PROCESADO => 'Procesado',
            self::ESTADO_CONFIRMADO => 'Confirmado',
            self::ESTADO_RECHAZADO => 'Rechazado',
            self::ESTADO_DEVUELTO => 'Devuelto',
            default => 'No especificado',
        };
    }

    public function getValorFormateadoAttribute(): string
    {
        return '$' . number_format($this->valor, 2, ',', '.');
    }

    public function getEmpleadoAttribute(): ?Empleado
    {
        return $this->liquidacionEmpleado?->contrato?->empleado;
    }

    public function getNombreEmpleadoAttribute(): string
    {
        return $this->empleado?->nombre_completo ?? 'Empleado no encontrado';
    }

    public function getDescripcionAttribute(): string
    {
        return "{$this->nombre_empleado} - {$this->valor_formateado} ({$this->estado_texto})";
    }

    public function getDatosBancoAttribute(): string
    {
        $banco = $this->bancoEmpleado;
        
        if (!$banco) {
            return 'Sin banco asignado';
        }
        
        return "{$banco->nombre_banco} - {$banco->tipo_cuenta_texto} ****{$banco->numero_cuenta_enmascarado}";
    }

    public function getReferenciaCompletaAttribute(): string
    {
        $ref = $this->ref_transaccion ?? 'Sin referencia';
        return "OP-{$this->orden_pago_id}-{$this->id} (Ref: {$ref})";
    }

    public function tieneReferencia(): bool
    {
        return !empty($this->ref_transaccion);
    }

    public function getEmpresaAttribute(): ?Empresa
    {
        return $this->ordenPago?->liquidacion?->empresa;
    }

    public function getNombreEmpresaAttribute(): string
    {
        return $this->empresa?->razon_social ?? 'Empresa no encontrada';
    }

    // Methods
    public function esPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function esProcesado(): bool
    {
        return $this->estado === self::ESTADO_PROCESADO;
    }

    public function esConfirmado(): bool
    {
        return $this->estado === self::ESTADO_CONFIRMADO;
    }

    public function esRechazado(): bool
    {
        return $this->estado === self::ESTADO_RECHAZADO;
    }

    public function esDevuelto(): bool
    {
        return $this->estado === self::ESTADO_DEVUELTO;
    }

    public function estaCompleto(): bool
    {
        return $this->esConfirmado();
    }

    public function tieneProblemas(): bool
    {
        return $this->esRechazado() || $this->esDevuelto();
    }

    public function puedeProcesarse(): bool
    {
        return $this->esPendiente();
    }

    public function puedeConfirmarse(): bool
    {
        return $this->esProcesado();
    }

    public function puedeRechazarse(): bool
    {
        return $this->esPendiente() || $this->esProcesado();
    }

    public function procesar(): void
    {
        $this->estado = self::ESTADO_PROCESADO;
        $this->save();
    }

    public function confirmar(?string $referencia = null): void
    {
        $this->estado = self::ESTADO_CONFIRMADO;
        
        if ($referencia) {
            $this->ref_transaccion = $referencia;
        }
        
        $this->save();
    }

    public function rechazar(?string $motivo = null): void
    {
        $this->estado = self::ESTADO_RECHAZADO;
        
        if ($motivo) {
            $this->ref_transaccion = $motivo;
        }
        
        $this->save();
    }

    public function devolver(?string $motivo = null): void
    {
        $this->estado = self::ESTADO_DEVUELTO;
        
        if ($motivo) {
            $this->ref_transaccion = $motivo;
        }
        
        $this->save();
    }

    public function actualizarReferencia(string $referencia): void
    {
        $this->ref_transaccion = $referencia;
        $this->save();
    }

    public function getLineaACH(): array
    {
        $banco = $this->bancoEmpleado;
        $empleado = $this->empleado;
        
        return [
            'tipo_registro' => 'D', // Débito
            'nit_empresa' => $this->nombre_empresa,
            'nombre_beneficiario' => $empleado->nombre_completo,
            'tipo_documento' => $empleado->tipo_doc,
            'numero_documento' => $empleado->num_doc,
            'codigo_banco' => $banco->banco_codigo,
            'tipo_cuenta' => $banco->tipo_cuenta,
            'numero_cuenta' => $banco->num_cuenta,
            'valor' => $this->valor,
            'referencia' => "OP-{$this->orden_pago_id}-{$this->id}",
        ];
    }

    public function getResumenPago(): array
    {
        return [
            'id' => $this->id,
            'empleado' => $this->nombre_empleado,
            'valor' => $this->valor,
            'estado' => $this->estado_texto,
            'banco' => $this->datos_banco,
            'referencia' => $this->referencia_completa,
            'orden_pago_id' => $this->orden_pago_id,
            'liquidacion_empleado_id' => $this->liquidacion_empleado_id,
        ];
    }

    public function validarDatosBanco(): array
    {
        $errores = [];
        $banco = $this->bancoEmpleado;
        
        if (!$banco) {
            $errores[] = 'No hay banco asignado';
            return $errores;
        }
        
        if (empty($banco->num_cuenta)) {
            $errores[] = 'Número de cuenta vacío';
        }
        
        if (empty($banco->banco_codigo)) {
            $errores[] = 'Código de banco vacío';
        }
        
        if (!in_array($banco->tipo_cuenta, [BancoEmpleado::TIPO_AHORROS, BancoEmpleado::TIPO_CORRIENTE])) {
            $errores[] = 'Tipo de cuenta inválido';
        }
        
        return $errores;
    }

    public function tieneDatosBancoValidos(): bool
    {
        return empty($this->validarDatosBanco());
    }

    public static function crearPago(int $ordenId, int $liquidacionEmpleadoId, int $bancoId, float $valor): self
    {
        return static::create([
            'orden_pago_id' => $ordenId,
            'liquidacion_empleado_id' => $liquidacionEmpleadoId,
            'banco_empleado_id' => $bancoId,
            'valor' => $valor,
            'estado' => self::ESTADO_PENDIENTE,
        ]);
    }

    public static function getPagosPorEstado(string $estado): array
    {
        return static::porEstado($estado)
                   ->with(['liquidacionEmpleado.contrato.empleado', 'bancoEmpleado'])
                   ->orderBy('created_at', 'desc')
                   ->get()
                   ->toArray();
    }

    public static function getPagosPorOrden(int $ordenId): array
    {
        return static::porOrden($ordenId)
                   ->with(['liquidacionEmpleado.contrato.empleado', 'bancoEmpleado'])
                   ->get()
                   ->toArray();
    }

    public static function getPagosConProblemas(): array
    {
        return static::whereIn('estado', [self::ESTADO_RECHAZADO, self::ESTADO_DEVUELTO])
                   ->with(['liquidacionEmpleado.contrato.empleado', 'bancoEmpleado', 'ordenPago'])
                   ->orderBy('created_at', 'desc')
                   ->get()
                   ->toArray();
    }

    public static function getEstadisticasPorEstado(): array
    {
        return [
            'pendientes' => static::pendientes()->count(),
            'procesados' => static::procesados()->count(),
            'confirmados' => static::confirmados()->count(),
            'rechazados' => static::rechazados()->count(),
            'devueltos' => static::devueltos()->count(),
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AfiliacionSS extends Model
{
    use HasFactory;

    protected $table = 'afiliacion_ss';

    protected $fillable = [
        'contrato_id',
        'operador_ss_id',
        'num_afiliacion',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    // Relationships
    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }

    public function operadorSS()
    {
        return $this->belongsTo(OperadorSS::class);
    }

    // Scopes
    public function scopeActivas($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('fecha_fin')
              ->orWhere('fecha_fin', '>', now());
        });
    }

    public function scopeInactivas($query)
    {
        return $query->whereNotNull('fecha_fin')
                    ->where('fecha_fin', '<=', now());
    }

    public function scopePorContrato($query, int $contratoId)
    {
        return $query->where('contrato_id', $contratoId);
    }

    public function scopePorOperador($query, int $operadorId)
    {
        return $query->where('operador_ss_id', $operadorId);
    }

    public function scopePorTipoOperador($query, string $tipo)
    {
        return $query->whereHas('operadorSS', function ($q) use ($tipo) {
            $q->where('tipo', $tipo);
        });
    }

    public function scopeEPS($query)
    {
        return $query->porTipoOperador(OperadorSS::TIPO_EPS);
    }

    public function scopeAFP($query)
    {
        return $query->porTipoOperador(OperadorSS::TIPO_AFP);
    }

    public function scopeARL($query)
    {
        return $query->porTipoOperador(OperadorSS::TIPO_ARL);
    }

    public function scopePorRangoFechas($query, string $fechaInicio, string $fechaFin)
    {
        return $query->where('fecha_inicio', '>=', $fechaInicio)
                    ->where('fecha_inicio', '<=', $fechaFin);
    }

    // Accessors
    public function getEstadoTextoAttribute(): string
    {
        return $this->estaActiva() ? 'Activa' : 'Inactiva';
    }

    public function getDescripcionAttribute(): string
    {
        return "{$this->operadorSS->nombre} - {$this->contrato->empleado->nombre_completo}";
    }

    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->descripcion;
        
        if ($this->num_afiliacion) {
            $desc .= " (N° {$this->num_afiliacion})";
        }
        
        $desc .= " - {$this->estado_texto}";
        
        return $desc;
    }

    public function getPeriodoAfiliacionAttribute(): string
    {
        if ($this->fecha_fin) {
            return "Del {$this->fecha_inicio->format('Y-m-d')} al {$this->fecha_fin->format('Y-m-d')}";
        }
        
        return "Desde {$this->fecha_inicio->format('Y-m-d')}";
    }

    public function getDiasAfiliadoAttribute(): int
    {
        $fechaFin = $this->fecha_fin ?? now();
        return $this->fecha_inicio->diffInDays($fechaFin) + 1;
    }

    public function getEmpleadoAttribute(): ?Empleado
    {
        return $this->contrato?->empleado;
    }

    public function getNombreEmpleadoAttribute(): string
    {
        return $this->empleado?->nombre_completo ?? 'Empleado no encontrado';
    }

    public function getTipoOperadorAttribute(): string
    {
        return $this->operadorSS->tipo_texto;
    }

    // Methods
    public function estaActiva(): bool
    {
        if (is_null($this->fecha_fin)) {
            return true;
        }
        
        return $this->fecha_fin->isFuture();
    }

    public function estaInactiva(): bool
    {
        return !$this->estaActiva();
    }

    public function esEPS(): bool
    {
        return $this->operadorSS->esEPS();
    }

    public function esAFP(): bool
    {
        return $this->operadorSS->esAFP();
    }

    public function esARL(): bool
    {
        return $this->operadorSS->esARL();
    }

    public function tieneNumeroAfiliacion(): bool
    {
        return !empty($this->num_afiliacion);
    }

    public function finalizar(string $fechaFin = null): void
    {
        $this->fecha_fin = $fechaFin ?? now()->toDateString();
        $this->save();
    }

    public function reactivar(string $fechaInicio = null): void
    {
        $this->fecha_inicio = $fechaInicio ?? now()->toDateString();
        $this->fecha_fin = null;
        $this->save();
    }

    public function actualizarNumeroAfiliacion(string $numero): void
    {
        $this->num_afiliacion = $numero;
        $this->save();
    }

    public function estaVigenteEnFecha(string $fecha): bool
    {
        return $fecha >= $this->fecha_inicio->format('Y-m-d') && 
               ($this->fecha_fin === null || $fecha <= $this->fecha_fin->format('Y-m-d'));
    }

    public static function crearAfiliacion(int $contratoId, int $operadorId, ?string $numeroAfiliacion = null, ?string $fechaInicio = null): self
    {
        return static::create([
            'contrato_id' => $contratoId,
            'operador_ss_id' => $operadorId,
            'num_afiliacion' => $numeroAfiliacion,
            'fecha_inicio' => $fechaInicio ?? now()->toDateString(),
        ]);
    }

    public static function getAfiliacionesActivasPorContrato(int $contratoId): array
    {
        return static::porContrato($contratoId)
                   ->activas()
                   ->with('operadorSS')
                   ->get()
                   ->toArray();
    }

    public static function getAfiliacionesPorTipoYContrato(int $contratoId, string $tipoOperador): ?self
    {
        return static::porContrato($contratoId)
                   ->porTipoOperador($tipoOperador)
                   ->activas()
                   ->first();
    }

    public static function getEPSDeContrato(int $contratoId): ?self
    {
        return static::getAfiliacionesPorTipoYContrato($contratoId, OperadorSS::TIPO_EPS);
    }

    public static function getAFPDeContrato(int $contratoId): ?self
    {
        return static::getAfiliacionesPorTipoYContrato($contratoId, OperadorSS::TIPO_AFP);
    }

    public static function getARLDeContrato(int $contratoId): ?self
    {
        return static::getAfiliacionesPorTipoYContrato($contratoId, OperadorSS::TIPO_ARL);
    }

    public function getAportesEmpleado(float $ibc): float
    {
        $porcentaje = $this->operadorSS->getPorcentajeEmpleado();
        return $ibc * ($porcentaje / 100);
    }

    public function getAportesEmpleador(float $ibc): float
    {
        $porcentaje = $this->operadorSS->getPorcentajeEmpleador();
        return $ibc * ($porcentaje / 100);
    }

    public function getTotalAportes(float $ibc): float
    {
        return $this->getAportesEmpleado($ibc) + $this->getAportesEmpleador($ibc);
    }
}

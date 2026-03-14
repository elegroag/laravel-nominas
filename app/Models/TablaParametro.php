<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use App\Services\ParametroValidator;
use App\ValueObjects\ParametroType;

class TablaParametro extends Model
{
    use HasFactory;

    protected $table = 'tabla_parametro';

    protected $fillable = [
        'clave',
        'valor',
        'vigencia_ini',
        'vigencia_fin',
        'descripcion',
    ];

    protected $casts = [
        'valor' => 'decimal:6',
        'vigencia_ini' => 'date',
        'vigencia_fin' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $dates = [
        'vigencia_ini',
        'vigencia_fin',
    ];

    /**
     * Boot the model and add event listeners.
     */
    protected static function booted()
    {
        static::saving(function ($parametro) {
            $validator = app(ParametroValidator::class);
            $validator->validateVigencia($parametro);
            $validator->validateUniqueness($parametro);
        });

        static::saved(function ($parametro) {
            // Registrar en auditoría
            if (app()->bound('auditor')) {
                app('auditor')->log($parametro, 'saved');
            }
        });
    }

    /**
     * Scopes para consultas comunes
     */
    public function scopeVigentes(Builder $query, ?string $fecha = null): Builder
    {
        $fecha = $fecha ?? now()->toDateString();

        return $query->where('vigencia_ini', '<=', $fecha)
            ->where(function ($q) use ($fecha) {
                $q->whereNull('vigencia_fin')
                    ->orWhere('vigencia_fin', '>=', $fecha);
            });
    }

    public function scopePorClave(Builder $query, string $clave): Builder
    {
        return $query->where('clave', $clave);
    }

    public function scopeVigentesPorClave(Builder $query, string $clave, ?string $fecha = null): Builder
    {
        return $query->porClave($clave)->vigentes($fecha);
    }

    public function scopeConVigenciaFutura(Builder $query): Builder
    {
        return $query->where('vigencia_ini', '>', now()->toDateString());
    }

    public function scopeConVigenciaVencida(Builder $query): Builder
    {
        return $query->whereNotNull('vigencia_fin')
            ->where('vigencia_fin', '<', now()->toDateString());
    }

    public function scopeSinVigenciaFin(Builder $query): Builder
    {
        return $query->whereNull('vigencia_fin');
    }

    public function scopeEntreFechas(Builder $query, string $fechaInicio, string $fechaFin): Builder
    {
        return $query->where('vigencia_ini', '>=', $fechaInicio)
            ->where('vigencia_ini', '<=', $fechaFin);
    }

    public function scopeBusqueda(Builder $query, string $termino): Builder
    {
        return $query->where(function ($q) use ($termino) {
            $q->where('clave', 'ILIKE', "%{$termino}%")
                ->orWhere('descripcion', 'ILIKE', "%{$termino}%");
        });
    }

    /**
     * Accessors y Mutators
     */
    public function getValorFormateadoAttribute(): string
    {
        return number_format($this->valor, 2, ',', '.');
    }

    public function getValorMonedaAttribute(): string
    {
        return '$' . $this->valor_formateado;
    }

    public function getVigenciaTextoAttribute(): string
    {
        if (is_null($this->vigencia_fin)) {
            return "Desde {$this->vigencia_ini->format('Y-m-d')}";
        }

        return "Del {$this->vigencia_ini->format('Y-m-d')} al {$this->vigencia_fin->format('Y-m-d')}";
    }

    public function getVigenciaCortaAttribute(): string
    {
        if (is_null($this->vigencia_fin)) {
            return $this->vigencia_ini->format('Y-m-d') . ' ∞';
        }

        return $this->vigencia_ini->format('Y-m-d') . ' → ' . $this->vigencia_fin->format('Y-m-d');
    }

    public function getEstadoVigenciaAttribute(): string
    {
        if ($this->esta_vigente) {
            return 'Vigente';
        }

        if ($this->es_vigencia_futura) {
            return 'Futuro';
        }

        return 'Vencido';
    }

    public function getTipoParametroAttribute(): string
    {
        return ParametroType::getNombre($this->clave);
    }

    /**
     * Métodos de negocio
     */
    public function estaVigente(?string $fecha = null): bool
    {
        $fecha = $fecha ?? now()->toDateString();

        return $this->vigencia_ini <= $fecha &&
            (is_null($this->vigencia_fin) || $this->vigencia_fin >= $fecha);
    }

    public function esVigenciaFutura(): bool
    {
        return $this->vigencia_ini > now()->toDateString();
    }

    public function esVigenciaVencida(): bool
    {
        return !is_null($this->vigencia_fin) && $this->vigencia_fin < now()->toDateString();
    }

    public function tieneVigenciaIndefinida(): bool
    {
        return is_null($this->vigencia_fin);
    }

    public function diasVigencia(): int
    {
        $fin = $this->vigencia_fin ?? now();
        return $this->vigencia_ini->diffInDays($fin);
    }

    public function diasRestantes(): ?int
    {
        if (is_null($this->vigencia_fin)) {
            return null;
        }

        if (!$this->estaVigente()) {
            return 0;
        }

        return now()->diffInDays($this->vigencia_fin);
    }

    public function esSmmlv(): bool
    {
        return $this->clave === ParametroType::SMMLV;
    }

    public function esAuxilioTransporte(): bool
    {
        return $this->clave === ParametroType::AUX_TRANSPORTE;
    }

    public function esUvt(): bool
    {
        return $this->clave === ParametroType::UVT;
    }

    public function esTasa(): bool
    {
        return ParametroType::esTasa($this->clave);
    }

    /**
     * Métodos de conversión y cálculo
     */
    public function convertirAUvt(float $valor): float
    {
        if (!$this->esUvt()) {
            throw new \InvalidArgumentException('El parámetro no es de tipo UVT');
        }

        return $valor / $this->valor;
    }

    public function convertirDesdeUvt(float $valorEnUvt): float
    {
        if (!$this->esUvt()) {
            throw new \InvalidArgumentException('El parámetro no es de tipo UVT');
        }

        return $valorEnUvt * $this->valor;
    }

    public function calcularPorcentaje(float $base): float
    {
        if (!$this->esTasa()) {
            throw new \InvalidArgumentException('El parámetro no es una tasa');
        }

        return ($base * $this->valor) / 100;
    }

    /**
     * Métodos estáticos para consultas comunes
     */
    public static function getSmmlv(?string $fecha = null): ?float
    {
        return static::vigentesPorClave(ParametroType::SMMLV, $fecha)
            ->value('valor');
    }

    public static function getAuxilioTransporte(?string $fecha = null): ?float
    {
        return static::vigentesPorClave(ParametroType::AUX_TRANSPORTE, $fecha)
            ->value('valor');
    }

    public static function getUvt(?string $fecha = null): ?float
    {
        return static::vigentesPorClave(ParametroType::UVT, $fecha)
            ->value('valor');
    }

    public static function getValorPorClave(string $clave, ?string $fecha = null): ?float
    {
        return static::vigentesPorClave($clave, $fecha)->value('valor');
    }

    public static function getParametroPorClave(string $clave, ?string $fecha = null): ?self
    {
        return static::vigentesPorClave($clave, $fecha)->first();
    }

    public static function getClavesDisponibles(): array
    {
        return ParametroType::getAll();
    }

    public static function getReglasValidacionPorClave(string $clave): string
    {
        return ParametroType::getReglas($clave);
    }

    /**
     * toArray mejorado para exportación
     */
    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'valor_formateado' => $this->valor_formateado,
            'valor_moneda' => $this->valor_moneda,
            'vigencia_texto' => $this->vigencia_texto,
            'vigencia_corta' => $this->vigencia_corta,
            'estado_vigencia' => $this->estado_vigencia,
            'tipo_parametro' => $this->tipo_parametro,
            'esta_vigente' => $this->esta_vigente(),
            'dias_vigencia' => $this->dias_vigencia(),
            'dias_restantes' => $this->dias_restantes(),
        ]);
    }
}

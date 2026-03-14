<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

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

    public function contratosActivos()
    {
        return $this->hasManyThrough(Contrato::class, [Liquidacion::class, LiquidacionEmpleado::class]);
    }

    // Scopes
    public function scopeAbiertos(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ABIERTO);
    }

    public function scopeLiquidados(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_LIQUIDADO);
    }

    public function scopeCerrados(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_CERRADO);
    }

    public function scopePorEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopePorTipo(Builder $query, string $tipo): Builder
    {
        return $query->where('tipo', $tipo);
    }

    public function scopePorAnio(Builder $query, int $anio): Builder
    {
        return $query->whereYear('fecha_inicio', $anio);
    }

    public function scopePorMes(Builder $query, int $mes): Builder
    {
        return $query->whereMonth('fecha_inicio', $mes);
    }

    public function scopeEntreFechas(Builder $query, string $fechaInicio, string $fechaFin): Builder
    {
        return $query->where(function ($q) use ($fechaInicio, $fechaFin) {
            $q->where('fecha_inicio', '>=', $fechaInicio)
              ->where('fecha_fin', '<=', $fechaFin);
        });
    }

    public function scopeConLiquidaciones(Builder $query): Builder
    {
        return $query->whereHas('liquidaciones');
    }

    public function scopeConNovedades(Builder $query): Builder
    {
        return $query->whereHas('novedades');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->whereIn('estado', [self::ESTADO_ABIERTO, self::ESTADO_LIQUIDADO]);
    }

    public function scopeOrdenadosPorFecha(Builder $query, string $direccion = 'desc'): Builder
    {
        return $query->orderBy('fecha_inicio', $direccion);
    }

    // Accessors
    public function getDescripcionAttribute(): string
    {
        return "{$this->tipo} - {$this->fecha_inicio->format('Y-m')} al {$this->fecha_fin->format('Y-m')}";
    }

    public function getDescripcionCompletaAttribute(): string
    {
        return "{$this->tipo} ({$this->estado}) - {$this->fecha_inicio->format('d/m/Y')} al {$this->fecha_fin->format('d/m/Y')}";
    }

    public function getDiasPeriodoAttribute(): int
    {
        return $this->fecha_inicio->diffInDays($this->fecha_fin) + 1;
    }

    public function getDiasRestantesAttribute(): int
    {
        if ($this->estaCerrado()) {
            return 0;
        }

        $hoy = now();
        if ($hoy->greaterThan($this->fecha_fin)) {
            return 0;
        }

        return $hoy->diffInDays($this->fecha_fin) + 1;
    }

    public function getDiasTranscurridosAttribute(): int
    {
        $hoy = now();
        if ($hoy->lessThan($this->fecha_inicio)) {
            return 0;
        }

        $fechaFin = $hoy->greaterThan($this->fecha_fin) ? $this->fecha_fin : $hoy;
        return $this->fecha_inicio->diffInDays($fechaFin) + 1;
    }

    public function getPorcentajeAvanceAttribute(): float
    {
        $diasTotales = $this->dias_periodo;
        if ($diasTotales === 0) {
            return 0;
        }

        $diasTranscurridos = $this->dias_transcurridos;
        return ($diasTranscurridos / $diasTotales) * 100;
    }

    public function getEstadoNombreAttribute(): string
    {
        $estados = [
            self::ESTADO_ABIERTO => 'Abierto',
            self::ESTADO_LIQUIDADO => 'Liquidado',
            self::ESTADO_CERRADO => 'Cerrado',
        ];

        return $estados[$this->estado] ?? $this->estado;
    }

    public function getTipoNombreAttribute(): string
    {
        $tipos = [
            self::TIPO_MENSUAL => 'Mensual',
            self::TIPO_QUINCENAL => 'Quincenal',
            self::TIPO_SEMANAL => 'Semanal',
        ];

        return $tipos[$this->tipo] ?? $this->tipo;
    }

    public function getTotalLiquidacionesAttribute(): int
    {
        return $this->liquidaciones()->count();
    }

    public function getTotalNovedadesAttribute(): int
    {
        return $this->novedades()->count();
    }

    public function getEstaVencidoAttribute(): bool
    {
        return now()->greaterThan($this->fecha_fin) && $this->estaAbierto();
    }

    public function getEstaProximoAttribute(): bool
    {
        $diasLimite = 7;
        return now()->diffInDays($this->fecha_fin) <= $diasLimite && $this->estaAbierto();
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

    public function puedeEditar(): bool
    {
        return $this->estaAbierto();
    }

    public function puedeEliminar(): bool
    {
        return !$this->tieneLiquidaciones() && !$this->tieneNovedades();
    }

    public function abrir(): void
    {
        if (!$this->puedeAbrir()) {
            throw new \Exception('No se puede abrir el período en estado ' . $this->estado);
        }

        $this->estado = self::ESTADO_ABIERTO;
        $this->save();
    }

    public function liquidar(): void
    {
        if (!$this->puedeLiquidar()) {
            throw new \Exception('No se puede liquidar el período en estado ' . $this->estado);
        }

        $this->estado = self::ESTADO_LIQUIDADO;
        $this->save();
    }

    public function cerrar(): void
    {
        if (!$this->puedeCerrar()) {
            throw new \Exception('No se puede cerrar el período en estado ' . $this->estado);
        }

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

    public function tieneLiquidaciones(): bool
    {
        return $this->liquidaciones()->exists();
    }

    public function tieneNovedades(): bool
    {
        return $this->novedades()->exists();
    }

    public function getReglasValidacion(?int $empresaId = null): array
    {
        return [
            'empresa_id' => 'required|exists:empresa,id',
            'tipo' => 'required|in:' . self::TIPO_MENSUAL . ',' . self::TIPO_QUINCENAL . ',' . self::TIPO_SEMANAL,
            'fecha_inicio' => 'required|date|before_or_equal:fecha_fin',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'estado' => 'required|in:' . self::ESTADO_ABIERTO . ',' . self::ESTADO_LIQUIDADO . ',' . self::ESTADO_CERRADO,
        ];
    }

    public function getMensajesValidacion(): array
    {
        return [
            'empresa_id.required' => 'La empresa es obligatoria.',
            'empresa_id.exists' => 'La empresa seleccionada no existe.',
            'tipo.required' => 'El tipo es obligatorio.',
            'tipo.in' => 'El tipo seleccionado no es válido.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date' => 'La fecha de inicio debe ser una fecha válida.',
            'fecha_inicio.before_or_equal' => 'La fecha de inicio debe ser anterior o igual a la fecha fin.',
            'fecha_fin.required' => 'La fecha fin es obligatoria.',
            'fecha_fin.date' => 'La fecha fin debe ser una fecha válida.',
            'fecha_fin.after_or_equal' => 'La fecha fin debe ser posterior o igual a la fecha inicio.',
            'estado.required' => 'El estado es obligatorio.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }

    // Métodos de negocio
    public function getResumen(): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'tipo_nombre' => $this->tipo_nombre,
            'estado' => $this->estado,
            'estado_nombre' => $this->estado_nombre,
            'fecha_inicio' => $this->fecha_inicio->format('Y-m-d'),
            'fecha_fin' => $this->fecha_fin->format('Y-m-d'),
            'descripcion' => $this->descripcion,
            'descripcion_completa' => $this->descripcion_completa,
            'dias_periodo' => $this->dias_periodo,
            'dias_transcurridos' => $this->dias_transcurridos,
            'dias_restantes' => $this->dias_restantes,
            'porcentaje_avance' => $this->porcentaje_avance,
            'total_liquidaciones' => $this->total_liquidaciones,
            'total_novedades' => $this->total_novedades,
            'esta_vencido' => $this->esta_vencido,
            'esta_proximo' => $this->esta_proximo,
            'puede_editar' => $this->puedeEditar(),
            'tiene_liquidaciones' => $this->tieneLiquidaciones(),
            'tiene_novedades' => $this->tieneNovedades(),
        ];
    }

    public function getAnalisis(): array
    {
        return [
            'resumen' => $this->getResumen(),
            'liquidaciones' => $this->liquidaciones()->with(['liquidacionesEmpleados'])->get(),
            'novedades' => $this->novedades()->with(['tipoNovedad', 'contrato.empleado'])->get(),
            'estadisticas' => $this->getEstadisticas(),
        ];
    }

    public function getEstadisticas(): array
    {
        $liquidaciones = $this->liquidaciones;
        $novedades = $this->novedades;

        return [
            'total_liquidaciones' => $liquidaciones->count(),
            'total_empleados_liquidados' => $liquidaciones->sum(function ($liquidacion) {
                return $liquidacion->liquidacionesEmpleados()->count();
            }),
            'total_novedades' => $novedades->count(),
            'novedades_por_tipo' => $novedades->groupBy('tipo_novedad_id')
                ->map(function ($grupo) {
                    return [
                        'tipo' => $grupo->first()->tipoNovedad->nombre,
                        'cantidad' => $grupo->count(),
                    ];
                })
                ->values(),
            'valor_total_liquidado' => $liquidaciones->sum('total_neto'),
        ];
    }

    public function validarFechas(): bool
    {
        // Validar que las fechas sean lógicas
        if ($this->fecha_inicio->greaterThan($this->fecha_fin)) {
            return false;
        }

        // Validar que no existan períodos solapados para la misma empresa
        $solapados = self::porEmpresa($this->empresa_id)
            ->where('id', '!=', $this->id)
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->where('fecha_inicio', '<=', $this->fecha_inicio)
                      ->where('fecha_fin', '>=', $this->fecha_inicio);
                })
                ->orWhere(function ($q) {
                    $q->where('fecha_inicio', '<=', $this->fecha_fin)
                      ->where('fecha_fin', '>=', $this->fecha_fin);
                })
                ->orWhere(function ($q) {
                    $q->where('fecha_inicio', '>=', $this->fecha_inicio)
                      ->where('fecha_fin', '<=', $this->fecha_fin);
                });
            })
            ->exists();

        return !$solapados;
    }

    // Métodos estáticos
    public static function getPorEmpresa(int $empresaId): \Illuminate\Database\Eloquent\Collection
    {
        return self::porEmpresa($empresaId)
            ->ordenadosPorFecha()
            ->get();
    }

    public static function getAbiertosPorEmpresa(int $empresaId): \Illuminate\Database\Eloquent\Collection
    {
        return self::porEmpresa($empresaId)
            ->abiertos()
            ->ordenadosPorFecha()
            ->get();
    }

    public static function getPorAnio(int $empresaId, int $anio): \Illuminate\Database\Eloquent\Collection
    {
        return self::porEmpresa($empresaId)
            ->porAnio($anio)
            ->ordenadosPorFecha()
            ->get();
    }

    public static function getEstadisticasPorEmpresa(int $empresaId, ?int $anio = null): array
    {
        $query = self::porEmpresa($empresaId);

        if ($anio) {
            $query->porAnio($anio);
        }

        $periodos = $query->get();

        return [
            'total' => $periodos->count(),
            'abiertos' => $periodos->where('estado', self::ESTADO_ABIERTO)->count(),
            'liquidados' => $periodos->where('estado', self::ESTADO_LIQUIDADO)->count(),
            'cerrados' => $periodos->where('estado', self::ESTADO_CERRADO)->count(),
            'por_tipo' => $periodos->groupBy('tipo')
                ->map(function ($grupo) {
                    return [
                        'tipo' => $grupo->first()->tipo_nombre,
                        'cantidad' => $grupo->count(),
                    ];
                })
                ->values(),
            'vencidos' => $periodos->filter(fn($p) => $p->esta_vencido)->count(),
            'proximos' => $periodos->filter(fn($p) => $p->esta_proximo)->count(),
        ];
    }

    public static function crearPeriodosAnuales(int $empresaId, int $anio): array
    {
        $periodosCreados = [];

        // Crear períodos mensuales
        for ($mes = 1; $mes <= 12; $mes++) {
            $fechaInicio = Carbon::create($anio, $mes, 1);
            $fechaFin = $fechaInicio->copy()->endOfMonth();

            $periodo = self::create([
                'empresa_id' => $empresaId,
                'tipo' => self::TIPO_MENSUAL,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'estado' => self::ESTADO_ABIERTO,
            ]);

            $periodosCreados[] = $periodo;
        }

        return $periodosCreados;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class TipoContrato extends Model
{
    use HasFactory;

    protected $table = 'tipo_contrato';

    protected $fillable = [
        'codigo',
        'nombre',
        'aplica_prestaciones',
        'aplica_seguridad',
    ];

    protected $casts = [
        'aplica_prestaciones' => 'boolean',
        'aplica_seguridad' => 'boolean',
    ];

    // Relationships
    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    public function contratosActivos()
    {
        return $this->hasMany(Contrato::class)->where('estado', 'ACTIVO');
    }

    // Scopes
    public function scopeConPrestaciones(Builder $query): Builder
    {
        return $query->where('aplica_prestaciones', true);
    }

    public function scopeSinPrestaciones(Builder $query): Builder
    {
        return $query->where('aplica_prestaciones', false);
    }

    public function scopeConSeguridad(Builder $query): Builder
    {
        return $query->where('aplica_seguridad', true);
    }

    public function scopeSinSeguridad(Builder $query): Builder
    {
        return $query->where('aplica_seguridad', false);
    }

    public function scopeLaborales(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('aplica_prestaciones', true)
              ->orWhere('aplica_seguridad', true);
        });
    }

    public function scopeNoLaborales(Builder $query): Builder
    {
        return $query->where('aplica_prestaciones', false)
                    ->where('aplica_seguridad', false);
    }

    public function scopePrestacionServicios(Builder $query): Builder
    {
        return $query->where('codigo', 'PREST');
    }

    public function scopeTerminoIndefinido(Builder $query): Builder
    {
        return $query->where('codigo', 'INDEF');
    }

    public function scopeTerminoFijo(Builder $query): Builder
    {
        return $query->where('codigo', 'FIJO');
    }

    public function scopeConContratos(Builder $query): Builder
    {
        return $query->whereHas('contratos');
    }

    public function scopeConContratosActivos(Builder $query): Builder
    {
        return $query->whereHas('contratosActivos');
    }

    public function scopeConCodigo(Builder $query, string $codigo): Builder
    {
        return $query->where('codigo', 'like', "%{$codigo}%");
    }

    public function scopeConNombre(Builder $query, string $nombre): Builder
    {
        return $query->where('nombre', 'like', "%{$nombre}%");
    }

    // Accessors
    public function getDescripcionCompletaAttribute(): string
    {
        $desc = $this->nombre;

        if (!$this->aplica_prestaciones) {
            $desc .= ' (Sin prestaciones)';
        }

        if (!$this->aplica_seguridad) {
            $desc .= ' (Sin seguridad social)';
        }

        return $desc;
    }

    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getTipoAttribute(): string
    {
        if ($this->esPrestacionServicios()) {
            return 'Prestación de servicios';
        }

        if ($this->esTerminoIndefinido()) {
            return 'Término indefinido';
        }

        if ($this->esTerminoFijo()) {
            return 'Término fijo';
        }

        if ($this->esLaboral()) {
            return 'Laboral';
        }

        return 'Otro';
    }

    public function getTotalContratosAttribute(): int
    {
        return $this->contratos()->count();
    }

    public function getTotalContratosActivosAttribute(): int
    {
        return $this->contratosActivos()->count();
    }

    public function getPorcentajeUsoAttribute(): float
    {
        $totalContratos = Contrato::count();

        if ($totalContratos === 0) {
            return 0;
        }

        return ($this->total_contratos / $totalContratos) * 100;
    }

    // Methods
    public function esTerminoIndefinido(): bool
    {
        return $this->codigo === 'INDEF';
    }

    public function esTerminoFijo(): bool
    {
        return $this->codigo === 'FIJO';
    }

    public function esPrestacionServicios(): bool
    {
        return $this->codigo === 'PREST';
    }

    public function esPractica(): bool
    {
        return $this->codigo === 'PRACT';
    }

    public function esAprendizaje(): bool
    {
        return $this->codigo === 'APREN';
    }

    public function tienePrestaciones(): bool
    {
        return $this->aplica_prestaciones;
    }

    public function tieneSeguridadSocial(): bool
    {
        return $this->aplica_seguridad;
    }

    public function esLaboral(): bool
    {
        return $this->tienePrestaciones() || $this->tieneSeguridadSocial();
    }

    public function esNoLaboral(): bool
    {
        return !$this->esLaboral();
    }

    public function requiereAuxilioTransporte(): bool
    {
        return $this->esLaboral() && !$this->esPrestacionServicios();
    }

    public function aplicaLey1429(): bool
    {
        return $this->esLaboral() && ($this->esTerminoIndefinido() || $this->esTerminoFijo());
    }

    public function tieneContratos(): bool
    {
        return $this->contratos()->exists();
    }

    public function tieneContratosActivos(): bool
    {
        return $this->contratosActivos()->exists();
    }

    public function puedeSerEliminado(): bool
    {
        return !$this->tieneContratos();
    }

    public function getReglasValidacion(): array
    {
        return [
            'codigo' => [
                'required',
                'string',
                'max:20',
                'unique:tipo_contrato,codigo,' . $this->id,
            ],
            'nombre' => 'required|string|max:100|min:3',
            'aplica_prestaciones' => 'boolean',
            'aplica_seguridad' => 'boolean',
        ];
    }

    public function getMensajesValidacion(): array
    {
        return [
            'codigo.required' => 'El código es obligatorio.',
            'codigo.unique' => 'El código ya está en uso.',
            'codigo.max' => 'El código no puede tener más de 20 caracteres.',
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede tener más de 100 caracteres.',
            'nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
        ];
    }

    // Métodos de negocio
    public function getConfiguracionPrestaciones(): array
    {
        return [
            'aplica_prestaciones' => $this->aplica_prestaciones,
            'aplica_seguridad' => $this->aplica_seguridad,
            'es_laboral' => $this->esLaboral(),
            'requiere_auxilio_transporte' => $this->requiereAuxilioTransporte(),
            'aplica_ley_1429' => $this->aplicaLey1429(),
            'prestaciones_sociales' => $this->getPrestacionesSociales(),
            'seguridad_social' => $this->getSeguridadSocial(),
        ];
    }

    public function getPrestacionesSociales(): array
    {
        if (!$this->aplica_prestaciones) {
            return [];
        }

        $prestaciones = [
            'cesantias' => true,
            'intereses_cesantias' => true,
            'prima_servicios' => true,
            'vacaciones' => true,
        ];

        // Las prestaciones de servicios no tienen liquidación de prestaciones
        if ($this->esPrestacionServicios()) {
            return [];
        }

        // Contratos de práctica pueden tener reglas diferentes
        if ($this->esPractica()) {
            return [
                'vacaciones' => true,
                'cesantias' => false,
                'intereses_cesantias' => false,
                'prima_servicios' => false,
            ];
        }

        return $prestaciones;
    }

    public function getSeguridadSocial(): array
    {
        if (!$this->aplica_seguridad) {
            return [];
        }

        return [
            'salud' => true,
            'pension' => true,
            'arl' => true,
            'cajas_compensacion' => $this->aplica_prestaciones,
            'icbf' => $this->aplica_prestaciones,
            'sena' => $this->aplica_prestaciones,
        ];
    }

    public function getResumen(): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'nombre_con_codigo' => $this->nombre_con_codigo,
            'tipo' => $this->tipo,
            'descripcion_completa' => $this->descripcion_completa,
            'total_contratos' => $this->total_contratos,
            'total_contratos_activos' => $this->total_contratos_activos,
            'porcentaje_uso' => $this->porcentaje_uso,
            'es_laboral' => $this->esLaboral(),
            'tiene_contratos' => $this->tieneContratos(),
            'configuracion_prestaciones' => $this->getConfiguracionPrestaciones(),
        ];
    }

    public function getAnalisisUso(): array
    {
        $contratos = $this->contratos()->with(['empleado', 'empresa'])->get();

        return [
            'total_contratos' => $contratos->count(),
            'contratos_activos' => $contratos->where('estado', 'ACTIVO')->count(),
            'por_empresa' => $contratos->groupBy('empresa_id')
                ->map(function ($group) {
                    return [
                        'empresa' => $group->first()->empresa->razon_social,
                        'cantidad' => $group->count(),
                        'activos' => $group->where('estado', 'ACTIVO')->count(),
                    ];
                })
                ->values(),
            'promedio_salario' => $contratos->where('estado', 'ACTIVO')->avg('salario_base'),
            'salario_minimo' => $contratos->where('estado', 'ACTIVO')->min('salario_base'),
            'salario_maximo' => $contratos->where('estado', 'ACTIVO')->max('salario_base'),
        ];
    }

    // Métodos estáticos
    public static function getLaborales(): \Illuminate\Database\Eloquent\Collection
    {
        return self::laborales()->orderBy('nombre')->get();
    }

    public static function getNoLaborales(): \Illuminate\Database\Eloquent\Collection
    {
        return self::noLaborales()->orderBy('nombre')->get();
    }

    public static function getOpcionesSelect(?bool $soloLaborales = null): array
    {
        $query = self::query();

        if ($soloLaborales === true) {
            $query->laborales();
        } elseif ($soloLaborales === false) {
            $query->noLaborales();
        }

        return $query->orderBy('nombre')
            ->pluck('descripcion_completa', 'id')
            ->toArray();
    }

    public static function getEstadisticas(): array
    {
        $total = self::count();

        return [
            'total' => $total,
            'laborales' => self::laborales()->count(),
            'no_laborales' => self::noLaborales()->count(),
            'con_prestaciones' => self::conPrestaciones()->count(),
            'sin_prestaciones' => self::sinPrestaciones()->count(),
            'con_seguridad' => self::conSeguridad()->count(),
            'sin_seguridad' => self::sinSeguridad()->count(),
            'con_contratos' => self::conContratos()->count(),
            'porcentaje_con_contratos' => $total > 0 ? (self::conContratos()->count() / $total) * 100 : 0,
            'distribucion' => self::selectRaw('nombre, COUNT(*) as contratos_count')
                ->withCount('contratos')
                ->orderBy('contratos_count', 'desc')
                ->get(),
        ];
    }

    public static function crearTiposPorDefecto(): void
    {
        $tipos = [
            [
                'codigo' => 'INDEF',
                'nombre' => 'Contrato a término indefinido',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
            ],
            [
                'codigo' => 'FIJO',
                'nombre' => 'Contrato a término fijo',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
            ],
            [
                'codigo' => 'PREST',
                'nombre' => 'Prestación de servicios',
                'aplica_prestaciones' => false,
                'aplica_seguridad' => false,
            ],
            [
                'codigo' => 'PRACT',
                'nombre' => 'Contrato de práctica',
                'aplica_prestaciones' => false,
                'aplica_seguridad' => true,
            ],
            [
                'codigo' => 'APREN',
                'nombre' => 'Contrato de aprendizaje',
                'aplica_prestaciones' => false,
                'aplica_seguridad' => true,
            ],
            [
                'codigo' => 'OBRA',
                'nombre' => 'Contrato de obra',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
            ],
        ];

        foreach ($tipos as $tipo) {
            self::firstOrCreate(
                ['codigo' => $tipo['codigo']],
                $tipo
            );
        }
    }
}

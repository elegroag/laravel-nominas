<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class Cargo extends Model
{
    use HasFactory;

    protected $table = 'cargo';

    protected $fillable = [
        'empresa_id',
        'codigo',
        'nombre',
        'nivel',
        'activo',
    ];

    protected $casts = [
        'nivel' => 'integer',
        'activo' => 'boolean',
    ];

    // Relationships
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    public function contratosActivos()
    {
        return $this->hasMany(Contrato::class)->where('estado', 'ACTIVO');
    }

    // Scopes
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('activo', false);
    }

    public function scopePorEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopePorNivel(Builder $query, int $nivel): Builder
    {
        return $query->where('nivel', $nivel);
    }

    public function scopePorNivelMayorIgual(Builder $query, int $nivel): Builder
    {
        return $query->where('nivel', '>=', $nivel);
    }

    public function scopePorNivelMenorIgual(Builder $query, int $nivel): Builder
    {
        return $query->where('nivel', '<=', $nivel);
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

    public function scopeOrdenadosPorNivel(Builder $query, string $direccion = 'asc'): Builder
    {
        return $query->orderBy('nivel', $direccion)->orderBy('nombre');
    }

    // Accessors
    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getNombreConNivelAttribute(): string
    {
        return "{$this->nombre} (Nivel {$this->nivel})";
    }

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre} (Nivel {$this->nivel})";
    }

    public function getNivelNombreAttribute(): string
    {
        $nombres = [
            1 => 'Operativo',
            2 => 'Táctico',
            3 => 'Estratégico',
            4 => 'Directivo',
            5 => 'Ejecutivo',
        ];

        return $nombres[$this->nivel] ?? "Nivel {$this->nivel}";
    }

    public function getTotalEmpleadosAttribute(): int
    {
        return $this->contratosActivos()->count();
    }

    public function getSalarioPromedioAttribute(): float
    {
        return $this->contratosActivos()->avg('salario_base') ?? 0;
    }

    public function getSalarioMaximoAttribute(): float
    {
        return $this->contratosActivos()->max('salario_base') ?? 0;
    }

    public function getSalarioMinimoAttribute(): float
    {
        return $this->contratosActivos()->min('salario_base') ?? 0;
    }

    // Methods
    public function esNivel(int $nivel): bool
    {
        return $this->nivel === $nivel;
    }

    public function esNivelSuperiorA(int $nivel): bool
    {
        return $this->nivel > $nivel;
    }

    public function esNivelInferiorA(int $nivel): bool
    {
        return $this->nivel < $nivel;
    }

    public function esNivelOperativo(): bool
    {
        return $this->nivel <= 2;
    }

    public function esNivelTactico(): bool
    {
        return $this->nivel >= 3 && $this->nivel <= 4;
    }

    public function esNivelEstrategico(): bool
    {
        return $this->nivel >= 5;
    }

    public function tieneContratos(): bool
    {
        return $this->contratos()->exists();
    }

    public function tieneContratosActivos(): bool
    {
        return $this->contratosActivos()->exists();
    }

    public function activar(): void
    {
        $this->activo = true;
        $this->save();
    }

    public function desactivar(): void
    {
        // No se puede desactivar si tiene contratos activos
        if ($this->tieneContratosActivos()) {
            throw new \Exception('No se puede desactivar un cargo con contratos activos.');
        }

        $this->activo = false;
        $this->save();
    }

    public function puedeSerEliminado(): bool
    {
        return !$this->tieneContratos();
    }

    public function cambiarNivel(int $nuevoNivel): bool
    {
        if ($nuevoNivel < 1 || $nuevoNivel > 10) {
            throw new \Exception('El nivel debe estar entre 1 y 10.');
        }

        $this->nivel = $nuevoNivel;
        return $this->save();
    }

    public function getReglasValidacion(?int $empresaId = null): array
    {
        return [
            'empresa_id' => 'required|exists:empresa,id',
            'codigo' => [
                'required',
                'string',
                'max:30',
                Rule::unique('cargo')->where(function ($query) use ($empresaId) {
                    return $query->where('empresa_id', $empresaId);
                })->ignore($this->id),
            ],
            'nombre' => 'required|string|max:150|min:3',
            'nivel' => 'required|integer|min:1|max:10',
            'activo' => 'boolean',
        ];
    }

    public function getMensajesValidacion(): array
    {
        return [
            'empresa_id.required' => 'La empresa es obligatoria.',
            'empresa_id.exists' => 'La empresa seleccionada no existe.',
            'codigo.required' => 'El código es obligatorio.',
            'codigo.unique' => 'El código ya está en uso para esta empresa.',
            'codigo.max' => 'El código no puede tener más de 30 caracteres.',
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede tener más de 150 caracteres.',
            'nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
            'nivel.required' => 'El nivel es obligatorio.',
            'nivel.integer' => 'El nivel debe ser un número entero.',
            'nivel.min' => 'El nivel mínimo es 1.',
            'nivel.max' => 'El nivel máximo es 10.',
        ];
    }

    // Métodos de negocio
    public function getResumen(): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'nivel' => $this->nivel,
            'nivel_nombre' => $this->nivel_nombre,
            'nombre_completo' => $this->nombre_completo,
            'total_empleados' => $this->total_empleados,
            'salario_promedio' => $this->salario_promedio,
            'salario_minimo' => $this->salario_minimo,
            'salario_maximo' => $this->salario_maximo,
            'tiene_contratos' => $this->tieneContratos(),
            'activo' => $this->activo,
        ];
    }

    public function getJerarquia(): array
    {
        return [
            'nivel_actual' => $this->nivel,
            'nivel_nombre' => $this->nivel_nombre,
            'es_operativo' => $this->esNivelOperativo(),
            'es_tactico' => $this->esNivelTactico(),
            'es_estrategico' => $this->esNivelEstrategico(),
            'cargos_superiores' => $this->getCargosSuperiores(),
            'cargos_inferiores' => $this->getCargosInferiores(),
        ];
    }

    public function getCargosSuperiores(): \Illuminate\Database\Eloquent\Collection
    {
        return self::porEmpresa($this->empresa_id)
            ->activos()
            ->porNivelMayorIgual($this->nivel + 1)
            ->where('id', '!=', $this->id)
            ->ordenadosPorNivel('desc')
            ->get();
    }

    public function getCargosInferiores(): \Illuminate\Database\Eloquent\Collection
    {
        return self::porEmpresa($this->empresa_id)
            ->activos()
            ->porNivelMenorIgual($this->nivel - 1)
            ->where('id', '!=', $this->id)
            ->ordenadosPorNivel('asc')
            ->get();
    }

    public function getAnalisisSalarial(): array
    {
        $contratos = $this->contratosActivos;

        if ($contratos->isEmpty()) {
            return [
                'total_empleados' => 0,
                'salario_promedio' => 0,
                'salario_minimo' => 0,
                'salario_maximo' => 0,
                'rango_salarial' => 0,
                'distribucion_por_nivel' => [],
            ];
        }

        $salarios = $contratos->pluck('salario_base');

        return [
            'total_empleados' => $salarios->count(),
            'salario_promedio' => $salarios->avg(),
            'salario_minimo' => $salarios->min(),
            'salario_maximo' => $salarios->max(),
            'rango_salarial' => $salarios->max() - $salarios->min(),
            'mediana_salarial' => $this->calcularMediana($salarios),
            'desviacion_estandar' => $this->calcularDesviacionEstandar($salarios),
        ];
    }

    private function calcularMediana(\Illuminate\Support\Collection $valores): float
    {
        $ordenados = $valores->sort()->values();
        $count = $ordenados->count();

        if ($count % 2 == 0) {
            return ($ordenados[$count / 2 - 1] + $ordenados[$count / 2]) / 2;
        } else {
            return $ordenados[$count / 2];
        }
    }

    private function calcularDesviacionEstandar(\Illuminate\Support\Collection $valores): float
    {
        $media = $valores->avg();
        $varianza = $valores->map(function ($valor) use ($media) {
            return pow($valor - $media, 2);
        })->avg();

        return sqrt($varianza);
    }

    // Métodos estáticos
    public static function getPorEmpresa(int $empresaId): \Illuminate\Database\Eloquent\Collection
    {
        return self::porEmpresa($empresaId)
            ->activos()
            ->ordenadosPorNivel()
            ->get();
    }

    public static function getPorNivel(int $empresaId, int $nivel): \Illuminate\Database\Eloquent\Collection
    {
        return self::porEmpresa($empresaId)
            ->activos()
            ->porNivel($nivel)
            ->orderBy('nombre')
            ->get();
    }

    public static function getOpcionesSelect(int $empresaId): array
    {
        return self::porEmpresa($empresaId)
            ->activos()
            ->ordenadosPorNivel()
            ->pluck('nombre_completo', 'id')
            ->toArray();
    }

    public static function getEstadisticasPorEmpresa(int $empresaId): array
    {
        $cargos = self::porEmpresa($empresaId);

        return [
            'total' => $cargos->count(),
            'activos' => $cargos->activos()->count(),
            'inactivos' => $cargos->inactivos()->count(),
            'por_nivel' => $cargos->activos()
                ->selectRaw('nivel, COUNT(*) as count')
                ->groupBy('nivel')
                ->orderBy('nivel')
                ->get(),
            'con_contratos' => $cargos->conContratosActivos()->count(),
            'promedio_empleados_por_cargo' => $cargos->activos()
                ->withCount('contratosActivos')
                ->get()
                ->avg('contratos_activos_count'),
        ];
    }
}

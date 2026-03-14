<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;

class CentroCosto extends Model
{
    use HasFactory;

    protected $table = 'centro_costo';

    protected $fillable = [
        'empresa_id',
        'codigo',
        'nombre',
        'padre_id',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    // Relationships
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function padre()
    {
        return $this->belongsTo(CentroCosto::class, 'padre_id');
    }

    public function hijos()
    {
        return $this->hasMany(CentroCosto::class, 'padre_id');
    }

    public function todosHijos()
    {
        return $this->hijos()->with('todosHijos');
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

    public function scopeRaices(Builder $query): Builder
    {
        return $query->whereNull('padre_id');
    }

    public function scopePorEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopeConContratos(Builder $query): Builder
    {
        return $query->whereHas('contratos');
    }

    public function scopeConContratosActivos(Builder $query): Builder
    {
        return $query->whereHas('contratosActivos');
    }

    public function scopeDePadre(Builder $query, int $padreId): Builder
    {
        return $query->where('padre_id', $padreId);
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
    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getRutaCompletaAttribute(): string
    {
        $ruta = collect([$this->nombre]);
        $padre = $this->padre;

        while ($padre) {
            $ruta->prepend($padre->nombre);
            $padre = $padre->padre;
        }

        return $ruta->implode(' > ');
    }

    public function getRutaCompletaConCodigoAttribute(): string
    {
        $ruta = collect(["{$this->codigo} - {$this->nombre}"]);
        $padre = $this->padre;

        while ($padre) {
            $ruta->prepend("{$padre->codigo} - {$padre->nombre}");
            $padre = $padre->padre;
        }

        return $ruta->implode(' > ');
    }

    public function getNivelAttribute(): int
    {
        $nivel = 0;
        $padre = $this->padre;

        while ($padre) {
            $nivel++;
            $padre = $padre->padre;
        }

        return $nivel;
    }

    public function getTotalEmpleadosAttribute(): int
    {
        return $this->contratosActivos()->count();
    }

    public function getTotalHijosDirectosAttribute(): int
    {
        return $this->hijos()->count();
    }

    public function getTotalHijosRecursivoAttribute(): int
    {
        return $this->getDescendants()->count();
    }

    // Methods
    public function esRaiz(): bool
    {
        return is_null($this->padre_id);
    }

    public function tieneHijos(): bool
    {
        return $this->hijos()->exists();
    }

    public function tieneContratos(): bool
    {
        return $this->contratos()->exists();
    }

    public function tieneContratosActivos(): bool
    {
        return $this->contratosActivos()->exists();
    }

    public function getArbolHijos(): Collection
    {
        return $this->hijos()->with('hijos')->get();
    }

    public function getDescendants(): Collection
    {
        $descendants = collect();

        $this->hijos->each(function ($hijo) use ($descendants) {
            $descendants->push($hijo);
            $descendants->push(...$hijo->getDescendants());
        });

        return $descendants;
    }

    public function getAncestors(): Collection
    {
        $ancestors = collect();
        $padre = $this->padre;

        while ($padre) {
            $ancestors->push($padre);
            $padre = $padre->padre;
        }

        return $ancestors;
    }

    public function getArbolCompleto(): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'nombre_con_codigo' => $this->nombre_con_codigo,
            'nivel' => $this->nivel,
            'activo' => $this->activo,
            'total_empleados' => $this->total_empleados,
            'tiene_hijos' => $this->tieneHijos(),
            'hijos' => $this->hijos()->with('hijos')->get()->map->getArbolCompleto(),
        ];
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
            throw new \Exception('No se puede desactivar un centro de costo con contratos activos.');
        }

        $this->activo = false;
        $this->save();
    }

    // Validaciones de estructura jerárquica
    public function validarJerarquia(?int $padreId = null): bool
    {
        // Si se está asignando un padre, validar que no sea descendiente
        if ($padreId) {
            $descendants = $this->getDescendants();
            if ($descendants->contains('id', $padreId)) {
                return false; // No se puede asignar un descendiente como padre
            }
        }

        // Validar que el padre pertenezca a la misma empresa
        if ($padreId) {
            $padre = self::find($padreId);
            if (!$padre || $padre->empresa_id !== $this->empresa_id) {
                return false;
            }
        }

        return true;
    }

    public function puedeSerEliminado(): bool
    {
        return !$this->tieneHijos() && !$this->tieneContratos();
    }

    public function moverHaciaPadre(?int $nuevoPadreId): bool
    {
        if (!$this->validarJerarquia($nuevoPadreId)) {
            throw new \Exception('La operación de movimiento no es válida.');
        }

        $this->padre_id = $nuevoPadreId;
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
                Rule::unique('centro_costo')->where(function ($query) use ($empresaId) {
                    return $query->where('empresa_id', $empresaId);
                })->ignore($this->id),
            ],
            'nombre' => 'required|string|max:150|min:3',
            'padre_id' => [
                'nullable',
                'exists:centro_costo,id',
                function ($attribute, $value, $fail) use ($empresaId) {
                    if ($value) {
                        $padre = self::find($value);
                        if (!$padre || $padre->empresa_id !== $empresaId) {
                            $fail('El centro de costo padre debe pertenecer a la misma empresa.');
                        }

                        // Validar que no sea descendiente
                        if (!$this->validarJerarquia($value)) {
                            $fail('No se puede asignar un centro de costo descendiente como padre.');
                        }
                    }
                },
            ],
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
            'padre_id.exists' => 'El centro de costo padre seleccionado no existe.',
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
            'ruta_completa' => $this->ruta_completa,
            'total_empleados' => $this->total_empleados,
            'total_hijos_directos' => $this->total_hijos_directos,
            'total_hijos_recursivo' => $this->total_hijos_recursivo,
            'tiene_contratos' => $this->tieneContratos(),
            'es_raiz' => $this->esRaiz(),
            'activo' => $this->activo,
        ];
    }

    public function getArbolParaSelect(): array
    {
        $arbol = [];

        if ($this->esRaiz()) {
            $arbol[$this->id] = $this->nombre_con_codigo;
        } else {
            $prefijo = str_repeat('├── ', $this->nivel);
            $arbol[$this->id] = $prefijo . $this->nombre_con_codigo;
        }

        $this->hijos->each(function ($hijo) use (&$arbol) {
            $arbol = array_merge($arbol, $hijo->getArbolParaSelect());
        });

        return $arbol;
    }

    // Métodos estáticos
    public static function getArbolPorEmpresa(int $empresaId): Collection
    {
        return self::porEmpresa($empresaId)
            ->raices()
            ->with('todosHijos')
            ->get();
    }

    public static function getOpcionesPadre(int $empresaId, ?int $excludeId = null): array
    {
        $query = self::porEmpresa($empresaId)->activos();

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $centros = $query->get();
        $opciones = [];

        foreach ($centros as $centro) {
            $opciones = array_merge($opciones, $centro->getArbolParaSelect());
        }

        return $opciones;
    }
}

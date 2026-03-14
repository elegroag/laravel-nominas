<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;

class Empresa extends Model
{
    use HasFactory;

    protected $table = 'empresa';

    protected $fillable = [
        'nit',
        'razon_social',
        'codigo_pais',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'created_at' => 'datetime',
    ];

    protected $hidden = [
        'created_at',
    ];

    // Relationships
    public function centrosCosto()
    {
        return $this->hasMany(CentroCosto::class);
    }

    public function cargos()
    {
        return $this->hasMany(Cargo::class);
    }

    public function periodosNomina()
    {
        return $this->hasMany(PeriodoNomina::class);
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    public function liquidaciones()
    {
        return $this->hasMany(Liquidacion::class);
    }

    public function liquidacionesSS()
    {
        return $this->hasMany(LiquidacionSS::class);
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

    public function scopePorPais(Builder $query, string $pais): Builder
    {
        return $query->where('codigo_pais', $pais);
    }

    public function scopeConContratosActivos(Builder $query): Builder
    {
        return $query->whereHas('contratos', function (Builder $q) {
            $q->where('estado', 'ACTIVO');
        });
    }

    public function scopeConPeriodosAbiertos(Builder $query): Builder
    {
        return $query->whereHas('periodosNomina', function (Builder $q) {
            $q->where('estado', 'ABIERTO');
        });
    }

    // Accessors
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->razon_social} ({$this->nit})";
    }

    public function getNitFormateadoAttribute(): string
    {
        return $this->formatearNit($this->nit);
    }

    public function getPaisNombreAttribute(): string
    {
        $paises = [
            'CO' => 'Colombia',
            'US' => 'Estados Unidos',
            'MX' => 'México',
            'ES' => 'España',
            'PE' => 'Perú',
            'AR' => 'Argentina',
            'CL' => 'Chile',
            'EC' => 'Ecuador',
        ];

        return $paises[$this->codigo_pais] ?? $this->codigo_pais;
    }

    // Methods
    public function activar(): void
    {
        $this->activo = true;
        $this->save();
    }

    public function desactivar(): void
    {
        $this->activo = false;
        $this->save();
    }

    public function esActiva(): bool
    {
        return $this->activo;
    }

    public function tieneContratosActivos(): bool
    {
        return $this->contratos()->where('estado', 'ACTIVO')->exists();
    }

    public function tienePeriodosAbiertos(): bool
    {
        return $this->periodosNomina()->where('estado', 'ABIERTO')->exists();
    }

    public function getTotalEmpleadosAttribute(): int
    {
        return $this->contratos()->where('estado', 'ACTIVO')->count();
    }

    public function getTotalCentrosCostoAttribute(): int
    {
        return $this->centrosCosto()->where('activo', true)->count();
    }

    // Validaciones de datos fiscales
    public function validarNit(string $nit): bool
    {
        // Validación básica para NIT colombiano
        $nit = preg_replace('/[^0-9]/', '', $nit);

        if (strlen($nit) < 5 || strlen($nit) > 12) {
            return false;
        }

        // Algoritmo de validación de dígito de verificación
        if (strlen($nit) >= 9) {
            $nitSinDigito = substr($nit, 0, -1);
            $digitoVerificacion = substr($nit, -1);

            $suma = 0;
            $pesos = [41, 37, 33, 29, 25, 23, 19, 17, 13, 11, 7, 3];

            for ($i = 0; $i < strlen($nitSinDigito); $i++) {
                $suma += intval($nitSinDigito[$i]) * $pesos[$i];
            }

            $resto = $suma % 11;
            $digitoCalculado = $resto > 1 ? 11 - $resto : $resto;

            return $digitoCalculado == $digitoVerificacion;
        }

        return true;
    }

    public function formatearNit(string $nit): string
    {
        $nit = preg_replace('/[^0-9]/', '', $nit);

        if (strlen($nit) <= 9) {
            return substr($nit, 0, -1) . '-' . substr($nit, -1);
        }

        return $nit;
    }

    public function getReglasValidacion(): array
    {
        return [
            'nit' => [
                'required',
                'string',
                'max:20',
                Rule::unique('empresa')->ignore($this->id),
                function ($attribute, $value, $fail) {
                    if (!$this->validarNit($value)) {
                        $fail('El NIT no es válido.');
                    }
                },
            ],
            'razon_social' => 'required|string|max:200|min:3',
            'codigo_pais' => 'required|string|size:2',
            'activo' => 'boolean',
        ];
    }

    public function getMensajesValidacion(): array
    {
        return [
            'nit.required' => 'El NIT es obligatorio.',
            'nit.unique' => 'El NIT ya está registrado.',
            'nit.max' => 'El NIT no puede tener más de 20 caracteres.',
            'razon_social.required' => 'La razón social es obligatoria.',
            'razon_social.max' => 'La razón social no puede tener más de 200 caracteres.',
            'razon_social.min' => 'La razón social debe tener al menos 3 caracteres.',
            'codigo_pais.required' => 'El código del país es obligatorio.',
            'codigo_pais.size' => 'El código del país debe tener exactamente 2 caracteres.',
        ];
    }

    // Métodos de negocio
    public function puedeSerEliminada(): bool
    {
        return !$this->tieneContratosActivos() && !$this->tienePeriodosAbiertos();
    }

    public function getResumenFinanciero(): array
    {
        return [
            'total_empleados' => $this->total_empleados,
            'total_centros_costo' => $this->total_centros_costo,
            'periodos_activos' => $this->periodosNomina()->where('estado', 'ABIERTO')->count(),
            'ultima_liquidacion' => $this->liquidaciones()->latest()->first()?->created_at,
        ];
    }
}

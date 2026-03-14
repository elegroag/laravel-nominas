<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use App\Models\TablaParametro;

class ParametroValidator
{
    /**
     * Valida las fechas de vigencia de un parámetro.
     */
    public function validateVigencia(TablaParametro $parametro): void
    {
        $this->validateFechas($parametro);
        $this->validateRangos($parametro);
    }

    /**
     * Valida que no existan solapamientos de vigencia.
     */
    public function validateUniqueness(TablaParametro $parametro): void
    {
        $conflicto = TablaParametro::where('clave', $parametro->clave)
            ->where(function ($query) use ($parametro) {
                $query->where('vigencia_ini', '<=', $parametro->vigencia_fin ?? $parametro->vigencia_ini)
                    ->where(function ($q) {
                        $q->whereNull('vigencia_fin')
                            ->orWhere('vigencia_fin', '>=', 'vigencia_ini');
                    });
            })
            ->when($parametro->exists, function ($query) use ($parametro) {
                $query->where('id', '!=', $parametro->id);
            })
            ->exists();

        if ($conflicto) {
            throw ValidationException::withMessages([
                'clave' => 'Ya existe un parámetro con la misma clave y vigencia solapada.',
            ]);
        }
    }

    /**
     * Valida la relación entre fechas de inicio y fin.
     */
    private function validateFechas(TablaParametro $parametro): void
    {
        if ($parametro->vigencia_fin && $parametro->vigencia_ini >= $parametro->vigencia_fin) {
            throw ValidationException::withMessages([
                'vigencia_fin' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
            ]);
        }
    }

    /**
     * Valida los rangos permitidos para las fechas.
     */
    private function validateRangos(TablaParametro $parametro): void
    {
        $limiteInferior = now()->subYears(5)->toDateString();
        $limiteSuperior = now()->addYears(10)->toDateString();

        if ($parametro->vigencia_ini < $limiteInferior) {
            throw ValidationException::withMessages([
                'vigencia_ini' => 'La fecha de inicio no puede ser anterior a 5 años.',
            ]);
        }

        if ($parametro->vigencia_fin && $parametro->vigencia_fin > $limiteSuperior) {
            throw ValidationException::withMessages([
                'vigencia_fin' => 'La fecha de fin no puede ser superior a 10 años.',
            ]);
        }
    }
}

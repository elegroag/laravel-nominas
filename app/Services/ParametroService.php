<?php

namespace App\Services;

use App\Models\TablaParametro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ParametroService
{
    /**
     * Obtiene parámetros vigentes por clave.
     */
    public function getValorVigente(string $clave, ?string $fecha = null): ?float
    {
        return TablaParametro::vigentesPorClave($clave, $fecha)->value('valor');
    }

    /**
     * Obtiene el parámetro vigente completo por clave.
     */
    public function getParametroVigente(string $clave, ?string $fecha = null): ?TablaParametro
    {
        return TablaParametro::vigentesPorClave($clave, $fecha)->first();
    }

    /**
     * Obtiene todos los parámetros vigentes.
     */
    public function getParametrosVigentes(?string $fecha = null): Collection
    {
        return TablaParametro::vigentes($fecha)->get();
    }

    /**
     * Busca parámetros por término.
     */
    public function buscarParametros(string $termino): Collection
    {
        return TablaParametro::busqueda($termino)->get();
    }

    /**
     * Obtiene parámetros por rango de fechas.
     */
    public function getParametrosEntreFechas(string $fechaInicio, string $fechaFin): Collection
    {
        return TablaParametro::entreFechas($fechaInicio, $fechaFin)->get();
    }

    /**
     * Obtiene estadísticas de parámetros.
     */
    public function getEstadisticas(): array
    {
        $total = TablaParametro::count();
        $vigentes = TablaParametro::vigentes()->count();
        $futuros = TablaParametro::conVigenciaFutura()->count();
        $vencidos = TablaParametro::conVigenciaVencida()->count();
        $indefinidos = TablaParametro::sinVigenciaFin()->count();

        return [
            'total' => $total,
            'vigentes' => $vigentes,
            'futuros' => $futuros,
            'vencidos' => $vencidos,
            'indefinidos' => $indefinidos,
            'porcentaje_vigentes' => $total > 0 ? round(($vigentes / $total) * 100, 2) : 0,
        ];
    }

    /**
     * Obtiene parámetros que están por vencer en los próximos días.
     */
    public function getParametrosPorVencer(int $dias = 30): Collection
    {
        $fechaLimite = now()->addDays($dias)->toDateString();
        
        return TablaParametro::whereNotNull('vigencia_fin')
            ->where('vigencia_fin', '>', now()->toDateString())
            ->where('vigencia_fin', '<=', $fechaLimite)
            ->orderBy('vigencia_fin')
            ->get();
    }

    /**
     * Obtiene historial de un parámetro por clave.
     */
    public function getHistorialParametro(string $clave): Collection
    {
        return TablaParametro::porClave($clave)
            ->orderBy('vigencia_ini', 'desc')
            ->get();
    }

    /**
     * Verifica si una clave de parámetro existe.
     */
    public function existeClave(string $clave): bool
    {
        return in_array($clave, TablaParametro::getClavesDisponibles());
    }

    /**
     * Obtiene las reglas de validación para una clave.
     */
    public function getReglasClave(string $clave): string
    {
        return TablaParametro::getReglasValidacionPorClave($clave);
    }
}

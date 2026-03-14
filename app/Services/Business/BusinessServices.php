<?php

namespace App\Services\Business;

use App\Models\Concepto;
use App\Models\ConceptoEmpresa;
use App\Models\Novedad;
use App\Models\TipoNovedad;
use App\Models\PeriodoNomina;
use App\Models\Contrato;
use Carbon\Carbon;
use Exception;

class ConceptoBusinessService
{
    /**
     * Validar que un concepto pueda ser eliminado
     */
    public function puedeEliminarConcepto(Concepto $concepto): array
    {
        $errores = [];

        // Verificar si tiene configuraciones por empresa
        $configuraciones = ConceptoEmpresa::where('concepto_id', $concepto->id)->count();
        if ($configuraciones > 0) {
            $errores[] = "El concepto tiene {$configuraciones} configuraciones por empresa asociadas.";
        }

        // Verificar si tiene tipos de novedad asociados
        $tiposNovedad = TipoNovedad::where('concepto_id', $concepto->id)->count();
        if ($tiposNovedad > 0) {
            $errores[] = "El concepto tiene {$tiposNovedad} tipos de novedad asociados.";
        }

        // Verificar si tiene novedades registradas
        $novedades = Novedad::whereHas('tipo_novedad', function($query) use ($concepto) {
            $query->where('concepto_id', $concepto->id);
        })->count();

        if ($novedades > 0) {
            $errores[] = "El concepto tiene {$novedades} novedades registradas.";
        }

        return [
            'puede_eliminar' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Validar reglas de negocio para crear/actualizar concepto
     */
    public function validarReglasConcepto(array $data): array
    {
        $errores = [];

        // Validar que las deducciones no afecten IBC
        if (isset($data['naturaleza']) && $data['naturaleza'] === 'DEDUCCION') {
            if (isset($data['afecta_ibc']) && $data['afecta_ibc']) {
                $errores[] = 'Los conceptos de deducción no pueden afectar el IBC.';
            }
        }

        // Validar orden de cálculo por naturaleza
        if (isset($data['naturaleza'], $data['orden_calculo'])) {
            if ($data['naturaleza'] === 'DEVENGADO' && $data['orden_calculo'] > 500) {
                $errores[] = 'Los conceptos devengados deben tener orden de cálculo menor a 500.';
            }
            if ($data['naturaleza'] === 'DEDUCCION' && $data['orden_calculo'] < 500) {
                $errores[] = 'Los conceptos de deducción deben tener orden de cálculo mayor a 500.';
            }
        }

        // Validar que los conceptos salariales tengan fórmula
        if (isset($data['tipo']) && $data['tipo'] === 'SALARIAL') {
            if (!isset($data['formula']) || empty($data['formula'])) {
                $errores[] = 'Los conceptos salariales deben tener una fórmula de cálculo.';
            }
        }

        // Validar exclusividad entre fórmula y valor fijo
        $tieneFormula = isset($data['formula']) && !empty($data['formula']);
        $tieneValorFijo = isset($data['valor_fijo']) && !empty($data['valor_fijo']);

        if ($tieneFormula && $tieneValorFijo) {
            $errores[] = 'No puede especificar fórmula y valor fijo simultáneamente.';
        }

        return $errores;
    }

    /**
     * Calcular valor de un concepto para un contrato específico
     */
    public function calcularValorConcepto(Concepto $concepto, Contrato $contrato, array $variables = []): float
    {
        if (!$concepto->formula) {
            return 0;
        }

        // Preparar variables para la fórmula
        $variablesCalculo = array_merge([
            'SALARIO_BASE' => $contrato->salario,
            'IBC' => $this->calcularIBC($contrato),
            'SALARIO_MINIMO' => $this->getSalarioMinimo(),
            'SMMLV' => $this->getSalarioMinimo(),
            'UVT' => $this->getUVT(),
            'DIAS_TRABAJADOS' => 30,
            'DIAS_MES' => 30,
            'HORAS_MES' => 240,
        ], $variables);

        // Reemplazar variables en la fórmula
        $formula = $concepto->formula;
        foreach ($variablesCalculo as $variable => $valor) {
            $formula = str_replace($variable, $valor, $formula);
        }

        try {
            // Evaluar la fórmula de forma segura
            $resultado = $this->evaluarFormulaSegura($formula);
            
            // Asegurar que el resultado no sea negativo para devengados
            if ($concepto->naturaleza === 'DEVENGADO' && $resultado < 0) {
                $resultado = 0;
            }

            return round($resultado, 2);
        } catch (Exception $e) {
            throw new Exception("Error al calcular la fórmula: {$e->getMessage()}");
        }
    }

    private function calcularIBC(Contrato $contrato): float
    {
        // Lógica para calcular el IBC (Ingreso Base de Cotización)
        // Simplificado - debería considerar todos los devengados que afectan IBC
        return $contrato->salario * 0.4; // Ejemplo: 40% del salario
    }

    private function getSalarioMinimo(): float
    {
        // Obtener salario mínimo actual
        return 1300000; // Valor ejemplo - debería venir de configuración
    }

    private function getUVT(): float
    {
        // Obtener valor UVT actual
        return 47065; // Valor ejemplo - debería venir de configuración
    }

    private function evaluarFormulaSegura(string $formula): float
    {
        // Validar que la fórmula solo contenga operaciones matemáticas seguras
        if (!preg_match('/^[0-9+\-*\/().\s]+$/', $formula)) {
            throw new Exception('Fórmula no segura');
        }

        // Evaluar la fórmula
        $resultado = eval("return {$formula};");
        
        if (!is_numeric($resultado)) {
            throw new Exception('La fórmula no produce un resultado numérico');
        }

        return (float) $resultado;
    }
}

class NovedadBusinessService
{
    /**
     * Validar que una novedad pueda ser aprobada
     */
    public function puedeAprobarNovedad(Novedad $novedad): array
    {
        $errores = [];

        // Verificar estado
        if ($novedad->estado !== 'PENDIENTE') {
            $errores[] = 'Solo las novedades en estado PENDIENTE pueden ser aprobadas.';
        }

        // Validar que tenga todos los datos requeridos
        if (!$novedad->valor || $novedad->valor <= 0) {
            $errores[] = 'La novedad debe tener un valor válido para ser aprobada.';
        }

        // Validar que tenga soporte si es requerido
        if ($novedad->tipo_novedad->requiere_soporte) {
            // Aquí debería validar que tenga archivo de soporte
            // Por ahora asumimos que si está creada tiene soporte
        }

        // Validar reglas específicas por tipo de novedad
        $errores = array_merge($errores, $this->validarPorTipoNovedad($novedad));

        return [
            'puede_aprobar' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Validar que una novedad pueda ser rechazada
     */
    public function puedeRechazarNovedad(Novedad $novedad): array
    {
        $errores = [];

        if ($novedad->estado !== 'PENDIENTE') {
            $errores[] = 'Solo las novedades en estado PENDIENTE pueden ser rechazadas.';
        }

        return [
            'puede_rechazar' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Validar reglas específicas por tipo de novedad
     */
    private function validarPorTipoNovedad(Novedad $novedad): array
    {
        $errores = [];
        $tipo = $novedad->tipo_novedad;

        switch ($tipo->categoria) {
            case 'HE':
                $errores = array_merge($errores, $this->validarHorasExtra($novedad));
                break;
            case 'VACACIONES':
                $errores = array_merge($errores, $this->validarVacaciones($novedad));
                break;
            case 'AUSENTISMO':
                $errores = array_merge($errores, $this->validarAusentismo($novedad));
                break;
        }

        return $errores;
    }

    /**
     * Validar reglas para horas extra
     */
    private function validarHorasExtra(Novedad $novedad): array
    {
        $errores = [];

        if (!$novedad->cantidad || $novedad->cantidad <= 0) {
            $errores[] = 'Las horas extra deben tener una cantidad válida.';
        }

        if ($novedad->cantidad > 12) {
            $errores[] = 'No se pueden registrar más de 12 horas extra por día.';
        }

        // Validar que no haya otras horas extra el mismo día
        $horasMismoDia = Novedad::where('contrato_id', $novedad->contrato_id)
            ->where('fecha_inicio', $novedad->fecha_inicio)
            ->where('tipo_novedad_id', $novedad->tipo_novedad_id)
            ->where('id', '!=', $novedad->id)
            ->count();

        if ($horasMismoDia > 0) {
            $errores[] = 'Ya existen horas extra registradas para este día.';
        }

        return $errores;
    }

    /**
     * Validar reglas para vacaciones
     */
    private function validarVacaciones(Novedad $novedad): array
    {
        $errores = [];

        // Validar días de vacaciones
        if ($novedad->fecha_inicio && $novedad->fecha_fin) {
            $dias = Carbon::parse($novedad->fecha_inicio)->diffInDays(Carbon::parse($novedad->fecha_fin)) + 1;
            
            if ($dias > 15) {
                $errores[] = 'Las vacaciones no pueden exceder 15 días corridos.';
            }

            // Validar que no tenga otras novedades en el mismo período
            $conflicto = Novedad::where('contrato_id', $novedad->contrato_id)
                ->where(function($query) use ($novedad) {
                    $query->whereBetween('fecha_inicio', [$novedad->fecha_inicio, $novedad->fecha_fin])
                          ->orWhereBetween('fecha_fin', [$novedad->fecha_inicio, $novedad->fecha_fin]);
                })
                ->where('id', '!=', $novedad->id)
                ->count();

            if ($conflicto > 0) {
                $errores[] = 'Ya existen otras novedades en el período de vacaciones.';
            }
        }

        return $errores;
    }

    /**
     * Validar reglas para ausentismo
     */
    private function validarAusentismo(Novedad $novedad): array
    {
        $errores = [];

        // Validar que el ausentismo no sea mayor a 30 días
        if ($novedad->fecha_inicio && $novedad->fecha_fin) {
            $dias = Carbon::parse($novedad->fecha_inicio)->diffInDays(Carbon::parse($novedad->fecha_fin)) + 1;
            
            if ($dias > 30) {
                $errores[] = 'El ausentismo no puede exceder 30 días.';
            }
        }

        return $errores;
    }

    /**
     * Calcular valor de una novedad
     */
    public function calcularValorNovedad(Novedad $novedad): float
    {
        $tipo = $novedad->tipo_novedad;

        switch ($tipo->categoria) {
            case 'HE':
                return $this->calcularValorHorasExtra($novedad);
            case 'VACACIONES':
            case 'AUSENTISMO':
                return $this->calcularValorPorDias($novedad);
            case 'BONIFICACION':
            case 'DESCUENTO':
                return $novedad->valor ?? 0;
            default:
                return 0;
        }
    }

    private function calcularValorHorasExtra(Novedad $novedad): float
    {
        $contrato = $novedad->contrato;
        $salario = $contrato->salario;
        
        // Valor hora = salario / 240 horas mensuales
        $valorHora = $salario / 240;
        
        // Factor para horas extra (ejemplo: 1.25 para dobles)
        $factor = 1.25;
        
        return round($valorHora * $novedad->cantidad * $factor, 2);
    }

    private function calcularValorPorDias(Novedad $novedad): float
    {
        $contrato = $novedad->contrato;
        $salario = $contrato->salario;
        
        // Valor día = salario / 30 días
        $valorDia = $salario / 30;
        
        $dias = 1;
        if ($novedad->fecha_inicio && $novedad->fecha_fin) {
            $dias = Carbon::parse($novedad->fecha_inicio)->diffInDays(Carbon::parse($novedad->fecha_fin)) + 1;
        }
        
        return round($valorDia * $dias, 2);
    }
}

class PeriodoNominaBusinessService
{
    /**
     * Validar que un período pueda ser cerrado
     */
    public function puedeCerrarPeriodo(PeriodoNomina $periodo): array
    {
        $errores = [];

        // Verificar estado
        if ($periodo->estado !== 'ABIERTO') {
            $errores[] = 'Solo los períodos en estado ABIERTO pueden ser cerrados.';
        }

        // Verificar que no haya novedades pendientes
        $pendientes = Novedad::where('periodo_nomina_id', $periodo->id)
            ->where('estado', 'PENDIENTE')
            ->count();

        if ($pendientes > 0) {
            $errores[] = "Hay {$pendientes} novedades pendientes en el período.";
        }

        // Validar que la fecha de cierre no sea futura
        if (Carbon::parse($periodo->fecha_fin) > Carbon::now()) {
            $errores[] = 'No se puede cerrar un período cuya fecha fin es futura.';
        }

        return [
            'puede_cerrar' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Validar que un período pueda ser reabierto
     */
    public function puedeReabrirPeriodo(PeriodoNomina $periodo): array
    {
        $errores = [];

        if ($periodo->estado !== 'CERRADO') {
            $errores[] = 'Solo los períodos en estado CERRADO pueden ser reabiertos.';
        }

        // Validar que no haya pasado mucho tiempo (ejemplo: máximo 3 meses)
        $mesesDesdeCierre = Carbon::parse($periodo->fecha_fin)->diffInMonths(Carbon::now());
        if ($mesesDesdeCierre > 3) {
            $errores[] = 'No se puede reabrir un período cerrado hace más de 3 meses.';
        }

        return [
            'puede_reabrir' => empty($errores),
            'errores' => $errores
        ];
    }
}

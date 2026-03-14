<?php

namespace App\Services\Business;

use App\Models\Liquidacion;
use App\Models\LiquidacionEmpleado;
use App\Models\LiquidacionDetalle;
use App\Models\Concepto;
use App\Models\Contrato;
use App\Models\Novedad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NominaCalculationService
{
    /**
     * Calcular liquidación completa
     */
    public function calcularLiquidacion(Liquidacion $liquidacion): array
    {
        try {
            DB::beginTransaction();

            $resultados = [
                'empleados_procesados' => 0,
                'conceptos_aplicados' => 0,
                'errores' => [],
                'totales' => [
                    'devengado' => 0,
                    'deduccion' => 0,
                    'neto' => 0
                ]
            ];

            // Obtener conceptos activos
            $conceptos = Concepto::where('activo', true)->get();
            
            // Obtener novedades del período
            $novedades = Novedad::where('periodo_id', $liquidacion->periodo_id)
                               ->where('estado', 'APROBADA')
                               ->get();

            foreach ($liquidacion->liquidacionesEmpleado as $liquidacionEmpleado) {
                try {
                    $resultadoEmpleado = $this->calcularEmpleado(
                        $liquidacionEmpleado, 
                        $conceptos, 
                        $novedades
                    );
                    
                    $resultados['empleados_procesados']++;
                    $resultados['conceptos_aplicados'] += $resultadoEmpleado['conceptos_aplicados'];
                    $resultados['totales']['devengado'] += $resultadoEmpleado['totales']['devengado'];
                    $resultados['totales']['deduccion'] += $resultadoEmpleado['totales']['deduccion'];
                    $resultados['totales']['neto'] += $resultadoEmpleado['totales']['neto'];
                    
                } catch (\Exception $e) {
                    $resultados['errores'][] = [
                        'empleado' => $liquidacionEmpleado->contrato->empleado->nombre_completo,
                        'error' => $e->getMessage()
                    ];
                    Log::error("Error calculando empleado {$liquidacionEmpleado->id}: " . $e->getMessage());
                }
            }

            // Actualizar totales de la liquidación
            $liquidacion->total_devengado = $resultados['totales']['devengado'];
            $liquidacion->total_deduccion = $resultados['totales']['deduccion'];
            $liquidacion->total_neto = $resultados['totales']['neto'];
            $liquidacion->save();

            DB::commit();

            return $resultados;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error calculando liquidación {$liquidacion->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Calcular liquidación individual de empleado
     */
    private function calcularEmpleado(
        LiquidacionEmpleado $liquidacionEmpleado, 
        $conceptos, 
        $novedades
    ): array {
        
        $contrato = $liquidacionEmpleado->contrato;
        $empleado = $contrato->empleado;
        
        // Limpiar detalles existentes
        $liquidacionEmpleado->liquidacionDetalles()->delete();

        $resultado = [
            'conceptos_aplicados' => 0,
            'totales' => [
                'devengado' => 0,
                'deduccion' => 0,
                'neto' => 0
            ]
        ];

        // Calcular días trabajados
        $diasTrabajados = $this->calcularDiasTrabajados($contrato);
        $liquidacionEmpleado->dias_trabajados = $diasTrabajados;

        // Calcular IBC
        $ibc = $this->calcularIBC($contrato, $diasTrabajados);
        $liquidacionEmpleado->ibc = $ibc;

        // Obtener novedades del empleado
        $novedadesEmpleado = $novedades->filter(function ($novedad) use ($contrato) {
            return $novedad->contrato_id === $contrato->id;
        });

        foreach ($conceptos as $concepto) {
            try {
                $valor = $this->calcularConcepto(
                    $concepto, 
                    $liquidacionEmpleado, 
                    $contrato, 
                    $novedadesEmpleado
                );

                if ($valor > 0) {
                    $detalle = $liquidacionEmpleado->liquidacionDetalles()->create([
                        'concepto_id' => $concepto->id,
                        'cantidad' => $this->obtenerCantidad($concepto, $liquidacionEmpleado),
                        'valor_unitario' => $this->obtenerValorUnitario($concepto, $valor),
                        'valor_total' => $valor,
                        'formula_aplicada' => $this->generarFormulaAplicada($concepto, $liquidacionEmpleado),
                    ]);

                    if ($concepto->esDevengado()) {
                        $resultado['totales']['devengado'] += $valor;
                    } else {
                        $resultado['totales']['deduccion'] += $valor;
                    }

                    $resultado['conceptos_aplicados']++;
                }
            } catch (\Exception $e) {
                Log::warning("Error calculando concepto {$concepto->codigo} para empleado {$empleado->id}: " . $e->getMessage());
                continue;
            }
        }

        // Aplicar novedades adicionales
        $this->aplicarNovedades($liquidacionEmpleado, $novedadesEmpleado);

        // Calcular totales finales
        $resultado['totales']['neto'] = $resultado['totales']['devengado'] - $resultado['totales']['deduccion'];

        // Actualizar liquidación del empleado
        $liquidacionEmpleado->total_devengado = $resultado['totales']['devengado'];
        $liquidacionEmpleado->total_deduccion = $resultado['totales']['deduccion'];
        $liquidacionEmpleado->neto_pagar = $resultado['totales']['neto'];
        $liquidacionEmpleado->save();

        return $resultado;
    }

    /**
     * Calcular valor de un concepto específico
     */
    private function calcularConcepto(
        Concepto $concepto, 
        LiquidacionEmpleado $liquidacionEmpleado, 
        Contrato $contrato, 
        $novedadesEmpleado
    ): float {
        
        $empleado = $contrato->empleado;
        $ibc = $liquidacionEmpleado->ibc;
        $salarioBase = $contrato->salario_base;
        $diasTrabajados = $liquidacionEmpleado->dias_trabajados;

        // Variables disponibles para fórmulas
        $variables = [
            'salario_base' => $salarioBase,
            'ibc' => $ibc,
            'dias_trabajados' => $diasTrabajados,
            'dias_mes' => 30,
            'smmlv' => 1300000, // Valor actual SMMLV
        ];

        // Aplicar reglas según el concepto
        return match($concepto->codigo) {
            // Devengados básicos
            'SALARIO_BASE' => $salarioBase * ($diasTrabajados / 30),
            'AUX_TRANSPORTE' => $this->calcularAuxilioTransporte($salarioBase, $diasTrabajados),
            'SUBSIDIO_TRANS' => $this->calcularSubsidioTransporte($salarioBase),
            
            // Seguridad Social - Empleado
            'SALUD_EMP' => $ibc * 0.04,
            'PENSION_EMP' => $ibc * 0.04,
            'FONDO_SOLIDARIDAD' => $ibc <= 1300000 * 4 ? $ibc * 0.005 : 0,
            
            // Seguridad Social - Empleador
            'SALUD_EMPR' => $ibc * 0.085,
            'PENSION_EMPR' => $ibc * 0.12,
            'ARL' => $this->calcularARL($ibc, $contrato->nivel_riesgo ?? 1),
            'SENA' => $ibc * 0.02,
            'ICBF' => $ibc * 0.03,
            'CAJA_COMPENSACION' => $ibc * 0.04,
            
            // Prestaciones sociales
            'CESANTIAS' => $salarioBase * 0.0833, // 8.33% anual
            'INTERESES_CESANTIAS' => $salarioBase * 0.0833 * 0.12, // 12% anual sobre cesantías
            'PRIMA_SERVICIOS' => $salarioBase * 0.0833,
            'VACACIONES' => $salarioBase * 0.0417, // 4.17% anual
            
            // Deducciones varias
            'PRESTAMO' => $this->calcularPrestamo($empleado->id, $concepto->id),
            'EMBARGO' => $this->calcularEmbargo($empleado->id, $concepto->id),
            'LIBRANZA' => $this->calcularLibranza($empleado->id, $concepto->id),
            
            // Horas extras y recargos
            'HORA_EXTRA_DIURNA' => $this->calcularHoraExtra($novedadesEmpleado, 'HORA_EXTRA_DIURNA'),
            'HORA_EXTRA_NOCTURNA' => $this->calcularHoraExtra($novedadesEmpleado, 'HORA_EXTRA_NOCTURNA'),
            'RECARGO_NOCTURNO' => $this->calcularRecargoNocturno($novedadesEmpleado),
            
            // Novedades específicas
            'INCIDENCIA' => $this->calcularIncidencia($novedadesEmpleado),
            'BONIFICACION' => $this->calcularBonificacion($novedadesEmpleado),
            'COMISION' => $this->calcularComision($novedadesEmpleado),
            
            // Si tiene fórmula personalizada
            default => $concepto->formula ? $this->evaluarFormula($concepto->formula, $variables) : 0
        };
    }

    /**
     * Calcular días trabajados
     */
    private function calcularDiasTrabajados(Contrato $contrato): float
    {
        // Lógica básica - se puede mejorar con fechas reales
        return 30; // Por defecto, mes completo
        
        // TODO: Implementar cálculo real basado en:
        // - Fecha de inicio del contrato
        // - Fecha fin del contrato (si aplica)
        // - Incapacidades, permisos, etc.
        // - Días hábiles del período
    }

    /**
     * Calcular IBC
     */
    private function calcularIBC(Contrato $contrato, float $diasTrabajados): float
    {
        $salarioBase = $contrato->salario_base;
        
        // IBC mínimo
        $ibcMinimo = 1300000; // SMMLV actual
        
        // IBC no puede ser menor al SMMLV
        $ibc = max($salarioBase, $ibcMinimo);
        
        // Si trabajó días parciales, calcular proporcional
        if ($diasTrabajados < 30) {
            $ibc = ($ibc * $diasTrabajados) / 30;
        }
        
        // IBC máximo (25 SMMLV)
        $ibcMaximo = 1300000 * 25;
        $ibc = min($ibc, $ibcMaximo);
        
        return $ibc;
    }

    /**
     * Calcular auxilio de transporte
     */
    private function calcularAuxilioTransporte(float $salarioBase, float $diasTrabajados): float
    {
        $auxilioTransporte = 162000; // Valor actual
        
        // Solo aplica si el salario es <= 2 SMMLV
        if ($salarioBase <= 1300000 * 2) {
            return ($auxilioTransporte * $diasTrabajados) / 30;
        }
        
        return 0;
    }

    /**
     * Calcular subsidio de transporte
     */
    private function calcularSubsidioTransporte(float $salarioBase): float
    {
        // Solo aplica si el salario es <= 2 SMMLV
        if ($salarioBase <= 1300000 * 2) {
            return 140606; // Valor actual
        }
        
        return 0;
    }

    /**
     * Calcular ARL
     */
    private function calcularARL(float $ibc, int $nivelRiesgo): float
    {
        $tasasARL = [
            1 => 0.00522,  // 0.522%
            2 => 0.01044,  // 1.044%
            3 => 0.02436,  // 2.436%
            4 => 0.04350,  // 4.350%
            5 => 0.06960   // 6.960%
        ];
        
        $tasa = $tasasARL[$nivelRiesgo] ?? $tasasARL[1];
        
        return $ibc * $tasa;
    }

    /**
     * Calcular préstamo
     */
    private function calcularPrestamo(int $empleadoId, int $conceptoId): float
    {
        // TODO: Implementar lógica de préstamos
        // Buscar en tabla de préstamos del empleado
        return 0;
    }

    /**
     * Calcular embargo
     */
    private function calcularEmbargo(int $empleadoId, int $conceptoId): float
    {
        // TODO: Implementar lógica de embargos
        // Buscar en tabla de embargos del empleado
        return 0;
    }

    /**
     * Calcular libranza
     */
    private function calcularLibranza(int $empleadoId, int $conceptoId): float
    {
        // TODO: Implementar lógica de libranzas
        // Buscar en tabla de libranzas del empleado
        return 0;
    }

    /**
     * Calcular horas extras
     */
    private function calcularHoraExtra($novedadesEmpleado, string $tipo): float
    {
        $valorHora = 0;
        
        foreach ($novedadesEmpleado as $novedad) {
            if ($novedad->tipo_novedad->codigo === $tipo) {
                $salarioBase = $novedad->contrato->salario_base;
                $valorHoraBase = $salarioBase / 240; // 8 horas * 30 días
                
                $recargo = match($tipo) {
                    'HORA_EXTRA_DIURNA' => 1.25,
                    'HORA_EXTRA_NOCTURNA' => 1.75,
                    default => 1
                };
                
                $valorHora += $novedad->cantidad * $valorHoraBase * $recargo;
            }
        }
        
        return $valorHora;
    }

    /**
     * Calcular recargo nocturno
     */
    private function calcularRecargoNocturno($novedadesEmpleado): float
    {
        $valorRecargo = 0;
        
        foreach ($novedadesEmpleado as $novedad) {
            if ($novedad->tipo_novedad->codigo === 'RECARGO_NOCTURNO') {
                $salarioBase = $novedad->contrato->salario_base;
                $valorHoraBase = $salarioBase / 240;
                
                $valorRecargo += $novedad->cantidad * $valorHoraBase * 0.35; // 35% de recargo
            }
        }
        
        return $valorRecargo;
    }

    /**
     * Calcular incidencia
     */
    private function calcularIncidencia($novedadesEmpleado): float
    {
        $valorTotal = 0;
        
        foreach ($novedadesEmpleado as $novedad) {
            if ($novedad->tipo_novedad->codigo === 'INCIDENCIA') {
                $valorTotal += $novedad->valor_manual ?? 0;
            }
        }
        
        return $valorTotal;
    }

    /**
     * Calcular bonificación
     */
    private function calcularBonificacion($novedadesEmpleado): float
    {
        $valorTotal = 0;
        
        foreach ($novedadesEmpleado as $novedad) {
            if ($novedad->tipo_novedad->codigo === 'BONIFICACION') {
                $valorTotal += $novedad->valor_manual ?? 0;
            }
        }
        
        return $valorTotal;
    }

    /**
     * Calcular comisión
     */
    private function calcularComision($novedadesEmpleado): float
    {
        $valorTotal = 0;
        
        foreach ($novedadesEmpleado as $novedad) {
            if ($novedad->tipo_novedad->codigo === 'COMISION') {
                $valorTotal += $novedad->valor_manual ?? 0;
            }
        }
        
        return $valorTotal;
    }

    /**
     * Aplicar novedades adicionales
     */
    private function aplicarNovedades(LiquidacionEmpleado $liquidacionEmpleado, $novedadesEmpleado): void
    {
        foreach ($novedadesEmpleado as $novedad) {
            // Procesar novedades que no se capturan en los conceptos estándar
            if ($novedad->valor_manual && $novedad->valor_manual > 0) {
                // Crear detalle para novedad con valor manual
                $liquidacionEmpleado->liquidacionDetalles()->create([
                    'concepto_id' => $novedad->tipo_novedad->concepto_id,
                    'cantidad' => $novedad->cantidad ?? 1,
                    'valor_unitario' => $novedad->valor_manual,
                    'valor_total' => $novedad->valor_manual,
                    'formula_aplicada' => "Novedad: {$novedad->tipo_novedad->nombre}",
                ]);
            }
        }
    }

    /**
     * Obtener cantidad para un concepto
     */
    private function obtenerCantidad(Concepto $concepto, LiquidacionEmpleado $liquidacionEmpleado): ?float
    {
        // Lógica para determinar la cantidad según el concepto
        return match($concepto->codigo) {
            'SALARIO_BASE' => $liquidacionEmpleado->dias_trabajados,
            'AUX_TRANSPORTE' => $liquidacionEmpleado->dias_trabajados,
            'HORA_EXTRA_DIURNA', 'HORA_EXTRA_NOCTURNA', 'RECARGO_NOCTURNO' => $this->obtenerCantidadNovedades($concepto->codigo, $liquidacionEmpleado),
            default => 1
        };
    }

    /**
     * Obtener valor unitario
     */
    private function obtenerValorUnitario(Concepto $concepto, float $valorTotal): float
    {
        $cantidad = $concepto->cantidad ?? 1;
        return $cantidad > 0 ? $valorTotal / $cantidad : $valorTotal;
    }

    /**
     * Generar fórmula aplicada
     */
    private function generarFormulaAplicada(Concepto $concepto, LiquidacionEmpleado $liquidacionEmpleado): string
    {
        $variables = [
            'salario_base' => $liquidacionEmpleado->salario_base,
            'ibc' => $liquidacionEmpleado->ibc,
            'dias_trabajados' => $liquidacionEmpleado->dias_trabajados,
        ];

        return match($concepto->codigo) {
            'SALARIO_BASE' => "({$variables['salario_base']} * {$variables['dias_trabajados']} / 30)",
            'SALUD_EMP' => "{$variables['ibc']} * 0.04",
            'PENSION_EMP' => "{$variables['ibc']} * 0.04",
            'AUX_TRANSPORTE' => "162000 * {$variables['dias_trabajados']} / 30",
            default => $concepto->formula ?? 'Fórmula no definida'
        };
    }

    /**
     * Evaluar fórmula personalizada
     */
    private function evaluarFormula(string $formula, array $variables): float
    {
        // Reemplazar variables en la fórmula
        foreach ($variables as $key => $value) {
            $formula = str_replace('{' . $key . '}', $value, $formula);
        }

        // Evaluar expresión matemática simple
        // NOTA: En producción, usar una librería segura para evaluar expresiones
        try {
            // Evaluar solo operaciones matemáticas básicas
            if (preg_match('/^[0-9+\-*\/().\s]+$/', $formula)) {
                return eval("return ($formula);");
            }
        } catch (\Exception $e) {
            Log::warning("Error evaluando fórmula: {$formula} - " . $e->getMessage());
        }

        return 0;
    }

    /**
     * Obtener cantidad de novedades
     */
    private function obtenerCantidadNovedades(string $tipoNovedad, LiquidacionEmpleado $liquidacionEmpleado): float
    {
        // TODO: Implementar lógica para obtener cantidad de novedades
        return 0;
    }
}

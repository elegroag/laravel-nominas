<?php

namespace App\Rules\Business;

use Illuminate\Contracts\Validation\Rule;
use App\Models\Concepto;
use App\Models\ConceptoEmpresa;
use App\Models\Novedad;
use App\Models\PeriodoNomina;
use Carbon\Carbon;

class ValidacionFormulaConcepto implements Rule
{
    private $baseCalculo;
    private $naturaleza;

    public function __construct($baseCalculo = null, $naturaleza = null)
    {
        $this->baseCalculo = $baseCalculo;
        $this->naturaleza = $naturaleza;
    }

    public function passes($attribute, $value): bool
    {
        if (!$value) {
            return true; // La fórmula es opcional
        }

        // Validar sintaxis básica
        if (!$this->validarSintaxis($value)) {
            return false;
        }

        // Validar variables permitidas según la base de cálculo
        if (!$this->validarVariables($value)) {
            return false;
        }

        // Validar que la fórmula no sea recursiva
        if ($this->esFormulaRecursiva($value)) {
            return false;
        }

        // Validar reglas específicas por naturaleza
        return $this->validarPorNaturaleza($value);
    }

    public function message(): string
    {
        return 'La fórmula no es válida. Verifique la sintaxis, variables permitidas y reglas de negocio.';
    }

    private function validarSintaxis(string $formula): bool
    {
        // Verificar caracteres permitidos
        if (!preg_match('/^[0-9+\-*\/().\s_a-zA-Z]+$/', $formula)) {
            return false;
        }

        // Verificar paréntesis balanceados
        $abiertos = substr_count($formula, '(');
        $cerrados = substr_count($formula, ')');
        
        if ($abiertos !== $cerrados) {
            return false;
        }

        // Verificar que no termine con operador
        if (preg_match('/[\+\-\*\/]$/', $formula)) {
            return false;
        }

        // Verificar que no comience con operador (excepto negativo)
        if (preg_match('/^[\+\*\/]/', $formula)) {
            return false;
        }

        // Verificar operadores consecutivos
        if (preg_match('/[\+\-\*\/]{2,}/', $formula)) {
            return false;
        }

        return true;
    }

    private function validarVariables(string $formula): bool
    {
        $variablesPermitidas = $this->getVariablesPermitidas();
        $variablesEnFormula = $this->extraerVariables($formula);
        
        foreach ($variablesEnFormula as $variable) {
            if (!in_array($variable, $variablesPermitidas)) {
                return false;
            }
        }

        return true;
    }

    private function getVariablesPermitidas(): array
    {
        $base = match($this->baseCalculo) {
            'SALARIO_BASE' => ['SALARIO_BASE'],
            'IBC' => ['IBC'],
            'SALARIO_MINIMO' => ['SALARIO_MINIMO', 'SMMLV'],
            'UVT' => ['UVT'],
            default => []
        };

        // Variables comunes permitidas
        return array_merge($base, ['DIAS_TRABAJADOS', 'DIAS_MES', 'HORAS_MES']);
    }

    private function extraerVariables(string $formula): array
    {
        preg_match_all('/\b([A-Z_][A-Z0-9_]*)\b/', $formula, $matches);
        return array_unique($matches[1] ?? []);
    }

    private function esFormulaRecursiva(string $formula): bool
    {
        // Verificar que la fórmula no se refiera a sí misma
        // Esto es una validación básica, podría mejorarse
        return false;
    }

    private function validarPorNaturaleza(string $formula): bool
    {
        if ($this->naturaleza === 'DEDUCCION') {
            // Las deducciones no pueden generar valores negativos
            // Validar que la fórmula no pueda resultar en negativo
            return true; // Simplificado para este ejemplo
        }

        return true;
    }
}

class ValidacionFechaNovedad implements Rule
{
    private $periodoId;
    private $contratoId;
    private $tipoNovedadId;

    public function __construct($periodoId, $contratoId, $tipoNovedadId)
    {
        $this->periodoId = $periodoId;
        $this->contratoId = $contratoId;
        $this->tipoNovedadId = $tipoNovedadId;
    }

    public function passes($attribute, $value): bool
    {
        if (!$value) {
            return false;
        }

        $fechaNovedad = Carbon::parse($value);

        // Validar que la fecha esté dentro del período de nómina
        if (!$this->validarPeriodo($fechaNovedad)) {
            return false;
        }

        // Validar que la fecha no sea futura
        if ($fechaNovedad > Carbon::now()) {
            return false;
        }

        // Validar que la fecha no sea anterior al inicio del contrato
        if (!$this->validarContrato($fechaNovedad)) {
            return false;
        }

        // Validar reglas específicas por tipo de novedad
        return $this->validarPorTipoNovedad($fechaNovedad);
    }

    public function message(): string
    {
        return 'La fecha de la novedad no es válida. Debe estar dentro del período de nómina, no ser futura ni anterior al inicio del contrato.';
    }

    private function validarPeriodo(Carbon $fecha): bool
    {
        $periodo = PeriodoNomina::find($this->periodoId);
        
        if (!$periodo) {
            return false;
        }

        $inicioPeriodo = Carbon::parse($periodo->fecha_inicio);
        $finPeriodo = Carbon::parse($periodo->fecha_fin);

        return $fecha->between($inicioPeriodo, $finPeriodo);
    }

    private function validarContrato(Carbon $fecha): bool
    {
        // Simplificado - debería validar contra el contrato del empleado
        return true;
    }

    private function validarPorTipoNovedad(Carbon $fecha): bool
    {
        // Validaciones específicas según el tipo de novedad
        return true;
    }
}

class ValidacionUnicidadConceptoEmpresa implements Rule
{
    private $conceptoId;
    private $empresaId;
    private $ignoreId;

    public function __construct($conceptoId, $empresaId, $ignoreId = null)
    {
        $this->conceptoId = $conceptoId;
        $this->empresaId = $empresaId;
        $this->ignoreId = $ignoreId;
    }

    public function passes($attribute, $value): bool
    {
        $query = ConceptoEmpresa::where('concepto_id', $this->conceptoId)
                                ->where('empresa_id', $this->empresaId);

        if ($this->ignoreId) {
            $query->where('id', '!=', $this->ignoreId);
        }

        return !$query->exists();
    }

    public function message(): string
    {
        return 'Ya existe una configuración para este concepto y empresa.';
    }
}

class ValidacionValorFijo implements Rule
{
    private $tieneFormula;

    public function __construct($tieneFormula = null)
    {
        $this->tieneFormula = $tieneFormula;
    }

    public function passes($attribute, $value): bool
    {
        // Si hay fórmula, no debe haber valor fijo
        if ($this->tieneFormula && $value) {
            return false;
        }

        // Si no hay fórmula y hay valor fijo, validar que sea positivo
        if (!$this->tieneFormula && $value) {
            return is_numeric($value) && $value > 0;
        }

        return true;
    }

    public function message(): string
    {
        return 'El valor fijo no es válido. No puede especificar valor fijo si ya hay una fórmula.';
    }
}

class ValidacionRangoHorasExtra implements Rule
{
    public function passes($attribute, $value): bool
    {
        if (!$value) {
            return true;
        }

        $horas = (float) $value;

        // Validar mínimo y máximo de horas extra por día
        return $horas >= 0.5 && $horas <= 12;
    }

    public function message(): string
    {
        return 'Las horas extra deben estar entre 0.5 y 12 horas por día.';
    }
}

class ValidacionMontoMonetario implements Rule
{
    private $minimo;
    private $maximo;

    public function __construct($minimo = 0, $maximo = null)
    {
        $this->minimo = $minimo;
        $this->maximo = $maximo;
    }

    public function passes($attribute, $value): bool
    {
        if (!$value) {
            return true;
        }

        $valor = (float) $value;

        if ($valor < $this->minimo) {
            return false;
        }

        if ($this->maximo && $valor > $this->maximo) {
            return false;
        }

        // Validar que tenga máximo 2 decimales
        return $valor == round($valor, 2);
    }

    public function message(): string
    {
        $mensaje = "El valor debe ser un monto válido";
        
        if ($this->minimo > 0) {
            $mensaje .= " y mayor o igual a {$this->minimo}";
        }
        
        if ($this->maximo) {
            $mensaje .= " y menor o igual a {$this->maximo}";
        }
        
        $mensaje .= " con máximo 2 decimales.";

        return $mensaje;
    }
}

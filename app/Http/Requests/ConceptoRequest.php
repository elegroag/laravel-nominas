<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConceptoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $conceptoId = $this->route('concepto')?->id;

        return [
            'codigo' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('concepto', 'codigo')->ignore($conceptoId)
            ],
            'nombre' => 'required|string|max:150',
            'naturaleza' => 'required|string|in:DEVENGADO,DEDUCCION',
            'tipo' => 'required|string|in:SALARIAL,NO_SALARIAL,SEGURIDAD_SOCIAL,PRESTACION,BONIFICACION',
            'formula' => 'nullable|string|max:1000',
            'base_calculo' => 'nullable|string|in:SALARIO_BASE,IBC,SALARIO_MINIMO,UVT,VALOR_FIJO',
            'afecta_ibc' => 'boolean',
            'afecta_retfuente' => 'boolean',
            'orden_calculo' => 'required|integer|min:1|max:999',
            'activo' => 'boolean',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El código es obligatorio',
            'codigo.unique' => 'El código ya está en uso',
            'codigo.regex' => 'El código solo puede contener letras mayúsculas, números, guiones y guiones bajos',
            'codigo.max' => 'El código no puede tener más de 30 caracteres',
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max' => 'El nombre no puede tener más de 150 caracteres',
            'naturaleza.required' => 'La naturaleza es obligatoria',
            'naturaleza.in' => 'La naturaleza debe ser Devengado o Deducción',
            'tipo.required' => 'El tipo es obligatorio',
            'tipo.in' => 'El tipo seleccionado no es válido',
            'formula.max' => 'La fórmula no puede tener más de 1000 caracteres',
            'base_calculo.in' => 'La base de cálculo seleccionada no es válida',
            'orden_calculo.required' => 'El orden de cálculo es obligatorio',
            'orden_calculo.integer' => 'El orden de cálculo debe ser un número entero',
            'orden_calculo.min' => 'El orden de cálculo debe ser mínimo 1',
            'orden_calculo.max' => 'El orden de cálculo no puede ser mayor a 999',
        ];
    }

    /**
     * Get custom attributes for validation errors.
     */
    public function attributes(): array
    {
        return [
            'codigo' => 'código',
            'nombre' => 'nombre',
            'naturaleza' => 'naturaleza',
            'tipo' => 'tipo',
            'formula' => 'fórmula',
            'base_calculo' => 'base de cálculo',
            'afecta_ibc' => 'afecta IBC',
            'afecta_retfuente' => 'afecta retención en la fuente',
            'orden_calculo' => 'orden de cálculo',
            'activo' => 'estado activo',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function configure(): void
    {
        $this->validate([
            'formula' => [
                'required_if:base_calculo,SALARIO_BASE,IBC,SALARIO_MINIMO,UVT',
                function ($attribute, $value, $fail) {
                    if ($value && !$this->base_calculo) {
                        $fail('Si especifica una fórmula, debe seleccionar una base de cálculo.');
                    }

                    if ($value) {
                        // Validar sintaxis de la fórmula
                        if (!$this->validarFormula($value)) {
                            $fail('La fórmula contiene errores de sintaxis o caracteres no permitidos.');
                        }

                        // Validar variables permitidas
                        $variablesPermitidas = ['SALARIO_BASE', 'IBC', 'SALARIO_MINIMO', 'UVT', 'SMMLV'];
                        $variablesEnFormula = $this->extraerVariables($value);

                        foreach ($variablesEnFormula as $variable) {
                            if (!in_array($variable, $variablesPermitidas)) {
                                $fail("La variable '{$variable}' no está permitida en la fórmula. Variables permitidas: " . implode(', ', $variablesPermitidas));
                            }
                        }
                    }
                },
            ],
            'base_calculo' => [
                function ($attribute, $value, $fail) {
                    if ($value && !$this->formula) {
                        $fail('Si selecciona una base de cálculo, debe especificar una fórmula.');
                    }
                },
            ],
            'afecta_ibc' => [
                function ($attribute, $value, $fail) {
                    if ($value && $this->naturaleza === 'DEDUCCION') {
                        $fail('Los conceptos de deducción no pueden afectar el IBC.');
                    }
                },
            ],
            'orden_calculo' => [
                function ($attribute, $value, $fail) {
                    if ($this->naturaleza === 'DEVENGADO' && $value > 500) {
                        $fail('Los conceptos devengados deben tener un orden de cálculo menor a 500.');
                    }
                    if ($this->naturaleza === 'DEDUCCION' && $value < 500) {
                        $fail('Los conceptos de deducción deben tener un orden de cálculo mayor a 500.');
                    }
                },
            ],
        ], $this->messages());
    }

    /**
     * Validar la sintaxis de una fórmula
     */
    private function validarFormula(string $formula): bool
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

        // Verificar que no comience con operador
        if (preg_match('/^[\+\*\/]/', $formula)) {
            return false;
        }

        return true;
    }

    /**
     * Extraer variables de una fórmula
     */
    private function extraerVariables(string $formula): array
    {
        preg_match_all('/\b([A-Z_][A-Z0-9_]*)\b/', $formula, $matches);
        return array_unique($matches[1] ?? []);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convertir checkboxes a boolean
        $this->merge([
            'afecta_ibc' => $this->has('afecta_ibc'),
            'afecta_retfuente' => $this->has('afecta_retfuente'),
            'activo' => $this->has('activo'),
        ]);
    }
}

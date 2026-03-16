<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConceptoEmpresaRequest extends FormRequest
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
        $conceptoEmpresaId = $this->route('concepto_empresa')?->id;

        return [
            'concepto_id' => [
                'required',
                'exists:concepto,id',
                Rule::unique('concepto_empresa', 'concepto_id')
                    ->where('empresa_id', $this->empresa_id)
                    ->ignore($conceptoEmpresaId)
            ],
            'empresa_id' => 'required|exists:empresa,id',
            'formula' => 'nullable|string|max:1000',
            'valor_fijo' => 'nullable|numeric|min:0|max:999999999.99',
            'activo' => 'boolean',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'concepto_id.required' => 'El concepto es obligatorio',
            'concepto_id.exists' => 'El concepto seleccionado no existe',
            'concepto_id.unique' => 'Ya existe una configuración para este concepto y empresa',
            'empresa_id.required' => 'La empresa es obligatoria',
            'empresa_id.exists' => 'La empresa seleccionada no existe',
            'formula.max' => 'La fórmula no puede tener más de 1000 caracteres',
            'valor_fijo.numeric' => 'El valor fijo debe ser un número',
            'valor_fijo.min' => 'El valor fijo debe ser mayor o igual a 0',
            'valor_fijo.max' => 'El valor fijo no puede ser mayor a 999.999.999,99',
        ];
    }

    /**
     * Get custom attributes for validation errors.
     */
    public function attributes(): array
    {
        return [
            'concepto_id' => 'concepto',
            'empresa_id' => 'empresa',
            'formula' => 'fórmula',
            'valor_fijo' => 'valor fijo',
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
                function ($attribute, $value, $fail) {
                    if ($value && $this->valor_fijo) {
                        $fail('No puede especificar fórmula y valor fijo al mismo tiempo. Debe elegir uno.');
                    }
                },
            ],
            'valor_fijo' => [
                function ($attribute, $value, $fail) {
                    if (!$value && !$this->formula) {
                        $fail('Debe especificar un valor fijo o una fórmula.');
                    }
                },
            ],
        ], $this->messages());
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convertir checkboxes a boolean
        $this->merge([
            'activo' => $this->has('activo'),
        ]);

        // Limpiar valor fijo
        if ($this->has('valor_fijo')) {
            $this->merge([
                'valor_fijo' => $this->valor_fijo ? str_replace(',', '.', $this->valor_fijo) : null,
            ]);
        }
    }

    /**
     * Get the validated data with additional processing.
     */
    public function validated($key = null, $default = null): array
    {
        $validated = parent::validated($key, $default);

        // Si se solicita una clave específica, devolverla sin procesamiento adicional
        if ($key !== null) {
            return $validated;
        }

        // Asegurar que solo uno de los dos campos tenga valor
        if ($validated['valor_fijo'] ?? false) {
            $validated['formula'] = null;
        } elseif ($validated['formula'] ?? false) {
            $validated['valor_fijo'] = null;
        }

        return $validated;
    }
}

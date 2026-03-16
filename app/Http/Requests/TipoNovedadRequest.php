<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipoNovedadRequest extends FormRequest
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
        $tipoNovedadId = $this->route('tipo_novedad')?->id;

        return [
            'codigo' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('tipo_novedad', 'codigo')->ignore($tipoNovedadId)
            ],
            'nombre' => 'required|string|max:150',
            'categoria' => 'required|string|in:HE,AUSENTISMO,VACACIONES,BONIFICACION,DESCUENTO',
            'concepto_id' => 'nullable|exists:concepto,id',
            'requiere_soporte' => 'boolean',
            'descuenta_dias' => 'boolean',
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
            'categoria.required' => 'La categoría es obligatoria',
            'categoria.in' => 'La categoría seleccionada no es válida',
            'concepto_id.exists' => 'El concepto seleccionado no existe',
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
            'categoria' => 'categoría',
            'concepto_id' => 'concepto asociado',
            'requiere_soporte' => 'requiere soporte',
            'descuenta_dias' => 'descuenta días',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function configure(): void
    {
        $this->validate([
            'concepto_id' => [
                function ($attribute, $value, $fail) {
                    // Para horas extra, el concepto es opcional
                    if ($this->categoria !== 'HE' && !$value) {
                        $fail('Debe seleccionar un concepto asociado para esta categoría.');
                    }
                },
            ],
            'categoria' => [
                function ($attribute, $value, $fail) {
                    // Validaciones específicas por categoría
                    switch ($value) {
                        case 'HE':
                            // Horas extra no requieren concepto, pero si tienen concepto debe ser devengado salarial
                            if ($this->concepto_id) {
                                $concepto = \App\Models\Concepto::find($this->concepto_id);
                                if (!$concepto || $concepto->naturaleza !== 'DEVENGADO' || $concepto->tipo !== 'SALARIAL') {
                                    $fail('Para horas extra, el concepto asociado debe ser devengado y salarial.');
                                }
                            }
                            break;
                        case 'AUSENTISMO':
                        case 'DESCUENTO':
                            // Ausentismos y descuentos deben tener concepto de deducción
                            if ($this->concepto_id) {
                                $concepto = \App\Models\Concepto::find($this->concepto_id);
                                if (!$concepto || $concepto->naturaleza !== 'DEDUCCION') {
                                    $fail('Para esta categoría, el concepto asociado debe ser una deducción.');
                                }
                            }
                            break;
                        case 'VACACIONES':
                            // Vacaciones deben tener concepto de devengado prestación
                            if ($this->concepto_id) {
                                $concepto = \App\Models\Concepto::find($this->concepto_id);
                                if (!$concepto || $concepto->naturaleza !== 'DEVENGADO' || $concepto->tipo !== 'PRESTACION') {
                                    $fail('Para vacaciones, el concepto asociado debe ser devengado y prestación.');
                                }
                            }
                            break;
                        case 'BONIFICACION':
                            // Bonificaciones deben tener concepto de devengado bonificación
                            if ($this->concepto_id) {
                                $concepto = \App\Models\Concepto::find($this->concepto_id);
                                if (!$concepto || $concepto->naturaleza !== 'DEVENGADO' || $concepto->tipo !== 'BONIFICACION') {
                                    $fail('Para bonificaciones, el concepto asociado debe ser devengado y bonificación.');
                                }
                            }
                            break;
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
            'requiere_soporte' => $this->has('requiere_soporte'),
            'descuenta_dias' => $this->has('descuenta_dias'),
        ]);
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

        // Para horas extra sin concepto, establecer como null
        if ($validated['categoria'] === 'HE' && empty($validated['concepto_id'])) {
            $validated['concepto_id'] = null;
        }

        return $validated;
    }
}

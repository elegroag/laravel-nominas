<?php

namespace App\Http\Requests\TablaParametro;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\ValueObjects\ParametroType;

class StoreTablaParametroRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->user()->can('per_crear', 'Parametrización');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        $clave = $this->input('clave');
        
        return [
            'clave' => [
                'required',
                'string',
                'max:60',
                Rule::in(ParametroType::getAll()),
            ],
            'valor' => [
                'required',
                'numeric',
                $this->getValorValidationRule($clave),
            ],
            'vigencia_ini' => [
                'required',
                'date',
                'after_or_equal:' . now()->subYears(5)->toDateString(),
                'before_or_equal:' . now()->addYears(10)->toDateString(),
            ],
            'vigencia_fin' => [
                'nullable',
                'date',
                'after:vigencia_ini',
                'before_or_equal:' . now()->addYears(10)->toDateString(),
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'clave.required' => 'La clave del parámetro es obligatoria.',
            'clave.in' => 'La clave seleccionada no es válida.',
            'clave.max' => 'La clave no puede tener más de 60 caracteres.',
            
            'valor.required' => 'El valor del parámetro es obligatorio.',
            'valor.numeric' => 'El valor debe ser un número.',
            'valor.min' => 'El valor no puede ser negativo.',
            'valor.max' => 'El valor excede el máximo permitido para este tipo de parámetro.',
            
            'vigencia_ini.required' => 'La fecha de inicio de vigencia es obligatoria.',
            'vigencia_ini.date' => 'La fecha de inicio debe ser una fecha válida.',
            'vigencia_ini.after_or_equal' => 'La fecha de inicio no puede ser anterior a 5 años.',
            'vigencia_ini.before_or_equal' => 'La fecha de inicio no puede ser superior a 10 años.',
            
            'vigencia_fin.date' => 'La fecha de fin debe ser una fecha válida.',
            'vigencia_fin.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
            'vigencia_fin.before_or_equal' => 'La fecha de fin no puede ser superior a 10 años.',
            
            'descripcion.string' => 'La descripción debe ser texto.',
            'descripcion.max' => 'La descripción no puede tener más de 500 caracteres.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'clave' => 'clave del parámetro',
            'valor' => 'valor del parámetro',
            'vigencia_ini' => 'fecha de inicio de vigencia',
            'vigencia_fin' => 'fecha de fin de vigencia',
            'descripcion' => 'descripción',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validateUniqueness($validator);
            $this->validateVigenciaLogic($validator);
            $this->validateBusinessRules($validator);
        });
    }

    /**
     * Validate uniqueness of parameter by key and validity period.
     */
    protected function validateUniqueness($validator): void
    {
        $clave = $this->input('clave');
        $vigenciaIni = $this->input('vigencia_ini');
        $vigenciaFin = $this->input('vigencia_fin');

        $conflict = \App\Models\TablaParametro::where('clave', $clave)
            ->where(function ($query) use ($vigenciaIni, $vigenciaFin) {
                $query->where('vigencia_ini', '<=', $vigenciaFin ?? $vigenciaIni)
                    ->where(function ($q) use ($vigenciaIni) {
                        $q->whereNull('vigencia_fin')
                            ->orWhere('vigencia_fin', '>=', $vigenciaIni);
                    });
            })
            ->exists();

        if ($conflict) {
            $validator->errors()->add('clave', 'Ya existe un parámetro con la misma clave y vigencia solapada.');
        }
    }

    /**
     * Validate business logic for validity periods.
     */
    protected function validateVigenciaLogic($validator): void
    {
        $vigenciaIni = $this->input('vigencia_ini');
        $vigenciaFin = $this->input('vigencia_fin');

        // Validar que la vigencia no sea demasiado corta
        if ($vigenciaFin && $vigenciaIni) {
            $dias = \Carbon\Carbon::parse($vigenciaIni)->diffInDays(\Carbon\Carbon::parse($vigenciaFin));
            if ($dias < 1) {
                $validator->errors()->add('vigencia_fin', 'La vigencia debe ser de al menos 1 día.');
            }
        }

        // Validar que no se creen parámetros retroactivos (excepto para ciertos tipos)
        if ($vigenciaIni < now()->toDateString()) {
            $clave = $this->input('clave');
            $permitidosRetroactivos = [
                ParametroType::SMMLV,
                ParametroType::UVT,
                ParametroType::SALARIO_MINIMO,
            ];

            if (!in_array($clave, $permitidosRetroactivos)) {
                $validator->errors()->add('vigencia_ini', 'No se pueden crear parámetros retroactivos para este tipo.');
            }
        }
    }

    /**
     * Validate specific business rules for parameter types.
     */
    protected function validateBusinessRules($validator): void
    {
        $clave = $this->input('clave');
        $valor = $this->input('valor');

        match ($clave) {
            ParametroType::SMMLV => $this->validateSmmlvRules($validator, $valor),
            ParametroType::AUX_TRANSPORTE => $this->validateAuxilioTransporteRules($validator, $valor),
            ParametroType::UVT => $this->validateUvtRules($validator, $valor),
            ParametroType::TASA_INTERES_BANCARIA => $this->validateTasaRules($validator, $valor),
            ParametroType::TASA_USURA => $this->validateUsuraRules($validator, $valor),
            ParametroType::INFLACION_ANUAL => $this->validateInflacionRules($validator, $valor),
            default => null,
        };
    }

    /**
     * Validate SMMLV specific rules.
     */
    protected function validateSmmlvRules($validator, float $valor): void
    {
        $smmlvMinimo = 1000000; // Mínimo histórico
        $smmlvMaximo = 50000000; // Máximo razonable

        if ($valor < $smmlvMinimo) {
            $validator->errors()->add('valor', 'El SMMLV no puede ser inferior a $1.000.000.');
        }

        if ($valor > $smmlvMaximo) {
            $validator->errors()->add('valor', 'El SMMLV no puede ser superior a $50.000.000.');
        }

        // Validar que sea múltiplo de 1000 (común en Colombia)
        if ($valor % 1000 !== 0) {
            $validator->errors()->add('valor', 'El SMMLV debe ser múltiplo de $1.000.');
        }
    }

    /**
     * Validate auxilio transporte specific rules.
     */
    protected function validateAuxilioTransporteRules($validator, float $valor): void
    {
        $auxilioMinimo = 50000; // Mínimo razonable
        $auxilioMaximo = 200000; // Máximo razonable

        if ($valor < $auxilioMinimo) {
            $validator->errors()->add('valor', 'El auxilio de transporte no puede ser inferior a $50.000.');
        }

        if ($valor > $auxilioMaximo) {
            $validator->errors()->add('valor', 'El auxilio de transporte no puede ser superior a $200.000.');
        }

        // Validar que sea múltiplo de 1000
        if ($valor % 1000 !== 0) {
            $validator->errors()->add('valor', 'El auxilio de transporte debe ser múltiplo de $1.000.');
        }
    }

    /**
     * Validate UVT specific rules.
     */
    protected function validateUvtRules($validator, float $valor): void
    {
        $uvtMinimo = 30000; // Mínimo histórico
        $uvtMaximo = 100000; // Máximo razonable

        if ($valor < $uvtMinimo) {
            $validator->errors()->add('valor', 'La UVT no puede ser inferior a $30.000.');
        }

        if ($valor > $uvtMaximo) {
            $validator->errors()->add('valor', 'La UVT no puede ser superior a $100.000.');
        }
    }

    /**
     * Validate interest rate specific rules.
     */
    protected function validateTasaRules($validator, float $valor): void
    {
        if ($valor < 0) {
            $validator->errors()->add('valor', 'La tasa de interés no puede ser negativa.');
        }

        if ($valor > 50) {
            $validator->errors()->add('valor', 'La tasa de interés no puede ser superior al 50%.');
        }

        // Validar precisión decimal (máximo 2 decimales)
        if (round($valor, 2) != $valor) {
            $validator->errors()->add('valor', 'La tasa de interés puede tener máximo 2 decimales.');
        }
    }

    /**
     * Validate usury rate specific rules.
     */
    protected function validateUsuraRules($validator, float $valor): void
    {
        if ($valor < 0) {
            $validator->errors()->add('valor', 'La tasa de usura no puede ser negativa.');
        }

        if ($valor > 100) {
            $validator->errors()->add('valor', 'La tasa de usura no puede ser superior al 100%.');
        }
    }

    /**
     * Validate inflation rate specific rules.
     */
    protected function validateInflacionRules($validator, float $valor): void
    {
        if ($valor < -50) {
            $validator->errors()->add('valor', 'La inflación anual no puede ser inferior al -50%.');
        }

        if ($valor > 50) {
            $validator->errors()->add('valor', 'La inflación anual no puede ser superior al 50%.');
        }
    }

    /**
     * Get validation rule for valor based on parameter type.
     */
    protected function getValorValidationRule(?string $clave): string
    {
        if (!$clave) {
            return 'numeric|min:0';
        }

        return ParametroType::getReglas($clave);
    }

    /**
     * Get the sanitized input data.
     */
    public function sanitized(): array
    {
        $data = $this->validated();

        // Formatear valores numéricos
        if (isset($data['valor'])) {
            $data['valor'] = round($data['valor'], 6);
        }

        // Convertir fechas a formato estándar
        if (isset($data['vigencia_ini'])) {
            $data['vigencia_ini'] = \Carbon\Carbon::parse($data['vigencia_ini'])->format('Y-m-d');
        }

        if (isset($data['vigencia_fin'])) {
            $data['vigencia_fin'] = \Carbon\Carbon::parse($data['vigencia_fin'])->format('Y-m-d');
        }

        // Limpiar descripción
        if (isset($data['descripcion'])) {
            $data['descripcion'] = trim($data['descripcion']);
        }

        return $data;
    }
}

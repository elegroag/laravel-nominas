<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\TipoNovedad;
use Carbon\Carbon;

class NovedadRequest extends FormRequest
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
        $novedadId = $this->route('novedad')?->id;
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        $rules = [
            'contrato_id' => 'required|exists:contrato,id',
            'periodo_nomina_id' => 'required|exists:periodo_nomina,id',
            'tipo_novedad_id' => 'required|exists:tipo_novedad,id',
            'fecha_inicio' => 'required|date|before_or_equal:fecha_fin',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'cantidad' => 'nullable|numeric|min:0|max:9999.9999',
            'valor' => 'nullable|numeric|min:0|max:999999999.99',
            'observaciones' => 'nullable|string|max:1000',
            'soporte_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];

        // Validaciones condicionales según el tipo de novedad
        $tipoNovedad = $this->getTipoNovedad();

        if ($tipoNovedad) {
            switch ($tipoNovedad->categoria) {
                case 'HE':
                    $rules['cantidad'] = 'required|numeric|min:0.5|max:12';
                    $rules['fecha_fin'] = 'nullable';
                    break;
                case 'VACACIONES':
                case 'AUSENTISMO':
                    $rules['fecha_fin'] = 'required|date|after_or_equal:fecha_inicio';
                    break;
                case 'BONIFICACION':
                case 'DESCUENTO':
                    $rules['valor'] = 'required|numeric|min:100|max:999999999.99';
                    break;
            }

            // Validar soporte si es requerido
            if ($tipoNovedad->requiere_soporte && !$isUpdate) {
                $rules['soporte_file'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120';
            }
        }

        return $rules;
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'contrato_id.required' => 'El contrato es obligatorio',
            'contrato_id.exists' => 'El contrato seleccionado no existe',
            'periodo_id.required' => 'El período es obligatorio',
            'periodo_id.exists' => 'El período seleccionado no existe',
            'tipo_novedad_id.required' => 'El tipo de novedad es obligatorio',
            'tipo_novedad_id.exists' => 'El tipo de novedad seleccionado no existe',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria',
            'fecha_inicio.date' => 'La fecha de inicio debe ser una fecha válida',
            'fecha_inicio.before_or_equal' => 'La fecha de inicio debe ser anterior o igual a la fecha fin',
            'fecha_fin.required' => 'La fecha fin es obligatoria',
            'fecha_fin.date' => 'La fecha fin debe ser una fecha válida',
            'fecha_fin.after_or_equal' => 'La fecha fin debe ser posterior o igual a la fecha de inicio',
            'cantidad.numeric' => 'La cantidad debe ser un número',
            'cantidad.min' => 'La cantidad debe ser mayor o igual a 0',
            'cantidad.max' => 'La cantidad no puede tener más de 4 decimales',
            'valor_manual.numeric' => 'El valor manual debe ser un número',
            'valor_manual.min' => 'El valor manual debe ser mayor o igual a 0',
            'valor_manual.max' => 'El valor manual no puede ser mayor a 999.999.999,99',
            'observacion.max' => 'La observación no puede tener más de 1000 caracteres',
        ];
    }

    /**
     * Get custom attributes for validation errors.
     */
    public function attributes(): array
    {
        return [
            'contrato_id' => 'contrato',
            'periodo_id' => 'período',
            'tipo_novedad_id' => 'tipo de novedad',
            'fecha_inicio' => 'fecha de inicio',
            'fecha_fin' => 'fecha fin',
            'cantidad' => 'cantidad',
            'valor_manual' => 'valor manual',
            'observacion' => 'observación',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function configure(): void
    {
        $this->validate([
            'cantidad' => [
                function ($attribute, $value, $fail) {
                    $tipoNovedad = \App\Models\TipoNovedad::find($this->tipo_novedad_id);

                    if ($tipoNovedad && $tipoNovedad->esHoraExtra() && !$value) {
                        $fail('Para horas extra, la cantidad es obligatoria.');
                    }
                },
            ],
            'valor_manual' => [
                function ($attribute, $value, $fail) {
                    $tipoNovedad = \App\Models\TipoNovedad::find($this->tipo_novedad_id);

                    // Si no es hora extra y no tiene cantidad, debe tener valor manual
                    if ($tipoNovedad && !$tipoNovedad->esHoraExtra() && !$this->cantidad && !$value) {
                        $fail('Debe especificar una cantidad o un valor manual.');
                    }
                },
            ],
            'fecha_inicio' => [
                function ($attribute, $value, $fail) {
                    $contrato = \App\Models\Contrato::find($this->contrato_id);
                    $periodo = \App\Models\PeriodoNomina::find($this->periodo_id);

                    if ($contrato && $value < $contrato->fecha_ingreso) {
                        $fail('La fecha de inicio no puede ser anterior a la fecha de ingreso del contrato.');
                    }

                    if ($periodo && ($value < $periodo->fecha_inicio || $value > $periodo->fecha_fin)) {
                        $fail('La fecha de inicio debe estar dentro del rango del período.');
                    }
                },
            ],
            'fecha_fin' => [
                function ($attribute, $value, $fail) {
                    $periodo = \App\Models\PeriodoNomina::find($this->periodo_id);

                    if ($periodo && ($value < $periodo->fecha_inicio || $value > $periodo->fecha_fin)) {
                        $fail('La fecha fin debe estar dentro del rango del período.');
                    }
                },
            ],
        ], $this->messages());
    }

    /**
     * Get the tipo de novedad instance.
     */
    private function getTipoNovedad(): ?TipoNovedad
    {
        if ($this->tipo_novedad_id) {
            return TipoNovedad::find($this->tipo_novedad_id);
        }
        return null;
    }


    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Limpiar valores numéricos
        if ($this->has('cantidad')) {
            $this->merge([
                'cantidad' => $this->cantidad ? str_replace(',', '.', $this->cantidad) : null,
            ]);
        }

        if ($this->has('valor')) {
            $this->merge([
                'valor' => $this->valor ? str_replace(',', '.', $this->valor) : null,
            ]);
        }

        // Formatear fechas
        if ($this->has('fecha_inicio')) {
            $this->merge([
                'fecha_inicio' => date('Y-m-d', strtotime($this->fecha_inicio)),
            ]);
        }

        if ($this->has('fecha_fin')) {
            $this->merge([
                'fecha_fin' => date('Y-m-d', strtotime($this->fecha_fin)),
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

        // Para horas extra, establecer valor manual como null si hay cantidad
        $tipoNovedad = \App\Models\TipoNovedad::find($validated['tipo_novedad_id']);
        if ($tipoNovedad && $tipoNovedad->esHoraExtra() && ($validated['cantidad'] ?? false)) {
            $validated['valor_manual'] = null;
        }

        return $validated;
    }

    /**
     * Get custom validation rules for update.
     */
    protected function isUpdateRequest(): bool
    {
        return $this->isMethod('PUT') || $this->isMethod('PATCH');
    }
}

<?php

namespace App\Http\Requests\TablaParametro;

use Illuminate\Foundation\Http\FormRequest;
use App\ValueObjects\ParametroType;

class SearchTablaParametroRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check(); // Cualquier usuario autenticado puede buscar
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'q' => [
                'sometimes',
                'string',
                'min:2',
                'max:100',
            ],
            'clave' => [
                'sometimes',
                'string',
                Rule::in(ParametroType::getAll()),
            ],
            'fecha' => [
                'sometimes',
                'date',
                'after_or_equal:2000-01-01',
                'before_or_equal:' . now()->addYears(5)->toDateString(),
            ],
            'estado' => [
                'sometimes',
                'string',
                'in:vigente,futuro,vencido',
            ],
            'limit' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
            'sort_by' => [
                'sometimes',
                'string',
                'in:clave,valor,vigencia_ini,vigencia_fin,created_at,updated_at',
            ],
            'sort_direction' => [
                'sometimes',
                'string',
                'in:asc,desc',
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
            'q.required' => 'El término de búsqueda es obligatorio.',
            'q.min' => 'El término de búsqueda debe tener al menos 2 caracteres.',
            'q.max' => 'El término de búsqueda no puede tener más de 100 caracteres.',
            
            'clave.in' => 'La clave seleccionada no es válida.',
            
            'fecha.date' => 'La fecha debe ser una fecha válida.',
            'fecha.after_or_equal' => 'La fecha no puede ser anterior al año 2000.',
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a 5 años en el futuro.',
            
            'estado.in' => 'El estado seleccionado no es válido.',
            
            'limit.integer' => 'El límite debe ser un número entero.',
            'limit.min' => 'El límite debe ser al menos 1.',
            'limit.max' => 'El límite no puede ser superior a 100.',
            
            'sort_by.in' => 'El campo de ordenamiento no es válido.',
            'sort_direction.in' => 'La dirección de ordenamiento debe ser asc o desc.',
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
            'q' => 'término de búsqueda',
            'clave' => 'clave del parámetro',
            'fecha' => 'fecha de referencia',
            'estado' => 'estado de vigencia',
            'limit' => 'límite de resultados',
            'sort_by' => 'campo de ordenamiento',
            'sort_direction' => 'dirección de ordenamiento',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validateSearchLogic($validator);
            $this->validateDateLogic($validator);
            $this->validateSortLogic($validator);
        });
    }

    /**
     * Validate search logic constraints.
     */
    protected function validateSearchLogic($validator): void
    {
        $query = $this->input('q');
        $clave = $this->input('clave');

        // Si se especifica clave, la búsqueda debe ser compatible
        if ($clave && $query) {
            $claveNombre = ParametroType::getNombre($clave);
            
            // Validar que el término de búsqueda tenga relación con la clave
            if (!str_contains(strtolower($query), strtolower($clave)) && 
                !str_contains(strtolower($query), strtolower($claveNombre))) {
                $validator->errors()->add('q', 'El término de búsqueda no parece relacionado con la clave seleccionada.');
            }
        }

        // Validar que el término de búsqueda no sea demasiado genérico
        if ($query && strlen($query) < 3) {
            $terminosGenericos = ['val', 'param', 'dato', 'num'];
            if (in_array(strtolower($query), $terminosGenericos)) {
                $validator->errors()->add('q', 'El término de búsqueda es demasiado genérico. Por favor, sé más específico.');
            }
        }
    }

    /**
     * Validate date logic constraints.
     */
    protected function validateDateLogic($validator): void
    {
        $fecha = $this->input('fecha');
        $estado = $this->input('estado');

        // Validar consistencia entre fecha y estado
        if ($fecha && $estado) {
            $fechaCarbon = \Carbon\Carbon::parse($fecha);
            $hoy = now();

            match ($estado) {
                'vigente' => $this->validateVigenteDate($validator, $fechaCarbon, $hoy),
                'futuro' => $this->validateFuturoDate($validator, $fechaCarbon, $hoy),
                'vencido' => $this->validateVencidoDate($validator, $fechaCarbon, $hoy),
                default => null,
            };
        }
    }

    /**
     * Validate date for vigente state.
     */
    protected function validateVigenteDate($validator, $fechaCarbon, $hoy): void
    {
        if ($fechaCarbon > $hoy) {
            $validator->errors()->add('estado', 'No se puede buscar parámetros vigentes con una fecha futura.');
        }
    }

    /**
     * Validate date for futuro state.
     */
    protected function validateFuturoDate($validator, $fechaCarbon, $hoy): void
    {
        if ($fechaCarbon <= $hoy) {
            $validator->errors()->add('estado', 'Para buscar parámetros futuros, la fecha debe ser posterior a hoy.');
        }
    }

    /**
     * Validate date for vencido state.
     */
    protected function validateVencidoDate($validator, $fechaCarbon, $hoy): void
    {
        if ($fechaCarbon >= $hoy) {
            $validator->errors()->add('estado', 'Para buscar parámetros vencidos, la fecha debe ser anterior a hoy.');
        }
    }

    /**
     * Validate sorting logic.
     */
    protected function validateSortLogic($validator): void
    {
        $sortBy = $this->input('sort_by');
        $sortDirection = $this->input('sort_direction');

        // Validar combinaciones de ordenamiento específicas
        if ($sortBy === 'valor' && $sortDirection === 'asc') {
            $validator->errors()->add('sort_direction', 'Ordenar valores ascendente puede no ser útil. Considera ordenar descendente.');
        }

        // Validar ordenamiento por fechas
        if (in_array($sortBy, ['vigencia_ini', 'vigencia_fin']) && !$sortDirection) {
            $validator->errors()->add('sort_direction', 'Para ordenar por fechas, especifica la dirección (asc/desc).');
        }
    }

    /**
     * Get the search parameters with defaults.
     */
    public function getSearchParams(): array
    {
        return [
            'q' => $this->input('q'),
            'clave' => $this->input('clave'),
            'fecha' => $this->input('fecha', now()->toDateString()),
            'estado' => $this->input('estado'),
            'limit' => min($this->input('limit', 20), 100),
            'sort_by' => $this->input('sort_by', 'vigencia_ini'),
            'sort_direction' => $this->input('sort_direction', 'desc'),
        ];
    }

    /**
     * Check if this is an API request.
     */
    public function isApiRequest(): bool
    {
        return $this->expectsJson() || $this->is('api/*');
    }

    /**
     * Get the sanitized search term.
     */
    public function getSanitizedQuery(): ?string
    {
        $query = $this->input('q');
        
        if (!$query) {
            return null;
        }

        // Limpiar el término de búsqueda
        $sanitized = trim($query);
        $sanitized = preg_replace('/[^a-zA-Z0-9\s\-_.]/', '', $sanitized);
        
        return $sanitized ?: null;
    }

    /**
     * Get search context for logging.
     */
    public function getSearchContext(): array
    {
        return [
            'user_id' => auth()->id(),
            'ip_address' => $this->ip(),
            'user_agent' => $this->userAgent(),
            'parameters' => $this->getSearchParams(),
            'is_api' => $this->isApiRequest(),
        ];
    }
}

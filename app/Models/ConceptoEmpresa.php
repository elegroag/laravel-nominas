<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConceptoEmpresa extends Model
{
    use HasFactory;

    protected $table = 'concepto_empresa';

    protected $fillable = [
        'concepto_id',
        'empresa_id',
        'formula',
        'valor_fijo',
        'activo',
    ];

    protected $casts = [
        'valor_fijo' => 'decimal:2',
        'activo' => 'boolean',
    ];

    // Relationships
    public function concepto()
    {
        return $this->belongsTo(Concepto::class);
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopePorEmpresa($query, int $empresaId)
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopeConValorFijo($query)
    {
        return $query->whereNotNull('valor_fijo');
    }

    public function scopeConFormula($query)
    {
        return $query->whereNotNull('formula')->where('formula', '!=', '');
    }

    // Accessors
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->concepto->nombre} ({$this->empresa->razon_social})";
    }

    public function getValorFormateadoAttribute(): string
    {
        if ($this->valor_fijo) {
            return '$' . number_format($this->valor_fijo, 2, ',', '.');
        }
        
        return 'Por fórmula';
    }

    public function getTipoCalculoAttribute(): string
    {
        return $this->valor_fijo ? 'Valor fijo' : 'Fórmula';
    }

    // Methods
    public function tieneValorFijo(): bool
    {
        return !is_null($this->valor_fijo);
    }

    public function tieneFormula(): bool
    {
        return !empty($this->formula);
    }

    public function calcularValor(array $variables = []): float
    {
        if ($this->tieneValorFijo()) {
            return (float) $this->valor_fijo;
        }

        if ($this->tieneFormula()) {
            // Implementar motor de fórmulas aquí
            // Por ahora retornar 0 como placeholder
            return 0.0;
        }

        return 0.0;
    }

    public function activar(): void
    {
        $this->activo = true;
        $this->save();
    }

    public function desactivar(): void
    {
        $this->activo = false;
        $this->save();
    }

    public function establecerValorFijo(float $valor): void
    {
        $this->valor_fijo = $valor;
        $this->formula = null;
        $this->save();
    }

    public function establecerFormula(string $formula): void
    {
        $this->formula = $formula;
        $this->valor_fijo = null;
        $this->save();
    }
}

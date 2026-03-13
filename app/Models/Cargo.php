<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cargo extends Model
{
    use HasFactory;

    protected $table = 'cargo';

    protected $fillable = [
        'empresa_id',
        'codigo',
        'nombre',
        'nivel',
        'activo',
    ];

    protected $casts = [
        'nivel' => 'integer',
        'activo' => 'boolean',
    ];

    // Relationships
    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class);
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

    public function scopePorNivel($query, int $nivel)
    {
        return $query->where('nivel', $nivel);
    }

    public function scopePorNivelMayorIgual($query, int $nivel)
    {
        return $query->where('nivel', '>=', $nivel);
    }

    // Accessors
    public function getNombreConCodigoAttribute(): string
    {
        return "{$this->codigo} - {$this->nombre}";
    }

    public function getNombreConNivelAttribute(): string
    {
        return "{$this->nombre} (Nivel {$this->nivel})";
    }

    // Methods
    public function esNivel(int $nivel): bool
    {
        return $this->nivel === $nivel;
    }

    public function esNivelSuperiorA(int $nivel): bool
    {
        return $this->nivel > $nivel;
    }

    public function tieneContratosActivos(): bool
    {
        return $this->contratos()->where('estado', 'ACTIVO')->exists();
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
}

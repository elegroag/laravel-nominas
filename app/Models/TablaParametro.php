<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TablaParametro extends Model
{
    use HasFactory;

    protected $table = 'tabla_parametro';

    protected $fillable = [
        'clave',
        'valor',
        'vigencia_ini',
        'vigencia_fin',
        'descripcion',
    ];

    protected $casts = [
        'valor' => 'decimal:6',
        'vigencia_ini' => 'date',
        'vigencia_fin' => 'date',
    ];

    // Constants for common parameters
    const CLAVE_SMMLV = 'SMMLV';
    const CLAVE_AUX_TRANSPORTE = 'AUX_TRANSPORTE';
    const CLAVE_UVT = 'UVT';

    // Scopes
    public function scopeVigentes($query, ?string $fecha = null)
    {
        $fecha = $fecha ?? now()->toDateString();

        return $query->where('vigencia_ini', '<=', $fecha)
            ->where(function ($q) use ($fecha) {
                $q->whereNull('vigencia_fin')
                    ->orWhere('vigencia_fin', '>=', $fecha);
            });
    }

    public function scopePorClave($query, string $clave)
    {
        return $query->where('clave', $clave);
    }

    public function scopeVigentesPorClave($query, string $clave, ?string $fecha = null)
    {
        return $query->porClave($clave)->vigentes($fecha);
    }

    // Accessors
    public function getValorFormateadoAttribute(): string
    {
        return number_format($this->valor, 2, ',', '.');
    }

    public function getVigenciaTextoAttribute(): string
    {
        if (is_null($this->vigencia_fin)) {
            return "Desde {$this->vigencia_ini->format('Y-m-d')}";
        }

        return "Del {$this->vigencia_ini->format('Y-m-d')} al {$this->vigencia_fin->format('Y-m-d')}";
    }

    // Methods
    public function estaVigente(?string $fecha = null): bool
    {
        $fecha = $fecha ?? now()->toDateString();

        return $this->vigencia_ini <= $fecha &&
            (is_null($this->vigencia_fin) || $this->vigencia_fin >= $fecha);
    }

    public function esSmmlv(): bool
    {
        return $this->clave === self::CLAVE_SMMLV;
    }

    public function esAuxilioTransporte(): bool
    {
        return $this->clave === self::CLAVE_AUX_TRANSPORTE;
    }

    public function esUvt(): bool
    {
        return $this->clave === self::CLAVE_UVT;
    }

    // Static methods for common parameters
    public static function getSmmlv(?string $fecha = null): ?float
    {
        return static::vigentesPorClave(self::CLAVE_SMMLV, $fecha)
            ->value('valor');
    }

    public static function getAuxilioTransporte(?string $fecha = null): ?float
    {
        return static::vigentesPorClave(self::CLAVE_AUX_TRANSPORTE, $fecha)
            ->value('valor');
    }

    public static function getUvt(?string $fecha = null): ?float
    {
        return static::vigentesPorClave(self::CLAVE_UVT, $fecha)
            ->value('valor');
    }

    public static function getValorPorClave(string $clave, ?string $fecha = null): ?float
    {
        return static::vigentesPorClave($clave, $fecha)->value('valor');
    }
}

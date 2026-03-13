<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BancoEmpleado extends Model
{
    use HasFactory;

    protected $table = 'banco_empleado';

    protected $fillable = [
        'empleado_id',
        'banco_codigo',
        'tipo_cuenta',
        'num_cuenta',
        'principal',
    ];

    protected $casts = [
        'principal' => 'boolean',
    ];

    // Constants
    const TIPO_AHORROS = 'AHORROS';
    const TIPO_CORRIENTE = 'CORRIENTE';

    // Relationships
    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    // Scopes
    public function scopePrincipales($query)
    {
        return $query->where('principal', true);
    }

    public function scopePorEmpleado($query, int $empleadoId)
    {
        return $query->where('empleado_id', $empleadoId);
    }

    public function scopePorBanco($query, string $bancoCodigo)
    {
        return $query->where('banco_codigo', $bancoCodigo);
    }

    public function scopePorTipoCuenta($query, string $tipoCuenta)
    {
        return $query->where('tipo_cuenta', $tipoCuenta);
    }

    // Accessors
    public function getTipoCuentaTextoAttribute(): string
    {
        return match ($this->tipo_cuenta) {
            self::TIPO_AHORROS => 'Ahorros',
            self::TIPO_CORRIENTE => 'Corriente',
            default => 'No especificado',
        };
    }

    public function getNumeroCuentaEnmascaradoAttribute(): string
    {
        $longitud = strlen($this->num_cuenta);
        if ($longitud <= 4) {
            return str_repeat('*', $longitud);
        }

        $primeros = substr($this->num_cuenta, 0, 2);
        $ultimos = substr($this->num_cuenta, -2);
        $medio = str_repeat('*', $longitud - 4);

        return $primeros . $medio . $ultimos;
    }

    public function getNombreBancoAttribute(): string
    {
        $bancos = [
            '001' => 'Banco de Bogotá',
            '002' => 'Banco de Occidente',
            '007' => 'Bancolombia',
            '010' => 'Citibank',
            '012' => 'Banco Popular',
            '013' => 'Banco GNB Sudameris',
            '019' => 'Banco de Crédito',
            '023' => 'Banco Santander',
            '028' => 'Banco Davivienda',
            '031' => 'Banco Caja Social',
            '032' => 'Banco Agrario',
            '044' => 'Banco CorpBanca',
            '053' => 'Banco Tequendama',
            '057' => 'Banco Falabella',
            '060' => 'Banco Pichincha',
            '062' => 'Banco AV Villas',
            '067' => 'Banco WWB',
            '072' => 'Banco Finandina',
            '077' => 'Banco ProCredit',
            '081' => 'Banco Citi',
            '086' => 'Banco Serfinanza',
            '092' => 'Banco Mundo Mujer',
            '100' => 'Banco Daviplata',
            '106' => 'Banco W',
            '130' => 'Banco DAVIVIENDA',
            '150' => 'Banco Pichincha',
            '162' => 'Banco Caja Social',
            '164' => 'Banco Agrario',
            '168' => 'Banco Serfinanza',
            '172' => 'Banco ProCredit',
            '176' => 'Banco WWB',
            '180' => 'Banco Mundo Mujer',
            '184' => 'Banco Finandina',
            '188' => 'Banco Pichincha',
        ];

        return $bancos[$this->banco_codigo] ?? 'Banco desconocido';
    }

    // Methods
    public function esAhorros(): bool
    {
        return $this->tipo_cuenta === self::TIPO_AHORROS;
    }

    public function esCorriente(): bool
    {
        return $this->tipo_cuenta === self::TIPO_CORRIENTE;
    }

    public function esPrincipal(): bool
    {
        return $this->principal;
    }

    public function marcarComoPrincipal(): void
    {
        // Desmarcar otros bancos del mismo empleado
        static::where('empleado_id', $this->empleado_id)
            ->where('id', '!=', $this->id)
            ->update(['principal' => false]);

        // Marcar este como principal
        $this->principal = true;
        $this->save();
    }

    public function desmarcarComoPrincipal(): void
    {
        $this->principal = false;
        $this->save();
    }

    public function getDescripcionCompletaAttribute(): string
    {
        return "{$this->nombre_banco} - {$this->tipo_cuenta_texto} (****{$this->numero_cuenta_enmascarado})";
    }
}

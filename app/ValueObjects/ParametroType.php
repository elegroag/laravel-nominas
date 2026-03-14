<?php

namespace App\ValueObjects;

class ParametroType
{
    public const SMMLV = 'SMMLV';
    public const AUX_TRANSPORTE = 'AUX_TRANSPORTE';
    public const UVT = 'UVT';
    public const SALARIO_MINIMO = 'SALARIO_MINIMO';
    public const TASA_INTERES_BANCARIA = 'TASA_INTERES_BANCARIA';
    public const TASA_USURA = 'TASA_USURA';
    public const INFLACION_ANUAL = 'INFLACION_ANUAL';

    /**
     * Obtiene todos los tipos disponibles.
     */
    public static function getAll(): array
    {
        return [
            self::SMMLV,
            self::AUX_TRANSPORTE,
            self::UVT,
            self::SALARIO_MINIMO,
            self::TASA_INTERES_BANCARIA,
            self::TASA_USURA,
            self::INFLACION_ANUAL,
        ];
    }

    /**
     * Obtiene el nombre descriptivo de un tipo.
     */
    public static function getNombre(string $tipo): string
    {
        return match ($tipo) {
            self::SMMLV => 'Salario Mínimo Mensual Legal Vigente',
            self::AUX_TRANSPORTE => 'Auxilio de Transporte',
            self::UVT => 'Unidad de Valor Tributario',
            self::SALARIO_MINIMO => 'Salario Mínimo',
            self::TASA_INTERES_BANCARIA => 'Tasa de Interés Bancaria',
            self::TASA_USURA => 'Tasa de Usura',
            self::INFLACION_ANUAL => 'Inflación Anual',
            default => $tipo,
        };
    }

    /**
     * Obtiene las reglas de validación para un tipo.
     */
    public static function getReglas(string $tipo): string
    {
        return match ($tipo) {
            self::SMMLV => 'numeric|min:0|max:999999999',
            self::AUX_TRANSPORTE => 'numeric|min:0|max:999999999',
            self::UVT => 'numeric|min:0|max:999999',
            self::SALARIO_MINIMO => 'numeric|min:0|max:999999999',
            self::TASA_INTERES_BANCARIA => 'numeric|min:0|max:100',
            self::TASA_USURA => 'numeric|min:0|max:100',
            self::INFLACION_ANUAL => 'numeric|min:-100|max:100',
            default => 'numeric',
        };
    }

    /**
     * Verifica si un tipo es de tasa.
     */
    public static function esTasa(string $tipo): bool
    {
        return in_array($tipo, [
            self::TASA_INTERES_BANCARIA,
            self::TASA_USURA,
            self::INFLACION_ANUAL,
        ]);
    }

    /**
     * Verifica si un tipo es UVT.
     */
    public static function esUvt(string $tipo): bool
    {
        return $tipo === self::UVT;
    }

    /**
     * Verifica si un tipo es monetario.
     */
    public static function esMonetario(string $tipo): bool
    {
        return in_array($tipo, [
            self::SMMLV,
            self::AUX_TRANSPORTE,
            self::SALARIO_MINIMO,
        ]);
    }

    /**
     * Obtiene opciones para select/dropdown.
     */
    public static function getOpciones(): array
    {
        $opciones = [];
        foreach (self::getAll() as $tipo) {
            $opciones[$tipo] = self::getNombre($tipo);
        }
        return $opciones;
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TablaParametroSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('tabla_parametro')->insert([
            [
                'clave' => 'SMMLV',
                'valor' => 1300000.00,
                'vigencia_ini' => '2024-01-01',
                'vigencia_fin' => null,
                'descripcion' => 'Salario Mínimo Mensual Legal Vigente',
            ],
            [
                'clave' => 'AUX_TRANSPORTE',
                'valor' => 162000.00,
                'vigencia_ini' => '2024-01-01',
                'vigencia_fin' => null,
                'descripcion' => 'Auxilio de Transporte Legal',
            ],
            [
                'clave' => 'UVT',
                'valor' => 47065.00,
                'vigencia_ini' => '2024-01-01',
                'vigencia_fin' => null,
                'descripcion' => 'Unidad de Valor Tributario',
            ],
        ]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContratoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('contrato')->insert([
            [
                'empleado_id' => 1,
                'empresa_id' => 1,
                'cargo_id' => 2, // Ingeniero de Software Senior
                'centro_costo_id' => 3, // Tecnología e Innovación
                'tipo_contrato_id' => 1, // Término Indefinido
                'fecha_ingreso' => '2023-01-15',
                'fecha_fin' => null,
                'salario_base' => 5500000.00,
                'tipo_salario' => 'ORDINARIO',
                'estado' => 'ACTIVO',
            ],
        ]);
    }
}

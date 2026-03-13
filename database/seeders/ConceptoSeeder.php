<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConceptoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('concepto')->insert([
            [
                'codigo' => '001',
                'nombre' => 'Sueldo Básico',
                'naturaleza' => 'DEVENGADO',
                'tipo' => 'SALARIAL',
                'afecta_ibc' => true,
                'orden_calculo' => 10,
                'activo' => true,
            ],
            [
                'codigo' => '002',
                'nombre' => 'Auxilio de Transporte',
                'naturaleza' => 'DEVENGADO',
                'tipo' => 'NO_SALARIAL',
                'afecta_ibc' => false,
                'orden_calculo' => 20,
                'activo' => true,
            ],
            [
                'codigo' => '501',
                'nombre' => 'Aporte Salud (Empleado)',
                'naturaleza' => 'DEDUCCION',
                'tipo' => 'SEGURIDAD_SOCIAL',
                'afecta_ibc' => false,
                'orden_calculo' => 100,
                'activo' => true,
            ],
            [
                'codigo' => '502',
                'nombre' => 'Aporte Pensión (Empleado)',
                'naturaleza' => 'DEDUCCION',
                'tipo' => 'SEGURIDAD_SOCIAL',
                'afecta_ibc' => false,
                'orden_calculo' => 110,
                'activo' => true,
            ],
        ]);
    }
}

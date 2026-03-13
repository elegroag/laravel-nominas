<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PeriodoNominaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('periodo_nomina')->insert([
            [
                'empresa_id' => 1,
                'tipo' => 'MENSUAL',
                'fecha_inicio' => '2024-03-01',
                'fecha_fin' => '2024-03-31',
                'estado' => 'ABIERTO',
            ],
        ]);
    }
}

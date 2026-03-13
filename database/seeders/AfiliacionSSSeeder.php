<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AfiliacionSSSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('afiliacion_ss')->insert([
            [
                'contrato_id' => 1,
                'operador_ss_id' => 1, // Sura EPS
                'num_afiliacion' => null,
                'fecha_inicio' => '2023-01-15',
                'fecha_fin' => null,
            ],
            [
                'contrato_id' => 1,
                'operador_ss_id' => 2, // Protección AFP
                'num_afiliacion' => null,
                'fecha_inicio' => '2023-01-15',
                'fecha_fin' => null,
            ],
            [
                'contrato_id' => 1,
                'operador_ss_id' => 3, // Positiva ARL
                'num_afiliacion' => null,
                'fecha_inicio' => '2023-01-15',
                'fecha_fin' => null,
            ],
        ]);
    }
}

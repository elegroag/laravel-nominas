<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperadorSSSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('operador_ss')->insert([
            [
                'tipo' => 'EPS',
                'codigo' => 'EPS001',
                'nombre' => 'Sura EPS',
                'activo' => true,
            ],
            [
                'tipo' => 'AFP',
                'codigo' => 'AFP002',
                'nombre' => 'Protección AFP',
                'activo' => true,
            ],
            [
                'tipo' => 'ARL',
                'codigo' => 'ARL003',
                'nombre' => 'Positiva ARL',
                'activo' => true,
            ],
        ]);
    }
}

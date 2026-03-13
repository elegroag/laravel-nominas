<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmpresaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('empresa')->insert([
            'nit' => '900.123.456-1',
            'razon_social' => 'TechSolutions Colombia S.A.S',
            'codigo_pais' => 'CO',
            'activo' => true,
            'created_at' => now(),
        ]);
    }
}

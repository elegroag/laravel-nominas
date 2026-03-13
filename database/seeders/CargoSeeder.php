<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CargoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('cargo')->insert([
            [
                'empresa_id' => 1,
                'codigo' => 'DIR-01',
                'nombre' => 'Director General',
                'nivel' => 5,
                'activo' => true,
            ],
            [
                'empresa_id' => 1,
                'codigo' => 'ENG-02',
                'nombre' => 'Ingeniero de Software Senior',
                'nivel' => 3,
                'activo' => true,
            ],
            [
                'empresa_id' => 1,
                'codigo' => 'AST-03',
                'nombre' => 'Asistente Administrativo',
                'nivel' => 1,
                'activo' => true,
            ],
        ]);
    }
}

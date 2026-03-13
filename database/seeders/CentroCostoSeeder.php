<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CentroCostoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('centro_costo')->insert([
            [
                'empresa_id' => 1,
                'codigo' => 'ADM-01',
                'nombre' => 'Administración Central',
                'padre_id' => null,
                'activo' => true,
            ],
            [
                'empresa_id' => 1,
                'codigo' => 'OPS-02',
                'nombre' => 'Operaciones y Logística',
                'padre_id' => null,
                'activo' => true,
            ],
            [
                'empresa_id' => 1,
                'codigo' => 'IT-03',
                'nombre' => 'Tecnología e Innovación',
                'padre_id' => null,
                'activo' => true,
            ],
        ]);
    }
}

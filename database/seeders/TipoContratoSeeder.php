<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoContratoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('tipo_contrato')->insert([
            [
                'codigo' => 'INDEF',
                'nombre' => 'Término Indefinido',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
            ],
            [
                'codigo' => 'FIJO',
                'nombre' => 'Término Fijo',
                'aplica_prestaciones' => true,
                'aplica_seguridad' => true,
            ],
            [
                'codigo' => 'PREST',
                'nombre' => 'Prestación de Servicios',
                'aplica_prestaciones' => false,
                'aplica_seguridad' => false,
            ],
        ]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoNovedadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('tipo_novedad')->insert([
            [
                'codigo' => 'HEXT_DIU',
                'nombre' => 'Hora Extra Diurna',
                'categoria' => 'HE',
                'concepto_id' => null,
                'requiere_soporte' => false,
                'descuenta_dias' => false,
            ],
            [
                'codigo' => 'INC_GRAL',
                'nombre' => 'Incapacidad General',
                'categoria' => 'AUSENTISMO',
                'concepto_id' => null,
                'requiere_soporte' => true,
                'descuenta_dias' => true,
            ],
            [
                'codigo' => 'BON_MERE',
                'nombre' => 'Bonificación por Merito',
                'categoria' => 'BONIFICACION',
                'concepto_id' => null,
                'requiere_soporte' => false,
                'descuenta_dias' => false,
            ],
        ]);
    }
}

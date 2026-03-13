<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmpleadoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('empleado')->insert([
            [
                'tipo_doc' => 'CC',
                'num_doc' => '1020304050',
                'primer_nombre' => 'Juan',
                'segundo_nombre' => null,
                'primer_apellido' => 'Pérez',
                'segundo_apellido' => null,
                'fecha_nacimiento' => '1990-05-15',
                'genero' => 'M',
                'email' => 'juan.perez@techsolutions.com',
                'telefono' => null,
            ],
        ]);
    }
}
